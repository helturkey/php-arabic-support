<?php

declare(strict_types=1);

namespace ArabicSupport\Slug;

use ArabicSupport\Enums\SlugMode;

/**
 * Generates unique slugs using a caller-provided existence callback.
 */
final class UniqueSlugger
{
    /**
     * Create a unique slug generator with an injectable slugger.
     */
    public function __construct(
        private readonly ArabicSlugger $slugger = new ArabicSlugger,
    ) {}

    /**
     * Generate a unique slug.
     *
     * The callback receives the candidate slug and must return true when it
     * already exists in storage. After $maxAttempts numbered candidates, a random
     * suffix is used so a misbehaving callback cannot cause an infinite loop.
     *
     * @param  callable(string):bool  $exists
     */
    public function unique(string $text, callable $exists, SlugMode $mode = SlugMode::Unicode, string $separator = '-', int $maxAttempts = 1000): string
    {
        $base = $this->slugger->slug($text, $mode, $separator);
        $slug = $base;
        $counter = 2;

        while ($exists($slug)) {
            if ($counter > $maxAttempts) {
                // A callback that always reports a collision must not loop forever.
                return $base.$separator.bin2hex(random_bytes(4));
            }

            $slug = $base.$separator.$counter;
            $counter++;
        }

        return $slug;
    }
}
