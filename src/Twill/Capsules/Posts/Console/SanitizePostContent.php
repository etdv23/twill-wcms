<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Console;

use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTranslation;
use Etdv\Wcms\Twill\Components\Support\RichTextSanitizer;
use Illuminate\Console\Command;

final class SanitizePostContent extends Command
{
    protected $signature = 'wcms:sanitize-post-content {--pretend : List the Post bodies that would change without saving them}';

    protected $description = 'Sanitize stored Post bodies saved before body sanitization was introduced';

    public function handle(RichTextSanitizer $sanitizer): int
    {
        $pretend = (bool) $this->option('pretend');
        $changed = 0;

        PostTranslation::query()->whereNotNull('content')->orderBy('id')
            ->chunkById(200, function ($translations) use ($sanitizer, $pretend, &$changed): void {
                foreach ($translations as $translation) {
                    if (! $sanitizer->changes($translation->content)) {
                        continue;
                    }

                    $sanitized = $sanitizer->sanitize($translation->content);

                    $changed++;
                    $this->line(sprintf('Post %d [%s]%s', $translation->post_id, $translation->locale, $pretend ? ' would change' : ' sanitized'));

                    if (! $pretend) {
                        // Bypass model events so updated_at and revisions keep reflecting editor activity.
                        PostTranslation::query()->whereKey($translation->getKey())->update(['content' => $sanitized]);
                    }
                }
            });

        $this->info($pretend
            ? "{$changed} Post bodies would change. Run without --pretend to save them."
            : "{$changed} Post bodies sanitized.");

        return self::SUCCESS;
    }
}
