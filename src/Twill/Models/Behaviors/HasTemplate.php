<?php

namespace Etdv\Wcms\Twill\Models\Behaviors;

use Etdv\Wcms\Twill\Templates\ContentTemplate;
use Etdv\Wcms\Twill\Templates\ContentTemplates;

/**
 * @property string|null $template
 */
trait HasTemplate
{
    abstract protected static function templateModule(): string;

    public static function templates(): ContentTemplates
    {
        return ContentTemplates::for(static::templateModule());
    }

    public function contentTemplate(): ContentTemplate
    {
        return static::templates()->find($this->template);
    }
}
