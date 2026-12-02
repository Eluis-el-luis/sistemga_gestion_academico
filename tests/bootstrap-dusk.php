<?php

declare(strict_types=1);

// Before Browser discovery or ChromeDriver. PHPUnit may have loaded Composer.
// This does not intercept Artisan/DuskCommand before PHPUnit starts.
fwrite(STDERR, 'SGA_LAB_E2E_DISABLED_PENDING_DEDICATED_PHASE'.PHP_EOL);
exit(78);
