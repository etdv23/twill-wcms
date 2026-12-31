@php
    use Etdv\Wcms\Twill\Components\Support\EmbedData;
    use Etdv\Wcms\Twill\Components\Support\EmbedSnippet;
@endphp

<x-twill::input
    :name="EmbedSnippet::FIELD"
    label="Embed code"
    type="textarea"
    rows="5"
    note="Paste one iframe or an approved provider script snippet."
    :translated="true"
    :render-for-blocks="true"
/>

<div style="padding-top: 35px">
    <details>
        <summary>Block settings</summary>
        <a17-tabs :tabs="[{ id: 'layout', label: 'Layout' }, { id: 'spacing', label: 'Spacing' }, { id: 'advanced', label: 'Advanced' }]">
            <template slot="layout">
                <x-twill::select
                    name="embed_alignment"
                    label="Alignment"
                    :render-for-blocks="true"
                    :options="$block->getAlignmentOptions()"
                    :default="EmbedData::DEFAULT_ALIGNMENT"
                />
            </template>
            <template slot="spacing">
                @include('twill-wcms::admin.partials.fields.spacing-settings', ['prefix' => 'embed', 'block' => $block])
            </template>
            <template slot="advanced">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::input name="embed_anchor" label="Anchor" :render-for-blocks="true" />
                    <x-twill::input name="embed_html_classes" label="Additional HTML classes" :render-for-blocks="true" />
                </div>
            </template>
        </a17-tabs>
    </details>
</div>
