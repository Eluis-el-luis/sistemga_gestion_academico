<?php

declare(strict_types=1);

// Explicitly standalone: no Composer, Laravel, PHPUnit, database extension calls,
// destructive traits, subprocesses, sockets, or real credential/manifest reads.
require_once __DIR__.'/Support/Lab/autoload.php';

use Tests\Support\Lab\Campaign;
use Tests\Support\Lab\Denied;
use Tests\Support\Lab\GuardedSession;
use Tests\Support\Lab\Identity;
use Tests\Support\Lab\LaravelBridge;
use Tests\Support\Lab\Operation;
use Tests\Support\Lab\Preflight;
use Tests\Support\Lab\Profile;
use Tests\Support\Lab\PureBootstrap;

try {
    PureBootstrap::check($argv);
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof Denied ? $error->getMessage() : 'SGA_LAB_PURE_BOOTSTRAP_FAILED').PHP_EOL);
    exit(78);
}

$passed = 0;
$failed = 0;
$results = [];
$spyEvidence = [];
$check = static function (bool $condition): void {
    if (!$condition) {
        throw new LogicException('ASSERTION');
    }
};
$deny = static function (Closure $callback, ?string $code = null) use ($check): void {
    try {
        $callback();
    } catch (Denied $error) {
        $check($code === null || $error->getMessage() === 'SGA_LAB_'.$code);
        return;
    }
    throw new LogicException('EXPECTED_DENIAL');
};
$case = static function (string $id, Closure $callback) use (&$passed, &$failed, &$results): void {
    try {
        $callback();
        $passed++;
        $results[] = ['case' => $id, 'status' => 'pass'];
    } catch (Throwable) {
        $failed++;
        $results[] = ['case' => $id, 'status' => 'fail'];
    }
};
$config = Profile::connection('pg-functional', 'application');
$flags = ['superuser', 'createdb', 'createrole', 'replication', 'bypassrls', 'can_admin',
    'can_db_owner', 'read_files', 'write_files', 'execute_program', 'monitor', 'marker_update',
    'marker_delete', 'marker_truncate', 'marker_create', 'database_create', 'database_temp',
    'control_direct', 'can_schema_owner', 'public_create', 'owns_business'];
$observation = Profile::IDENTITY + ['driver' => 'pgsql', 'session_user' => 'sga_test_app',
    'current_user' => 'sga_test_app', 'server_major' => 17, 'search_path' => 'public', 'marker_rows' => 1]
    + array_fill_keys($flags, false);

