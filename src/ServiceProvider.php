<?php

namespace Etdv\Wcms;

use A17\Twill\TwillPackageServiceProvider;
use Illuminate\Support\Facades\View;

class ServiceProvider extends TwillPackageServiceProvider
{
    public function boot(): void
    {
        parent::boot();
        View::addLocation($this->getViewPath());
        $this->registerBlocksDirectory($this->getBlockPath());
    }

    private function getViewPath(): string
    {
        return $this->getPackageDirectory() . DIRECTORY_SEPARATOR . 'views';
    }

    private function getBlockPath(): string
    {
        return $this->getViewPath() . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'blocks';
    }
}
