import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

// This is deliberately NOT a general purpose command/process supervisor.
const args = process.argv.slice(2);
if (args.length !== 1 || args[0] !== 'pure') {
    console.error('SGA_LAB_CAMPAIGN_DISABLED_PENDING_01D');
    process.exit(78);
}

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const php = 'E:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe';
const ini = 'E:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.ini';
const hashes = new Map([
    [php, '59773cdaa2a4aa7baea08cb8ebba8e149b289dd69a8fa2f91ff5273d865ebfdd'],
    [ini, 'b6fa031c2545143961201c6e736ea24098671f3620d5445f0468f6da849f0d6c'],
]);

try {
    if (process.platform !== 'win32') throw Error('PLATFORM');
    for (const [file, hash] of hashes) {
        if (crypto.createHash('sha256').update(fs.readFileSync(file)).digest('hex') !== hash) throw Error('TOOLCHAIN');
    }
    const ordinaryParents = (target) => {
        for (let current = path.resolve(target); ; current = path.dirname(current)) {
            if (fs.existsSync(current) && fs.lstatSync(current).isSymbolicLink()) throw Error('LINK');
            if (current === path.dirname(current)) break;
        }
    };
    ordinaryParents(root);
    const runs = path.join(root, '.lab-runs');
    ordinaryParents(runs);
    if (!fs.existsSync(runs)) fs.mkdirSync(runs);
    const runId = crypto.randomUUID();
    const runRoot = path.join(runs, runId);
    fs.mkdirSync(runRoot); // exclusive, never overwrite an existing run
    for (const dir of ['tmp', 'ini-scan', 'profile', 'appdata', 'localappdata']) fs.mkdirSync(path.join(runRoot, dir));
    const env = {
        SystemRoot: 'C:\\Windows', WINDIR: 'C:\\Windows', PATH: 'C:\\Windows\\System32',
        TEMP: path.join(runRoot, 'tmp'), TMP: path.join(runRoot, 'tmp'),
        USERPROFILE: path.join(runRoot, 'profile'), APPDATA: path.join(runRoot, 'appdata'),
        LOCALAPPDATA: path.join(runRoot, 'localappdata'), PHP_INI_SCAN_DIR: path.join(runRoot, 'ini-scan'),
        SGA_LAB_PROFILE: 'pure', SGA_LAB_STAGE: 'contract', SGA_LAB_RUN_ID: runId, SGA_LAB_RUN_ROOT: runRoot,
        // Windows/libuv may supply these implicitly when omitted. Set safe
        // profile metadata explicitly; this does NOT change the Windows token.
        HOMEDRIVE: path.parse(runRoot).root.slice(0, 2), HOMEPATH: path.join(runRoot, 'profile').slice(2),
        LOGONSERVER: '\\\\SGA-LAB', SYSTEMDRIVE: 'C:', USERDOMAIN: 'SGA-LAB', USERNAME: 'sga-pure',
    };
    // Defense in depth for pure code; NOT an OS egress barrier and no PDO claim.
    const disabled = 'fsockopen,pfsockopen,stream_socket_client,stream_socket_server,socket_create,curl_init,pg_connect,pg_pconnect,proc_open,popen,exec,shell_exec,system,passthru,mail';
    const command = ['-c', ini, '-d', 'auto_prepend_file=', '-d', 'auto_append_file=',
        '-d', 'opcache.enable_cli=0', '-d', 'display_errors=0', '-d', 'log_errors=0',
        '-d', 'zend.exception_ignore_args=1', '-d', 'allow_url_fopen=0',
        '-d', `disable_functions=${disabled}`, path.join(root, 'tests/lab-guards.php')];
    const result = spawnSync(php, command, { cwd: root, env, shell: false, windowsHide: true,
        timeout: 30000, maxBuffer: 1024 * 1024, encoding: 'utf8', input: '' });
    if (result.error || result.signal || result.status === null) throw Error('PROCESS');
    // Only reviewed constant case IDs/codes are output by this exact runner.
    process.stdout.write(result.stdout);
    process.stderr.write(result.stderr);
    fs.writeFileSync(path.join(runRoot, 'result.json'), JSON.stringify({ profile: 'pure', runId,
        exitCode: result.status }, null, 2) + '\n', { flag: 'wx' });
    process.exitCode = result.status;
} catch {
    // Never print exceptions/environment/configuration, even on launch failure.
    console.error('SGA_LAB_LAUNCH_FAILED');
    process.exitCode = 78;
}
