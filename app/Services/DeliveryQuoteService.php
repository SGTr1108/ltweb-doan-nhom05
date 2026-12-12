<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\CauHinhGiaoHang;
use App\Models\DiaChi;
use App\Models\KhuKyTucXa;
use App\Models\User;

class DeliveryQuoteService
{
    public function calculate(User $user, string $method, ?int $addressId = null, ?int $dormId = null): array
    {
        $config = CauHinhGiaoHang::find(1);

        if ($method === 'nhan_tai_cua_hang') {
            return [
                'hinh_thuc_nhan_hang' => 'nhan_tai_cua_hang',
                'phi_giao_hang' => 0,
                'khoang_cach_met' => 0,
                'dia_chi_snapshot' => $config?->dia_chi_cua_hang ?? 'LTW01 Student Bookstore',
                'phien_ban_cau_hinh' => $config?->phien_ban ?? 1,
                'het_han_luc' => now()->addMinutes(30)->toIso8601String(),
            ];
        }

        if ($method === 'giao_ky_tuc_xa') {
            $ktx = KhuKyTucXa::where('id', $dormId)->where('trang_thai', 1)->first();
            if (!$ktx) {
                throw new BusinessException('Khu ký túc xá không tồn tại hoặc tạm ngừng giao hàng.', 422);
            }

            return [
                'hinh_thuc_nhan_hang' => 'giao_ky_tuc_xa',
                'khu_ky_tuc_xa_id' => $ktx->id,
                'ten_khu_ky_tuc_xa' => $ktx->ten_khu,
                'phi_giao_hang' => (int) $ktx->phi_giao_hang,
                'khoang_cach_met' => null,
                'dia_chi_snapshot' => $ktx->dia_chi,
                'phien_ban_cau_hinh' => $config?->phien_ban ?? 1,
                'het_han_luc' => now()->addMinutes(30)->toIso8601String(),
            ];
        }

        if ($method === 'giao_ngoai_ky_tuc_xa') {
            if (!$config || !$config->bat_giao_hang_ngoai) {
                throw new BusinessException('Hiện tại cửa hàng tạm ngừng giao hàng ngoài ký túc xá.', 422);
            }

            $address = DiaChi::where('id', $addressId)->where('user_id', $user->id)->first();
            if (!$address) {
                throw new BusinessException('Địa chỉ nhận hàng không hợp lệ hoặc không thuộc quyền sở hữu của bạn.', 403);
            }

            if ($address->vi_do === null || $address->kinh_do === null || $config->vi_do_cua_hang === null || $config->kinh_do_cua_hang === null) {
                throw new BusinessException('Địa chỉ hoặc cửa hàng chưa có tọa độ để tính khoảng cách giao hàng.', 422);
            }

            $distanceMeters = $this->haversineMeters(
                (float) $config->vi_do_cua_hang,
                (float) $config->kinh_do_cua_hang,
                (float) $address->vi_do,
                (float) $address->kinh_do
            );

            if ($distanceMeters > (int) $config->khoang_cach_toi_da_met) {
                throw new BusinessException('Khoảng cách giao hàng vượt quá giới hạn tối đa cho phép.', 422);
            }

            $distanceKm = $distanceMeters / 1000;
            $rawFee = (int) $config->phi_co_ban + ((int) $config->don_gia_moi_km * $distanceKm);
            $fee = (int) max((int) $config->phi_toi_thieu, round($rawFee));

            return [
                'hinh_thuc_nhan_hang' => 'giao_ngoai_ky_tuc_xa',
                'dia_chi_id' => $address->id,
                'phi_giao_hang' => $fee,
                'khoang_cach_met' => $distanceMeters,
                'dia_chi_snapshot' => "{$address->dia_chi_chi_tiet}, {$address->phuong_xa}, {$address->tinh_thanh}",
                'phien_ban_cau_hinh' => (int) $config->phien_ban,
                'het_han_luc' => now()->addMinutes(30)->toIso8601String(),
            ];
        }

        throw new BusinessException('Hình thức nhận hàng không hợp lệ.', 422);
    }

    private function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);

        return (int) round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}
