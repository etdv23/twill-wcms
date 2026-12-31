@twillBlockTitle('Contact')
@twillBlockIcon('text')
@twillBlockValidationRules(['email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:50'])
@twillBlockValidationRulesForTranslatedFields(['address' => 'nullable|string|max:500', 'opening_hours' => 'nullable|string|max:500'])

<x-twill::input name="email" label="Email" type="email" />
<x-twill::input name="phone" label="Phone" />
<x-twill::input name="address" label="Address" type="textarea" :translated="true" />
<x-twill::input name="opening_hours" label="Opening hours" type="textarea" :translated="true" />
