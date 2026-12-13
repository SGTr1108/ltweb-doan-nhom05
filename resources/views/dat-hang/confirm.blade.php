@extends('layouts.app')
@section('title','Xác nhận đơn hàng')
@section('content')
<div class="card mx-auto shadow-sm col-lg-7"><div class="card-body p-4">
<h1 class="h4">Xác nhận đơn hàng</h1>
<p>{{ $payload['ten_nguoi_nhan'] }} · {{ $payload['so_dien_thoai_nhan'] }}</p>
<p>{{ $quote->dormSnapshot['ten_khu'] ?? $quote->addressSnapshot['dia_chi_chi_tiet'] ?? 'Nhận tại cửa hàng' }}
{{ $quote->addressSnapshot['phuong_xa'] ?? '' }} {{ $quote->addressSnapshot['tinh_thanh'] ?? '' }}</p>
@foreach ($cart['items'] as $item)
<p>{{ $item['ten'] }} × {{ $item['so_luong'] }} · {{ number_format($item['thanh_tien']) }} đ</p>
@endforeach
@foreach ($cart['coupons'] as $coupon)
<p>{{ $coupon['ma'] }} −{{ number_format($coupon['so_tien_giam']) }} đ</p>
@endforeach
<p>Phí giao hàng {{ number_format($quote->fee) }} đ · Hiệu lực đến {{ $quote->expiresAt->format('H:i:s d/m/Y') }}</p>
<p class="fw-bold">Tổng cộng {{ number_format($total) }} đ · {{ $total ? strtoupper($payload['phuong_thuc_thanh_toan']) : 'Không cần thanh toán' }}</p>
<form data-submit-once method="post" action="{{ route('dat-hang.store') }}">
@csrf
<input type="hidden" name="confirmation" value="{{ $confirmation }}">
@foreach($payload as $name=>$value)
<input type="hidden" name="{{ $name }}" value="{{ $value }}">
@endforeach
<button class="btn btn-primary">Xác nhận đặt hàng</button>
<a href="{{ route('dat-hang.create') }}" class="btn btn-link">Thay đổi</a>
</form>
</div></div>
@endsection
