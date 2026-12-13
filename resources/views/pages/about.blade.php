@extends('layouts.app')

@section('title', 'Giới thiệu')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body p-4 p-md-5">
        <h1 class="h3 fw-bold mb-3" style="color: #5D4037;">Giới thiệu Student Bookstore (LTW01)</h1>
        <p>Website bán sách, giáo trình, tài liệu tham khảo và văn phòng phẩm phục vụ sinh viên Trường Đại học Sư phạm – Đại học Đà Nẵng.</p>
        <ul>
            <li>Tra cứu giáo trình nhanh chóng theo từng học phần.</li>
            <li>Hỗ trợ nhận sách tại quầy miễn phí, giao tận Ký túc xá và giao ngoài KTX.</li>
            <li>Thanh toán bằng tiền mặt{{ config('momo.enabled') ? ' hoặc MoMo' : '' }}.</li>
        </ul>
    </div>
</div>
@endsection
