const assert = require('node:assert/strict')
const fs = require('node:fs')
const path = require('node:path')
const vm = require('node:vm')
const { createRequire } = require('node:module')
const twillRequire = createRequire(path.resolve(__dirname, '../../../vendor/area17/twill/package.json'))
const { Schema } = twillRequire('@tiptap/pm/model')
const { EditorState, TextSelection, NodeSelection, Plugin } = twillRequire('@tiptap/pm/state')
const { Decoration, DecorationSet } = twillRequire('@tiptap/pm/view')

function loadScript (filename) {
  const source = fs.readFileSync(path.join(__dirname, '../resources/assets/js/components', filename), 'utf8')
  const script = filename.endsWith('.vue') ? source.match(/<script>([\s\S]*?)<\/script>/)[1] : source
  return script.replace(/^\s*import .*$/gm, '').replace(/^(\s*)export (?=const |function )/gm, '$1')
}
const extensionContext = { Node: { create: config => config }, Plugin, Decoration, DecorationSet }
vm.runInNewContext(`${loadScript('ImageWysiwyg.vue').replace('export default {}', '')}
  this.exports = { Image, activeImagePosition, imageAlignments, imageAlignment, imageDimensionDraft, imageDimensions, pixelDimension }`, extensionContext)
const context = { ...extensionContext.exports, Editor: class {}, MEDIA_LIBRARY: {}, document: { activeElement: null },
  Iframe: { name: 'iframe' }, parseIframeEmbed: () => null,
  BubbleMenu: { name: 'BubbleMenu' },
  WysiwygTiptap: { render: () => ({ componentOptions: { children: [{ data: { staticClass: 'wysiwyg__menubar' }, children: [] }] } }) },
}
const renderModules = ['render-controls', 'render-embed-controls', 'render-image-controls']
  .map(name => loadScript(`wysiwyg/${name}.mjs`)).join('\n')
vm.runInNewContext(`${renderModules}
  ${loadScript('EnhancedWysiwyg.vue').replace('export default {', 'const component = {')}
  this.component = component`, context)

const { Image: image } = context
const { textUpdate } = context.component.methods
const updateCalls = []
context.WysiwygTiptap.methods = { textUpdate: () => updateCalls.push('debounced') }
const editorField = { saveEditsImmediately: true, saveIntoStore: () => updateCalls.push('stored') }
textUpdate.call(editorField)
assert.deepEqual(updateCalls, ['stored'], 'top-level fields store edits before they can be unmounted')
textUpdate.call({ ...editorField, saveEditsImmediately: false })
assert.deepEqual(updateCalls, ['stored', 'debounced'], 'block fields retain Twill’s update behavior')

const attrs = image.addAttributes()
const rules = image.parseHTML()

function element (tag, attributes = {}, children = []) {
  const style = Object.fromEntries((attributes.style || '').split(';').filter(Boolean).map(entry => entry.split(':').map(part => part.trim())))
  return {
    tagName: tag.toUpperCase(),
    style: { textAlign: style['text-align'] || '', width: style.width || '', height: style.height || '' },
    children,
    firstElementChild: children[0],
    getAttribute: key => attributes[key] ?? null,
    matches: selector => selector === 'img[src]' && tag === 'img' && !!attributes.src,
    querySelector: selector => selector === ':scope > img[src]' ? children.find(child => child.matches('img[src]')) : null
  }
}

function parse (node) {
  const rule = rules.find(rule => rule.tag === (node.tagName === 'IMG' ? 'img[src]' : 'div[data-wcms-image]'))
  assert.ok(rule)
  if (rule.getAttrs) assert.notEqual(rule.getAttrs(node), false)
  return Object.fromEntries(Object.entries(attrs).map(([key, value]) => [key, value.parseHTML(node) ?? value.default]))
}

function serialize (node) {
  const [tag, attributes, child] = node
  const props = Object.entries(attributes).map(([key, value]) => ` ${key}="${String(value).replaceAll('&', '&amp;').replaceAll('"', '&quot;')}"`).join('')
  return `<${tag}${props}>${child ? serialize(child) : ''}</${tag}>`
}

