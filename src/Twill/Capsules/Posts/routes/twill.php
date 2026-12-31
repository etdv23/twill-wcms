<?php

use A17\Twill\Facades\TwillRoutes;

TwillRoutes::module('posts');
TwillRoutes::module('postCategories');
TwillRoutes::module('postTags', ['except' => ['publish', 'bulkPublish']]);
