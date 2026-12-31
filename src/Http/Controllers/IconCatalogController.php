<?php

namespace Etdv\Wcms\Http\Controllers;

use Etdv\Wcms\Icons\IconCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class IconCatalogController extends Controller
{
    public function __invoke(Request $request, IconCatalog $catalog): JsonResponse
    {
        if ($request->has('key')) {
            $request->validate(['key' => ['nullable', 'string']]);

            return new JsonResponse(['icon' => $catalog->find($request->string('key')->toString())]);
        }

        $response = new JsonResponse(['icons' => $catalog->all()]);
        $response->setEtag($catalog->cacheKey());
        $response->setPrivate();
        $response->setMaxAge(3600);
        $response->isNotModified($request);

        return $response;
    }
}
