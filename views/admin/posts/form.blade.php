@extends('twill::layouts.form')

@section('contentFields')
    <x-twill::input name="excerpt" label="Excerpt" type="textarea" :translated="true" rows="3" />
    @php($richText = \Etdv\Wcms\Twill\Components\BlockFormField\RichTextFormField::make())
    <x-wcms-image-wysiwyg name="content" label="Content" :translated="true"
        :toolbar-options="$richText->getToolbarOptions()" :endpoints="$richText->getEndpoints()" />
    <x-twill::block-editor name="after_content" label="After content"
        :blocks="\Etdv\Wcms\Twill\Capsules\Posts\Models\Post::AFTER_CONTENT_BLOCKS" />
@stop

@section('sideFieldsets')
    <x-twill::formFieldset id="post-details" title="Post details" :open="true">
        <x-twill::select name="template" label="Template" default="default"
            :options="\Etdv\Wcms\Twill\Capsules\Posts\Models\Post::templates()->selectOptions()" />
        <x-twill::input name="author" label="Author" :maxlength="255" />
        <x-twill::medias name="cover" label="Cover image" :with-video-url="false" />
        <x-twill::browser name="categories" module-name="postCategories" label="Categories"
            :max="$postCategoryBrowserSize" />
        <a17-post-tag-select name="post_tag_selection" label="Tags" in-store="inputValue"
            :searchable="true" :taggable="true" :multiple="true" :options='@json($postTagOptions)'>
        </a17-post-tag-select>
        @push('vuexStore')
            window['{{ config('twill.js_namespace') }}'].STORE.form.fields.push({
                name: 'post_tag_selection',
                value: @json($form_fields['post_tag_selection'])
            })
        @endpush
    </x-twill::formFieldset>
    @include('twill-wcms::admin.partials.fields.meta-seo')
@stop
