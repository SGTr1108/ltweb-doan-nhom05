@auth
    <li class="nav-item">
        <a class="nav-link" href="{{ route('profile.edit') }}">Xin chào, {{ Auth::user()->name }}</a>
    </li>
    <li class="nav-item">
        <form method="POST" action="{{ route('logout') }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-link nav-link">Đăng xuất</button>
        </form>
    </li>
@else
    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Đăng nhập</a></li>
    <li class="nav-item"><a class="nav-link" href="{{ route('register') }}">Đăng ký</a></li>
@endauth
