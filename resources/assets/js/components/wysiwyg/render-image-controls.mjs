import { BubbleMenu } from '@tiptap/vue-2'
import { imageAlignments, imageAlignment, imageDimensions } from '../ImageWysiwyg.vue'
import { toolbarButton } from './render-controls.mjs'

function renderDimension (createElement, field, dimension, disabled) {
  return createElement('label', { class: 'wcms-image-dimension text-sm' }, [
    dimension === 'width' ? 'Width' : 'Height',
    createElement('input', {
      attrs: {
        type: 'number',
        min: '1',
        step: '1',
        'aria-label': `Image ${dimension} (px)`,
        disabled,
        placeholder: '(px)'
      },
      domProps: { value: field.imageDimensionDrafts[dimension] },
      on: {
        input: event => { field.imageDimensionDrafts[dimension] = event.target.value },
        change: event => field.setActiveImageDimension(dimension, event.target.value)
      }
    })
  ])
}

export function renderImageControls (createElement, field) {
  const disabled = field.disabled || field.readonly
  const image = field.activeImagePosition === null ? null : field.editor.state.doc.nodeAt(field.activeImagePosition)
  const currentAlignment = imageAlignment(image?.attrs.alignment)
  const alignmentButtons = imageAlignments.map(alignment => toolbarButton(createElement, {
    icon: `align_${alignment}`,
    label: `Align image ${alignment}`,
    isActive: currentAlignment === alignment,
    disabled
  }, () => field.alignActiveImage(alignment)))
  const dimensions = imageDimensions.map(dimension => renderDimension(createElement, field, dimension, disabled))

  return {
    button: toolbarButton(createElement, { icon: 'image', label: 'Insert image', disabled }, field.openImageLibrary),
    menu: createElement(BubbleMenu, {
      key: 'wcms-image-bubble-menu',
      props: {
        editor: field.editor,
        pluginKey: 'wcms-image-bubble-menu',
        updateDelay: 0,
        shouldShow: field.showImageMenu,
        tippyOptions: { getReferenceClientRect: field.imageMenuRect }
      }
    }, [createElement('div', {
      class: 'wcms-image-controls',
      // Keep native input focus without triggering Twill's click-to-focus wrapper.
      on: { click: event => event.stopPropagation() }
    }, [...alignmentButtons, ...dimensions])])
  }
}
