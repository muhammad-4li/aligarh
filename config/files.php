<?php

/*
 * Uploaded files (photos and the school logo). Every file is listed in the central `files` table
 * with the school (tenant) it belongs to, and kept under tenants/{tenant}/... on the disk below.
 * See App\Services\Files\FileStore and docs/upgrade/DEPLOY.md ("File storage").
 */
return [
    /*
     * "files" keeps them on this server (storage/app/files). Set FILES_DISK=s3 and the AWS_* values
     * in .env to keep them in an S3 bucket, or any S3-compatible store (DigitalOcean Spaces,
     * Cloudflare R2, MinIO, ...) by also setting AWS_ENDPOINT.
     */
    'disk' => env('FILES_DISK', 'files'),

    /*
     * What may be uploaded. Sizes are in KB. Pictures are always checked by their content (not
     * their name), decoded and saved again, so anything hidden in them is dropped.
     */
    'limits' => [
        'photo' => ['max_kb' => (int) env('FILES_PHOTO_MAX_KB', 8192), 'mimes' => ['jpg', 'jpeg', 'png', 'webp']],
        'logo' => ['max_kb' => (int) env('FILES_LOGO_MAX_KB', 2048), 'mimes' => ['jpg', 'jpeg', 'png', 'webp']],
    ],

    /* A picture larger than this many pixels is refused before it is opened (40 MP, e.g. 8000 x 5000). */
    'max_pixels' => (int) env('FILES_MAX_PIXELS', 40_000_000),
];
