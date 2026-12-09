<?php

return [

    /*
    | Seconds to wait for a site to answer before the check counts as down.
    */
    'http_timeout' => (int) env('SITEWATCH_HTTP_TIMEOUT', 10),

    /*
    | A certificate that expires within this many days is flagged as expiring.
    */
    'ssl_warning_days' => (int) env('SITEWATCH_SSL_WARNING_DAYS', 14),

    /*
    | How often (hours) the SSL certificate is re-read for each site.
    */
    'ssl_refresh_hours' => 12,

    /*
    | Check results older than this are pruned by `model:prune`.
    */
    'keep_checks_days' => (int) env('SITEWATCH_KEEP_CHECKS_DAYS', 30),

    /*
    | Allowed check intervals, in minutes.
    */
    'intervals' => array_map('intval', explode(',', env('SITEWATCH_INTERVALS', '1,5,15,30,60'))),

    /*
    | Interval used when a new site doesn't specify one (must be in `intervals`).
    */
    'default_interval' => (int) env('SITEWATCH_DEFAULT_INTERVAL', 5),

    /*
    | How many sites one account may monitor.
    */
    'max_sites' => (int) env('SITEWATCH_MAX_SITES', 5),

    /*
    | Optional shared secret for GET /api/cron/run (leave empty to allow any caller —
    | the endpoint only checks sites that are already due, so extra calls are harmless).
    */
    'cron_token' => env('SITEWATCH_CRON_TOKEN'),

    /*
    | Where the React dashboard lives (used for email-verification redirects).
    */
    'frontend_url' => rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/'),

    'user_agent' => 'SiteWatch/1.0 (+https://github.com/Mokinho/sitewatch)',
];
