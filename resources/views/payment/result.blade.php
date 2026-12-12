@extends('layouts.app')

@section('title', 'Kết quả thanh toán')

@section('content')
    @php
        [$title, $guide] = match ($state) {
            'paid' => ['Thanh toán thành công', 'Cửa hàng đã xác nhận khoản thanh toán của bạn.'],
            'failed' => ['Thanh toán thất bại', 'Kiểm tra trạng thái đơn hàng trước khi thử lại.'],
            'pending' => ['Đang chờ xác nhận', 'Cửa hàng đang chờ kết quả từ MoMo. Bạn chưa cần thanh toán lại.'],
            'cancelled' => ['Đơn hàng đã hủy', 'Nếu ví đã bị trừ tiền, hãy liên hệ cửa hàng để kiểm tra giao dịch.'],
            'refunding' => ['Đang chờ hoàn tiền', 'Cửa hàng đang xử lý khoản hoàn tiền của bạn.'],
            'refunded' => ['Đã hoàn tiền', 'Bạn có thể kiểm tra khoản hoàn tiền trong ví MoMo.'],
            default => ['Chưa có thông tin đơn hàng', 'Vui lòng đăng nhập bằng tài khoản đặt hàng để kiểm tra giao dịch.'],
        };
    @endphp
    <div class="row justify-content-center">
        <div class="col-12 col-md-9 col-lg-7">
            <h1 class="h3 mb-3">Kết quả thanh toán</h1>
            <section class="card p-3 p-md-4" aria-labelledby="payment-state">
                <h2 id="payment-state" class="h5">{{ $title }}</h2>
                @if($order)
                    <p class="text-break">Mã đơn hàng <strong>{{ $order->ma_don_hang }}</strong></p>
                @endif
                <p>{{ $guide }}</p>
                <div class="d-flex flex-column flex-sm-row flex-wrap gap-2">
                    @if($state === 'pending')
                        <a class="btn btn-primary" href="{{ route('momo.result', ['ma_don_hang' => $order->ma_don_hang]) }}">Kiểm tra lại</a>
                    @elseif(!auth()->check())
                        <a class="btn btn-primary" href="{{ url('/dang-nhap') }}">Đăng nhập</a>
                    @endif
                    <a class="btn btn-outline-primary" href="{{ route('home') }}">Về trang chủ</a>
                </div>
            </section>
        </div>
    </div>
@endsection
