@twillBlockTitle('Legal')
@twillBlockIcon('text')
@twillBlockValidationRules(['copyright' => 'nullable|string|max:255'])

<x-twill::input name="copyright" label="Copyright line" placeholder="© {year} Company name" note="{year} is replaced with the current year." />
