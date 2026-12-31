<?php

namespace Etdv\Wcms\Twill\Components\Fields;

use A17\Twill\View\Components\Fields\Wysiwyg;
use Illuminate\Contracts\View\View;

class ImageWysiwyg extends Wysiwyg
{
    public function render(): View
    {
        return view('twill-wcms::admin.partials.fields.image-wysiwyg', parent::render()->getData());
    }
}
