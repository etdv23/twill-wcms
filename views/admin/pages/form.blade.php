@extends('twill::layouts.form')

@php
    $additionalFieldsets = [
        ['fieldset' => 'content', 'label' => twillTrans('twill::lang.form.content')],
    ];
@endphp

@section('contentFields')
    <x-twill::input name="excerpt" label="Excerpt" type="textarea" :translated="true" rows="3"/>
    <x-twill::block-editor :exclude-blocks="['grid-column']" />
@stop

@section('sideFieldsets')
    <x-twill::formFieldset id="template" title="Page details" :open="true">
        <x-twill::select name="template" label="Template" default="default"
            :options="\Etdv\Wcms\Twill\Capsules\Pages\Models\Page::templates()->selectOptions()" />
    </x-twill::formFieldset>
    @include('twill-wcms::admin.partials.fields.meta-seo')
@stop
