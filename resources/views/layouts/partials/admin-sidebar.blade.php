<aside id="admin-sidebar"
       class="offcanvas-lg offcanvas-start admin-sidebar"
       tabindex="-1"
       aria-labelledby="admin-sidebar-title">

    <div class="offcanvas-header d-lg-none">
        <h2 id="admin-sidebar-title" class="h5 mb-0 admin-brand">
            <img class="brand-image brand-mark" src="{{ asset('css/brand/book-mark.webp') }}"
                         width="48" height="42" alt="">
            LTW01 Admin
        </h2>

        <button type="button"
                class="btn-close btn-close-white"
                data-bs-dismiss="offcanvas"
                data-bs-target="#admin-sidebar"
                aria-label="Đóng menu">
        </button>
    </div>

    <div class="offcanvas-body d-block p-3">
        <a href="{{ url('/admin') }}"
           class="admin-brand d-none d-lg-flex text-white fw-bold fs-5 text-decoration-none mb-4">
            <img class="brand-image brand-mark" src="{{ asset('css/brand/book-mark.webp') }}"
                         width="48" height="42" alt="">
            LTW01 Admin
        </a>

        <nav aria-label="Điều hướng quản trị">
            <ul class="nav flex-column gap-1">
                @foreach([
                    ['admin/doi-mat-khau', 'Đổi mật khẩu', 'key'],
                    ['admin', 'Tổng quan', 'speedometer2'],
                    ['admin/san-pham', 'Sản phẩm', 'book'],
                    ['admin/danh-muc', 'Danh mục', 'folder'],
                    ['admin/hoc-phan', 'Học phần', 'mortarboard'],
                    ['admin/ma-giam-gia', 'Mã giảm giá', 'ticket-perforated'],
                    ['admin/khu-ky-tuc-xa', 'Ký túc xá', 'buildings'],
                    ['admin/cau-hinh-giao-hang', 'Giao hàng', 'truck'],
                    ['admin/don-hang', 'Đơn hàng', 'receipt'],
                    ['admin/giao-dich', 'Giao dịch', 'credit-card'],
                    ['admin/thong-ke/doanh-thu', 'Doanh thu', 'graph-up'],
                    ['admin/thong-ke/ban-chay', 'Bán chạy', 'bar-chart'],
                    ['admin/thong-ke/ton-kho-thap', 'Tồn kho thấp', 'boxes'],
                ] as [$path, $label, $icon])
                    @php
                        $active = request()->is($path)
                            || ($path !== 'admin'
                                && request()->is($path.'/*'));
                    @endphp

                    <li class="nav-item">
                        <a href="{{ url($path) }}"
                           @class([
                               'nav-link d-flex align-items-center gap-2',
                               'active' => $active,
                           ])
                           @if($active) aria-current="page" @endif>
                            <i class="bi bi-{{ $icon }}"
                               aria-hidden="true"></i>
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
</aside>
