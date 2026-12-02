<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

/** Read-only adapter, prepared for 01D; never instantiated by the pure runner. */
final class PdoIdentity
{
    public static function read(\PDO $pdo): array
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'pgsql') {
            throw new Denied('IDENTITY_DRIVER');
        }
        // session_user/current_user MUST be evaluated outside SECURITY DEFINER.
        $sql = <<<'SQL'
SELECT pg_catalog.json_build_object(
 'system_identifier', h.system_identifier, 'database_name', h.database_name,
 'database_oid', h.database_oid::text, 'server_address', pg_catalog.host(h.server_address),
 'server_port', h.server_port, 'installation_id', h.installation_id::text,
 'database_id', h.database_id::text, 'profile', i.profile, 'generation', i.generation,
 'marker_rows', (SELECT count(*)::integer FROM lab_guard.identity),
 'driver', 'pgsql', 'session_user', session_user, 'current_user', current_user,
 'server_major', current_setting('server_version_num')::integer / 10000,
 'search_path', current_setting('search_path'),
 'superuser', r.rolsuper, 'createdb', r.rolcreatedb, 'createrole', r.rolcreaterole,
 'replication', r.rolreplication, 'bypassrls', r.rolbypassrls,
 'can_admin', pg_has_role(session_user, 'sga_lab_admin', 'SET'),
 'can_db_owner', pg_has_role(session_user, 'sga_test_db_owner', 'SET'),
 'can_schema_owner', pg_has_role(session_user, 'sga_test_schema_owner', 'SET'),
 'read_files', pg_has_role(session_user, 'pg_read_server_files', 'MEMBER'),
 'write_files', pg_has_role(session_user, 'pg_write_server_files', 'MEMBER'),
 'execute_program', pg_has_role(session_user, 'pg_execute_server_program', 'MEMBER'),
 'monitor', pg_has_role(session_user, 'pg_monitor', 'MEMBER'),
 'marker_update', has_table_privilege(current_user, 'lab_guard.identity', 'UPDATE'),
 'marker_delete', has_table_privilege(current_user, 'lab_guard.identity', 'DELETE'),
 'marker_truncate', has_table_privilege(current_user, 'lab_guard.identity', 'TRUNCATE'),
 'marker_create', has_schema_privilege(current_user, 'lab_guard', 'CREATE'),
 'database_create', has_database_privilege(current_user, current_database(), 'CREATE'),
 'database_temp', has_database_privilege(current_user, current_database(), 'TEMP'),
 'control_direct', has_function_privilege(current_user, 'pg_catalog.pg_control_system()', 'EXECUTE'),
 'public_create', has_schema_privilege(current_user, 'public', 'CREATE'),
 'owns_business', EXISTS (SELECT 1 FROM pg_namespace WHERE nspname='public' AND nspowner=r.oid)
   OR EXISTS (SELECT 1 FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
              WHERE n.nspname='public' AND c.relowner=r.oid)
)
FROM lab_guard.server_identity() h CROSS JOIN lab_guard.identity i
JOIN pg_catalog.pg_roles r ON r.rolname=current_user
SQL;
        try {
            $rows = $pdo->query($sql)->fetchAll(\PDO::FETCH_COLUMN);
            if (count($rows) !== 1) {
                throw new Denied('IDENTITY_CARDINALITY');
            }
            return json_decode($rows[0], true, 32, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            throw new Denied('IDENTITY_READ_FAILED');
        }
    }
}