for (const alignment of ['left', 'center', 'right']) {
  const original = { src: '/media/large.jpg', alt: 'Wide & tall', alignment, width: null, height: null }
  const html = image.renderHTML({ HTMLAttributes: original })
  assert.equal(html[0], 'div')
  assert.equal(html[1]['data-wcms-image'], '')
  assert.equal(element('div', html[1]).style.textAlign, alignment)
  assert.match(html[2][1].style, /max-width: 100%; height: auto/)
  const wrapped = element('div', { style: html[1].style }, [element('img', html[2][1])])
  assert.deepEqual(parse(wrapped), original)
  assert.match(serialize(html), /<div[^>]*><img[^>]*src="\/media\/large.jpg"[^>]*alt="Wide &amp; tall"/)
}

for (const [markup, width, height] of [
  [{ src: '/old.jpg' }, null, null],
  [{ src: '/old.jpg', width: '320', height: '140' }, 320, 140],
  [{ src: '/old.jpg', style: 'width: 260px; height: auto' }, 260, null]
]) {
  for (const node of [element('img', markup), element('div', { style: 'text-align: right' }, [element('img', markup)])]) {
    const parsed = parse(node)
    assert.equal(parsed.width, width)
    assert.equal(parsed.height, height)
    assert.deepEqual(parse(element('div', { style: 'text-align: right' }, [element('img', image.renderHTML({ HTMLAttributes: parsed })[2][1])])),
      { ...parsed, alignment: 'right' })
  }
}

for (const [width, height] of [[null, null], [320, null], [null, 120], [320, 120]]) {
  const original = { src: '/sized.jpg', alt: 'Sized', alignment: 'center', width, height }
  const html = image.renderHTML({ HTMLAttributes: original })
  assert.equal(element('div', html[1]).style.textAlign, 'center')
  assert.match(html[2][1].style, /max-width: 100%/)
  assert.equal(html[2][1].style.includes('width: 320px'), width !== null)
  assert.equal(html[2][1].style.includes('height: 120px'), height !== null)
  assert.equal(html[2][1].style.includes('height: auto'), height === null)
  const restored = parse(element('div', { style: html[1].style }, [element('img', html[2][1])]))
  assert.deepEqual(restored, original)
  const cleared = image.renderHTML({ HTMLAttributes: { ...restored, width: null, height: null } })
  assert.deepEqual(parse(element('div', { style: cleared[1].style }, [element('img', cleared[2][1])])),
    { ...original, width: null, height: null })
}

const before = element('img', { src: '/media/first.jpg', alt: 'First' })
const after = element('img', { src: '/media/second.jpg', alt: 'Second' })
const content = ['Before', parse(before), 'between', parse(after), 'after']
const roundTrip = content.map(value => typeof value === 'string' ? value : parse(element('div',
  { style: image.renderHTML({ HTMLAttributes: value })[1].style },
  [element('img', image.renderHTML({ HTMLAttributes: value })[2][1])])))
assert.deepEqual(roundTrip, content)
assert.equal(content[1].alignment, 'left')
assert.equal(rules[0].getAttrs(element('div', {}, [before, after])), false)
assert.equal(rules[0].getAttrs(element('div', {}, [])), false)
assert.equal(element('div', image.renderHTML({ HTMLAttributes: { ...content[1], alignment: 'justify' } })[1]).style.textAlign, 'left')

