<?php

return [
    // Secret the Claude teams use to read and write here (Authorization: Bearer ...). At least 32 characters.
    'team_token' => env('OPS_TEAM_TOKEN', ''),
    // The website this app is connected to, and the website's TEAM_REPORT_TOKEN (read numbers, send blog drafts).
    'website_url' => rtrim((string) env('WEBSITE_URL', ''), '/'),
    'website_token' => env('WEBSITE_TOKEN', ''),
    // Test copy only: a password for the whole app (user "headford"). Empty on the live app.
    'staging_password' => env('STAGING_PASSWORD', ''),
    // First admin login (must change the password at first login).
    'admin_email' => env('OPS_ADMIN_EMAIL', 'admin@headford-ops.local'),
];
