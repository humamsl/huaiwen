<?php

/*
|--------------------------------------------------------------------------
| Administrator permissions
|--------------------------------------------------------------------------
| Each key is registered as a Gate ability (see AppServiceProvider).
| Roles store a subset of these keys. The "super-admin" role bypasses checks.
*/

return [
    'products.manage' => 'Manage products',
    'categories.manage' => 'Manage product categories',
    'specifications.manage' => 'Manage specification attributes',
    'serials.manage' => 'Manage serial numbers',
    'warranties.view' => 'View warranty records',
    'data.import' => 'Import serial numbers (Excel/CSV)',
    'data.export' => 'Export data (Excel/CSV)',
    'users.manage' => 'Manage administrators & roles',
    'logs.view' => 'View activity logs',
    'settings.manage' => 'Manage website & SEO settings',
];
