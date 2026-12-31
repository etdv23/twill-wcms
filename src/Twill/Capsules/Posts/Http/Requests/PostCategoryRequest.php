<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Http\Requests;

use A17\Twill\Http\Requests\Admin\Request;

class PostCategoryRequest extends Request
{
    public function rulesForCreate(): array
    {
        return $this->rulesForUpdate();
    }

    public function rulesForUpdate(): array
    {
        return [
            'title' => ['required', 'array'],
            'title.*' => ['nullable', 'string', 'max:200'],
            'slug' => ['sometimes', 'array'],
            'slug.*' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'description' => ['sometimes', 'nullable', 'array'],
            'description.*' => ['nullable', 'string'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ];
    }
}
