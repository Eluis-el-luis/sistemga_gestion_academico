<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

final class Identity
{
    /** Read only this pre-enrolled public manifest, never learn identity from a DB. */
    public static function manifest(): array
    {
        if (is_link(Profile::IDENTITY_FILE) || !is_file(Profile::IDENTITY_FILE)
            || !is_readable(Profile::IDENTITY_FILE) || filesize(Profile::IDENTITY_FILE) > 16384) {
            throw new Denied('IDENTITY_MANIFEST');
        }
        try {
            $json = json_decode((string) file_get_contents(Profile::IDENTITY_FILE), true, 32, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            throw new Denied('IDENTITY_MANIFEST');
        }
        return self::enrolment($json);
    }

    public static function enrolment(#[\SensitiveParameter] mixed $manifest): array
    {
        if (!is_array($manifest)) {
            throw new Denied('IDENTITY_MANIFEST');
        }
        foreach (Profile::IDENTITY as $key => $value) {
            if (!array_key_exists($key, $manifest) || $manifest[$key] !== $value) {
                throw new Denied('IDENTITY_ENROLMENT');
            }
        }
        return Profile::IDENTITY;
    }

    /** G02. A fresh observation on the effective session for EVERY operation. */
    public static function verify(#[\SensitiveParameter] mixed $actual, array $expected, string $stage, bool $asOwner = false): void
    {
        self::enrolment($expected);
        if (!is_array($actual)) {
            throw new Denied('IDENTITY_MISSING');
        }
        $login = Profile::role($stage);
        if ($asOwner && $stage !== 'migration') {
            throw new Denied('IDENTITY_ROLE');
        }
        $role = $asOwner ? 'sga_test_schema_owner' : $login;
        foreach ($expected + ['driver' => 'pgsql', 'session_user' => $login, 'current_user' => $role,
            'search_path' => 'public', 'server_major' => 17, 'marker_rows' => 1] as $key => $value) {
            if (!array_key_exists($key, $actual) || $actual[$key] !== $value) {
                throw new Denied('IDENTITY_MISMATCH');
            }
        }
        foreach (['superuser', 'createdb', 'createrole', 'replication', 'bypassrls',
            'can_admin', 'can_db_owner', 'read_files', 'write_files', 'execute_program', 'monitor',
            'marker_update', 'marker_delete', 'marker_truncate', 'marker_create', 'database_create',
            'database_temp', 'control_direct'] as $flag) {
            if (($actual[$flag] ?? null) !== false) {
                throw new Denied('IDENTITY_PRIVILEGES');
            }
        }
        if (($actual['can_schema_owner'] ?? null) !== ($stage === 'migration')
            || ($actual['public_create'] ?? null) !== $asOwner
            || ($actual['owns_business'] ?? null) !== $asOwner) {
            throw new Denied('IDENTITY_PRIVILEGES');
        }
    }
}
