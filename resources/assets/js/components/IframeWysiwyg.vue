<script>
  import { Node } from '@tiptap/vue-2'

  const youtubeEmbed = /^https:\/\/www\.(?:youtube\.com|youtube-nocookie\.com)\/embed\/[A-Za-z0-9_-]{11}(?:[?#]|$)/

  const iframeUrl = value => {
    if (!value || !/^https?:\/\/[^/?#@]+(?:[/?#]|$)/i.test(value) || /[\\<>"`]/.test(value)) return null
    if ([...value].some(character => character.charCodeAt(0) <= 0x20 || character.charCodeAt(0) === 0x7f)) return null

    try {
      const url = new URL(value)
      return url.hostname && !url.username && !url.password ? url.href : null
    } catch {
      return null
    }
  }

  const dimension = value => /^[1-9][0-9]{0,4}$/.test(value ?? '') ? String(value) : null

  const iframeElement = element => element.localName === 'iframe' ? element : element.firstElementChild

  const readAttributes = {
    src: element => iframeUrl(iframeElement(element)?.getAttribute('src')),
    title: element => iframeElement(element)?.getAttribute('title')?.trim() || 'Embedded content',
    width: element => dimension(iframeElement(element)?.getAttribute('width')),
    height: element => dimension(iframeElement(element)?.getAttribute('height'))
  }

  export const parseIframeEmbed = value => {
    const markup = value.trim()
    if (!/^<iframe[\s>]/i.test(markup) || !/<\/iframe\s*>$/i.test(markup)) return null

    const template = document.createElement('template')
    template.innerHTML = markup
    const iframe = template.content.firstElementChild
    if (template.content.childNodes.length !== 1 || iframe?.localName !== 'iframe') return null
    if (iframe.textContent.trim() || iframe.hasAttribute('srcdoc')) return null

    if (!readAttributes.src(iframe)) return null
    return Object.fromEntries(Object.entries(readAttributes).map(([name, read]) => [name, read(iframe)]))
  }

  export const Iframe = Node.create({
    name: 'iframe',
    group: 'block',
    atom: true,
    draggable: true,

    addAttributes () {
      return {
        src: { default: null, parseHTML: readAttributes.src },
        title: { default: 'Embedded content', parseHTML: readAttributes.title },
        width: { default: null, parseHTML: readAttributes.width },
        height: { default: null, parseHTML: readAttributes.height }
      }
    },

    parseHTML () {
      return [
        {
          tag: 'div[data-wcms-iframe]',
          getAttrs: element => element.children.length === 1 &&
            element.firstElementChild.matches('iframe[src]') &&
            readAttributes.src(element) ? null : false
        },
        {
          tag: 'iframe[src]',
          getAttrs: element => readAttributes.src(element) ? null : false
        }
      ]
    },

    renderHTML ({ node, HTMLAttributes }) {
      const { src, title, width, height } = node.attrs
      const url = iframeUrl(src)

      const iframe = ['iframe', {
        src: url,
        title: title || 'Embedded content',
        width: dimension(width) || '560',
        height: dimension(height) || '315',
        loading: 'lazy',
        referrerpolicy: 'strict-origin-when-cross-origin',
        allowfullscreen: '',
        style: 'max-width: 100%; border: 0; display: inline-block;',
        sandbox: youtubeEmbed.test(url)
          ? 'allow-scripts allow-presentation allow-same-origin'
          : 'allow-scripts allow-presentation'
      }]

      return ['div', { 'data-wcms-iframe': '', style: HTMLAttributes.style || 'text-align: left' }, iframe]
    }
  })

  // Twill auto-registers SFC defaults; the reusable extension is a named export.
  export default {}
</script>
