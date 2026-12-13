<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\GioHangService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GioHangController extends Controller
{
    public function __construct(
        private readonly GioHangService $gioHangService,
    ) {}

    public function index(Request $request): View
    {
        $cart = $this->gioHangService->layThongTinGioHang(
            $request->user(),
            $request->session()
        );

        return view('gio-hang.index', [
            'cart' => $cart,
        ]);
    }
}