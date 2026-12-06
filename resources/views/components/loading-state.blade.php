@props([
    'message' => 'Đang tải dữ liệu...',
])

<div role="status"
     aria-live="polite"
     {{ $attributes->class([
         'text-center py-4',
     ]) }}>
    <div class="spinner-border text-brand"
         aria-hidden="true"></div>

    <p class="mt-2 mb-0">{{ $message }}</p>
</div>
