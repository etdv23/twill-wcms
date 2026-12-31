<x-twill::formFieldset id="seo" title="SEO Settings" :open="false">
    <x-twill::input name="_seo_title" label="SEO Title" :translated="true" />
    <x-twill::input name="_seo_description" label="SEO Description" type="textarea" :translated="true" />
    <x-twill::medias name="_seo_image" label="Social sharing image" :translated="true" />
</x-twill::formFieldset>
