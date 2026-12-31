@twillRepeaterTitle('Accordion item')
@twillRepeaterTitleField('accordion_item_title')
@twillRepeaterTrigger('Add accordion item')
@twillRepeaterGroup('app')
@twillRepeaterMax(12)

@php($richText = \Etdv\Wcms\Twill\Components\BlockFormField\RichTextFormField::make())

<x-twill::input name="accordion_item_title" label="Item title" :translated="true" :render-for-blocks="true" />
<x-wcms-image-wysiwyg
    name="accordion_item_content"
    label="Item content"
    placeholder="Item content"
    :toolbar-options="$richText->getToolbarOptions()"
    :translated="true"
    :render-for-blocks="true"
    :endpoints="$richText->getEndpoints()"
/>
