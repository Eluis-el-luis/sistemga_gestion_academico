<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

/** Transport seam: contract tests supply objects/counters, never PDO or SQLite. */
final class GuardedSession
{
    public function __construct(
        private readonly string $profile,
        private readonly string $stage,
        private readonly array $expected,
        private readonly \Closure $connect,
        private readonly \Closure $observe,
    ) {}

    public function run(#[\SensitiveParameter] array $config, string $operation, \Closure $effect): mixed
    {
        Operation::authorize($this->profile, $this->stage, $operation);
        Preflight::readyToConnect($config, $this->profile, $this->stage);
        if ($this->profile === 'pg-functional') {
            Identity::enrolment($this->expected);
        }
        // No successful identity lease survives a reconnect, a role change or even
        // a second operation. The same concrete handle is observed and used.
        try {
            $session = ($this->connect)($config);
        } catch (\Throwable) {
            throw new Denied('CONNECT_FAILED');
        }
        if (!is_object($session)) {
            throw new Denied('CONNECT_FAILED');
        }
        if ($this->profile === 'pg-functional') {
            try {
                $actual = ($this->observe)($session);
            } catch (\Throwable) {
                throw new Denied('IDENTITY_READ_FAILED');
            }
            Identity::verify($actual, $this->expected, $this->stage);
        }
        return $effect($session);
    }
}
