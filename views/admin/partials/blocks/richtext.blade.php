@php
    /**
     * @var $block \Etdv\Wcms\Twill\Components\BlockFormField\RichTextFormField
     */
@endphp

<x-wcms-image-wysiwyg
        name="richtext_text"
        label="Text"
        placeholder="Text"
        :toolbar-options="$block->getToolbarOptions()"
        :translated="true"
        :render-for-blocks="true"
        :endpoints="$block->getEndpoints()"
/>
