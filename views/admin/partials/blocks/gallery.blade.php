@php
    /**
     * @var $block \Etdv\Wcms\Twill\Components\BlockFormField\GalleryFormField
     */
@endphp

<x-twill::input
    name="gallery_title"
    label="Title"
    :translated="true"
    :render-for-blocks="true"
/>

<x-twill::wysiwyg
    name="gallery_description"
    label="Description"
    :translated="true"
    :render-for-blocks="true"
    :toolbar-options="$block->getDescriptionToolbar()"
/>

<x-twill::medias
    name="gallery_images"
    label="Images"
    :max="\Etdv\Wcms\Twill\Components\Support\GalleryData::MAX_IMAGES"
    :translated="false"
    :render-for-blocks="true"
/>

<div style="padding-top: 35px">
    <details>
        <summary>Block settings</summary>
        <a17-tabs :tabs="[{ id: 'layout', label: 'Layout' }, { id: 'spacing', label: 'Spacing' }, { id: 'advanced', label: 'Advanced' }]">
            <template slot="layout">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::select
                        name="gallery_presentation"
                        label="Presentation"
                        :render-for-blocks="true"
                        :options="$block->getPresentationOptions()"
                        default="grid"
                    />
                    <div style="grid-column: 1 / -1">
                        <x-twill::formConnectedFields
                            field-name="gallery_presentation"
                            field-values="carousel"
                            :render-for-blocks="true"
                            :keep-alive="true"
                        >
                            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                                <x-twill::checkbox
                                    name="gallery_show_controls"
                                    label="Show navigation arrows"
                                    :render-for-blocks="true"
                                    :default="true"
                                />
                                <x-twill::checkbox
                                    name="gallery_show_indicators"
                                    label="Show indicators"
                                    :render-for-blocks="true"
                                    :default="true"
                                />
                            </div>
                        </x-twill::formConnectedFields>
                    </div>
                </div>
            </template>
            <template slot="spacing">
                @include('twill-wcms::admin.partials.fields.spacing-settings', ['prefix' => 'gallery', 'block' => $block])
            </template>
            <template slot="advanced">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::input
                        name="gallery_anchor"
                        label="Anchor"
                        :render-for-blocks="true"
                    />
                    <x-twill::input
                        name="gallery_html_classes"
                        label="Additional HTML classes"
                        :render-for-blocks="true"
                    />
                </div>
            </template>
        </a17-tabs>
    </details>
</div>
