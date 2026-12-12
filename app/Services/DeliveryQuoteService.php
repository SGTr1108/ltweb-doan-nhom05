<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\GiaoHangServiceInterface;
use App\DTOs\DeliveryQuote;
use App\Enums\HinhThucNhanHang;
use App\Exceptions\BusinessException;
use App\Models\CauHinhGiaoHang;
use App\Models\KhuKyTucXa;
use App\Models\User;

class DeliveryQuoteService implements GiaoHangServiceInterface
{
    public function __construct(private RoutingDistance $routing) {}

    public function tinhPhi(User $user, HinhThucNhanHang $method, ?int $addressId, ?int $dormId): DeliveryQuote
    {
        abort_unless($user->dangHoatDong() && $user->laCustomer(), 403);
        $config = CauHinhGiaoHang::find(1);
        $fee = $distance = 0;
        $address = $dorm = null;

        if ($method === HinhThucNhanHang::GIAO_KY_TUC_XA) {
            $area = KhuKyTucXa::where('trang_thai', true)->find($dormId);
            if (! $area) {
                throw new BusinessException('Khu ký túc xá không khả dụng.', 'INVALID_DORM', 422);
            }
            $fee = (int) $area->phi_giao_hang;
            $distance = null;
            $dorm = $area->only(['id', 'ma_khu', 'ten_khu', 'dia_chi', 'phi_giao_hang']);
        } elseif ($method === HinhThucNhanHang::GIAO_NGOAI_KY_TUC_XA) {
            $destination = $user->diaChis()->find($addressId);
            if (! $destination) {
                throw new BusinessException('Địa chỉ không hợp lệ.', 'FORBIDDEN', 403);
            }
            if (! $config?->bat_giao_hang_ngoai) {
                throw new BusinessException('Tạm ngừng giao ngoài KTX.', 'DELIVERY_DISABLED', 422);
            }
            $from = [$config->vi_do_cua_hang, $config->kinh_do_cua_hang];
            $to = [$destination->vi_do, $destination->kinh_do];
            foreach ([$from, $to] as [$lat, $lng]) {
                if (! is_numeric($lat) || ! is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
                    throw new BusinessException('Cần tọa độ hợp lệ.', 'INVALID_COORDINATES', 422);
                }
            }
            $distance = $this->routing->metres($from, $to);
            if ($distance > min(10000, $config->khoang_cach_toi_da_met)) {
                throw new BusinessException('Vượt giới hạn giao hàng.', 'OUT_OF_RANGE', 422);
            }
            $fee = max($config->phi_toi_thieu, (int) round($config->phi_co_ban + $config->don_gia_moi_km * $distance / 1000));
            $address = $destination->only(['id', 'dia_chi_chi_tiet', 'phuong_xa', 'tinh_thanh', 'vi_do', 'kinh_do']);
        }

        $ttl = filter_var(config('bookstore.delivery.quote_ttl_minutes'), FILTER_VALIDATE_INT);
        abort_unless($ttl > 0, 503);

        return new DeliveryQuote($method, $fee, $distance, $address, $dorm, $config?->phien_ban,
            $config?->toArray(), now()->toImmutable()->addMinutes($ttl));
    }
}
