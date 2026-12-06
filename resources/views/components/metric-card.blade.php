@props([
    'label',
    'value',
    'icon' => 'bar-chart',
    'description' => null,
])

<div {{ $attributes->class(['card h-100']) }}>
    <div class="card-body">
        <div class="d-flex align-items-center
                    justify-content-between gap-3">
            <div class="min-w-0">
                <p class="text-muted mb-2">
                    {{ $label }}
                </p>

                <p class="fs-4 fw-bold text-brand mb-0 text-break">
                    {{ $value }}
                </p>
            </div>

            <i class="bi bi-{{ $icon }} fs-2 text-brand"
               aria-hidden="true"></i>
        </div>

        @if($description)
            <p class="small text-muted mt-3 mb-0">
                {{ $description }}
            </p>
        @endif
    </div>
</div>
