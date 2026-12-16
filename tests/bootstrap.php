<?php

declare(strict_types=1);

$composerAutoload = __DIR__.'/../vendor/autoload.php';

if (is_file($composerAutoload)) {
    require $composerAutoload;
} else {
    // Dependency-free autoloader so the suite can run without "composer install".
    spl_autoload_register(static function (string $class): void {
        $prefixes = [
            'ArabicSupport\\Tests\\' => __DIR__.'/',
            'ArabicSupport\\' => __DIR__.'/../src/',
        ];

        foreach ($prefixes as $prefix => $directory) {
            if (str_starts_with($class, $prefix)) {
                $file = $directory.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';

                if (is_file($file)) {
                    require $file;
                }

                return;
            }
        }
    });
}

// Minimal Laravel contract stubs so rule classes can be tested without Laravel installed.
if (! interface_exists('Illuminate\\Contracts\\Validation\\ValidationRule')) {
    require __DIR__.'/Support/LaravelStubs.php';
}
