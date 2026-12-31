<?php

namespace Etdv\Wcms\Twill\Controllers\Behaviours;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Checks publication and unpublication rules before Twill's listing toggle and bulk
 * publish actions, which otherwise bypass the repository validation that guards form saves.
 *
 * @template TModel of Model
 */
trait ValidatesPublication
{
    /**
     * Throws a ValidationException when the item may not be published.
     *
     * @param  TModel  $item
     */
    abstract protected function validatePublication(Model $item): void;

    /**
     * @param  array<int, int|string>  $ids
     * @return iterable<TModel>
     */
    abstract protected function itemsForPublication(array $ids): iterable;

    /**
     * Throws a ValidationException when the item may not be unpublished. Allows it by default.
     *
     * @param  TModel  $item
     */
    protected function validateUnpublication(Model $item): void {}

    public function publish(): JsonResponse
    {
        // Twill sends the item's current state: `active` means the toggle unpublishes it.
        $unpublishing = $this->request->boolean('active');
        if ($error = $this->publicationError([$this->request->integer('id')], $unpublishing)) {
            return $error;
        }

        return parent::publish();
    }

    public function bulkPublish(): JsonResponse
    {
        $unpublishing = ! $this->request->boolean('publish');
        if ($error = $this->publicationError(explode(',', $this->request->string('ids')->toString()), $unpublishing)) {
            return $error;
        }

        return parent::bulkPublish();
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    private function publicationError(array $ids, bool $unpublishing): ?JsonResponse
    {
        try {
            foreach ($this->itemsForPublication($ids) as $item) {
                $unpublishing ? $this->validateUnpublication($item) : $this->validatePublication($item);
            }
        } catch (ValidationException $exception) {
            return $this->respondWithError($exception->getMessage());
        }

        return null;
    }
}
