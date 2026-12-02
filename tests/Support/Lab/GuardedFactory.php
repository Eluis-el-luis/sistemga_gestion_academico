<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

use Illuminate\Database\Connectors\ConnectionFactory;

/** Prepared for registration before providers resolve db.factory; still gated. */
final class GuardedFactory extends ConnectionFactory
{
    public function __construct($container, private readonly string $profile, private readonly string $stage)
    {
        parent::__construct($container);
    }

    public function make(array $config, $name = null)
    {
        if ($name !== 'lab') {
            throw new Denied('CONNECTION_NAME');
        }
        Preflight::readyToConnect($config, $this->profile, $this->stage);
        Campaign::requireEnabled($this->profile);
    }

    // Kept behind the non-configurable gate above. 01D must integrate a concrete
    // guarded connector and beforeExecuting observer before make() can return.
    // Returning an ordinary ConnectionFactory here would silently bypass G02.
}
