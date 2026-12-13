<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $allPermissions = Permission::pluck('id', 'slug');

        $roles = [
            'owner' => [
                'name' => 'Owner',
                'description' => 'Pemilik bisnis dengan kendali penuh.',
                'permissions' => array_keys($allPermissions->toArray()),
            ],

            'admin' => [
                'name' => 'Admin',
                'description' => 'Mengelola administrasi dan operasional bisnis.',
                'permissions' => [
                    'business.view',
                    'business.profile.view',
                    'business.profile.update',
                    'business.update',
                    'business.settings.manage',

                    'employees.view',
                    'employees.invite',
                    'employees.manage',

                    'roles.view',
                    'roles.manage',

                    'products.view',
                    'products.create',
                    'products.update',
                    'products.delete',

                    'categories.manage',

                    'inventory.view',
                    'inventory.adjust',
                    'inventory.audit',

                    'transactions.view',
                    'transactions.create',
                    'transactions.refund',

                    'finance.view',
                    'finance.manage',

                    'reports.view',

                    'customers.view',
                    'customers.manage',

                    'marketplace.manage',
                    'activity_logs.view',
                    'audit.approve',
                ],
            ],

            'manager' => [
                'name' => 'Manager',
                'description' => 'Mengelola kegiatan operasional bisnis.',
                'permissions' => [
                    'business.view',
                    'products.view',
                    'products.create',
                    'products.update',
                    'categories.manage',
                    'inventory.view',
                    'inventory.adjust',
                    'inventory.audit',
                    'transactions.view',
                    'transactions.create',
                    'finance.view',
                    'reports.view',
                    'customers.view',
                    'customers.manage',
                ],
            ],

            'cashier' => [
                'name' => 'Cashier',
                'description' => 'Mengelola transaksi penjualan.',
                'permissions' => [
                    'business.view',
                    'products.view',
                    'inventory.view',
                    'transactions.view',
                    'transactions.create',
                    'customers.view',
                ],
            ],

            'inventory_staff' => [
                'name' => 'Inventory Staff',
                'description' => 'Mengelola persediaan dan data produk.',
                'permissions' => [
                    'business.view',
                    'products.view',
                    'products.create',
                    'products.update',
                    'categories.manage',
                    'inventory.view',
                    'inventory.adjust',
                    'inventory.audit',
                ],
            ],

            'auditor' => [
                'name' => 'Auditor',
                'description' => 'Memeriksa persediaan dan laporan bisnis.',
                'permissions' => [
                    'business.view',
                    'products.view',
                    'inventory.view',
                    'inventory.audit',
                    'transactions.view',
                    'finance.view',
                    'reports.view',
                    'activity_logs.view',
                    'audit.approve',
                ],
            ],
        ];

        foreach ($roles as $slug => $data) {
            $role = Role::updateOrCreate(
                [
                    'business_id' => null,
                    'slug' => $slug,
                ],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'is_system' => true,
                ]
            );

            $permissionIds = collect($data['permissions'])
                ->map(fn ($permission) => $allPermissions[$permission] ?? null)
                ->filter()
                ->values()
                ->all();

            $role->permissions()->sync($permissionIds);
        }
    }
}
