<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\WarrantyCheckController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/category/{category:slug}', [ProductController::class, 'category'])->name('products.category');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');

Route::get('/warranty-check', [WarrantyCheckController::class, 'show'])->name('warranty.show');
Route::post('/warranty-check', [WarrantyCheckController::class, 'check'])
    ->middleware('throttle:warranty-check')->name('warranty.check');

Route::get('/about-us', [PageController::class, 'about'])->name('about');
Route::get('/contact-us', [PageController::class, 'contact'])->name('contact');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

/*
|--------------------------------------------------------------------------
| Administrator area (/admin)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\Auth\LoginController::class, 'create'])->name('login');
        Route::post('login', [Admin\Auth\LoginController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [Admin\Auth\LoginController::class, 'destroy'])->name('logout');

        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [Admin\ProfileController::class, 'password'])->name('profile.password');

        Route::middleware('can:products.manage')->group(function () {
            Route::resource('products', Admin\ProductController::class);
        });

        Route::middleware('can:categories.manage')->group(function () {
            Route::resource('categories', Admin\CategoryController::class)->except('show')
                ->parameters(['categories' => 'category']);
        });

        Route::middleware('can:specifications.manage')->group(function () {
            Route::resource('specifications', Admin\SpecificationAttributeController::class)->except('show')
                ->parameters(['specifications' => 'specification']);
        });

        Route::middleware('can:serials.manage')->group(function () {
            Route::resource('serial-numbers', Admin\SerialNumberController::class)
                ->parameters(['serial-numbers' => 'serialNumber']);
        });

        Route::middleware('can:warranties.view')->group(function () {
            Route::get('warranties', [Admin\WarrantyController::class, 'index'])->name('warranties.index');
            Route::get('warranties/{serialNumber}', [Admin\WarrantyController::class, 'show'])->name('warranties.show');
        });

        Route::get('import-export', [Admin\ImportExportController::class, 'index'])->name('import-export.index');
        Route::middleware('can:data.import')->group(function () {
            Route::post('import-export/serials', [Admin\ImportExportController::class, 'importSerials'])
                ->middleware('throttle:admin-import')->name('import-export.import');
            Route::get('import-export/template/{format}', [Admin\ImportExportController::class, 'template'])
                ->whereIn('format', ['xlsx', 'csv'])->name('import-export.template');
        });
        Route::middleware('can:data.export')->group(function () {
            Route::get('import-export/export/serials', [Admin\ImportExportController::class, 'exportSerials'])->name('import-export.export-serials');
            Route::get('import-export/export/products', [Admin\ImportExportController::class, 'exportProducts'])->name('import-export.export-products');
        });

        Route::middleware('can:users.manage')->group(function () {
            Route::resource('users', Admin\UserController::class)->except('show');
            Route::resource('roles', Admin\RoleController::class)->except('show');
        });

        Route::get('activity-logs', [Admin\ActivityLogController::class, 'index'])
            ->middleware('can:logs.view')->name('activity-logs.index');

        Route::middleware('can:settings.manage')->group(function () {
            Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::get('seo', [Admin\SeoSettingController::class, 'edit'])->name('seo.edit');
            Route::put('seo', [Admin\SeoSettingController::class, 'update'])->name('seo.update');
        });
    });
});