$case('G01-valid-exact', static fn () => Preflight::connection($config, 'pg-functional', 'application'));
$case('G01-requires-stage-credential', static fn () => $deny(static fn () => Preflight::readyToConnect($config, 'pg-functional', 'application')));
$case('G01-stage-credential-positive', static function () use ($config): void {
    // Generated in memory; never a real credential or printed in evidence.
    $config['password'] = bin2hex(random_bytes(32));
    Preflight::readyToConnect($config, 'pg-functional', 'application');
});
$config['password'] = bin2hex(random_bytes(32));
$mutations = [
    'A-01-host' => ['host', 'external.invalid'], 'A-01-host-array' => ['host', ['127.0.0.1']],
    'A-02-url' => ['url', 'contradictory-url'], 'A-03-url-alias' => ['url', 'same-looking-url'],
    'A-04-port' => ['port', 5432], 'A-04-port-string' => ['port', '55432'],
    'A-04-port-null' => ['port', null], 'A-04-port-list' => ['port', [55432]],
    'A-05-dev' => ['database', 'sga_dev'], 'A-06-role' => ['username', 'sga_lab_admin'],
    'A-07-similar' => ['database', 'sga_test_old'], 'A-07-case' => ['database', 'SGA_TEST'],
    'A-08-empty' => ['database', ''], 'A-22-read' => ['read', []], 'A-22-write' => ['write', []],
    'A-22-direct' => ['direct', []], 'A-22-via-db' => ['connect_via_database', 'sga_dev'],
    'A-22-via-port' => ['connect_via_port', 5432], 'A-31-search-path' => ['search_path', 'public,lab_guard'],
    'G01-service' => ['service', 'arbitrary'], 'G01-options' => ['options', [PDO::ATTR_PERSISTENT => true]],
    'G01-init-sql' => ['init_commands', ['arbitrary']], 'G01-driver' => ['driver', 'mysql'],
    'G01-ssl' => ['sslmode', 'prefer'], 'G01-pooler' => ['host', '127.0.0.1,external.invalid'],
];
foreach ($mutations as $id => [$key, $value]) {
    $case($id, static function () use ($id, &$spyEvidence, $config, $key, $value, $observation, $deny, $check): void {
        $attempts = 0;
        $effects = 0;
        $guard = new GuardedSession('pg-functional', 'application', Profile::IDENTITY,
            static function () use (&$attempts): object { $attempts++; return new stdClass; },
            static fn () => $observation);
        $invalid = $config;
        $invalid[$key] = $value;
        $deny(static fn () => $guard->run($invalid, 'application', static function () use (&$effects): void { $effects++; }));
        $check($attempts === 0 && $effects === 0);
        $spyEvidence[] = ['case' => $id, 'mockConnectionAttempts' => $attempts, 'mockEffectAttempts' => $effects];
    });
}
$case('A-08-missing-field', static function () use ($config, $deny): void {
    unset($config['host']);
    $deny(static fn () => Preflight::connection($config, 'pg-functional', 'application'));
});
$case('A-22-secondary', static function () use ($config, $deny): void {
    $deny(static fn () => Preflight::database(['default' => 'lab', 'connections' => ['lab' => $config, 'second' => $config]], 'pg-functional', 'application'));
});
$case('A-43-memory-positive', static fn () => Preflight::connection(Profile::connection('sqlite-memory', 'application'), 'sqlite-memory', 'application'));
$case('A-43-file', static function () use ($deny): void {
    $config = Profile::connection('sqlite-memory', 'application');
    $config['database'] = 'never-opened.sqlite';
    $deny(static fn () => Preflight::connection($config, 'sqlite-memory', 'application'));
});
$case('A-43-secondary-pg', static fn () => $deny(static fn () => Preflight::connection($config, 'sqlite-memory', 'application')));

