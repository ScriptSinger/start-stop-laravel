<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    // Новые фото можно переключить отдельно; старые — только после сверки копии.
    'product_upload_disk' => env('PRODUCT_IMAGE_UPLOAD_DISK', 'public'),
    'product_legacy_disk' => env('PRODUCT_IMAGE_LEGACY_DISK', 'public'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        'media' => [
            'driver' => 's3',
            'key' => env('MEDIA_S3_ACCESS_KEY_ID'),
            'secret' => env('MEDIA_S3_SECRET_ACCESS_KEY'),
            'region' => env('MEDIA_S3_REGION', 'ru-central1'),
            'bucket' => env('MEDIA_S3_BUCKET'),
            'endpoint' => env('MEDIA_S3_ENDPOINT', 'https://storage.yandexcloud.net'),
            'url' => env('MEDIA_S3_URL'),
            'use_path_style_endpoint' => true,
            // Публичное чтение медиа задаётся политикой бакета, ACL объектов остаётся private.
            'visibility' => 'private',
            'throw' => true,
        ],

        // Отдельный бакет с файлом выгрузки для автозагрузки Авито (avito:export --disk=avito).
        'avito' => [
            'driver' => 's3',
            'key' => env('AVITO_S3_ACCESS_KEY_ID'),
            'secret' => env('AVITO_S3_SECRET_ACCESS_KEY'),
            'region' => env('AVITO_S3_REGION', 'ru-central1'),
            'bucket' => env('AVITO_S3_BUCKET'),
            'endpoint' => env('AVITO_S3_ENDPOINT', 'https://storage.yandexcloud.net'),
            'url' => env('AVITO_S3_URL'),
            'use_path_style_endpoint' => true,
            // Публичное чтение задаётся настройкой бакета, ACL объектов остаётся private.
            'visibility' => 'private',
            'throw' => true,
        ],

        'onec' => [
            'driver' => 's3',
            'key' => env('ONEC_S3_ACCESS_KEY_ID'),
            'secret' => env('ONEC_S3_SECRET_ACCESS_KEY'),
            'region' => env('ONEC_S3_REGION', 'ru-central1'),
            'bucket' => env('ONEC_S3_BUCKET', '1cproductstorage'),
            'endpoint' => env('ONEC_S3_ENDPOINT', 'https://storage.yandexcloud.net'),
            'use_path_style_endpoint' => true,
            'throw' => true,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
