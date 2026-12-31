<?php

namespace Etdv\Wcms\Twill\Http\Controllers;

use A17\Twill\Http\Controllers\Admin\BlocksController as TwillBlocksController;
use Etdv\Wcms\Twill\Components\Support\RichTextBlockContent;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\View\Factory as ViewFactory;

final class BlocksController extends TwillBlocksController
{
    public function preview(Application $app, ViewFactory $viewFactory, Request $request): string
    {
        [$block] = RichTextBlockContent::sanitizeBlocks([$request->except('activeLanguage')]);
        $request->merge($block);

        return parent::preview($app, $viewFactory, $request);
    }
}
