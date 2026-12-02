<?php

declare(strict_types=1);

require_once __DIR__.'/Support/Lab/autoload.php';

// Runs before test discovery, application providers and destructive traits.
// PHPUnit itself may already have loaded its Composer autoloader.
// No environment value can open the gate during SGA-01C.
try {
    \Tests\Support\Lab\Campaign::requireEnabled('regular');
} catch (\Tests\Support\Lab\Denied $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(78);
}
