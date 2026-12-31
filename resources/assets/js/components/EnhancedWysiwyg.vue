<script>
  import { Editor } from '@tiptap/vue-2'
  import { MEDIA_LIBRARY } from '@/store/mutations'
  import WysiwygTiptap from '@/components/WysiwygTiptap.vue'

  import { Image, activeImagePosition, imageAlignments, imageDimensionDraft, imageDimensions, pixelDimension } from './ImageWysiwyg.vue'
  import { Iframe, parseIframeEmbed } from './IframeWysiwyg.vue'
  import { findToolbar, vnodeChildren } from './wysiwyg/render-controls.mjs'
  import { renderEmbedControls } from './wysiwyg/render-embed-controls.mjs'
  import { renderImageControls } from './wysiwyg/render-image-controls.mjs'

  export default {
    extends: WysiwygTiptap,
    name: 'A17EnhancedWysiwyg',

    props: {
      saveEditsImmediately: {
        type: Boolean,
        default: false
      }
    },

    data () {
      return {
        imageInsertionPosition: null,
        unsubscribeFromMediaLibrary: null,
        activeImagePosition: null,
        activeImageSource: null,
        imageDimensionDrafts: { width: '', height: '' },
        iframeInsertionPosition: null,
        iframeMarkup: '',
        iframeError: ''
      }
    },

    watch: {
      isCurrentLocale (isCurrent) {
        if (!isCurrent) this.closeIframeInput()
      },
      canInsertIframe (canInsert) {
        if (!canInsert) this.closeIframeInput()
      }
    },

    computed: {
      imageConnector () {
        return `wysiwyg-image:${this.name}`
      },
      canInsertIframe () {
        return !this.disabled && !this.readonly && this.editor?.isEditable
      }
    },

    methods: {
      textUpdate () {
        if (this.saveEditsImmediately) {
          this.saveIntoStore()
          return
        }

        WysiwygTiptap.methods.textUpdate.call(this)
      },
      syncActiveImage () {
        const position = this.editor ? activeImagePosition(this.editor.state) : null
        const image = position === null ? null : this.editor.state.doc.nodeAt(position)
        if (position !== this.activeImagePosition || image?.attrs.src !== this.activeImageSource) {
          this.imageDimensionDrafts = {
            width: imageDimensionDraft(image?.attrs.width),
            height: imageDimensionDraft(image?.attrs.height)
          }
        }
        this.activeImagePosition = position
        this.activeImageSource = image?.attrs.src || null
      },
      showImageMenu ({ state }) {
        const position = activeImagePosition(state)
        // A dimension change can update the document while focus is between menu inputs.
        return position !== null && state.doc.nodeAt(position)?.type.name === 'image' &&
          !this.disabled && !this.readonly && this.editor.isEditable
      },
      imageMenuRect () {
        const position = activeImagePosition(this.editor.state)
        const image = position === null ? null : this.editor.view.nodeDOM(position)
        return image?.getBoundingClientRect() || this.editor.view.dom.getBoundingClientRect()
      },
      alignActiveImage (alignment) {
        if (!imageAlignments.includes(alignment) || this.disabled || this.readonly || this.activeImagePosition === null) return
        const node = this.editor.state.doc.nodeAt(this.activeImagePosition)
        if (node?.type.name !== 'image' || node.attrs.src !== this.activeImageSource) return

        this.editor.view.dispatch(this.editor.state.tr.setNodeMarkup(this.activeImagePosition, undefined, { ...node.attrs, alignment }))
        this.editor.commands.focus()
      },
      setActiveImageDimension (dimension, value) {
        if (!imageDimensions.includes(dimension) || this.disabled || this.readonly || this.activeImagePosition === null || !this.editor) return
        if (activeImagePosition(this.editor.state) !== this.activeImagePosition) return
        const node = this.editor.state.doc.nodeAt(this.activeImagePosition)
        if (node?.type.name !== 'image' || node.attrs.src !== this.activeImageSource) return

        const trimmed = String(value).trim()
        const pixels = trimmed === '' ? null : pixelDimension(trimmed)
        if (trimmed !== '' && (pixels === null || !/^\d+$/.test(trimmed))) {
          this.imageDimensionDrafts[dimension] = imageDimensionDraft(node.attrs[dimension])
          return
        }

        this.imageDimensionDrafts[dimension] = imageDimensionDraft(pixels)
        if (node.attrs[dimension] !== pixels) {
          this.editor.view.dispatch(this.editor.state.tr.setNodeMarkup(this.activeImagePosition, undefined, { ...node.attrs, [dimension]: pixels }))
        }
      },
      openImageLibrary () {
        this.imageInsertionPosition = this.editor.state.selection.from
        this.$store.commit(MEDIA_LIBRARY.UPDATE_MEDIA_CONNECTOR, this.imageConnector)
        this.$store.commit(MEDIA_LIBRARY.UPDATE_MEDIA_TYPE, 'image')
        this.$store.commit(MEDIA_LIBRARY.UPDATE_REPLACE_INDEX, -1)
        this.$store.commit(MEDIA_LIBRARY.UPDATE_MEDIA_MAX, 1)
        this.$store.commit(MEDIA_LIBRARY.UPDATE_MEDIA_MODE, true)
        this.$store.commit(MEDIA_LIBRARY.UPDATE_MEDIA_FILESIZE_MAX, 0)
        this.$store.commit(MEDIA_LIBRARY.UPDATE_MEDIA_WIDTH_MIN, 0)
        this.$store.commit(MEDIA_LIBRARY.UPDATE_MEDIA_HEIGHT_MIN, 0)
        this.$root.$refs.mediaLibrary.open()
      },

      insertSelectedImage (media) {
        if (!media || !media.original || this.imageInsertionPosition === null) return

        this.editor.chain().focus().insertContentAt(this.imageInsertionPosition, {
          type: 'image',
          attrs: {
            src: media.original,
            alt: media.metadatas?.default?.altText || ''
          }
        }).run()

        this.imageInsertionPosition = null
        this.$store.commit(MEDIA_LIBRARY.DESTROY_MEDIAS, this.imageConnector)
      },

      openIframeInput () {
        if (!this.canInsertIframe) return

        this.iframeInsertionPosition = this.editor.state.selection.from
        this.$nextTick(() => this.$refs.iframeMarkup?.focus())
      },

      closeIframeInput () {
        this.iframeInsertionPosition = null
        this.iframeMarkup = ''
        this.iframeError = ''
      },

      contentUpdated () {
        this.syncActiveImage()
        this.closeIframeInput()
      },

      cancelIframeInput () {
        const position = this.iframeInsertionPosition
        this.closeIframeInput()
        if (this.canInsertIframe) this.editor.commands.focus(position)
      },

      insertIframe () {
        if (!this.canInsertIframe || this.iframeInsertionPosition === null) return

        const attrs = parseIframeEmbed(this.iframeMarkup)
        if (!attrs) {
          this.iframeError = 'Paste a single iframe with a valid HTTP or HTTPS source.'
          this.$refs.iframeMarkup?.focus()
          return
        }

        const inserted = this.editor.chain().focus().insertContentAt(this.iframeInsertionPosition, {
          type: 'iframe',
          attrs
        }).run()
        if (inserted) this.closeIframeInput()
      }
    },

    render (createElement) {
      const tree = WysiwygTiptap.render.call(this, createElement)
      const image = this.toolbar.image ? renderImageControls(createElement, this) : null
      const toolbar = findToolbar(tree)

      if (toolbar) {
        const { siblings, index } = toolbar
        const buttons = vnodeChildren(siblings[index])
        const embed = renderEmbedControls(createElement, this)
        if (image) buttons.push(image.button)
        buttons.push(embed.button)
        if (embed.input) siblings.splice(index + 1, 0, embed.input)
      }

      if (image) vnodeChildren(tree).push(image.menu)

      return tree
    },

    beforeMount () {
      const options = this.editor.options
      this.editor.destroy()
      this.editor = new Editor({
        ...options,
        extensions: [
          ...options.extensions.map(extension => extension.name === 'textAlign'
            ? extension.configure({ types: [...extension.options.types, Iframe.name] })
            : extension),
          Image,
          Iframe
        ]
      })
      this.editor.on('selectionUpdate', this.syncActiveImage)
      this.editor.on('update', this.contentUpdated)
      this.syncActiveImage()
      this.updateCounter()
    },

    mounted () {
      this.unsubscribeFromMediaLibrary = this.$store.subscribe((mutation, state) => {
        if (mutation.type === MEDIA_LIBRARY.SAVE_MEDIAS &&
          state.mediaLibrary.connector === this.imageConnector &&
          this.imageInsertionPosition !== null) {
          this.insertSelectedImage(mutation.payload[0])
        }
      })
    },

    beforeDestroy () {
      this.editor?.off('selectionUpdate', this.syncActiveImage)
      this.editor?.off('update', this.contentUpdated)
      this.activeImagePosition = null
      this.activeImageSource = null
      if (this.unsubscribeFromMediaLibrary) this.unsubscribeFromMediaLibrary()
    }
  }
</script>

<style>
  .wcms-iframe-input {
    padding: 12px;
    border-bottom: 1px solid #d1d5db;
  }

  .wcms-iframe-input textarea {
    display: block;
    width: 100%;
    margin: 6px 0;
  }

  /* Select the embed on the first click; the selected player can then receive clicks. */
  .tiptap[contenteditable="true"] [data-wcms-iframe]:not(.ProseMirror-selectednode) > iframe {
    pointer-events: none;
  }

  .tiptap [data-wcms-iframe].ProseMirror-selectednode > iframe {
    outline: 2px solid #2563eb;
    outline-offset: 2px;
  }

  .wcms-image-controls {
    display: inline-flex;
    align-items: center;
    padding: 6px 8px;
    background: #fff;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, .15);
  }

  .wcms-image-dimension {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-left: 8px;
  }

  .wcms-image-dimension input {
    width: 64px;
  }

  .wcms-inline-image.wcms-image--active {
    outline: 2px solid #2563eb;
    outline-offset: 2px;
  }
</style>
