@twillBlockTitle('Pages')
@twillBlockIcon('text')

<x-twill::browser name="home_page" label="Home page" module-name="pages" :max="1" note="Shown at the site root. Leave empty to use the top-level page with the slug “home”." />
<x-twill::browser name="not_found_page" label="Not-found page" module-name="pages" :max="1" note="Shown, with status 404, for addresses that do not exist." />
