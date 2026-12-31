@php
    /**
     * @var $block \Etdv\Wcms\Twill\Components\BlockFormField\BannerFormField
     */
@endphp

<x-twill::input
    name="banner_surtitle"
    label="Surtitle"
    :translated="true"
    :render-for-blocks="true"
/>

<x-twill::input
    name="banner_title"
    label="Title"
    :translated="true"
    :render-for-blocks="true"
/>

<x-twill::input
    name="banner_subtitle"
    label="Subtitle"
    :translated="true"
    :render-for-blocks="true"
/>

<x-twill::wysiwyg
    name="banner_description"
    label="Description"
    :translated="true"
    :render-for-blocks="true"
/>

<x-twill::medias
    name="banner_side_image"
    label="Side image"
    :translated="true"
    :render-for-blocks="true"
/>

<x-twill::repeater
    type="button"
    name="banner_buttons"
    label="Buttons"
    :max="3"
    :render-for-blocks="true"
/>

<div style="padding-top: 35px">
    <details>
        <summary>Block settings</summary>
        <a17-tabs :tabs="[{ id: 'layout', label: 'Layout' }, { id: 'background', label: 'Background' }, { id: 'border', label: 'Border' }, { id: 'spacing', label: 'Spacing' }, { id: 'advanced', label: 'Advanced' }]">
            <template slot="layout">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::select
                        name="banner_preset"
                        label="Size"
                        :render-for-blocks="true"
                        :options="$block->getPresetOptions()"
                        default="banner"
                    />
                    <x-twill::select
                        name="banner_content_alignment"
                        label="Content alignment"
                        :render-for-blocks="true"
                        :options="$block->getContentAlignmentOptions()"
                        default="left"
                    />
                    <x-twill::select
                        name="banner_image_position"
                        label="Side image position"
                        :render-for-blocks="true"
                        :options="$block->getImagePositionOptions()"
                        default="right"
                    />
                </div>
            </template>
            <template slot="background">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::select
                        name="banner_background_mode"
                        label="Background"
                        :render-for-blocks="true"
                        :options="$block->getBackgroundModeOptions()"
                        default="none"
                    />
                    <x-twill::select
                        name="banner_text_theme"
                        label="Text theme"
                        :render-for-blocks="true"
                        :options="$block->getTextThemeOptions()"
                        default="dark"
                    />
                    <div style="grid-column: 1 / -1">
                        <x-twill::formConnectedFields
                            field-name="banner_background_mode"
                            field-values="solid"
                            :render-for-blocks="true"
                            :keep-alive="true"
                        >
                            <x-twill::color
                                name="banner_background_color"
                                label="Background color"
                                :render-for-blocks="true"
                            />
                        </x-twill::formConnectedFields>
                    </div>
                    <div style="grid-column: 1 / -1">
                        <x-twill::formConnectedFields
                            field-name="banner_background_mode"
                            field-values="gradient"
                            :render-for-blocks="true"
                            :keep-alive="true"
                        >
                            <x-twill::select
                                name="banner_gradient_direction"
                                label="Gradient direction"
                                :render-for-blocks="true"
                                :options="$block->getGradientDirectionOptions()"
                                default="top-bottom"
                            />
                            <x-twill::repeater
                                type="gradient-color"
                                name="banner_gradient_colors"
                                label="Gradient colors"
                                :max="4"
                                :render-for-blocks="true"
                            />
                        </x-twill::formConnectedFields>
                    </div>
                    <div style="grid-column: 1 / -1">
                        <x-twill::formConnectedFields
                            field-name="banner_background_mode"
                            field-values="image"
                            :render-for-blocks="true"
                            :keep-alive="true"
                        >
                            <x-twill::medias
                                name="banner_background_image"
                                label="Background image"
                                :translated="true"
                                :render-for-blocks="true"
                            />
                        </x-twill::formConnectedFields>
                    </div>
                </div>
            </template>
            <template slot="border">
                @include('twill-wcms::admin.partials.fields.border-settings', ['prefix' => 'banner', 'block' => $block])
            </template>
            <template slot="spacing">
                @include('twill-wcms::admin.partials.fields.spacing-settings', ['prefix' => 'banner', 'block' => $block])
            </template>
            <template slot="advanced">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::input
                        name="banner_anchor"
                        label="Anchor"
                        :render-for-blocks="true"
                    />
                    <x-twill::input
                        name="banner_html_classes"
                        label="Additional HTML classes"
                        :render-for-blocks="true"
                    />
                    <x-twill::select
                        name="banner_heading_level"
                        label="Heading level"
                        :render-for-blocks="true"
                        :options="$block->getHeadingLevelOptions()"
                        default="h2"
                    />
                </div>
            </template>
        </a17-tabs>
    </details>
</div>
