@foreach([
    'success' => 'success',
    'error' => 'danger',
    'warning' => 'warning',
    'info' => 'info',
    'status' => 'success',
] as $key => $type)
    @if(session()->has($key))
        <div class="alert alert-{{ $type }} alert-dismissible fade show"
             role="{{ in_array($type, ['danger', 'warning']) ? 'alert' : 'status' }}">
            {{ session($key) }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Đóng thông báo">
            </button>
        </div>
    @endif
@endforeach

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <p class="fw-bold mb-2">
            Vui lòng kiểm tra lại thông tin:
        </p>

        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@foreach(session('cart_warnings',[]) as $warning)
    <div class="alert alert-warning" role="status">{{ $warning }}</div>
@endforeach
