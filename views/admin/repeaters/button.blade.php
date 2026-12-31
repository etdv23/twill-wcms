@twillRepeaterTitle('Button')
@twillRepeaterTitleField('label', ['hidePrefix' => true])
@twillRepeaterTrigger('Add button')
@twillRepeaterGroup('app')

{{-- Twill renders this file outside a view, where fields nested in other components fail; the partial is a view. --}}
@include('twill-wcms::admin.partials.fields.button')
