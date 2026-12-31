<?php

namespace Etdv\Wcms\Twill\Components\Fields;

use A17\Twill\Services\Forms\Fields\BaseFormField;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFacade;
use InvalidArgumentException;

final class IconPicker extends BaseFormField
{
    public static function make(): static
    {
        return new self(
            component: self::class,
            mandatoryProperties: ['name', 'label'],
        );
    }

    public function render(): View
    {
        if ($this->name === null || $this->label === null) {
            throw new InvalidArgumentException('The icon picker requires a name and label.');
        }

        return view('twill-wcms::admin.partials.fields.icon-picker', [
            'catalogUrl' => route('twill.wcms.icons.index'),
            'storeValue' => $this->forBlocks() ? null : $this->savedValue(),
            'disabled' => $this->disabled,
            'fieldName' => $this->name,
            'label' => $this->label,
            'note' => $this->note,
            'required' => $this->required,
            'renderForBlocks' => $this->forBlocks(),
        ]);
    }

    /**
     * Twill seeds each field's saved value into the form store; this mirrors its selector fields.
     */
    private function savedValue(): ?string
    {
        $form = ViewFacade::shared('form', []);
        $value = getFormFieldsValue($form['form_fields'] ?? [], $this->name)
            ?? data_get($form['item'] ?? null, $this->name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
