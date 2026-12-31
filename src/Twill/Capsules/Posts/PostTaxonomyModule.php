<?php

namespace Etdv\Wcms\Twill\Capsules\Posts;

use A17\Twill\Helpers\Capsule;

/**
 * Exposes the independent taxonomy admin modules from the Posts capsule without
 * booting a second set of capsule routes or migrations.
 */
class PostTaxonomyModule extends Capsule
{
    public function boot(): void
    {
        $this->loaded = true;
    }
}