const schema = new Schema({ nodes: {
  doc: { content: 'block+' },
  paragraph: { content: 'text*', group: 'block' },
  text: { group: 'inline' },
  image: { group: 'block', atom: true, attrs: { alignment: { default: 'left' }, src: {}, alt: { default: '' }, width: { default: null }, height: { default: null } } }
} })
const doc = schema.node('doc', null, [
  schema.node('paragraph', null, [schema.text('before')]),
  schema.node('image', { src: '/first.jpg', alt: 'First' }),
  schema.node('paragraph'),
  schema.node('image', { src: '/second.jpg', alt: 'Second' }),
  schema.node('paragraph', null, [schema.text('after')])
])
const positions = []
doc.forEach((node, offset) => positions.push(offset))
const stateAt = selection => EditorState.create({ doc, selection, plugins: image.addProseMirrorPlugins() })
const selected = stateAt(NodeSelection.create(doc, positions[1]))
assert.equal(context.activeImagePosition(selected), positions[1])
const decoration = selected.plugins[0].props.decorations(selected)
assert.equal(decoration.find()[0].type.attrs.class, 'wcms-image--active')
assert.equal(context.activeImagePosition(stateAt(TextSelection.create(doc, positions[0] + 1 + 6))), positions[1])
assert.equal(context.activeImagePosition(stateAt(TextSelection.create(doc, positions[2] + 1))), positions[1])
assert.equal(context.activeImagePosition(stateAt(TextSelection.create(doc, positions[4] + 1))), positions[3])
const distant = stateAt(TextSelection.create(doc, positions[0] + 2))
assert.equal(context.activeImagePosition(distant), null)
assert.equal(distant.plugins[0].props.decorations(distant).find().length, 0)
assert.equal(context.activeImagePosition(stateAt(TextSelection.create(doc, positions[0] + 1, positions[0] + 3))), null)
const instance = { editor: { state: selected, off: () => {} }, activeImagePosition: null, imageDimensionDrafts: {}, unsubscribeFromMediaLibrary: () => {} }
context.component.methods.syncActiveImage.call(instance)
assert.equal(instance.activeImagePosition, positions[1])
instance.editor.state = distant
context.component.methods.syncActiveImage.call(instance)
assert.equal(instance.activeImagePosition, null)
instance.editor.state = selected
context.component.beforeDestroy.call(instance)
assert.equal(instance.activeImagePosition, null)

let focused = 0
const editor = {
  state: selected,
  isEditable: true,
  view: { dispatch (transaction) { editor.state = editor.state.apply(transaction) },
    nodeDOM (position) { return { getBoundingClientRect: () => ({ x: position, y: 20 }) } },
    dom: { getBoundingClientRect: () => ({ x: -1, y: -1 }) } },
  commands: { focus () { focused++ } }
}
const vmInstance = { editor, toolbar: { image: true, align: true }, disabled: false, readonly: false,
  activeImagePosition: positions[1], activeImageSource: '/first.jpg', imageDimensionDrafts: { width: '', height: '' },
  alignActiveImage: context.component.methods.alignActiveImage,
  showImageMenu: options => context.component.methods.showImageMenu.call(vmInstance, options),
  imageMenuRect: () => context.component.methods.imageMenuRect.call(vmInstance) }
