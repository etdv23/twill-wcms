<?php

namespace Etdv\Wcms\Twill\Repositories\Behaviours;

use A17\Twill\Models\Contracts\TwillModelContract;
use Etdv\Wcms\Twill\Templates\Templated;
use Illuminate\Database\Eloquent\Model;

/**
 * Shows the resolved template in the form, so a stored key missing from the model's list appears as `default`.
 *
 * Twill's select reads its value from the form item itself, so the resolved key is also set on that
 * in-memory instance; it is never saved unless the editor saves the form.
 */
trait HandleTemplate
{
    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function getFormFieldsHandleTemplate(TwillModelContract $object, array $fields): array
    {
        if ($object instanceof Templated && $object instanceof Model) {
            $key = $object->contentTemplate()->key;
            $object->setAttribute('template', $key);
            $fields['template'] = $key;
        }

        return $fields;
    }
}
