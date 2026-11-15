@php
    $x = (float) ($x ?? 0);
    $y = (float) ($y ?? 0);
    $width = max(1, (float) ($width ?? 80));
    $height = max(1, (float) ($height ?? 40));
    $rotation = (float) ($rotation ?? 0);
    $clipId = 'digital-custom-clip-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($elementId ?? uniqid()));
@endphp
<svg class="digital-room-design-art digital-room-design-image" x="{{ $x }}" y="{{ $y }}" width="{{ $width }}" height="{{ $height }}" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    <defs><clipPath id="{{ $clipId }}"><rect x="0" y="0" width="100" height="100" rx="3" /></clipPath></defs>
    <g clip-path="url(#{{ $clipId }})">
        <g transform="rotate({{ $rotation }} 50 50)">
        <image href="{{ asset('storage/' . $designAsset->path) }}" x="0" y="0" width="100" height="100" preserveAspectRatio="xMidYMid slice" />
        </g>
    </g>
</svg>
