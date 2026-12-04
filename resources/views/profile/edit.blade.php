@extends('layouts.app')

@section('title', 'Tài khoản cá nhân')

@section('content')
<div class="container py-4">
    <h1 class="h4 mb-4">Quản lý tài khoản cá nhân</h1>

    <div class="row g-4">
        <!-- Cột trái: Thông tin cá nhân (FR05) & Đổi mật khẩu (FR04) -->
        <div class="col-12 col-lg-5">
            <!-- Form cập nhật thông tin cá nhân -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">Thông tin cá nhân</div>
                <div class="card-body">
                    @if(session('success_profile'))
                        <div class="alert alert-success">{{ session('success_profile') }}</div>
                    @endif

                    <form method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label">Email (Không thể thay đổi)</label>
                            <input type="email" class="form-control bg-light" value="{{ $user->email }}" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label">Họ và tên</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" 
                                   class="form-control @error('name') is-invalid @enderror" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">Số điện thoại</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" 
                                   class="form-control @error('phone') is-invalid @enderror">
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <button type="submit" class="btn btn-primary">Lưu thông tin</button>
                    </form>
                </div>
            </div>

            <!-- Form đổi mật khẩu -->
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">Đổi mật khẩu</div>
                <div class="card-body">
                    @if(session('success_password'))
                        <div class="alert alert-success">{{ session('success_password') }}</div>
                    @endif

                    <form method="POST" action="{{ route('profile.password') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label">Mật khẩu hiện tại</label>
                            <input type="password" id="current_password" name="current_password" 
                                   class="form-control @error('current_password') is-invalid @enderror" required>
                            @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label">Mật khẩu mới</label>
                            <input type="password" id="new_password" name="password" 
                                   class="form-control @error('password') is-invalid @enderror" required>
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="new_password_confirmation" class="form-label">Xác nhận mật khẩu mới</label>
                            <input type="password" id="new_password_confirmation" name="password_confirmation" 
                                   class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-warning">Cập nhật mật khẩu</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Cột phải: Quản lý địa chỉ nhận hàng cá nhân (FR06) -->
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">Sổ địa chỉ nhận hàng</div>
                <div class="card-body">
                    @if(session('success_address'))
                        <div class="alert alert-success">{{ session('success_address') }}</div>
                    @endif

                    <!-- Form thêm địa chỉ mới -->
                    <form method="POST" action="{{ route('profile.addresses.store') }}" class="border rounded p-3 mb-4 bg-light">
                        @csrf
                        <h2 class="h6 mb-3">Thêm địa chỉ giao hàng mới</h2>
                        <div class="row g-2 mb-2">
                            <div class="col-12 col-sm-6">
                                <label for="recipient_name" class="form-label small">Tên người nhận</label>
                                <input type="text" id="recipient_name" name="recipient_name" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="addr_phone" class="form-label small">Số điện thoại nhận</label>
                                <input type="text" id="addr_phone" name="phone" class="form-control form-control-sm" required>
                            </div>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-12 col-sm-6">
                                <label for="delivery_type" class="form-label small">Hình thức giao</label>
                                <select id="delivery_type" name="delivery_type" class="form-select form-select-sm">
                                    <option value="dormitory">Ký túc xá</option>
                                    <option value="external">Địa chỉ bên ngoài</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="dormitory_block" class="form-label small">Khu KTX (Nếu giao KTX)</label>
                                <input type="text" id="dormitory_block" name="dormitory_block" placeholder="VD: Khu A, Tòa B2..." class="form-control form-control-sm">
                            </div>
                        </div>

                        <div class="mb-2">
                            <label for="address_detail" class="form-label small">Địa chỉ chi tiết (Số phòng KTX hoặc Số nhà, tên đường)</label>
                            <input type="text" id="address_detail" name="address_detail" class="form-control form-control-sm" required>
                        </div>

                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="is_default" name="is_default" value="1">
                            <label class="form-check-label small" for="is_default">Đặt làm địa chỉ mặc định</label>
                        </div>

                        <button type="submit" class="btn btn-sm btn-success">Thêm địa chỉ</button>
                    </form>

                    <!-- Danh sách địa chỉ đã lưu -->
                    @forelse($addresses as $addr)
                        <div class="border rounded p-3 mb-2 d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold">
                                    {{ $addr->recipient_name }} - {{ $addr->phone }}
                                    @if($addr->is_default)
                                        <span class="badge bg-primary ms-1">Mặc định</span>
                                    @endif
                                </div>
                                <div class="small text-muted">
                                    Loại: {{ $addr->delivery_type === 'dormitory' ? 'Ký túc xá' : 'Bên ngoài' }}
                                    @if($addr->dormitory_block) ({{ $addr->dormitory_block }}) @endif
                                </div>
                                <div class="small mt-1">{{ $addr->address_detail }}</div>
                            </div>
                            <form method="POST" action="{{ route('profile.addresses.destroy', $addr->id) }}" onsubmit="return confirm('Xóa địa chỉ này?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Bạn chưa lưu địa chỉ nhận hàng nào.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
