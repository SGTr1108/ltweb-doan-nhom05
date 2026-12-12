<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Contracts\DonHangServiceInterface;
use App\Enums\TrangThaiDonHang;
use App\Enums\TrangThaiThanhToan;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\DonHang;
use App\Models\LichSuTrangThaiDon;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DonHangController extends Controller
{
    /** @var array<string, list<string>> */
    private const ALLOWED_TRANSITIONS = [
        'cho_xac_nhan' => ['dang_chuan_bi', 'da_huy'],
        'dang_chuan_bi' => ['san_sang', 'dang_giao', 'da_huy'],
        'san_sang' => ['hoan_tat', 'da_huy'],
        'dang_giao' => ['hoan_tat', 'da_huy'],
        'hoan_tat' => [],
        'da_huy' => [],
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $trangThai = $request->query('trang_thai');

        $donHangs = DonHang::with(['user', 'khuKyTucXa'])
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('ma_don_hang', 'like', "%{$q}%")
                    ->orWhere('ten_nguoi_nhan', 'like', "%{$q}%")
                    ->orWhere('so_dien_thoai_nhan', 'like', "%{$q}%");
            }))
            ->when(! empty($trangThai), fn ($query) => $query->where('trang_thai', $trangThai))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.don-hang.index', [
            'donHangs' => $donHangs,
            'q' => $q,
            'trangThai' => $trangThai,
            'statuses' => TrangThaiDonHang::cases(),
        ]);
    }

    public function show(DonHang $donHang): View
    {
        $donHang->load([
            'user',
            'khuKyTucXa',
            'chiTiets.sanPham',
            'lichSuTrangThais.nguoiThucHien',
            'giaoDichThanhToans.hoanTiens',
        ]);

        $allowedNext = self::ALLOWED_TRANSITIONS[$donHang->trang_thai->value] ?? [];

        return view('admin.don-hang.show', compact('donHang', 'allowedNext'));
    }

    public function updateStatus(Request $request, DonHang $donHang): RedirectResponse
    {
        $validated = $request->validate([
            'trang_thai_moi' => ['required', Rule::in(TrangThaiDonHang::values())],
            'ly_do' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = TrangThaiDonHang::from($validated['trang_thai_moi']);
        /** @var User $actor */
        $actor = $request->user();
        $eventKey = 'admin_status_'.$donHang->id.'_'.Str::uuid();

        if (app()->bound(DonHangServiceInterface::class)) {
            try {
                app(DonHangServiceInterface::class)->chuyenTrangThai(
                    $donHang,
                    $newStatus,
                    $actor,
                    $validated['ly_do'] ?? null,
                    $eventKey
                );
            } catch (BusinessException $e) {
                return back()->with('error', $e->getMessage());
            }

            return back()->with('success', 'Đã cập nhật trạng thái đơn hàng.');
        }

        $current = $donHang->trang_thai->value;
        $allowed = self::ALLOWED_TRANSITIONS[$current] ?? [];

        if (! in_array($newStatus->value, $allowed, true)) {
            return back()->with('error', "Không thể chuyển trạng thái từ {$current} sang {$newStatus->value}.");
        }

        DB::transaction(function () use ($donHang, $newStatus, $actor, $validated, $eventKey): void {
            $locked = DonHang::query()->whereKey($donHang->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->trang_thai->value;

            $locked->trang_thai = $newStatus;
            $now = now();
            match ($newStatus) {
                TrangThaiDonHang::DANG_CHUAN_BI => $locked->xac_nhan_at ??= $now,
                TrangThaiDonHang::DANG_GIAO => $locked->bat_dau_giao_at ??= $now,
                TrangThaiDonHang::HOAN_TAT => $this->markCompleted($locked, $now),
                TrangThaiDonHang::DA_HUY => $this->markCancelled($locked, $now, $validated['ly_do'] ?? null),
                default => null,
            };
            $locked->save();

            $history = new LichSuTrangThaiDon();
            $history->don_hang_id = $locked->id;
            $history->trang_thai_cu = $oldStatus;
            $history->trang_thai_moi = $newStatus->value;
            $history->nguoi_thuc_hien_id = $actor->id;
            $history->nguon_thuc_hien = 'admin';
            $history->ly_do = $validated['ly_do'] ?? null;
            $history->ma_su_kien = $eventKey;
            $history->save();
        });

        return back()->with('success', 'Đã cập nhật trạng thái đơn hàng.');
    }

    private function markCompleted(DonHang $order, \Carbon\CarbonInterface $now): void
    {
        $order->hoan_tat_at ??= $now;
        if ($order->trang_thai_thanh_toan === TrangThaiThanhToan::CHUA_THANH_TOAN) {
            $order->trang_thai_thanh_toan = TrangThaiThanhToan::DA_THANH_TOAN;
            $order->da_thanh_toan_at ??= $now;
        }
    }

    private function markCancelled(DonHang $order, \Carbon\CarbonInterface $now, ?string $reason): void
    {
        $order->huy_at ??= $now;
        if ($reason !== null && $reason !== '') {
            $order->ly_do_huy = $reason;
        }
    }
}