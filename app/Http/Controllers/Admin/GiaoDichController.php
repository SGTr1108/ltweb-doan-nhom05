<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\TrangThaiGiaoDich;
use App\Http\Controllers\Controller;
use App\Models\GiaoDichThanhToan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GiaoDichController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['q' => ['nullable', 'string'], 'trang_thai' => ['nullable', 'string', Rule::in(array_column(TrangThaiGiaoDich::cases(), 'value'))]]);
        $q = trim((string) $request->query('q', ''));
        $trangThai = $request->query('trang_thai');

        $giaoDichs = GiaoDichThanhToan::with(['donHang', 'hoanTiens'])
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $pattern = '%'.strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $sub->whereRaw("ma_giao_dich LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("ma_giao_dich_doi_tac LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('donHang', fn ($d) => $d->whereRaw("ma_don_hang LIKE ? ESCAPE '!'", [$pattern]));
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
        $giaoDich->load(['donHang.user', 'nguoiXacNhan', 'hoanTiens.nguoiYeuCau']);

        return view('admin.giao-dich.show', compact('giaoDich'));
    }
}
