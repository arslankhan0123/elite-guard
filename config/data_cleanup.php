<?php

/*
|--------------------------------------------------------------------------
| Data cleanup targets  (used by: php artisan data:cleanup)
|--------------------------------------------------------------------------
| Every target is cleaned in EVERY tenant database. To clean another table later,
| just add one more entry here - no code change needed.
|
|   type         : 'trash' for the Trash cleanup, otherwise omit (plain table cleanup)
|   table        : table name inside the tenant database
|   date_column  : column that holds the record date
|   keep_months  : rows newer than this many months are kept, older ones are deleted
|   label        : name shown in the output
*/

return [

    'targets' => [

        'notifications' => [
            'label'       => 'Admin notifications',
            'table'       => 'admin_notifications',
            'date_column' => 'created_at',
            'keep_months' => 2,
        ],

        // Trash: records deleted more than keep_months ago are removed for good, together with
        // their child tables and uploaded files (rules of config/trash.php). Files that any other
        // record / tenant still uses are kept.
        'trash' => [
            'type'        => 'trash',
            'label'       => 'Trash records (permanently deleted)',
            'keep_months' => 2,
        ],

        // Example (not active):
        // 'failed-jobs' => [
        //     'label'       => 'Failed jobs',
        //     'table'       => 'failed_jobs',
        //     'date_column' => 'failed_at',
        //     'keep_months' => 1,
        // ],
    ],

];
