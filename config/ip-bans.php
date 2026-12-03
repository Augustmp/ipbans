<?php

return [
    // Comma-separated IPs / CIDR ranges that can never be blocked.
    'whitelist' => env('IPBANS_WHITELIST', ''),
    'email_enabled' => (bool) env('IPBANS_EMAIL_ENABLED', true),
    'discord_webhook' => env('IPBANS_DISCORD_WEBHOOK', ''),
];
