@twillBlockTitle('Identity')
@twillBlockIcon('text')
@twillBlockValidationRules(['site_name' => 'nullable|string|max:120'])
@twillBlockValidationRulesForTranslatedFields(['tagline' => 'nullable|string|max:200'])

<x-twill::input name="site_name" label="Site name" note="Shown in page titles and share previews. Leave empty to use the application name." />
<x-twill::input name="tagline" label="Tagline" :translated="true" />
<x-twill::medias name="site_logo" label="Logo" />
<x-twill::medias name="site_favicon" label="Favicon" note="Square image, at least 180×180 px." />
