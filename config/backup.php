<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Database Backup
    |--------------------------------------------------------------------------
    |
    | Konfigurasi backup harian mysqldump. File disimpan relatif terhadap
    | storage/app. Retensi default 30 hari sesuai kebutuhan operasional.
    |
    */

    'path' => env('BACKUP_PATH', 'backups'),

    'retention_days' => max(1, (int) env('BACKUP_RETENTION_DAYS', 30)),

    'mysqldump' => env('DB_DUMP_BINARY', 'mysqldump'),

];
