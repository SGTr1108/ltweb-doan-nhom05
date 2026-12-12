<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'ten' => $this->ten,
            'slug' => $this->slug,
            'gia_ban' => $this->gia_ban,
            'hinh_anh' => filled($this->hinh_anh) ? asset('storage/'.$this->hinh_anh) : null,
            'con_hang' => $this->so_luong_ton > 0,
            'rating' => $this->danh_gias_count ? (float) $this->danh_gias_avg_so_sao : null,
            'count' => (int) $this->danh_gias_count,
        ];

        if ($this->relationLoaded('hocPhans')) {
            $data += $this->resource->only(['mo_ta', 'tac_gia', 'nha_xuat_ban', 'ma_san_pham', 'danh_muc_id']);
            $data['hoc_phan'] = $this->hocPhans->map->only(['ma_hoc_phan', 'ten']);
        }

        return $data;
    }
}