vmInstance.activeImageSource = editor.state.doc.nodeAt(positions[1]).attrs.src
const createElement = (tag, data, children) => ({ tag, data, children })
const rendered = context.component.render.call(vmInstance, createElement)
const menu = rendered.componentOptions.children[0].children
assert.equal(menu.length, 2)
assert.equal(menu[0].data.props.label, 'Insert image')
assert.equal(menu[1].data.props.label, 'Insert embed')
const bubble = rendered.componentOptions.children[1]
assert.equal(bubble.tag, context.BubbleMenu)
assert.equal(bubble.data.key, 'wcms-image-bubble-menu')
assert.equal(bubble.data.props.editor, editor)
const focusView = { hasFocus: () => true }
const unfocusedView = { hasFocus: () => false }
const menuElement = { contains: element => element === 'image-input' }
const shows = (state, view = focusView) => bubble.data.props.shouldShow({ state, view, element: menuElement })
assert.equal(shows(selected), true)
assert.equal(shows(stateAt(TextSelection.create(doc, positions[2] + 1))), true)
assert.equal(shows(stateAt(TextSelection.create(doc, positions[4] + 1))), true)
assert.equal(shows(distant), false)
assert.equal(shows(stateAt(TextSelection.create(doc, positions[0] + 1, positions[0] + 3))), false)
// Focus can transiently leave the editor and the menu during a dimension change.
assert.equal(shows(selected, unfocusedView), true)
context.document.activeElement = 'image-input'
assert.equal(shows(selected, unfocusedView), true)
context.document.activeElement = null
assert.equal(bubble.data.props.tippyOptions.getReferenceClientRect().x, positions[1])
editor.state = stateAt(TextSelection.create(doc, positions[4] + 1))
assert.equal(bubble.data.props.tippyOptions.getReferenceClientRect().x, positions[3])
editor.state = selected
vmInstance.disabled = true
assert.equal(shows(selected), false)
vmInstance.disabled = false
vmInstance.readonly = true
assert.equal(shows(selected), false)
vmInstance.readonly = false
editor.isEditable = false
assert.equal(shows(selected), false)
editor.isEditable = true
const controls = bubble.children[0].children
// Bubble clicks must not reach Twill's parent click-to-focus handler.
// Do not prevent the native input focus/default action.
let clickStopped = false
bubble.children[0].data.on.click({
  stopPropagation () { clickStopped = true },
  preventDefault () { assert.fail('Dimension inputs need their native default action') }
})
assert.equal(clickStopped, true)
assert.deepEqual(Array.from(controls.slice(0, 3), button => button.data.props.label), ['Align image left', 'Align image center', 'Align image right'])
assert.deepEqual(Array.from(controls.slice(3), label => label.children[1].data.attrs['aria-label']), ['Image width (px)', 'Image height (px)'])
assert.deepEqual(Array.from(controls.slice(3), label => label.children[1].data.domProps.value), ['', ''])
assert.equal(controls[0].data.props.isActive, true)
controls[2].data.on['btn:click']()
assert.equal(editor.state.doc.nodeAt(positions[1]).attrs.alignment, 'right')
assert.equal(editor.state.doc.nodeAt(positions[3]).attrs.alignment, 'left')
assert.equal(focused, 1)
assert.equal(context.component.render.call(vmInstance, createElement).componentOptions.children[1].children[0].children[2].data.props.isActive, true)
editor.state = stateAt(TextSelection.create(editor.state.doc, positions[2] + 1))
context.component.methods.syncActiveImage.call(vmInstance)
assert.equal(vmInstance.activeImagePosition, positions[1])
context.component.methods.alignActiveImage.call(vmInstance, 'center')
assert.equal(editor.state.doc.nodeAt(positions[1]).attrs.alignment, 'center')
assert.equal(editor.state.doc.nodeAt(positions[3]).attrs.alignment, 'left')
const sized = editor.state.tr.setNodeMarkup(positions[3], undefined, { ...editor.state.doc.nodeAt(positions[3]).attrs, width: 240, height: 90 })
editor.view.dispatch(sized)
editor.state = EditorState.create({ doc: editor.state.doc, selection: NodeSelection.create(editor.state.doc, positions[3]), plugins: image.addProseMirrorPlugins() })
context.component.methods.syncActiveImage.call(vmInstance)
assert.deepEqual({ ...vmInstance.imageDimensionDrafts }, { width: '240', height: '90' })
assert.deepEqual(Array.from(context.component.render.call(vmInstance, createElement).componentOptions.children[1].children[0].children.slice(3),
  label => label.children[1].data.domProps.value), ['240', '90'])
