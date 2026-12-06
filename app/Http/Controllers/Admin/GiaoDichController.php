<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\TrangThaiGiaoDich;
use App\Http\Controllers\Controller;
use App\Models\GiaoDichThanhToan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GiaoDichController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $trangThai = $request->query('trang_thai');

        $giaoDichs = GiaoDichThanhToan::with(['donHang', 'hoanTiens'])
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('ma_giao_dich_noi_bo', 'like', "%{$q}%")
                    ->orWhere('ma_giao_dich_doi_tac', 'like', "%{$q}%")
                    ->orWhereHas('donHang', fn ($d) => $d->where('ma_don_hang', 'like', "%{$q}%"));
            }))
            ->when(! empty($trangThai), fn ($query) => $query->where('trang_thai', $trangThai))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.giao-dich.index', [
            'giaoDichs' => $giaoDichs,
            'q' => $q,
            'trangThai' => $trangThai,
            'statuses' => TrangThaiGiaoDich::cases(),
        ]);
    }

    public function show(GiaoDichThanhToan $giaoDich): View
    {
        $giaoDich->load(['donHang.user', 'nguoiXacNhan', 'hoanTiens.nguoiTao']);

        return view('admin.giao-dich.show', compact('giaoDich'));
    }
}