foreach (['DB_HOST', 'DB_URL', 'DB_PASSWORD', 'PGHOSTADDR', 'PGSERVICE', 'PGSERVICEFILE',
    'PGPASSFILE', 'PGPASSWORD', 'PGOPTIONS', 'APP_ENV', 'APP_CONFIG_CACHE', 'DUSK_DRIVER_URL', 'PHPRC', 'PHP_INI_SCAN_DIR', 'PATH'] as $key) {
    $case('A-17-18-19-'.$key, static fn () => $deny(static fn () => Preflight::environment([$key => 'untrusted'], [])));
}
$case('G01-environment-positive', static fn () => Preflight::environment(['SGA_LAB_PROFILE' => 'pure'], ['SGA_LAB_PROFILE' => 'pure']));
$case('G01-closed-environment-positive', static fn () => Preflight::closedEnvironment(['SystemRoot' => 'expected'], ['SYSTEMROOT' => 'expected']));
$case('G01-cloud-environment', static fn () => $deny(static fn () => Preflight::closedEnvironment(['AWS_SESSION_TOKEN' => 'fictional'], [])));
$case('G01-ambiguous-environment', static fn () => $deny(static fn () => Preflight::closedEnvironment(['DB_HOST' => 'fictional', 'db_host' => 'fictional'], [])));
$case('A-20-missing-process', static fn () => $deny(static fn () => Preflight::environment([], ['SGA_LAB_PROFILE' => 'pure'])));
$case('A-14-default-cache', static fn () => $deny(static fn () => Preflight::files('selected', 'selected', [__FILE__], []), 'CONFIG_CACHE'));
$case('A-14-alternate-cache', static fn () => $deny(static fn () => Preflight::files('selected', 'selected', [__DIR__.'/Support/Lab/Profile.php'], []), 'CONFIG_CACHE'));
$case('A-15-env-selection', static fn () => $deny(static fn () => Preflight::files('.env', '.env.lab', [], [])));
$case('A-15-sentinel-positive', static fn () => Preflight::environmentFile(__DIR__.'/Support/Lab/environment/.env.lab'));
$case('A-15-sentinel-reject-before-read', static fn () => $deny(static fn () => Preflight::environmentFile('.env')));
$case('A-16-alternative', static fn () => $deny(static fn () => Preflight::files('.env.lab', '.env.lab', [], ['.env.dusk.local'])));
$case('A-16-backup', static fn () => $deny(static fn () => Preflight::files('.env.lab', '.env.lab', [], ['.env.backup'])));
$case('A-19-21-wrong-php', static fn () => $deny(static fn () => Preflight::runtime(['binary' => 'php-from-path'])));
foreach (['--env=local', '--database=sga_dev', '--schema-path=unknown', '--configuration=other.xml', '--force'] as $index => $argument) {
    $case('A-17-26-argument-'.$index, static fn () => $deny(static fn () => Preflight::arguments([$argument], [])));
}

