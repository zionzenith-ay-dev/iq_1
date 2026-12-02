<?php
/**
 * IQSkool — where files live. Local folders under storage/ for logs, outgoing mail and SMS in development, caches and
 * offline content packs; object storage (S3-compatible) for media and private uploads in production. Credentials come
 * from the environment only. Spec: docs/DATABASE.md §11 · docs/deployment.md
 */
declare(strict_types=1);

return [
    'local' => [
        'logs' => 'storage/logs',
        'mail' => 'storage/mail',      // MAIL_DRIVER=log writes .eml files here
        'sms' => 'storage/sms',        // SMS_DRIVER=log writes messages here
        'cache' => 'storage/cache',
        'packs' => 'storage/packs',    // signed offline content packs (scripts/build-content-packs.php)
    ],
    'object' => [
        'driver' => env('STORAGE_DRIVER', 'local'),            // local | s3
        'endpoint' => env('STORAGE_ENDPOINT', ''),             // S3-compatible endpoint (any region or provider)
        'region' => env('STORAGE_REGION', 'eu-west-2'),
        'media_bucket' => env('STORAGE_MEDIA_BUCKET', 'iqs-media-local'),       // public via CDN; signed URLs for premium
        'private_bucket' => env('STORAGE_PRIVATE_BUCKET', 'iqs-private-local'), // submissions and lab runs; encrypted
        'key' => env('STORAGE_KEY', ''),
        'secret' => env('STORAGE_SECRET', ''),
        'signed_url_minutes' => 15,
    ],
];
