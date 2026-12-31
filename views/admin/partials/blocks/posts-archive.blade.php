@php
    use Etdv\Wcms\Twill\Capsules\Posts\Support\PostsArchiveQuery;
    use Etdv\Wcms\Twill\Components\Support\PostsArchiveData;

    /**
     * @var $block \Etdv\Wcms\Twill\Components\BlockFormField\PostsArchiveFormField
     */
@endphp

<x-twill::input
    name="posts_archive_title"
    label="Title"
    :translated="true"
    :render-for-blocks="true"
/>

<x-twill::wysiwyg
    name="posts_archive_description"
    label="Description"
    :translated="true"
    :render-for-blocks="true"
    :toolbar-options="$block->getDescriptionToolbar()"
/>

<x-twill::select
    name="posts_archive_source"
    label="Source"
    note="Featured posts shows the newest posts starred in the Posts list"
    :render-for-blocks="true"
    :options="$block->getSourceOptions()"
    :default="PostsArchiveData::SOURCE_SELECTED"
/>

{{-- Twill's browser field shows no validation message inside a block, so an input frame around it does. --}}
<x-twill::formConnectedFields
    field-name="posts_archive_source"
    :field-values="PostsArchiveData::SOURCE_SELECTED"
    :render-for-blocks="true"
    :keep-alive="true"
>
    <a17-inputframe :name="fieldName('{{ PostsArchiveData::POSTS_FIELD }}')">
        <x-twill::browser
            :name="PostsArchiveData::POSTS_FIELD"
            module-name="posts"
            label="Posts"
            field-note="Required to publish"
            :max="PostsArchiveQuery::MAX_POSTS"
            :render-for-blocks="true"
        />
    </a17-inputframe>
</x-twill::formConnectedFields>

<x-twill::formConnectedFields
    field-name="posts_archive_source"
    :field-values="PostsArchiveData::SOURCE_CATEGORY"
    :render-for-blocks="true"
    :keep-alive="true"
>
    <a17-inputframe :name="fieldName('{{ PostsArchiveData::CATEGORY_FIELD }}')">
        <x-twill::browser
            :name="PostsArchiveData::CATEGORY_FIELD"
            module-name="postCategories"
            label="Category"
            field-note="Required to publish"
            note="Shows the newest posts of this category and its subcategories"
            :max="1"
            :render-for-blocks="true"
        />
    </a17-inputframe>
</x-twill::formConnectedFields>

<x-twill::formConnectedFields
    field-name="posts_archive_source"
    :field-values="PostsArchiveData::COUNTED_SOURCES"
    :render-for-blocks="true"
    :keep-alive="true"
>
    <x-twill::input
        name="posts_archive_count"
        label="Number of posts"
        type="number"
        :min="1"
        :max="PostsArchiveQuery::MAX_POSTS"
        :note="'1–'.PostsArchiveQuery::MAX_POSTS.', leave blank for '.PostsArchiveQuery::MAX_POSTS"
        :render-for-blocks="true"
    />
</x-twill::formConnectedFields>

<div style="padding-top: 35px">
    <details>
        <summary>Block settings</summary>
        <a17-tabs :tabs="[{ id: 'layout', label: 'Layout' }, { id: 'spacing', label: 'Spacing' }, { id: 'advanced', label: 'Advanced' }]">
            <template slot="layout">
                <x-twill::select
                    name="posts_archive_layout"
                    label="Layout"
                    note="Vertical list shows one post per row, for narrow columns"
                    :render-for-blocks="true"
                    :options="$block->getLayoutOptions()"
                    :default="PostsArchiveData::DEFAULT_LAYOUT"
                />
            </template>
            <template slot="spacing">
                @include('twill-wcms::admin.partials.fields.spacing-settings', ['prefix' => 'posts_archive', 'block' => $block])
            </template>
            <template slot="advanced">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::input
                        name="posts_archive_anchor"
                        label="Anchor"
                        :render-for-blocks="true"
                    />
                    <x-twill::input
                        name="posts_archive_html_classes"
                        label="Additional HTML classes"
                        :render-for-blocks="true"
                    />
                </div>
            </template>
        </a17-tabs>
    </details>
</div>
