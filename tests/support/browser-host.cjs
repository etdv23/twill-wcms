const { execFileSync, spawn } = require('node:child_process')
const { once } = require('node:events')
const { mkdtempSync, closeSync, openSync, rmSync } = require('node:fs')
const { createServer } = require('node:net')
const { tmpdir } = require('node:os')
const path = require('node:path')
const { setTimeout: delay } = require('node:timers/promises')
const { chromium } = require('playwright')

const root = path.resolve(__dirname, '../../../..')

async function freePort () {
  const socket = createServer().listen(0, '127.0.0.1')
  await once(socket, 'listening')
  const { port } = socket.address()
  await new Promise(resolve => socket.close(resolve))
  return port
}

async function waitForServer (url, server) {
  for (let attempt = 0; attempt < 50 && server.exitCode === null; attempt++) {
    try {
      if ((await fetch(`${url}/admin/login`)).ok) return
    } catch {
    }
    await delay(100)
  }
  throw new Error('The isolated Twill browser server did not start.')
}

/**
 * Boots the host application against a throwaway SQLite database, creates a
 * superadmin, runs a PHP fixture script that prints JSON, and serves the app
 * with PHP's built-in server so browser tests never touch the dev database.
 *
 * Set WCMS_CHROME_PATH to use an installed Chrome instead of Playwright's Chromium.
 */
async function withBrowserHost ({ name, fixtures, fixtureArgs = [], chromeArgs = [] }, callback) {
  const temporary = mkdtempSync(path.join(tmpdir(), `wcms-${name}-`))
  const database = path.join(temporary, 'database.sqlite')
  closeSync(openSync(database, 'w'))
  const port = await freePort()
  const base = `http://127.0.0.1:${port}`
  const credentials = { email: `${name}@example.test`, password: `${name}-local-password` }
  const env = { ...process.env, DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_URL: '', APP_URL: base, CACHE_STORE: 'array', SESSION_DRIVER: 'array' }
  const php = args => execFileSync('php', args, { cwd: root, env, encoding: 'utf8' })
  let browser
  let server
  try {
    php(['artisan', 'migrate', '--no-interaction'])
    php(['artisan', 'twill:superadmin', credentials.email, credentials.password, '--no-interaction'])
    const data = fixtures ? JSON.parse(php([fixtures, ...fixtureArgs])) : {}
    server = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', 'public'], { cwd: root, env: { ...env, SESSION_DRIVER: 'database' }, stdio: 'ignore' })
    await waitForServer(base, server)
    browser = await chromium.launch({ executablePath: process.env.WCMS_CHROME_PATH || undefined, args: ['--no-sandbox', ...chromeArgs] })

    return await callback({ browser, base, credentials, fixtures: data })
  } finally {
    try {
      await browser?.close()
    } finally {
      if (server && server.exitCode === null) {
        server.kill()
        await once(server, 'exit')
      }
      rmSync(temporary, { recursive: true, force: true })
    }
  }
}

async function logIn (page, base, { email, password }) {
  await page.goto(`${base}/admin/login`)
  await page.fill('[name=email]', email)
  await page.fill('[name=password]', password)
  await Promise.all([page.waitForNavigation(), page.click('[type=submit]')])
}

async function saveDraft (page, path) {
  const [response] = await Promise.all([
    page.waitForResponse(response => response.request().method() === 'PUT' && new URL(response.url()).pathname === path),
    page.getByRole('button', { name: 'Save as draft', exact: true }).click()
  ])
  return response
}

function run (main) {
  main().catch(error => {
    console.error(error)
    process.exitCode = 1
  })
}

module.exports = { withBrowserHost, logIn, saveDraft, run }
