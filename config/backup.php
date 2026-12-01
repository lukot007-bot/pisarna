<?php

return [
    'path' => storage_path('app/backups'),
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),
    'password' => env('BACKUP_PASSWORD'),
    'alert_email' => env('BACKUP_ALERT_EMAIL'),

    's3' => [
        'enabled' => (bool) env('BACKUP_S3_ENABLED', false),
        'endpoint' => env('BACKUP_S3_ENDPOINT', 'https://s3.eu-central-1.amazonaws.com'),
        'region' => env('BACKUP_S3_REGION', 'eu-central-1'),
        'bucket' => env('BACKUP_S3_BUCKET'),
        'key' => env('BACKUP_S3_KEY'),
        'secret' => env('BACKUP_S3_SECRET'),
        'prefix' => env('BACKUP_S3_PREFIX', 'pisarna/'),
    ],
];
