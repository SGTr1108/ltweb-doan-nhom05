<footer class="site-footer py-4">
    <div class="container-xxl">
        <div class="row g-4">
            <div class="col-12 col-md-6">
                <h2 class="h5 text-brand d-flex align-items-center gap-2">
                    <img class="brand-image brand-mark" src="{{ asset('css/brand/book-mark.webp') }}"
                         width="48" height="42" alt="">
                    Student Bookstore
                </h2>

                <p class="text-muted mb-0">
                    Giáo trình và tài liệu học tập dành cho sinh viên.
                </p>
            </div>

            <div class="col-6 col-md-3">
                <h2 class="h6">Khám phá</h2>

                <ul class="list-unstyled mb-0">
                    <li class="mb-2">
                        <a href="{{ url('/san-pham') }}">Sản phẩm</a>
                    </li>
                    <li>
                        <a href="{{ url('/gioi-thieu') }}">Giới thiệu</a>
                    </li>
                </ul>
            </div>

            <div class="col-6 col-md-3">
                <h2 class="h6">Hỗ trợ</h2>

                <ul class="list-unstyled mb-0">
                    <li class="mb-2">
                        <a href="{{ url('/lien-he') }}">Liên hệ</a>
                    </li>
                    <li>
                        <a href="{{ url('/tai-khoan') }}">Tài khoản</a>
                    </li>
                </ul>
            </div>
        </div>

        <hr>

        <p class="small text-muted mb-0">
            &copy; {{ now()->year }} Student Bookstore.
            Đồ án LTW01 - Nhóm 05.
        </p>
    </div>
</footer>
