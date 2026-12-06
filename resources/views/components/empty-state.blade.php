@props([
    'title' => 'Chưa có dữ liệu',
    'message' => 'Hiện chưa có nội dung để hiển thị.',
    'icon' => 'inbox',
    'actionUrl' => null,
    'actionLabel' => 'Quay lại',
])

<div {{ $attributes->class([
    'card text-center p-4 p-md-5',
]) }}>
    <i class="bi bi-{{ $icon }} display-5 text-brand mb-3"
       aria-hidden="true"></i>

    <h2 class="h5">{{ $title }}</h2>

    <p class="text-muted">{{ $message }}</p>

    @if($actionUrl)
        <div>
            <x-button :href="$actionUrl">
                {{ $actionLabel }}
            </x-button>
        </div>
    @endif

    {{ $slot }}
</div>
