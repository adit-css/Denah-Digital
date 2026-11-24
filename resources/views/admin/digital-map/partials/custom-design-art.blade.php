@php
    $x = (float) ($x ?? 0);
    $y = (float) ($y ?? 0);
    $width = max(1, (float) ($width ?? 80));
    $height = max(1, (float) ($height ?? 40));
    $assetSettings = is_array($designAsset->settings ?? null) ? $designAsset->settings : [];
    $assetBaseRotation = (float) ($assetSettings['rotation'] ?? 0);
    $rotation = $assetBaseRotation + (float) ($rotation ?? 0);
    $scale = max(0.5, min(5.0, (float) ($assetSettings['scale'] ?? ($scale ?? 1))));
    $offsetX = max(-100, min(100, (float) ($assetSettings['offset_x'] ?? ($offsetX ?? 0))));
    $offsetY = max(-100, min(100, (float) ($assetSettings['offset_y'] ?? ($offsetY ?? 0))));
    $opacity = max(0.15, min(1, (float) ($assetSettings['opacity'] ?? ($opacity ?? 1))));
    $requestedFit = $assetSettings['fit'] ?? ($fit ?? 'cover');
    $fit = in_array($requestedFit, ['cover', 'contain', 'stretch'], true) ? $requestedFit : 'cover';
    $preserveAspectRatio = $fit === 'contain' ? 'xMidYMid meet' : ($fit === 'stretch' ? 'none' : 'xMidYMid slice');
    // ViewBox mengikuti rasio Room supaya image preserveAspectRatio melihat bidang crop sebenarnya.
    $viewHeight = max(12.5, min(400, 100 * ($height / $width)));
    $viewCenterY = $viewHeight / 2;
    $viewOffsetY = ($offsetY * $viewHeight) / 100;
    $artTransform = 'translate(' . $offsetX . ' ' . $viewOffsetY . ') rotate(' . $rotation . ' 50 ' . $viewCenterY . ') translate(50 ' . $viewCenterY . ') scale(' . $scale . ') translate(-50 -' . $viewCenterY . ')';
    $centerX = $x + ($width / 2);
    $centerY = $y + ($height / 2);
    $clipId = 'digital-custom-clip-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($elementId ?? uniqid()));
@endphp
<svg class="digital-room-design-art digital-room-design-image" data-base-rotation="{{ $assetBaseRotation }}" data-base-scale="{{ $scale }}" data-base-offset-x="{{ $offsetX }}" data-base-offset-y="{{ $offsetY }}" x="{{ $x }}" y="{{ $y }}" width="{{ $width }}" height="{{ $height }}" viewBox="0 0 100 {{ $viewHeight }}" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    <defs><clipPath id="{{ $clipId }}"><rect x="0" y="0" width="100" height="{{ $viewHeight }}" rx="3" /></clipPath></defs>
    <g clip-path="url(#{{ $clipId }})">
            <g class="digital-room-design-transform" transform="{{ $artTransform }}" opacity="{{ $opacity }}">
        <image href="{{ asset('storage/' . $designAsset->path) }}" x="0" y="0" width="100" height="{{ $viewHeight }}" preserveAspectRatio="{{ $preserveAspectRatio }}" />
        </g>
    </g>
</svg>
