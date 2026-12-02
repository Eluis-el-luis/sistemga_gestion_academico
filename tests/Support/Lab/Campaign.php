<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

final class Campaign
{
    public static function requireEnabled(string $profile): never
    {
        // Deliberate non-configurable acceptance gate for SGA-01C.
        // APP_ENV, --force, an env boolean or a writable JSON cannot open it.
        // SGA-01D must establish OS egress, credential custody and read-only source
        // before an explicit, reviewed change enables ANY Laravel campaign.
        throw new Denied('CAMPAIGN_DISABLED_PENDING_01D');
    }
}
