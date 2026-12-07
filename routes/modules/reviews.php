<?php

use App\Http\Controllers\Catalog\ProductDetailController;
use App\Http\Controllers\Review\ReviewController;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/san-pham', [ProductDetailController::class, 'index'])->name('products.index');
Route::get('/san-pham/{slug}', [ProductDetailController::class, 'show'])->name('products.show');

// Nút hỗ trợ test nhanh luồng mua hàng hoàn tất để mở khóa form đánh giá (TR13)
Route::middleware('auth')->post('/san-pham/{sanPham}/gia-lap-mua-hang', function (Request $request, SanPham $sanPham) {
    $user = $request->user();
    $idempotencyKey = (string) Str::uuid();

    $donHangId = DB::table('don_hang')->insertGetId([
        'user_id' => $user->id,
        'ma_don_hang' => 'DH-TEST-' . strtoupper(Str::random(6)),
        'idempotency_key' => $idempotencyKey,
        'request_hash' => hash('sha256', $idempotencyKey),
        'ten_nguoi_nhan' => $user->name,
        'so_dien_thoai_nhan' => $user->so_dien_thoai ?? '0901234567',
        'hinh_thuc_nhan_hang' => 'nhan_tai_cua_hang',
        'dia_chi_nhan_snapshot' => 'Nhận tại quầy Student Bookstore',
        'tong_tien_hang' => $sanPham->gia_ban,
        'giam_gia_phan_tram' => 0,
        'giam_gia_co_dinh' => 0,
        'tong_giam_gia' => 0,
        'phi_giao_hang' => 0,
        'tong_thanh_toan' => $sanPham->gia_ban,
        'trang_thai' => 'hoan_tat',
        'phuong_thuc_thanh_toan' => 'cod',
        'trang_thai_thanh_toan' => 'da_thanh_toan',
        'hoan_tat_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('chi_tiet_don')->insert([
        'don_hang_id' => $donHangId,
        'san_pham_id' => $sanPham->id,
        'ten_san_pham_snapshot' => $sanPham->ten,
        'don_gia' => $sanPham->gia_ban,
        'so_luong' => 1,
        'thanh_tien' => $sanPham->gia_ban,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return back()->with('success', 'Đã ghi nhận đơn hàng hoàn tất! Bây giờ bạn có thể gửi đánh giá cho sản phẩm này.');
})->name('products.simulate_purchase');

Route::prefix('api/v1')->group(function () {
    Route::get('/san-pham/{sanPham}/danh-gia', [ReviewController::class, 'index']);

    Route::middleware('auth')->group(function () {
        Route::post('/san-pham/{sanPham}/danh-gia', [ReviewController::class, 'store']);
        Route::patch('/danh-gia/{danhGia}', [ReviewController::class, 'update']);
    });
});