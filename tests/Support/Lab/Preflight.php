<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

final class Preflight
{
    /** G01: exact, typed configuration; no unknown connector/libpq options. */
    public static function connection(#[\SensitiveParameter] array $actual, string $profile, string $stage): void
    {
        $expected = Profile::connection($profile, $stage);
        foreach ($expected as $key => $value) {
            if (!array_key_exists($key, $actual) || $actual[$key] !== $value) {
                throw new Denied('CONNECTION_CONFIG');
            }
        }
        foreach ($actual as $key => $value) {
            if (array_key_exists($key, $expected)) {
                continue;
            }
            if ($key === 'name' && $value === 'lab') {
                continue;
            }
            if ($key === 'url' && ($value === null || $value === '')) {
                continue;
            }
            if ($profile === 'pg-functional' && $key === 'password' && is_string($value) && $value !== '') {
                continue;
            }
            throw new Denied('CONNECTION_OPTION');
        }
    }

    public static function database(#[\SensitiveParameter] array $config, string $profile, string $stage): void
    {
        if (array_keys($config) !== ['default', 'connections'] || $config['default'] !== 'lab'
            || !is_array($config['connections']) || array_keys($config['connections']) !== ['lab']) {
            throw new Denied('SECONDARY_CONNECTION');
        }
        self::connection($config['connections']['lab'], $profile, $stage);
    }

    public static function readyToConnect(#[\SensitiveParameter] array $config, string $profile, string $stage): void
    {
        self::connection($config, $profile, $stage);
        if ($profile === 'pg-functional' && (!isset($config['password'])
            || !is_string($config['password']) || $config['password'] === '')) {
            throw new Denied('MISSING_STAGE_CREDENTIAL');
        }
    }

    /** Validate ALL getenv / _ENV / _SERVER sensitive namespaces independently. */
    public static function environment(#[\SensitiveParameter] array $source, array $expected): void
    {
        foreach ($source as $key => $value) {
            if (!is_string($key)) {
                throw new Denied('ENVIRONMENT');
            }
            if (preg_match('/\A(?:DB_|PG|APP_|SGA_LAB_|DUSK_|PHPRC|PHP_INI_SCAN_DIR|PATH\z)/i', $key)
                && (!array_key_exists($key, $expected) || $value !== $expected[$key])) {
                throw new Denied('INHERITED_ENVIRONMENT');
            }
        }
        foreach ($expected as $key => $value) {
            if (!array_key_exists($key, $source) || $source[$key] !== $value) {
                throw new Denied('MISSING_PROCESS_PROFILE');
            }
        }
    }

    public static function runtime(array $actual): void
    {
        $expected = ['binary' => Profile::PHP, 'ini' => Profile::INI, 'version' => '8.3.30',
            'bits' => 64, 'sapi' => 'cli', 'scanned' => '', 'prepend' => '', 'append' => '',
            'binaryHash' => Profile::PHP_HASH, 'iniHash' => Profile::INI_HASH];
        if ($actual !== $expected) {
            throw new Denied('PHP_RUNTIME');
        }
    }

    /** Closed process environment: also excludes cloud/proxy/profile credentials. */
    public static function closedEnvironment(#[\SensitiveParameter] array $actual, array $expected): void
    {
        $normalize = static function (array $values): array {
            $result = [];
            foreach ($values as $key => $value) {
                $name = strtoupper((string) $key);
                if (array_key_exists($name, $result)) {
                    throw new Denied('AMBIGUOUS_ENVIRONMENT');
                }
                $result[$name] = $value;
            }
            ksort($result);
            return $result;
        };
        if ($normalize($actual) !== $normalize($expected)) {
            throw new Denied('PROCESS_ENVIRONMENT');
        }
    }

    public static function files(string $selected, string $expected, array $cachePaths, array $alternatives): void
    {
        if ($selected !== $expected || $alternatives !== []) {
            throw new Denied('ENVIRONMENT_FILE');
        }
        foreach ($cachePaths as $path) {
            if (!is_string($path) || $path === '' || file_exists($path) || is_link($path)) {
                throw new Denied('CONFIG_CACHE');
            }
        }
    }

    public static function environmentFile(string $selected): void
    {
        $expected = __DIR__.'/environment/.env.lab';
        $content = "# Test-only environment selection sentinel. No secrets or database overrides.\n"
            ."# The launcher/profile is the sole configuration authority. Campaigns disabled.\n";
        if (str_replace('\\', '/', $selected) !== str_replace('\\', '/', $expected) || !is_file($selected) || is_link($selected)
            || !hash_equals(hash('sha256', $content), (string) hash_file('sha256', $selected))) {
            throw new Denied('ENVIRONMENT_SENTINEL');
        }
    }

    public static function arguments(array $actual, array $expected): void
    {
        if ($actual !== $expected) {
            throw new Denied('ARGUMENTS');
        }
    }

    /** No user-selected script, command, XML, env, database or child stage. */
    public static function child(string $entrypoint, string $profile, string $stage, array $arguments): void
    {
        if ($entrypoint !== 'tests/lab-guards.php' || $profile !== 'pure' || $stage !== 'contract'
            || $arguments !== []) {
            throw new Denied('CHILD_ENTRYPOINT');
        }
    }
}
