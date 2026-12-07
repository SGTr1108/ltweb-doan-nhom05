<?php

namespace App\Http\Controllers;

use App\Models\LienHe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function about(): View
    {
        return view('pages.about');
    }

    public function showContactForm(): View
    {
        return view('pages.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ho_ten' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'so_dien_thoai' => ['nullable', 'string', 'max:20'],
            'tieu_de' => ['required', 'string', 'max:200'],
            'noi_dung' => ['required', 'string', 'max:2000'],
        ], [
            'ho_ten.required' => 'Vui lòng nhập họ tên.',
            'email.required' => 'Vui lòng nhập email.',
            'tieu_de.required' => 'Vui lòng nhập tiêu đề liên hệ.',
            'noi_dung.required' => 'Vui lòng nhập nội dung góp ý.',
        ]);

        LienHe::create([
            'user_id' => $request->user()?->id,
            'ho_ten' => $validated['ho_ten'],
            'email' => $validated['email'],
            'so_dien_thoai' => $validated['so_dien_thoai'] ?? null,
            'tieu_de' => $validated['tieu_de'],
            'noi_dung' => $validated['noi_dung'],
            'trang_thai' => 'moi',
        ]);

        return back()->with('success', 'Gửi liên hệ thành công! Chúng tôi sẽ phản hồi sớm nhất.');
    }
}
