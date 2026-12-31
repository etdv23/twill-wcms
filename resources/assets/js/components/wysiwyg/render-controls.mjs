// Twill auto-registers .js and .vue files in this directory, so control helpers use .mjs.
export const vnodeChildren = node => node?.componentOptions?.children || node?.children

export function findToolbar (node) {
  const siblings = vnodeChildren(node)
  if (!siblings) return null

  for (const [index, child] of siblings.entries()) {
    if (child?.data?.staticClass === 'wysiwyg__menubar') return { siblings, index }

    const toolbar = findToolbar(child)
    if (toolbar) return toolbar
  }

  return null
}

export function toolbarButton (createElement, props, onClick, attrs) {
  return createElement('wysiwyg-menu-bar-btn', {
    attrs,
    props,
    on: { 'btn:click': onClick }
  })
}
