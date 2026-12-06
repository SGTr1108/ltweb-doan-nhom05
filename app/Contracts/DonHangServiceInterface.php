<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\ExpiryResult;
use App\DTOs\VerifiedGatewayResult;
use App\Enums\TrangThaiDonHang;
use App\Models\ChiTietDon;
use App\Models\DonHang;
use App\Models\SanPham;
use App\Models\User;

interface DonHangServiceInterface
{
    // IC05 - Linh -> Sang
    public function chuyenTrangThai(
        DonHang $order,
        TrangThaiDonHang $new,
        User $actor,
        ?string $reason,
        string $eventKey
    ): DonHang;

    // IC07 - Linh -> Tram
    public function timChiTietDonDaHoanTat(
        User $user,
        SanPham $product
    ): ?ChiTietDon;

    // IC10 - Linh -> Luy
    public function huyDonHetHan(
        DonHang $order,
        VerifiedGatewayResult $result
    ): ExpiryResult;
}
