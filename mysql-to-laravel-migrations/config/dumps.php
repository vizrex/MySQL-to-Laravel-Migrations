<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Temporary Database Connection
    |--------------------------------------------------------------------------
    |
    | The connection (see config/database.php) that uploaded dumps are imported
    | into. Every table in that database is dropped before and after each use,
    | so it must never point at a database holding data you care about.
    |
    */

    'connection' => env('TEMP_DB_CONNECTION', 'mysql_temp'),

    /*
    |--------------------------------------------------------------------------
    | Upload Limits
    |--------------------------------------------------------------------------
    |
    | The largest dump file accepted, in kilobytes. PHP's upload_max_filesize
    | and post_max_size settings must allow at least this much.
    |
    */

    'max_upload_kilobytes' => (int) env('DUMP_MAX_UPLOAD_KB', 10240),

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | Uploaded dumps older than this many hours are deleted the next time
    | anyone uploads a file.
    |
    */

    'retention_hours' => 24,

];
