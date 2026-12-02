<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

final class Operation
{
    /** G03. This check never connects, and is required BEFORE obtaining a session. */
    public static function authorize(string $profile, string $stage, string $operation): void
    {
        if (!in_array($operation, Profile::operations($profile, $stage), true)) {
            throw new Denied('OPERATION');
        }
    }

    public static function command(string $profile, string $stage, string $command): void
    {
        $operation = match ($command) {
            'migrate', 'migrate:install' => 'migration',
            'migrate:fresh', 'db:wipe' => 'cleanup',
            'db:seed' => 'fixtures',
            default => throw new Denied('COMMAND'),
        };
        self::authorize($profile, $stage, $operation);
    }
}
