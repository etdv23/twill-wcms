@php
    /**
     * @var $block \Etdv\Wcms\Twill\Components\BlockFormField\ImageFormField;
     */
@endphp

<x-twill::medias
    name="image_media"
    label="Image"
    :translated="true"
    :render-for-blocks="true"
/>

<x-twill::wysiwyg name="image_caption" label="Caption" :translated="true" :render-for-blocks="true"/>

<div style="padding-top: 35px">
    <details>
        <summary>Block settings</summary>
        <a17-tabs :tabs="[{ id: 'layout', label: 'Layout' }, { id: 'spacing', label: 'Spacing' }]">
            <template slot="layout">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::input name="image_width" label="Width (px)" type="number" :min="1" :step="1" :render-for-blocks="true" />
                    <x-twill::input name="image_height" label="Height (px)" type="number" :min="1" :step="1" :render-for-blocks="true" />
                </div>
            </template>
            <template slot="spacing">
                @include('twill-wcms::admin.partials.fields.spacing-settings', ['prefix' => 'image', 'block' => $block])
            </template>
        </a17-tabs>
    </details>
</div>
