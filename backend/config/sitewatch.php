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
    'intervals' => [1, 5, 15, 30, 60],

    'user_agent' => 'SiteWatch/1.0 (+https://github.com/Mokinho/sitewatch)',
];
