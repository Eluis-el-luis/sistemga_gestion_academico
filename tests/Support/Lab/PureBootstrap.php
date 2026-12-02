<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

final class PureBootstrap
{
    public static function check(array $arguments): void
    {
        $normal = static fn ($path) => str_replace('\\', '/', (string) $path);
        Preflight::runtime([
            'binary' => $normal(PHP_BINARY), 'ini' => $normal(php_ini_loaded_file()),
            'version' => PHP_VERSION, 'bits' => PHP_INT_SIZE * 8, 'sapi' => PHP_SAPI,
            'scanned' => (string) php_ini_scanned_files(), 'prepend' => (string) ini_get('auto_prepend_file'),
            'append' => (string) ini_get('auto_append_file'),
            'binaryHash' => hash_file('sha256', PHP_BINARY), 'iniHash' => hash_file('sha256', Profile::INI),
        ]);
        $runId = getenv('SGA_LAB_RUN_ID');
        $runRoot = getenv('SGA_LAB_RUN_ROOT');
        if (!is_string($runId) || preg_match('/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}\z/D', $runId) !== 1
            || !is_string($runRoot) || $normal($runRoot) !== $normal(dirname(__DIR__, 3).'/.lab-runs/'.$runId)) {
            throw new Denied('PURE_PROCESS');
        }
        $expected = ['PATH' => 'C:\\Windows\\System32', 'PHP_INI_SCAN_DIR' => $runRoot.'\\ini-scan',
            'SGA_LAB_PROFILE' => 'pure', 'SGA_LAB_STAGE' => 'contract',
            'SGA_LAB_RUN_ID' => $runId, 'SGA_LAB_RUN_ROOT' => $runRoot];
        Preflight::environment(getenv(), $expected);
        Preflight::closedEnvironment(getenv(), $expected + [
            'SystemRoot' => 'C:\\Windows', 'WINDIR' => 'C:\\Windows',
            'TEMP' => $runRoot.'\\tmp', 'TMP' => $runRoot.'\\tmp',
            'USERPROFILE' => $runRoot.'\\profile', 'APPDATA' => $runRoot.'\\appdata',
            'LOCALAPPDATA' => $runRoot.'\\localappdata',
            'HOMEDRIVE' => substr($runRoot, 0, 2), 'HOMEPATH' => substr($runRoot.'\\profile', 2),
            'LOGONSERVER' => '\\\\SGA-LAB', 'SYSTEMDRIVE' => 'C:', 'USERDOMAIN' => 'SGA-LAB', 'USERNAME' => 'sga-pure',
        ]);
        if (!extension_loaded('pdo_pgsql') || !extension_loaded('pdo_sqlite')) {
            throw new Denied('PHP_EXTENSIONS');
        }
        foreach ([$_ENV, $_SERVER] as $source) {
            Preflight::environment($source, array_intersect_key($expected, $source));
        }
        Preflight::arguments(array_map($normal, $arguments), [$normal(dirname(__DIR__, 2).'/lab-guards.php')]);
        Preflight::child('tests/lab-guards.php', 'pure', 'contract', []);
        Preflight::files('pure-no-dotenv', 'pure-no-dotenv',
            [dirname(__DIR__, 3).'/bootstrap/cache/config.php'], []);
        if (class_exists('Illuminate\\Foundation\\Application', false) || class_exists('Composer\\Autoload\\ClassLoader', false)) {
            throw new Denied('PURE_AUTOLOAD');
        }
    }
}
