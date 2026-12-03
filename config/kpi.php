<?php

return [
    // Shown next to money values. Metrics are stored without a currency.
    'currency' => env('KPI_CURRENCY', 'USD'),

    // A breach this far past its threshold (0.5 = 50%) is raised to critical.
    'critical_deviation' => 0.5,

    // Bearer token for POST /api/v1/metrics. Empty means the endpoint is closed.
    'ingest_token' => env('KPI_INGEST_TOKEN'),
    'max_ingest_rows' => 500,

    // Used when a campaign has no notify_email. Comma separated.
    'default_recipients' => array_values(array_filter(array_map('trim', explode(',', (string) env('KPI_ALERT_EMAILS', ''))))),

    // Days of history on the trend chart.
    'chart_days' => 30,
];