$case('G02-enrolment-positive', static fn () => Identity::enrolment(Profile::IDENTITY));
$identityMutations = [
    'A-09-cluster' => ['system_identifier', '7714488269453211965'],
    'A-10-installation' => ['installation_id', 'different'], 'A-10-database-uuid' => ['database_id', 'different'],
    'A-10-generation' => ['generation', 2], 'A-10-profile' => ['profile', 'sga_e2e'],
    'A-10-multiple' => ['marker_rows', 2], 'A-11-oid' => ['database_oid', '16395'],
    'A-12-superuser' => ['superuser', true], 'A-12-bypass' => ['bypassrls', true],
    'A-12-owner' => ['owns_business', true], 'A-13-current-user' => ['current_user', 'sga_test_schema_owner'],
    'A-13-session-user' => ['session_user', 'sga_lab_admin'], 'G02-address' => ['server_address', '::1'],
    'G02-port' => ['server_port', 5432], 'G02-database' => ['database_name', 'sga_dev'],
    'G02-major' => ['server_major', 16], 'A-31-effective-search' => ['search_path', 'lab_guard,public'],
    'A-34-server-files' => ['read_files', true], 'A-34-marker' => ['marker_update', true],
];
foreach ($identityMutations as $id => [$key, $value]) {
    $case($id, static function () use ($id, &$spyEvidence, $config, $key, $value, $observation, $deny, $check): void {
        $attempts = 0;
        $effects = 0;
        $invalid = $observation;
        $invalid[$key] = $value;
        $guard = new GuardedSession('pg-functional', 'application', Profile::IDENTITY,
            static function () use (&$attempts): object { $attempts++; return new stdClass; },
            static fn () => $invalid);
        $deny(static fn () => $guard->run($config, 'application', static function () use (&$effects): void { $effects++; }));
        $check($attempts === 1 && $effects === 0);
        $spyEvidence[] = ['case' => $id, 'mockConnectionAttempts' => $attempts, 'mockEffectAttempts' => $effects];
    });
}
$case('A-10-missing-identity', static fn () => $deny(static fn () => Identity::verify(null, Profile::IDENTITY, 'application')));
$case('A-10-missing-privilege', static function () use ($observation, $deny): void {
    unset($observation['can_admin']);
    $deny(static fn () => Identity::verify($observation, Profile::IDENTITY, 'application'));
});
$case('G02-same-handle-positive', static function () use ($config, $observation, $check): void {
    $handle = new stdClass;
    $attempts = $observed = $effects = 0;
    $guard = new GuardedSession('pg-functional', 'application', Profile::IDENTITY,
        static function () use ($handle, &$attempts) { $attempts++; return $handle; },
        static function ($actual) use ($handle, &$observed, $observation, $check) { $check($actual === $handle); $observed++; return $observation; });
    $guard->run($config, 'application', static function ($actual) use ($handle, &$effects, $check): void { $check($actual === $handle); $effects++; });
    $check($attempts === 1 && $observed === 1 && $effects === 1);
});
$case('A-23-reconnection-identity', static function () use ($config, $observation, $deny, $check): void {
    $attempts = $observed = $effects = 0;
    $guard = new GuardedSession('pg-functional', 'application', Profile::IDENTITY,
        static function () use (&$attempts): object { $attempts++; return new stdClass; },
        static function () use (&$observed, $observation): array {
            if (++$observed === 2) { $observation['generation'] = 2; }
            return $observation;
        });
    $effect = static function () use (&$effects): void { $effects++; };
    $guard->run($config, 'application', $effect);
    $deny(static fn () => $guard->run($config, 'application', $effect));
    $check($attempts === 2 && $observed === 2 && $effects === 1);
});
$case('A-23-dynamic-destination', static function () use ($config, $deny, $check): void {
    $attempts = 0;
    $guard = new GuardedSession('pg-functional', 'application', Profile::IDENTITY,
        static function () use (&$attempts): object { $attempts++; return new stdClass; }, static fn () => []);
    $config['host'] = 'external.invalid';
    $deny(static fn () => $guard->run($config, 'application', static fn () => null));
    $check($attempts === 0);
});
foreach (['connect', 'observe', 'null-connect', 'null-observe', 'untrusted-manifest'] as $failure) {
    $case('A-38-'.$failure, static function () use ($failure, $config, $observation, $deny, $check): void {
        $attempts = $effects = 0;
        $guard = new GuardedSession('pg-functional', 'application', $failure === 'untrusted-manifest' ? [] : Profile::IDENTITY,
            static function () use (&$attempts, $failure): mixed {
                $attempts++;
                if ($failure === 'connect') { throw new RuntimeException('not-propagated'); }
                return $failure === 'null-connect' ? null : new stdClass;
            }, static function () use ($failure, $observation): mixed {
                if ($failure === 'observe') { throw new RuntimeException('not-propagated'); }
                return $failure === 'null-observe' ? null : $observation;
            });
        $deny(static fn () => $guard->run($config, 'application', static function () use (&$effects): void { $effects++; }));
        $check($effects === 0 && $attempts === ($failure === 'untrusted-manifest' ? 0 : 1));
    });
}
foreach (['migration', 'fixtures', 'cleanup', 'restore', 'rls', 'e2e'] as $operation) {
    $case('A-25-29-42-deny-'.$operation, static function () use ($config, $operation, $deny, $check): void {
        $attempts = $destruction = 0;
        $guard = new GuardedSession('pg-functional', 'application', Profile::IDENTITY,
            static function () use (&$attempts): object { $attempts++; return new stdClass; }, static fn () => []);
        $deny(static fn () => $guard->run($config, $operation, static function () use (&$destruction): void { $destruction++; }));
        $check($attempts === 0 && $destruction === 0);
    });
}
$case('G03-migrator-positive', static fn () => Operation::authorize('pg-functional', 'migration', 'migration'));
$case('G03-fixture-positive', static fn () => Operation::authorize('pg-functional', 'fixtures', 'fixtures'));
$case('G03-fixture-no-truncate', static fn () => $deny(static fn () => Operation::authorize('pg-functional', 'fixtures', 'cleanup')));
$case('G03-migrator-no-fresh', static fn () => $deny(static fn () => Operation::command('pg-functional', 'migration', 'migrate:fresh')));
$case('G03-migrator-command', static fn () => Operation::command('pg-functional', 'migration', 'migrate'));
$case('A-28-restore-disabled', static fn () => $deny(static fn () => Operation::authorize('pg-restore', 'recovery', 'restore')));
foreach (['migrate:fresh', 'db:wipe', 'db:seed', 'test', 'dusk'] as $command) {
    $case('A-25-command-'.$command, static fn () => $deny(static fn () => Operation::command('pg-functional', 'application', $command)));
}
foreach (['artisan', 'php artisan test', 'php artisan dusk', 'composer e2e', 'composer dev',
    'scripts/verificar-supabase.php', 'scripts/diagnostico-alumno.php', 'scripts/servidor-e2e.cmd'] as $index => $entrypoint) {
    $case('A-20-27-child-'.$index, static fn () => $deny(static fn () => Preflight::child($entrypoint, 'pure', 'contract', [])));
}
$case('A-20-wrong-stage', static fn () => $deny(static fn () => Preflight::child('tests/lab-guards.php', 'pure', 'migration', [])));
$case('A-20-child-arguments', static fn () => $deny(static fn () => Preflight::child('tests/lab-guards.php', 'pure', 'contract', ['--force'])));
$case('A-24-trait-before-destruction', static function () use ($deny, $check): void {
    $destruction = 0;
    $deny(static function () use (&$destruction): void {
        LaravelBridge::traits(['Illuminate\\Foundation\\Testing\\RefreshDatabase'], 'pg-functional');
        $destruction++;
    });
    $check($destruction === 0);
});
$case('A-24-truncation-before-destruction', static fn () => $deny(static fn () => LaravelBridge::traits(['Illuminate\\Foundation\\Testing\\DatabaseTruncation'], 'pg-functional')));
$case('A-24-campaign-blocks-providers', static function () use ($deny, $check): void {
    $providers = $destruction = 0;
    $deny(static function () use (&$providers, &$destruction): void {
        Campaign::requireEnabled('pg-functional');
        $providers++;
        $destruction++;
    });
    $check($providers === 0 && $destruction === 0);
});
$case('G02-role-change-observation', static function () use ($observation, $deny): void {
    $observation['current_user'] = 'sga_test_schema_owner';
    $deny(static fn () => Identity::verify($observation, Profile::IDENTITY, 'application'));
});
$case('G02-migration-owner-contract', static function () use ($observation): void {
    $observation['session_user'] = 'sga_test_migrator';
    $observation['current_user'] = 'sga_test_schema_owner';
    $observation['can_schema_owner'] = $observation['public_create'] = $observation['owns_business'] = true;
    Identity::verify($observation, Profile::IDENTITY, 'migration', true);
});
$case('G02-bigint-kept-as-string', static function () use ($check): void {
    $check(is_string(Profile::IDENTITY['system_identifier']));
});
$case('PURE-no-framework-loaded', static function () use ($check): void {
    $check(!class_exists('Illuminate\\Foundation\\Application', false)
        && !class_exists('Composer\\Autoload\\ClassLoader', false));
});

$report = ['profile' => 'pure', 'passed' => $passed, 'failed' => $failed,
    'realDatabaseConnections' => 0, 'realDestructiveOperations' => 0,
    'applicationLoaded' => false, 'cases' => $results, 'spyEvidence' => $spyEvidence];
file_put_contents(getenv('SGA_LAB_RUN_ROOT').'/guards.json', json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL);
foreach ($results as $result) {
    if ($result['status'] === 'fail') {
        fwrite(STDERR, 'FAIL '.$result['case'].PHP_EOL);
    }
}
fwrite(STDOUT, json_encode(array_diff_key($report, ['cases' => true, 'spyEvidence' => true]), JSON_THROW_ON_ERROR).PHP_EOL);
exit($failed === 0 ? 0 : 1);
