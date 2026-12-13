<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Business\BusinessController;
use App\Http\Controllers\Business\BusinessProfileController;
use App\Http\Controllers\Business\EmployeeController;
use App\Http\Controllers\Business\InvitationController;
use App\Http\Controllers\Business\WorkspaceController;
use App\Http\Controllers\Business\RoleManagementController;
use App\Http\Controllers\Business\ActivityLogController;
use App\Http\Controllers\Business\ProductController;
use App\Http\Controllers\Business\CategoryController;
use App\Http\Controllers\Business\InventoryController;
use App\Http\Controllers\Business\TransactionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Business\ReportController;


/*
|--------------------------------------------------------------------------
| Halaman Utama
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/workspace');


/*
|--------------------------------------------------------------------------
| Authentication - Guest
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.store');

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.store');

});


/*
|--------------------------------------------------------------------------
| Business Invitations - Public
|--------------------------------------------------------------------------
*/

Route::get('/invitations/{token}', [InvitationController::class, 'show'])
    ->name('invitations.show');


/*
|--------------------------------------------------------------------------
| Authentication - User Login
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');


    /*
    |--------------------------------------------------------------------------
    | Workspace
    |--------------------------------------------------------------------------
    */

    Route::get('/workspace', [WorkspaceController::class, 'index'])
        ->name('business.dashboard');

    Route::get('/workspace/businesses/create', [BusinessController::class, 'create'])
        ->name('business.create');

    Route::post('/workspace/businesses', [BusinessController::class, 'store'])
        ->name('business.store');

    Route::post('/workspace/switch/{business:slug}', [WorkspaceController::class, 'switch'])
        ->name('business.switch');

    Route::get('/workspace/{business:slug}', [WorkspaceController::class, 'show'])
        ->middleware('business.access')
        ->name('business.workspace');


    /*
    |--------------------------------------------------------------------------
    | Penerimaan Undangan
    |--------------------------------------------------------------------------
    */

    Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])
        ->name('invitations.accept');


    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');

    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');


    /*
    |--------------------------------------------------------------------------
    | Business Workspace Features
    |--------------------------------------------------------------------------
    */

    Route::middleware('business.access')
        ->prefix('/workspace/{business:slug}')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | Business Profile
            |--------------------------------------------------------------------------
            */

            Route::get('/profile', [BusinessProfileController::class, 'edit'])
                ->middleware('business.permission:business.profile.view')
                ->name('business.profile.edit');

            Route::put('/profile', [BusinessProfileController::class, 'update'])
                ->middleware('business.permission:business.profile.update')
                ->name('business.profile.update');


            /*
            |--------------------------------------------------------------------------
            | Employee Management
            |--------------------------------------------------------------------------
            */

            Route::get('/employees', [EmployeeController::class, 'index'])
                ->middleware('business.permission:employees.view')
                ->name('business.employees.index');

            Route::post('/employees/invitations', [InvitationController::class, 'store'])
                ->middleware('business.permission:employees.invite')
                ->name('business.employees.invite');

            Route::delete('/employees/invitations/{invitation}', [InvitationController::class, 'revoke'])
                ->middleware('business.permission:employees.invite')
                ->name('business.employees.invitations.revoke');

            Route::post('/employees/invitations/{invitation}/resend', [InvitationController::class, 'resend'])
                ->middleware('business.permission:employees.invite')
                ->name('business.employees.invitations.resend');

            Route::patch('/employees/{user}/role', [EmployeeController::class, 'updateRole'])
                ->middleware('business.permission:employees.manage')
                ->name('business.employees.role');

            Route::patch('/employees/{user}/deactivate', [EmployeeController::class, 'deactivate'])
                ->middleware('business.permission:employees.manage')
                ->name('business.employees.deactivate');


            /*
            |--------------------------------------------------------------------------
            | Role Management
            |--------------------------------------------------------------------------
            */

            Route::prefix('/roles')
                ->name('business.roles.')
                ->group(function () {

                    Route::get('/', [RoleManagementController::class, 'index'])
                        ->middleware('business.permission:roles.view')
                        ->name('index');

                    Route::get('/create', [RoleManagementController::class, 'create'])
                        ->middleware('business.permission:roles.manage')
                        ->name('create');

                    Route::post('/', [RoleManagementController::class, 'store'])
                        ->middleware('business.permission:roles.manage')
                        ->name('store');

                    Route::get('/{role}/edit', [RoleManagementController::class, 'edit'])
                        ->middleware('business.permission:roles.manage')
                        ->name('edit');

                    Route::put('/{role}', [RoleManagementController::class, 'update'])
                        ->middleware('business.permission:roles.manage')
                        ->name('update');

                    Route::delete('/{role}', [RoleManagementController::class, 'destroy'])
                        ->middleware('business.permission:roles.manage')
                        ->name('destroy');

                });


            /*
            |--------------------------------------------------------------------------
            | Products
            |--------------------------------------------------------------------------
            */

            Route::get('/products', [ProductController::class, 'index'])
                ->middleware('business.permission:products.view')
                ->name('business.products.index');

            Route::get('/products/create', [ProductController::class, 'create'])
                ->middleware('business.permission:products.create')
                ->name('business.products.create');

            Route::post('/products', [ProductController::class, 'store'])
                ->middleware('business.permission:products.create')
                ->name('business.products.store');

            Route::get('/products/{product}/edit', [ProductController::class, 'edit'])
                ->middleware('business.permission:products.update')
                ->name('business.products.edit');

            Route::put('/products/{product}', [ProductController::class, 'update'])
                ->middleware('business.permission:products.update')
                ->name('business.products.update');

            Route::delete('/products/{product}', [ProductController::class, 'destroy'])
                ->middleware('business.permission:products.delete')
                ->name('business.products.destroy');


            /*
            |--------------------------------------------------------------------------
            | Categories
            |--------------------------------------------------------------------------
            */

            Route::get('/categories', [CategoryController::class, 'index'])
                ->middleware('business.permission:categories.manage')
                ->name('business.categories.index');

            Route::post('/categories', [CategoryController::class, 'store'])
                ->middleware('business.permission:categories.manage')
                ->name('business.categories.store');

            Route::put('/categories/{category}', [CategoryController::class, 'update'])
                ->middleware('business.permission:categories.manage')
                ->name('business.categories.update');

            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
                ->middleware('business.permission:categories.manage')
                ->name('business.categories.destroy');


            /*
            |--------------------------------------------------------------------------
            | Inventory
            |--------------------------------------------------------------------------
            */

            Route::prefix('/inventory')
                ->name('business.inventory.')
                ->middleware('business.permission:inventory.view')
                ->controller(InventoryController::class)
                ->group(function () {

                    // Menampilkan inventaris
                    Route::get('/', 'index')
                        ->name('index');

                    // Pengelolaan stok
                    Route::middleware('business.permission:inventory.adjust')
                        ->group(function () {

                            Route::post('/opening', 'opening')
                                ->name('opening');

                            Route::post('/stock-in', 'stockIn')
                                ->name('stock-in');

                            Route::post('/stock-out', 'stockOut')
                                ->name('stock-out');

                            Route::post('/adjust', 'adjust')
                                ->name('adjust');

                        });

                });


            
