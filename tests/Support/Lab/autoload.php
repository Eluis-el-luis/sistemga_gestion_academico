<?php

declare(strict_types=1);

// Deliberately independent of Composer, Laravel, Dotenv and PHPUnit.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Tests\\Support\\Lab\\';
    if (str_starts_with($class, $prefix)) {
        $name = substr($class, strlen($prefix));
        if (preg_match('/\A[A-Za-z]+\z/D', $name) === 1 && is_file(__DIR__."/{$name}.php")) {
            require_once __DIR__."/{$name}.php";
        }
    }
});
