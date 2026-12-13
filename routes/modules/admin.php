<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\CauHinhGiaoHangController;
use App\Http\Controllers\Admin\DanhMucController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonHangController;
use App\Http\Controllers\Admin\GiaoDichController;
use App\Http\Controllers\Admin\HocPhanController;
use App\Http\Controllers\Admin\KhuKyTucXaController;
use App\Http\Controllers\Admin\MaGiamGiaController;
use App\Http\Controllers\Admin\SanPhamController;
use App\Http\Controllers\Admin\ThongKeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Administration - Sang
|--------------------------------------------------------------------------
| PG19-PG42, API13
| Middleware: auth, active, admin.
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::view('doi-mat-khau', 'admin.password')->name('password');

        Route::resource('danh-muc', DanhMucController::class)
            ->parameters(['danh-muc' => 'danhMuc'])
            ->except(['show']);

        Route::resource('hoc-phan', HocPhanController::class)
            ->parameters(['hoc-phan' => 'hocPhan'])
            ->except(['show']);

        Route::post('san-pham/{sanPham}/ton-kho', [SanPhamController::class, 'adjustStock'])
            ->name('san-pham.ton-kho');
        Route::resource('san-pham', SanPhamController::class)
            ->parameters(['san-pham' => 'sanPham'])
            ->except(['show']);

        Route::patch('ma-giam-gia/{maGiamGia}/trang-thai', [MaGiamGiaController::class, 'toggle'])
            ->name('ma-giam-gia.toggle');
        Route::resource('ma-giam-gia', MaGiamGiaController::class)
            ->parameters(['ma-giam-gia' => 'maGiamGia'])
            ->except(['show']);

        Route::resource('khu-ky-tuc-xa', KhuKyTucXaController::class)
            ->parameters(['khu-ky-tuc-xa' => 'khuKyTucXa'])
            ->except(['show']);

        Route::get('cau-hinh-giao-hang', [CauHinhGiaoHangController::class, 'edit'])
            ->name('cau-hinh-giao-hang.index');
        Route::put('cau-hinh-giao-hang', [CauHinhGiaoHangController::class, 'update'])
            ->name('cau-hinh-giao-hang.update');

        Route::get('don-hang', [DonHangController::class, 'index'])->name('don-hang.index');
        Route::get('don-hang/{donHang}', [DonHangController::class, 'show'])->name('don-hang.show');
        Route::post('don-hang/{donHang}/tra-hang', [DonHangController::class, 'returned'])->name('don-hang.return');
        Route::patch('don-hang/{donHang}/trang-thai', [DonHangController::class, 'updateStatus'])
            ->name('don-hang.trang-thai');

        Route::get('giao-dich', [GiaoDichController::class, 'index'])->name('giao-dich.index');
        Route::get('giao-dich/{giaoDich}', [GiaoDichController::class, 'show'])->name('giao-dich.show');

        Route::prefix('thong-ke')->name('thong-ke.')->group(function () {
            Route::get('doanh-thu', [ThongKeController::class, 'doanhThu'])->name('doanh-thu');
            Route::get('ban-chay', [ThongKeController::class, 'banChay'])->name('ban-chay');
            Route::get('ton-kho-thap', [ThongKeController::class, 'tonKhoThap'])->name('ton-kho-thap');
        });
    });

Route::get('/api/v1/admin/thong-ke', [ThongKeController::class, 'apiIndex'])
    ->middleware(['auth', 'active', 'admin', 'throttle:api-read'])
    ->name('api.admin.thong-ke');
