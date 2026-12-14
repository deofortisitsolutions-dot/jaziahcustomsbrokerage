<?php

return [
    'admin' => ['*'],
    'operations' => ['dashboard.view', 'shipments.*', 'customs.*', 'containers.*', 'storage.*', 'documents.*', 'reports.view', 'reports.*', 'imports.*'],
    'customs_releasing' => ['dashboard.view', 'shipments.view', 'customs.*', 'containers.view', 'budgets.view', 'budgets.create', 'budgets.edit', 'rates.view', 'batches.*', 'expenses.view', 'storage.*', 'documents.*', 'reports.view', 'reports.*', 'imports.*'],
    'finance_billing' => ['dashboard.view', 'shipments.view', 'customs.view', 'budgets.view', 'budgets.approve', 'budgets.disburse', 'rates.view', 'batches.view', 'expenses.*', 'liquidations.*', 'deposits.*', 'billings.*', 'reports.*'],
    'viewer' => ['dashboard.view', 'shipments.view', 'customs.view', 'containers.view', 'budgets.view', 'storage.view', 'deposits.view', 'billings.view', 'reports.view'],
    'hr' => ['dashboard.view', 'hr.*'],
    'it' => ['dashboard.view', 'hr.*'],
];