/*
|--------------------------------------------------------------------------
| Stock Audits
|--------------------------------------------------------------------------
*/

Route::prefix('/stock-audits')
    ->name('business.stock-audits.')
    ->middleware('business.permission:inventory.audit')
    ->controller(\App\Http\Controllers\Business\StockAuditController::class)
    ->group(function () {

        // Daftar audit.
        Route::get('/', 'index')
            ->name('index');

        // Form audit baru.
        Route::get('/create', 'create')
            ->name('create');

        // Membuat audit.
        Route::post('/', 'store')
            ->name('store');

        // Detail audit.
        Route::get('/{stockAudit}', 'show')
            ->whereNumber('stockAudit')
            ->name('show');

        // Menyimpan hitungan fisik.
        Route::put('/{stockAudit}/items/{item}', 'updateCount')
            ->whereNumber('stockAudit')
            ->whereNumber('item')
            ->name('items.update');

        // Mengirim audit untuk persetujuan.
        Route::post('/{stockAudit}/submit', 'submit')
            ->whereNumber('stockAudit')
            ->name('submit');

        // Membatalkan audit.
        Route::post('/{stockAudit}/cancel', 'cancel')
            ->whereNumber('stockAudit')
            ->name('cancel');

        // Persetujuan audit hanya untuk pemilik permission approve.
        Route::post('/{stockAudit}/approve', 'approve')
            ->whereNumber('stockAudit')
            ->middleware('business.permission:audit.approve')
            ->name('approve');
    });


            /*
            |--------------------------------------------------------------------------
            | Transactions & POS
            |--------------------------------------------------------------------------
            */

            Route::prefix('/transactions')
                ->name('business.transactions.')
                ->controller(TransactionController::class)
                ->group(function () {

                    Route::get('/', 'index')
                        ->middleware('business.permission:transactions.view')
                        ->name('index');

                    Route::post('/', 'store')
                        ->middleware('business.permission:transactions.create')
                        ->name('store');

                    Route::get('/{transaction}', 'show')
                        ->whereNumber('transaction')
                        ->middleware('business.permission:transactions.view')
                        ->name('show');

                });

            Route::get('/pos', [TransactionController::class, 'pos'])
                ->middleware('business.permission:transactions.create')
                ->name('business.transactions.pos');


            
            
            /*
            |--------------------------------------------------------------------------
            | Finance
            |--------------------------------------------------------------------------
            */

            Route::get('/finance', [\App\Http\Controllers\Business\FinanceController::class, 'index'])
                ->middleware('business.permission:finance.view')
                ->name('business.finance.index');


            /*
            |--------------------------------------------------------------------------
            | Reports
            |--------------------------------------------------------------------------
            */

            Route::get('/reports', [ReportController::class, 'index'])
                ->middleware('business.permission:reports.view')
                ->name('business.reports.index');


            Route::prefix('/expenses')
                ->name('business.expenses.')
                ->middleware('business.permission:finance.manage')
                ->controller(\App\Http\Controllers\Business\ExpenseController::class)
                ->group(function () {
                    Route::post('/', 'store')->name('store');

                    Route::put('/{expense}', 'update')
                        ->whereNumber('expense')
                        ->name('update');

                    Route::delete('/{expense}', 'destroy')
                        ->whereNumber('expense')
                        ->name('destroy');
                });

            Route::prefix('/expenses')
                ->name('business.expenses.')
                ->middleware('business.permission:finance.manage')
                ->controller(\App\Http\Controllers\Business\ExpenseController::class)
                ->group(function () {
                    Route::post('/', 'store')->name('store');

                    Route::put('/{expense}', 'update')
                        ->whereNumber('expense')
                        ->name('update');

                    Route::delete('/{expense}', 'destroy')
                        ->whereNumber('expense')
                        ->name('destroy');
                });

            Route::prefix('/expense-categories')
                ->name('business.expense-categories.')
                ->middleware('business.permission:finance.manage')
                ->controller(\App\Http\Controllers\Business\ExpenseCategoryController::class)
                ->group(function () {
                    Route::post('/', 'store')->name('store');

                    Route::put('/{expenseCategory}', 'update')
                        ->whereNumber('expenseCategory')
                        ->name('update');

                    Route::delete('/{expenseCategory}', 'destroy')
                        ->whereNumber('expenseCategory')
                        ->name('destroy');
                });

            /*
            |--------------------------------------------------------------------------
            | Activity Logs
            |--------------------------------------------------------------------------
            */

            Route::get('/activity-logs', [ActivityLogController::class, 'index'])
                ->middleware('business.permission:activity_logs.view')
                ->name('business.activity-logs.index');

        });

});
