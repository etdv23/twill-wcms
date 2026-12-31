<script>
  import { Node } from '@tiptap/vue-2'
  import { Plugin } from '@tiptap/pm/state'
  import { Decoration, DecorationSet } from '@tiptap/pm/view'

  export const imageAlignments = ['left', 'center', 'right']
  export const imageDimensions = ['width', 'height']
  export const imageDimensionDraft = value => value == null ? '' : String(value)
  const imageElement = element => element.tagName === 'IMG' ? element : element.querySelector(':scope > img[src]')
  export const imageAlignment = value => imageAlignments.includes(value) ? value : 'left'
  export const pixelDimension = value => {
    const match = String(value || '').trim().match(/^([1-9]\d*)(?:px)?$/i)
    const number = match ? Number(match[1]) : null
    return Number.isSafeInteger(number) ? number : null
  }
  const imageDimension = (element, dimension) => {
    const image = imageElement(element)
    return pixelDimension(image?.style?.[dimension]) ?? pixelDimension(image?.getAttribute(dimension))
  }

  export const activeImagePosition = ({ doc, selection }) => {
    if (selection.node?.type.name === 'image') return selection.from
    if (!selection.empty) return null

    const { $from } = selection
    for (let depth = $from.depth; depth >= 0; depth--) {
      const atStart = depth === 0 || $from.pos === $from.start(depth)
      const atEnd = depth === 0 || $from.pos === $from.end(depth)
      if (atStart) {
        const before = depth === 0 ? $from.nodeBefore : doc.resolve($from.before(depth)).nodeBefore
        const boundary = depth === 0 ? $from.pos : $from.before(depth)
        if (before?.type.name === 'image') return boundary - before.nodeSize
      }
      if (atEnd) {
        const after = depth === 0 ? $from.nodeAfter : doc.nodeAt($from.after(depth))
        if (after?.type.name === 'image') return depth === 0 ? $from.pos : $from.after(depth)
      }
    }
    return null
  }

  export const Image = Node.create({
    name: 'image',
    group: 'block',
    atom: true,
    draggable: true,

    addProseMirrorPlugins () {
      return [new Plugin({
        props: {
          decorations: state => {
            const position = activeImagePosition(state)
            if (position === null) return DecorationSet.empty
            const node = state.doc.nodeAt(position)
            return node?.type.name === 'image'
              ? DecorationSet.create(state.doc, [Decoration.node(position, position + node.nodeSize, { class: 'wcms-image--active' })])
              : DecorationSet.empty
          }
        }
      })]
    },

    addAttributes () {
      return {
        src: {
          default: null,
          parseHTML: element => imageElement(element)?.getAttribute('src') || null
        },
        alt: {
          default: '',
          parseHTML: element => imageElement(element)?.getAttribute('alt') || ''
        },
        alignment: {
          default: 'left',
          parseHTML: element => imageAlignment(element.style?.textAlign)
        },
        width: {
          default: null,
          parseHTML: element => imageDimension(element, 'width')
        },
        height: {
          default: null,
          parseHTML: element => imageDimension(element, 'height')
        }
      }
    },

    parseHTML () {
      return [
        {
          tag: 'div[data-wcms-image]',
          getAttrs: element => element.children.length === 1 && element.firstElementChild?.matches('img[src]') ? null : false
        },
        { tag: 'img[src]' }
      ]
    },

    renderHTML ({ HTMLAttributes }) {
      const { src, alt, alignment, width, height } = HTMLAttributes
      const imageStyle = `max-width: 100%; height: ${pixelDimension(height) === null ? 'auto' : `${pixelDimension(height)}px`}`
      return [
        'div',
        { 'data-wcms-image': '', class: 'wcms-inline-image', style: `text-align: ${imageAlignment(alignment)};` },
        ['img', { src, alt, style: `${imageStyle}${pixelDimension(width) === null ? '' : `; width: ${pixelDimension(width)}px`};display: inline-block;` }]
      ]
    }
  })

  // Twill auto-registers SFC defaults; the reusable extension is a named export.
  export default {}
</script>
