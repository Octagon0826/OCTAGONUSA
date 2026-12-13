<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [

            // Business
            ['name' => 'View Business', 'slug' => 'business.view', 'module' => 'business'],
            ['name' => 'Update Business', 'slug' => 'business.update', 'module' => 'business'],
            ['name' => 'Manage Business Settings', 'slug' => 'business.settings.manage', 'module' => 'business'],

            // Business Profile
            ['name' => 'View Business Profile', 'slug' => 'business.profile.view', 'module' => 'business'],
            ['name' => 'Update Business Profile', 'slug' => 'business.profile.update', 'module' => 'business'],

            // Employees
            ['name' => 'View Employees', 'slug' => 'employees.view', 'module' => 'employees'],
            ['name' => 'Invite Employees', 'slug' => 'employees.invite', 'module' => 'employees'],
            ['name' => 'Manage Employees', 'slug' => 'employees.manage', 'module' => 'employees'],

            // Roles
            ['name' => 'View Roles', 'slug' => 'roles.view', 'module' => 'roles'],
            ['name' => 'Manage Roles', 'slug' => 'roles.manage', 'module' => 'roles'],

            // Products
            ['name' => 'View Products', 'slug' => 'products.view', 'module' => 'products'],
            ['name' => 'Create Products', 'slug' => 'products.create', 'module' => 'products'],
            ['name' => 'Update Products', 'slug' => 'products.update', 'module' => 'products'],
            ['name' => 'Delete Products', 'slug' => 'products.delete', 'module' => 'products'],

            // Categories
            ['name' => 'Manage Categories', 'slug' => 'categories.manage', 'module' => 'categories'],

            // Inventory
            ['name' => 'View Inventory', 'slug' => 'inventory.view', 'module' => 'inventory'],
            ['name' => 'Adjust Inventory', 'slug' => 'inventory.adjust', 'module' => 'inventory'],
            ['name' => 'Audit Inventory', 'slug' => 'inventory.audit', 'module' => 'inventory'],

            // Transactions
            ['name' => 'View Transactions', 'slug' => 'transactions.view', 'module' => 'transactions'],
            ['name' => 'Create Transactions', 'slug' => 'transactions.create', 'module' => 'transactions'],
            ['name' => 'Refund Transactions', 'slug' => 'transactions.refund', 'module' => 'transactions'],

            // Finance
            ['name' => 'View Finance', 'slug' => 'finance.view', 'module' => 'finance'],
            ['name' => 'Manage Finance', 'slug' => 'finance.manage', 'module' => 'finance'],

            // Reports
            ['name' => 'View Reports', 'slug' => 'reports.view', 'module' => 'reports'],

            // Customers
            ['name' => 'View Customers', 'slug' => 'customers.view', 'module' => 'customers'],
            ['name' => 'Manage Customers', 'slug' => 'customers.manage', 'module' => 'customers'],

            // Marketplace
            ['name' => 'Manage Marketplace', 'slug' => 'marketplace.manage', 'module' => 'marketplace'],

            // Audit & Activity Logs
            ['name' => 'View Activity Logs', 'slug' => 'activity_logs.view', 'module' => 'audit'],
            ['name' => 'Approve Audit Adjustments', 'slug' => 'audit.approve', 'module' => 'audit'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['slug' => $permission['slug']],
                $permission
            );
        }
    }
}
