<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

final class Profile
{
    public const PHP = 'E:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe';
    public const INI = 'E:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.ini';
    public const PHP_HASH = '59773cdaa2a4aa7baea08cb8ebba8e149b289dd69a8fa2f91ff5273d865ebfdd';
    public const INI_HASH = 'b6fa031c2545143961201c6e736ea24098671f3620d5445f0468f6da849f0d6c';
    public const IDENTITY_FILE = 'E:/sga-lab/control/identity.json';

    // Public enrolment from SGA-01B-R, independently retained in trusted source.
    // This source and the external manifest must be read-only to future actors.
    public const IDENTITY = [
        'system_identifier' => '7714488269453211964',
        'database_name' => 'sga_test',
        'database_oid' => '16394',
        'server_address' => '127.0.0.1',
        'server_port' => 55432,
        'installation_id' => '09d78055-438d-43ab-bd79-34c9d22668e6',
        'database_id' => '3173ca7e-c4e0-4414-89c7-70f44a7b0737',
        'profile' => 'sga_test',
        'generation' => 1,
    ];

    public static function role(string $stage): string
    {
        return match ($stage) {
            'application' => 'sga_test_app',
            'migration' => 'sga_test_migrator',
            'fixtures' => 'sga_test_fixture',
            default => throw new Denied('STAGE_DISABLED'),
        };
    }

    public static function connection(string $profile, string $stage): array
    {
        if ($profile === 'sqlite-memory' && $stage === 'application') {
            return ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
                'foreign_key_constraints' => true, 'options' => []];
        }
        if ($profile !== 'pg-functional') {
            throw new Denied('PROFILE_DISABLED');
        }

        return ['driver' => 'pgsql', 'host' => '127.0.0.1', 'port' => 55432,
            'database' => 'sga_test', 'username' => self::role($stage),
            'charset' => 'utf8', 'prefix' => '', 'search_path' => 'public',
            'sslmode' => 'disable', 'options' => [
                \PDO::ATTR_PERSISTENT => false, \PDO::ATTR_EMULATE_PREPARES => true,
            ]];
    }

    public static function operations(string $profile, string $stage): array
    {
        self::connection($profile, $stage);
        if ($profile === 'sqlite-memory') {
            return ['application', 'migration', 'fixtures', 'cleanup'];
        }

        // Fixture has DML only: no TRUNCATE grant was provisioned in SGA-01B-R.
        return match ($stage) {
            'application' => ['application'],
            'migration' => ['migration'],
            'fixtures' => ['fixtures'],
        };
    }
}
