<?php

/*
 * Only what differs from the default. The rest comes from the package.
 */
return [

    /*
     * Every upload in the admin panel comes through here first, so this is the
     * limit of the largest one: a 1 GB video. Each field has its own, lower limit.
     *
     * PHP and the web server have limits too, and the lowest one counts:
     *   php.ini: upload_max_filesize = 1024M, post_max_size = 1100M
     *   Nginx:   client_max_body_size 1100M;
     */
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'max:1048576'], // KB
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 120, // minutes, for 1 GB on slow internet
        'cleanup' => true,
    ],

];
