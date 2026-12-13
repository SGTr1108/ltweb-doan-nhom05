<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Contracts\DonHangServiceInterface;
use App\Enums\HinhThucNhanHang;
use App\Enums\TrangThaiDonHang;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\DonHang;
use App\Models\User;
use App\Services\DonHangService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'lichSuTrangThais' => fn ($history) => $history->latest('id')->with('nguoiThucHien'),
            'giaoDichThanhToans.hoanTiens',
        ]);

        $allowedNext = self::ALLOWED_TRANSITIONS[$donHang->trang_thai->value] ?? [];

        $invalid = $donHang->hinh_thuc_nhan_hang === HinhThucNhanHang::NHAN_TAI_CUA_HANG ? 'dang_giao' : 'san_sang';
        $allowedNext = array_values(array_diff($allowedNext, [$invalid]));

        return view('admin.don-hang.show', compact('donHang', 'allowedNext'));
    }

    public function updateStatus(Request $request, DonHang $donHang): RedirectResponse
    {
        $validated = $request->validate([
            'operation_id' => ['required', 'uuid'], 'confirm_cod' => ['sometimes', 'boolean'], 'trang_thai_moi' => ['required', Rule::in(TrangThaiDonHang::values())],
            'ly_do' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = TrangThaiDonHang::from($validated['trang_thai_moi']);
        /** @var User $actor */
        $actor = $request->user();
        $eventKey = 'admin_status_'.$validated['operation_id'];
        $service = app(DonHangServiceInterface::class);
        try {
            if ($newStatus === TrangThaiDonHang::HOAN_TAT && $request->boolean('confirm_cod')) {
                app(DonHangService::class)->completeCod($donHang, $actor, $validated['ly_do'] ?? null, $eventKey);
            } else {
                $service->chuyenTrangThai($donHang, $newStatus, $actor, $validated['ly_do'] ?? null, $eventKey);
            }
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã cập nhật trạng thái đơn hàng.');
    }

    public function returned(Request $request, DonHang $donHang): RedirectResponse
    {
        try {
            app(DonHangService::class)->xacNhanTraHang($donHang, $request->user());
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã xác nhận hàng trả.');
    }
}
