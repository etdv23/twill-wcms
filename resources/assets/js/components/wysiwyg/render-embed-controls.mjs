import { toolbarButton } from './render-controls.mjs'

function renderEmbedInput (createElement, field) {
  return createElement('div', {
    key: 'wcms-iframe-input',
    class: 'wcms-iframe-input',
    on: {
      keydown: event => {
        if (event.key === 'Escape') {
          event.stopPropagation()
          field.cancelIframeInput()
        }
      }
    }
  }, [
    createElement('label', [
      'Iframe embed code',
      createElement('textarea', {
        ref: 'iframeMarkup',
        attrs: { rows: 4, 'aria-invalid': Boolean(field.iframeError) },
        domProps: { value: field.iframeMarkup },
        on: {
          input: event => {
            field.iframeMarkup = event.target.value
            field.iframeError = ''
          }
        }
      })
    ]),
    field.iframeError ? createElement('p', { attrs: { role: 'alert' } }, field.iframeError) : null,
    createElement('a17-button', {
      props: { variant: 'validate' },
      style: { marginRight: '8px' },
      on: { click: field.insertIframe }
    }, 'Insert'),
    createElement('a17-button', { props: { variant: 'ghost' }, on: { click: field.cancelIframeInput } }, 'Cancel')
  ])
}

export function renderEmbedControls (createElement, field) {
  const expanded = field.iframeInsertionPosition !== null

  return {
    button: toolbarButton(
      createElement,
      { icon: 'code', label: 'Insert embed', disabled: !field.canInsertIframe },
      field.openIframeInput,
      { 'aria-label': 'Insert embed', 'aria-expanded': expanded }
    ),
    input: expanded && field.canInsertIframe ? renderEmbedInput(createElement, field) : null
  }
}
