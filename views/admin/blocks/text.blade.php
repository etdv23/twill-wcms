@twillBlockTitle('Text')
@twillBlockIcon('text')
@twillBlockGroup('app')

<x-twill::wysiwyg
    name="text"
    label="Text"
    placeholder="Text"
    :toolbar-options="[
        ['header' => [1, 2, 3, 4, 5, 6, false]],
        'bold',
        'italic',
        'underline',
        'strike',
        'blockquote',
        'codeBlock',
        'code',
        'ordered',
        'bullet',
        'hr',
        'link',
        'clean',
        'table',
        'align'
    ]"
    :translated="true"
/>
