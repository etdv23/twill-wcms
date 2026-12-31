<?php

namespace Etdv\Wcms\Twill\Templates;

interface Templated
{
    public static function templates(): ContentTemplates;

    public function contentTemplate(): ContentTemplate;
}