editor.state = EditorState.create({ doc: editor.state.doc, selection: TextSelection.create(editor.state.doc, positions[2] + 1), plugins: image.addProseMirrorPlugins() })
context.component.methods.syncActiveImage.call(vmInstance)
assert.deepEqual({ ...vmInstance.imageDimensionDrafts }, { width: '', height: '' })
vmInstance.disabled = true
context.component.methods.alignActiveImage.call(vmInstance, 'left')
assert.equal(editor.state.doc.nodeAt(positions[1]).attrs.alignment, 'center')
vmInstance.disabled = false
vmInstance.activeImagePosition = positions[0]
context.component.methods.alignActiveImage.call(vmInstance, 'center')
assert.equal(focused, 2)
vmInstance.activeImagePosition = positions[3]
vmInstance.activeImageSource = '/removed.jpg'
context.component.methods.alignActiveImage.call(vmInstance, 'center')
assert.equal(editor.state.doc.nodeAt(positions[3]).attrs.alignment, 'left')
editor.state = distant
context.component.methods.syncActiveImage.call(vmInstance)
const toolbarAfterDeselect = context.component.render.call(vmInstance, createElement).componentOptions.children[0].children
assert.equal(toolbarAfterDeselect.length, 2)

const sizeEditor = {
  state: selected,
  view: { dispatch (transaction) { sizeEditor.state = sizeEditor.state.apply(transaction) } }
}
const sizeInstance = { editor: sizeEditor, disabled: false, readonly: false, toolbar: { image: true },
  activeImagePosition: positions[1], activeImageSource: '/first.jpg', imageDimensionDrafts: { width: '', height: '' },
  setActiveImageDimension: context.component.methods.setActiveImageDimension }
const setSize = (dimension, value) => context.component.methods.setActiveImageDimension.call(sizeInstance, dimension, value)
const widthInput = context.component.render.call(sizeInstance, createElement).componentOptions.children[1].children[0].children[3].children[1]
widthInput.data.on.input({ target: { value: '320' } })
assert.equal(sizeInstance.imageDimensionDrafts.width, '320')
context.component.methods.syncActiveImage.call(sizeInstance)
assert.equal(sizeInstance.imageDimensionDrafts.width, '320')
widthInput.data.on.change({ target: { value: '320' } })
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.width, 320)
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.height, null)
setSize('height', '120')
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.height, 120)
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.alignment, 'left')
assert.equal(sizeEditor.state.doc.nodeAt(positions[3]).attrs.width, null)
for (const invalid of ['0', '-1', '1.5', 'abc', '9007199254740992']) {
  setSize('width', invalid)
  assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.width, 320)
}
setSize('width', '')
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.width, null)
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.height, 120)
setSize('height', '  ')
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.height, null)
sizeInstance.disabled = true
setSize('width', '150')
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.width, null)
sizeInstance.disabled = false
sizeInstance.readonly = true
setSize('width', '150')
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.width, null)
sizeInstance.readonly = false
sizeEditor.state = EditorState.create({ doc: sizeEditor.state.doc, selection: NodeSelection.create(sizeEditor.state.doc, positions[3]) })
setSize('width', '150')
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.width, null)
assert.equal(sizeEditor.state.doc.nodeAt(positions[3]).attrs.width, null)
context.component.methods.syncActiveImage.call(sizeInstance)
setSize('width', '150')
assert.equal(sizeEditor.state.doc.nodeAt(positions[3]).attrs.width, 150)
assert.equal(sizeEditor.state.doc.nodeAt(positions[1]).attrs.width, null)
sizeInstance.activeImageSource = '/removed.jpg'
setSize('height', '60')
assert.equal(sizeEditor.state.doc.nodeAt(positions[3]).attrs.height, null)
context.MEDIA_LIBRARY = Object.fromEntries(['SAVE_MEDIAS', 'DESTROY_MEDIAS', 'UPDATE_MEDIA_CONNECTOR',
  'UPDATE_MEDIA_TYPE', 'UPDATE_REPLACE_INDEX', 'UPDATE_MEDIA_MAX', 'UPDATE_MEDIA_MODE',
  'UPDATE_MEDIA_FILESIZE_MAX', 'UPDATE_MEDIA_WIDTH_MIN', 'UPDATE_MEDIA_HEIGHT_MIN'].map(key => [key, key]))
