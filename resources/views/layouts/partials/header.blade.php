<header class="site-header">
    <div class="container-xxl py-3">
        <div class="row align-items-center g-3">
            <div class="col-12 col-lg-auto">
                <a href="{{ url('/') }}"
                   class="d-inline-flex align-items-center gap-2 text-brand text-decoration-none fw-bold fs-5">
                    <img class="brand-image brand-mark" src="{{ asset('css/brand/book-mark.webp') }}"
                         width="48" height="42" alt="">
                    Student Bookstore
                </a>
            </div>

            <div class="col-12 col-lg">
                @php
                    $headerKeyword = $searchQuery ?? request('q', '');
                @endphp
                <form action="{{ url('/san-pham') }}"
                      method="GET"
                      role="search">
                    @if(request()->routeIs('catalog.index'))
                        @foreach(($catalogFilters ?? []) + ($sortQuery ?? []) as $field => $value)
                            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                        @endforeach
                    @endif
                    <div class="input-group">
                        <label for="header-search" class="visually-hidden">
                            Tìm kiếm sách
                        </label>

                        <input id="header-search"
                               type="search"
                               name="q"
                               class="form-control"
                               value="{{ is_string($headerKeyword) ? $headerKeyword : '' }}"
                               @isset($searchError)
                                   aria-invalid="true"
                                   aria-describedby="header-search-error"
                               @endisset
                               placeholder="Tìm sách, giáo trình...">

                        <button type="submit"
                                class="btn btn-primary"
                                aria-label="Tìm kiếm">
                            <i class="bi bi-search" aria-hidden="true"></i>
                        </button>
                    </div>
                    @isset($searchError)
                        <p id="header-search-error" class="text-danger small mt-2 mb-0" role="alert">{{ $searchError }}</p>
                    @endisset
                </form>
            </div>

            <div class="col-12 col-lg-auto">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @auth
                        @if(auth()->user()->laAdmin())
                            <a href="{{ url('/admin') }}"
                               class="btn btn-outline-primary">
                                Quản trị
                            </a>
                        @else
                            <a href="{{ url('/tai-khoan') }}"
                               class="btn btn-outline-primary">
                                Tài khoản
                            </a>
                        @endif

                        <form method="POST"
                              action="{{ url('/dang-xuat') }}">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <button type="submit"
                                    class="btn btn-outline-primary">
                                Đăng xuất
                            </button>
                        </form>
                    @else
                        <a href="{{ url('/dang-nhap') }}"
                           class="btn btn-outline-primary">
                            Đăng nhập
                        </a>
                    @endauth

                    @if(!auth()->check() || !auth()->user()->laAdmin())
                        <a href="{{ url('/gio-hang') }}"
                           class="btn btn-primary">
                            <i class="bi bi-cart3" aria-hidden="true"></i>
                            Giỏ hàng
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <nav class="border-top"
         aria-label="Điều hướng chính">
        <div class="container-xxl">
            <ul class="nav flex-wrap py-1">
                @foreach([
                    '/' => 'Trang chủ',
                    '/san-pham' => 'Sản phẩm',
                    '/gioi-thieu' => 'Giới thiệu',
                    '/lien-he' => 'Liên hệ',
                ] as $path => $label)
                    @php
                        $active = $path === '/'
                            ? request()->is('/')
                            : request()->is(ltrim($path, '/'))
                                || request()->is(ltrim($path, '/').'/*');
                    @endphp

                    <li class="nav-item">
                        <a href="{{ url($path) }}"
                           @class([
                               'nav-link py-3 text-brand',
                               'fw-bold' => $active,
                           ])
                           @if($active) aria-current="page" @endif>
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>
</header>
