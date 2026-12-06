@props([
    'title' => 'Không thể tải dữ liệu',
    'message' => 'Vui lòng thử lại sau.',
    'retryUrl' => null,
])

<div {{ $attributes->class([
    'alert alert-danger',
]) }} role="alert">
    <h2 class="h5">
        <i class="bi bi-exclamation-circle"
           aria-hidden="true"></i>

        {{ $title }}
    </h2>

    <p>{{ $message }}</p>

    @if($retryUrl)
        <x-button :href="$retryUrl"
                  variant="outline-danger">
            Thử lại
        </x-button>
    @endif

    {{ $slot }}
</div>
