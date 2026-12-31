@twillBlockTitle('SEO defaults')
@twillBlockIcon('text')
@twillBlockValidationRules(['title_pattern' => 'nullable|string|max:120'])
@twillBlockValidationRulesForTranslatedFields(['default_description' => 'nullable|string|max:300'])

<x-twill::input name="title_pattern" label="Title pattern" placeholder="{title} | {site}" note="{title} is the page title and {site} the site name. Leave empty for “{title} | {site}”." />
<x-twill::input name="default_description" label="Default meta description" type="textarea" :translated="true" note="Used when a page has no SEO description or excerpt." />
<x-twill::medias name="site_share_image" label="Default share image" note="Used when a page has no social sharing image." />
<x-twill::checkbox name="discourage_indexing" label="Discourage search engines from indexing this site" />