context.Editor = class {
  constructor (options) {
    this.options = options
    this.state = selected
    this.listeners = new Map()
    this.insertions = []
  }

  on (event, callback) { this.listeners.set(event, callback) }
  off (event, callback) {
    assert.equal(this.listeners.get(event), callback)
    this.listeners.delete(event)
  }

  chain () {
    return {
      focus: () => ({ insertContentAt: (position, content) => ({
        run: () => this.insertions.push({ position, content })
      }) })
    }
  }
}
const subscribers = new Set()
const commits = []
const store = {
  subscribe (callback) {
    subscribers.add(callback)
    return () => subscribers.delete(callback)
  },
  commit (type, payload) { commits.push({ type, payload }) }
}
const emit = (connector, payload) => {
  for (const subscriber of subscribers) {
    subscriber({ type: context.MEDIA_LIBRARY.SAVE_MEDIAS, payload }, { mediaLibrary: { connector } })
  }
}
for (let mount = 0; mount < 3; mount++) {
  let destroyed = 0
  let counted = 0
  let opened = 0
  const options = { extensions: [{ name: 'paragraph' }], content: '<p>Existing content</p>',
    editable: true, onUpdate: () => {} }
  const mounted = { ...context.component.data(), name: `blocks[${mount}][text][en]`,
    editor: { options, destroy: () => { destroyed++ } }, $store: store,
    $root: { $refs: { mediaLibrary: { open: () => { opened++ } } } },
    updateCounter: () => { counted++ } }
  for (const [name, method] of Object.entries(context.component.methods)) mounted[name] = method.bind(mounted)
  mounted.imageConnector = context.component.computed.imageConnector.call(mounted)
  context.component.beforeMount.call(mounted)
  assert.equal(destroyed, 1)
  assert.equal(counted, 1)
  assert.equal(mounted.editor.options.content, options.content)
  assert.equal(mounted.editor.options.editable, options.editable)
  assert.equal(mounted.editor.options.onUpdate, options.onUpdate)
  assert.equal(options.extensions.length, 1)
  assert.equal(mounted.editor.options.extensions[0], options.extensions[0])
  assert.equal(mounted.editor.options.extensions.filter(extension => extension === image).length, 1)
  assert.equal(mounted.editor.options.extensions.filter(extension => extension === context.Iframe).length, 1)
  assert.equal(mounted.editor.listeners.size, 2)
  assert.equal(mounted.activeImagePosition, positions[1])
  context.component.mounted.call(mounted)
  assert.equal(subscribers.size, 1)
  mounted.openImageLibrary()
  assert.equal(opened, 1)
  assert.equal(mounted.imageInsertionPosition, selected.selection.from)
  assert.ok(commits.some(commit => commit.type === 'UPDATE_MEDIA_CONNECTOR' && commit.payload === mounted.imageConnector))
  const media = { original: '/chosen.jpg', metadatas: { default: { altText: 'Chosen' } } }
  emit('another-field', [media])
  assert.equal(mounted.editor.insertions.length, 0)
  mounted.editor.state = distant
  emit(mounted.imageConnector, [media])
  assert.equal(mounted.editor.insertions.length, 1)
  assert.equal(mounted.editor.insertions[0].position, selected.selection.from)
  assert.equal(mounted.editor.insertions[0].content.type, 'image')
  assert.equal(mounted.editor.insertions[0].content.attrs.src, media.original)
  assert.equal(mounted.editor.insertions[0].content.attrs.alt, 'Chosen')
  assert.equal(mounted.imageInsertionPosition, null)
  assert.deepEqual(commits.at(-1), { type: 'DESTROY_MEDIAS', payload: mounted.imageConnector })
  emit(mounted.imageConnector, [media])
  assert.equal(mounted.editor.insertions.length, 1)
  context.component.beforeDestroy.call(mounted)
  assert.equal(mounted.editor.listeners.size, 0)
  assert.equal(subscribers.size, 0)
  assert.equal(mounted.activeImagePosition, null)
  assert.equal(mounted.activeImageSource, null)
  emit(mounted.imageConnector, [media])
  assert.equal(mounted.editor.insertions.length, 1)
}
console.log('Image HTML, controls, lifecycle, and media integration checks passed')
