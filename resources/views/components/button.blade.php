@props([
    'variant' => 'primary',
    'type' => 'button',
    'href' => null,
    'icon' => null,
])

@if($href)
    <a href="{{ $href }}"
       {{ $attributes->class(['btn', 'btn-'.$variant]) }}>
        @if($icon)
            <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
        @endif

        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}"
            {{ $attributes->class(['btn', 'btn-'.$variant]) }}>
        @if($icon)
            <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
        @endif

        {{ $slot }}
    </button>
@endif
