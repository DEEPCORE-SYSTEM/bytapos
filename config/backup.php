<?php

return [

    'backup' => [

        'name' => 'BytahexPOS',

        'source' => [

            'files' => [

                'include' => [
                    public_path('uploads'),
                    storage_path('app/facturacion'),
                    storage_path('app/private'),
                    base_path('.env'),
                ],

                'exclude' => [
                    base_path('vendor'),
                    base_path('node_modules'),
                ],

                'followLinks' => false,
                'ignore_unreadable_directories' => false,
                'relative_path' => '',
            ],

            'databases' => [
                'mysql',
            ],
        ],

        'gzip_database_dump' => false,

        'destination' => [

            'filename_prefix' => '',

            'disks' => [
                env('BACKUP_DISK', 'backups'),
            ],
        ],
    ],

    'notifications' => [

        'notifications' => [
            \Spatie\Backup\Notifications\Notifications\BackupHasFailed::class => ['mail'],
            \Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFound::class => ['mail'],
            \Spatie\Backup\Notifications\Notifications\CleanupHasFailed::class => ['mail'],
            \Spatie\Backup\Notifications\Notifications\BackupWasSuccessful::class => ['mail'],
            \Spatie\Backup\Notifications\Notifications\HealthyBackupWasFound::class => ['mail'],
            \Spatie\Backup\Notifications\Notifications\CleanupWasSuccessful::class => ['mail'],
        ],

        'notifiable' => \Spatie\Backup\Notifications\Notifiable::class,

        'mail' => [
            'to' => env('BACKUP_NOTIFICATION_EMAIL', env('MAIL_FROM_ADDRESS')),
        ],

        'slack' => [
            'webhook_url' => '',

            'channel' => null,

            'username' => null,

            'icon' => null,

        ],
    ],

    'monitorBackups' => [
        [
            'name' => config('app.name'),
            'disks' => [env('BACKUP_DISK', 'backups')],
            'newestBackupsShouldNotBeOlderThanDays' => 1,
            'storageUsedMayNotBeHigherThanMegabytes' => 5000,
        ],

    ],

    'cleanup' => [
        'strategy' => \Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy::class,

        'defaultStrategy' => [

            'keepAllBackupsForDays' => 7,

            'keepDailyBackupsForDays' => 16,

            'keepWeeklyBackupsForWeeks' => 8,

            'keepMonthlyBackupsForMonths' => 4,

            'keepYearlyBackupsForYears' => 2,

            'deleteOldestBackupsWhenUsingMoreMegabytesThan' => 5000,
        ],
    ],
];
