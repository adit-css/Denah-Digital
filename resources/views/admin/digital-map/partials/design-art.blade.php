@php
    $design = in_array($design ?? 'default', ['basketball', 'field', 'wc', 'padmasana', 'tugu', 'parking', 'garden', 'canteen', 'classroom', 'aula', 'laboratory', 'computer-lab', 'library', 'office', 'prayer-room', 'storage', 'clinic', 'meeting-room', 'music-room', 'badminton-court', 'volleyball-court', 'futsal-court', 'science-lab', 'language-lab', 'auditorium', 'security-post', 'canteen-kitchen', 'bicycle-parking', 'workshop', 'lobby', 'cooperative', 'reception', 'canteen-seating', 'science-storage', 'changing-room', 'playground', 'amphitheater', 'toilet-public', 'classroom-exam', 'canteen-counter', 'motorcycle-parking', 'garden-courtyard', 'reading-lounge', 'science-practical', 'school-gate', 'flag-field', 'staff-room', 'toilet-accessible', 'chemistry-lab', 'biology-lab', 'classroom-u-shape', 'canteen-kiosk', 'bus-parking', 'tropical-garden', 'school-entrance', 'flag-ceremony', 'multipurpose-hall', 'first-aid-room', 'library-study', 'art-room', 'drama-room', 'teacher-meeting', 'toilet-stall', 'garden-pond', 'bike-shelter', 'bus-stop', 'basketball-training', 'ceremony-stage', 'prayer-wash'], true)
        ? $design : 'default';
    $x = (float) ($x ?? 0);
    $y = (float) ($y ?? 0);
    $width = max(1, (float) ($width ?? 100));
    $height = max(1, (float) ($height ?? 60));
    $rotation = (float) ($rotation ?? 0);
    $baseRotation = 0.0;
    $scale = min(5.0, max(0.5, (float) ($scale ?? 1)));
    $offsetX = max(-100, min(100, (float) ($offsetX ?? 0)));
    $offsetY = max(-100, min(100, (float) ($offsetY ?? 0)));
    $opacity = max(0.15, min(1, (float) ($opacity ?? 1)));
    $fit = in_array(($fit ?? 'stretch'), ['cover', 'contain', 'stretch'], true) ? ($fit ?? 'stretch') : 'stretch';

    // Pengaturan desain bawaan disimpan sekali per Map dan dipakai bersama
    // oleh semua Room yang menggunakan key desain yang sama. Nilai metadata
    // per-Room lama hanya menjadi fallback sebelum pengaturan global tersedia.
    $globalDesignSettings = data_get($map->digital_design_settings ?? [], $design, []);
    if (is_array($globalDesignSettings) && $globalDesignSettings !== []) {
        $scale = min(5.0, max(0.5, (float) ($globalDesignSettings['scale'] ?? $scale)));
        $offsetX = max(-100, min(100, (float) ($globalDesignSettings['offset_x'] ?? $offsetX)));
        $offsetY = max(-100, min(100, (float) ($globalDesignSettings['offset_y'] ?? $offsetY)));
        $baseRotation = (float) ($globalDesignSettings['rotation'] ?? 0);
        $rotation += $baseRotation;
        $opacity = max(0.15, min(1, (float) ($globalDesignSettings['opacity'] ?? $opacity)));
        $fit = in_array(($globalDesignSettings['fit'] ?? $fit), ['cover', 'contain', 'stretch'], true)
            ? ($globalDesignSettings['fit'] ?? $fit)
            : $fit;
    }
    $preserveAspectRatio = $fit === 'contain' ? 'xMidYMid meet' : ($fit === 'stretch' ? 'none' : 'xMidYMid slice');
    $artTransform = 'translate(' . $offsetX . ' ' . $offsetY . ') rotate(' . $rotation . ' 50 50) translate(50 50) scale(' . $scale . ') translate(-50 -50)';
    $centerX = $x + ($width / 2);
    $centerY = $y + ($height / 2);
    $clipId = 'digital-design-clip-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($elementId ?? uniqid()));
@endphp
@if ($design !== 'default')
    <svg
        class="digital-room-design-art"
        data-base-rotation="{{ $baseRotation }}"
        data-base-scale="{{ $scale }}" data-base-offset-x="{{ $offsetX }}" data-base-offset-y="{{ $offsetY }}"
        x="{{ $x }}" y="{{ $y }}"
        width="{{ $width }}" height="{{ $height }}"
        viewBox="0 0 100 100" preserveAspectRatio="{{ $preserveAspectRatio }}"
        aria-hidden="true" focusable="false"
        style="pointer-events:none;overflow:hidden"
    >
        <defs>
            <clipPath id="{{ $clipId }}"><rect x="0" y="0" width="100" height="100" rx="3" /></clipPath>
        </defs>
        <g clip-path="url(#{{ $clipId }})">
            <g class="digital-room-design-transform" transform="{{ $artTransform }}" opacity="{{ $opacity }}">
            @if ($design === 'basketball')
                <rect width="100" height="100" fill="#3f9876" />
                <path d="M0 18H100M0 82H100" stroke="#ffffff" stroke-opacity=".12" stroke-width="12" />
                <rect x="5" y="5" width="90" height="90" fill="none" stroke="#f8fafc" stroke-width="2" />
                <path d="M50 5V95" stroke="#f8fafc" stroke-width="1.7" />
                <circle cx="50" cy="50" r="13" fill="none" stroke="#f8fafc" stroke-width="1.7" />
                <rect x="34" y="5" width="32" height="18" fill="none" stroke="#f8fafc" stroke-width="1.5" />
                <rect x="34" y="77" width="32" height="18" fill="none" stroke="#f8fafc" stroke-width="1.5" />
                <path d="M34 23 A16 16 0 0 0 66 23M34 77 A16 16 0 0 1 66 77" fill="none" stroke="#f8fafc" stroke-width="1.5" />
                <circle cx="50" cy="12" r="3" fill="none" stroke="#f8fafc" stroke-width="1.5" />
                <circle cx="50" cy="88" r="3" fill="none" stroke="#f8fafc" stroke-width="1.5" />
            @elseif ($design === 'field')
                <rect width="100" height="100" fill="#75b985" />
                <path d="M0 0H100V20H0ZM0 40H100V60H0ZM0 80H100V100H0Z" fill="#ffffff" opacity=".07" />
                <rect x="5" y="5" width="90" height="90" rx="1" fill="none" stroke="#f7fff8" stroke-width="2" />
                <path d="M50 5V95" stroke="#f7fff8" stroke-width="1.7" />
                <circle cx="50" cy="50" r="12" fill="none" stroke="#f7fff8" stroke-width="1.7" />
                <rect x="5" y="31" width="13" height="38" fill="none" stroke="#f7fff8" stroke-width="1.5" />
                <rect x="82" y="31" width="13" height="38" fill="none" stroke="#f7fff8" stroke-width="1.5" />
            @elseif ($design === 'wc')
                <rect width="100" height="100" fill="#eaf1f3" />
                <path d="M0 25H100M0 50H100M0 75H100M25 0V100M50 0V100M75 0V100" stroke="#c5d4da" stroke-width=".8" />
                <path d="M33 4V96M66 4V96" stroke="#879ba5" stroke-width="2.5" />
                @foreach ([16, 49, 82] as $cy)
                    <rect x="7" y="{{ $cy - 9 }}" width="18" height="8" rx="2" fill="#ffffff" stroke="#8fa5ae" stroke-width="1.5" />
                    <ellipse cx="16" cy="{{ $cy + 2 }}" rx="6" ry="8" fill="#ffffff" stroke="#8fa5ae" stroke-width="1.5" />
                @endforeach
                <rect x="76" y="9" width="17" height="12" rx="3" fill="#ffffff" stroke="#8fa5ae" stroke-width="1.4" />
                <rect x="76" y="43" width="17" height="12" rx="3" fill="#ffffff" stroke="#8fa5ae" stroke-width="1.4" />
                <path d="M84 22v5M84 56v5" stroke="#5aafc2" stroke-width="2" />
            @elseif ($design === 'padmasana')
                <rect width="100" height="100" fill="#e8e1d1" />
                <path d="M0 75H100V100H0Z" fill="#d4c5a8" />
                <path d="M17 83H83L75 69H25Z" fill="#b6a17c" stroke="#8f7853" stroke-width="1.7" />
                <path d="M27 69H73L67 57H33Z" fill="#cbb78f" stroke="#8f7853" stroke-width="1.5" />
                <rect x="38" y="34" width="24" height="24" fill="#9f8560" stroke="#765c39" stroke-width="1.5" />
                <path d="M31 35L50 9L69 35Z" fill="#b88942" stroke="#79572c" stroke-width="2" />
                <path d="M37 29H63M42 22H58M47 15H53" stroke="#f7e4b7" stroke-width="2" />
                <circle cx="50" cy="43" r="5" fill="#f3d99d" stroke="#79572c" stroke-width="1.2" />
                <path d="M43 58V69M57 58V69" stroke="#765c39" stroke-width="2" />
            @elseif ($design === 'tugu')
                <rect width="100" height="100" fill="#dcebdc" />
                <path d="M0 74L100 74V100H0Z" fill="#b8c99e" />
                <path d="M25 80L75 80L68 68H32Z" fill="#9d9d8a" stroke="#6f756b" stroke-width="1.7" />
                <rect x="41" y="28" width="18" height="42" fill="#c7c9c2" stroke="#737b78" stroke-width="1.8" />
                <path d="M36 29L50 12L64 29Z" fill="#a9aaa4" stroke="#737b78" stroke-width="1.8" />
                <path d="M37 36H63M39 48H61M39 59H61" stroke="#8d6f45" stroke-width="2" />
                <circle cx="50" cy="10" r="3" fill="#d7a94b" />
                <path d="M18 87H82" stroke="#f8fafc" stroke-width="2" stroke-dasharray="4 3" />
            @elseif ($design === 'parking')
                <rect width="100" height="100" fill="#747f8d" />
                @foreach ([8, 31, 54, 77] as $px)
                    <path d="M{{ $px }} 6V94" stroke="#f8fafc" stroke-width="1.5" stroke-dasharray="5 3" />
                @endforeach
                <g fill="#dbeafe" stroke="#334155" stroke-width="1.5">
                    <rect x="11" y="17" width="14" height="25" rx="4" />
                    <rect x="34" y="58" width="14" height="25" rx="4" />
                    <rect x="57" y="17" width="14" height="25" rx="4" />
                    <rect x="80" y="58" width="14" height="25" rx="4" />
                </g>
                <g fill="#94a3b8"><rect x="14" y="21" width="8" height="7" rx="2"/><rect x="37" y="62" width="8" height="7" rx="2"/><rect x="60" y="21" width="8" height="7" rx="2"/><rect x="83" y="62" width="8" height="7" rx="2"/></g>
            @elseif ($design === 'garden')
                <rect width="100" height="100" fill="#bfe8bd" />
                <path d="M0 70C28 60 39 34 100 36V54C49 53 34 77 0 88Z" fill="#d9cfad" stroke="#b6a77f" stroke-width="1.5" />
                @foreach ([[20,20],[72,18],[78,76],[26,82]] as $tree)
                    <circle cx="{{ $tree[0] }}" cy="{{ $tree[1] }}" r="10" fill="#39865a" stroke="#276443" stroke-width="1.5" />
                    <circle cx="{{ $tree[0] - 3 }}" cy="{{ $tree[1] - 3 }}" r="3" fill="#8bcf91" opacity=".8" />
                @endforeach
            @elseif ($design === 'canteen')
                <rect width="100" height="100" fill="#f4ead5" />
                @foreach ([[25,24],[75,24],[25,74],[75,74]] as $table)
                    <rect x="{{ $table[0] - 10 }}" y="{{ $table[1] - 7 }}" width="20" height="14" rx="3" fill="#c58a50" stroke="#875b35" stroke-width="1.4" />
                    @foreach ([-1,1] as $side)
                        <circle cx="{{ $table[0] + ($side * 14) }}" cy="{{ $table[1] }}" r="3" fill="#e6c28d" stroke="#9a7144" stroke-width="1" />
                    @endforeach
                @endforeach
                <path d="M5 8H95" stroke="#d5c4a3" stroke-width="3" />
            @elseif ($design === 'classroom')
                <rect width="100" height="100" fill="#e6eef8" />
                <rect x="20" y="5" width="60" height="10" rx="2" fill="#397b67" stroke="#245646" stroke-width="1.3" />
                @foreach ([27,50,73] as $cx)
                    @foreach ([34,53,72] as $cy)
                        <rect x="{{ $cx - 7 }}" y="{{ $cy - 5 }}" width="14" height="10" rx="1.5" fill="#d7b88d" stroke="#98744b" stroke-width="1.2" />
                    @endforeach
                @endforeach
            @elseif ($design === 'aula')
                <rect width="100" height="100" fill="#e9e4d8" />
                <rect x="16" y="5" width="68" height="16" rx="2" fill="#9b8064" />
                @foreach ([34,51,68,85] as $cy)
                    @foreach ([20,36,52,68,84] as $cx)
                        <rect x="{{ $cx - 4 }}" y="{{ $cy - 3 }}" width="8" height="6" rx="1.5" fill="#6f829d" />
                    @endforeach
                @endforeach
            @elseif ($design === 'laboratory')
                <rect width="100" height="100" fill="#e2edf7" />
                <path d="M5 8H95M5 92H95" stroke="#a9bfce" stroke-width="2" />
                @foreach ([[24,28],[76,28],[24,70],[76,70]] as $table)
                    <rect x="{{ $table[0] - 13 }}" y="{{ $table[1] - 8 }}" width="26" height="16" rx="2" fill="#ffffff" stroke="#7894a8" stroke-width="1.5" />
                    <circle cx="{{ $table[0] }}" cy="{{ $table[1] }}" r="4" fill="#80b8c5" stroke="#547e91" stroke-width="1" />
                @endforeach
                <path d="M45 42H55V58H45Z" fill="#9cc8d0" stroke="#547e91" stroke-width="1.2" />
            @elseif ($design === 'computer-lab')
                <rect width="100" height="100" fill="#dce8f5" />
                @foreach ([22,50,78] as $cx)
                    @foreach ([25,72] as $cy)
                        <rect x="{{ $cx - 10 }}" y="{{ $cy - 7 }}" width="20" height="12" rx="1.5" fill="#334e68" stroke="#26384b" stroke-width="1" />
                        <rect x="{{ $cx - 7 }}" y="{{ $cy - 5 }}" width="14" height="8" fill="#b8d9ed" />
                        <path d="M{{ $cx }} {{ $cy + 5 }}V{{ $cy + 9 }}M{{ $cx - 5 }} {{ $cy + 9 }}H{{ $cx + 5 }}" stroke="#536b80" stroke-width="1.5" />
                    @endforeach
                @endforeach
            @elseif ($design === 'library')
                <rect width="100" height="100" fill="#f1e8d8" />
                @foreach ([10,38,66] as $cx)
                    <rect x="{{ $cx }}" y="8" width="20" height="84" rx="2" fill="#c5a77e" stroke="#8a6c49" stroke-width="1.5" />
                    @foreach ([18,31,44,57,70] as $cy)
                        <path d="M{{ $cx + 3 }} {{ $cy }}H{{ $cx + 17 }}" stroke="#f8f1e4" stroke-width="4" />
                    @endforeach
                @endforeach
                <rect x="77" y="28" width="17" height="44" rx="3" fill="#dfc8a5" stroke="#9b805d" stroke-width="1.4" />
            @elseif ($design === 'office')
                <rect width="100" height="100" fill="#e7edf7" />
                @foreach ([[26,30],[74,30],[26,72],[74,72]] as $desk)
                    <rect x="{{ $desk[0] - 13 }}" y="{{ $desk[1] - 8 }}" width="26" height="16" rx="2" fill="#c7d5e5" stroke="#758ba2" stroke-width="1.4" />
                    <rect x="{{ $desk[0] - 4 }}" y="{{ $desk[1] - 4 }}" width="8" height="6" rx="1" fill="#fff" stroke="#7d91a7" stroke-width="1" />
                @endforeach
                <rect x="42" y="6" width="16" height="8" rx="2" fill="#9fb3c8" />
            @elseif ($design === 'prayer-room')
                <rect width="100" height="100" fill="#e7f2e8" />
                @foreach ([18,39,60,81] as $cy)
                    <rect x="12" y="{{ $cy - 7 }}" width="76" height="14" rx="3" fill="#7da98c" stroke="#4b8060" stroke-width="1.2" />
                    <path d="M18 {{ $cy }}H82" stroke="#e8f5e9" stroke-width="1" stroke-dasharray="3 3" />
                @endforeach
                <path d="M8 8H92V92H8Z" fill="none" stroke="#a4c9ac" stroke-width="1.5" />
            @elseif ($design === 'storage')
                <rect width="100" height="100" fill="#eee9df" />
                @foreach ([12,38,64] as $cx)
                    <rect x="{{ $cx }}" y="10" width="20" height="80" rx="2" fill="#b9a88e" stroke="#82745f" stroke-width="1.5" />
                    @foreach ([30,50,70] as $cy)
                        <path d="M{{ $cx + 3 }} {{ $cy }}H{{ $cx + 17 }}" stroke="#f6f0e7" stroke-width="2" />
                    @endforeach
                @endforeach
            @elseif ($design === 'clinic')
                <rect width="100" height="100" fill="#e8f4f4" />
                <rect x="12" y="25" width="76" height="48" rx="5" fill="#fff" stroke="#92b8bb" stroke-width="1.5" />
                <rect x="19" y="32" width="24" height="33" rx="4" fill="#d1e9ed" stroke="#8ab5bd" stroke-width="1.2" />
                <path d="M65 37V61M53 49H77" stroke="#d65f65" stroke-width="7" stroke-linecap="round" />
                <circle cx="80" cy="17" r="8" fill="#d9eff0" stroke="#91bfc2" />
            @elseif ($design === 'meeting-room')
                <rect width="100" height="100" fill="#e9eef8" />
                <rect x="24" y="26" width="52" height="48" rx="9" fill="#b9c9dc" stroke="#7189a5" stroke-width="1.6" />
                @foreach ([[50,15],[50,85],[13,50],[87,50],[23,19],[77,19],[23,81],[77,81]] as $seat)
                    <rect x="{{ $seat[0] - 5 }}" y="{{ $seat[1] - 4 }}" width="10" height="8" rx="2" fill="#f8fafc" stroke="#7d91a7" stroke-width="1.2" />
                @endforeach
            @elseif ($design === 'music-room')
                <rect width="100" height="100" fill="#eee8f7" />
                <path d="M20 28H76V44H20Z" fill="#9878b8" stroke="#674d83" stroke-width="1.6" />
                <path d="M25 44V75M71 44V75" stroke="#674d83" stroke-width="2" />
                <circle cx="31" cy="78" r="9" fill="#bc9bd4" stroke="#765b91" stroke-width="1.5" />
                <circle cx="68" cy="78" r="9" fill="#bc9bd4" stroke="#765b91" stroke-width="1.5" />
                <path d="M44 13V45M44 13L61 18V49" stroke="#536a9a" stroke-width="3" fill="none" />
                <circle cx="44" cy="47" r="5" fill="#536a9a" /><circle cx="61" cy="51" r="5" fill="#536a9a" />
            @elseif ($design === 'badminton-court')
                <rect width="100" height="100" fill="#d9efdf" />
                <rect x="7" y="5" width="86" height="90" rx="2" fill="#4f9b78" stroke="#ffffff" stroke-width="2" />
                <path d="M7 50H93M50 5V95M7 28H93M7 72H93M18 5V95M82 5V95" stroke="#ffffff" stroke-width="1.4" />
                <path d="M6 50H94" stroke="#eaf7ee" stroke-width="3" stroke-dasharray="2 2" />
            @elseif ($design === 'volleyball-court')
                <rect width="100" height="100" fill="#dcebd6" />
                <rect x="8" y="8" width="84" height="84" rx="2" fill="#d6ad76" stroke="#fff8e9" stroke-width="2" />
                <path d="M50 8V92M8 32H92M8 68H92" stroke="#fff8e9" stroke-width="1.8" />
                <path d="M47 8V92M53 8V92" stroke="#7c8f91" stroke-width="1" stroke-dasharray="1.5 2" />
            @elseif ($design === 'futsal-court')
                <rect width="100" height="100" fill="#d8eadd" />
                <rect x="5" y="8" width="90" height="84" rx="2" fill="#3f9476" stroke="#f5fff8" stroke-width="2" />
                <path d="M50 8V92M5 50H95" stroke="#f5fff8" stroke-width="1.6" />
                <circle cx="50" cy="50" r="12" fill="none" stroke="#f5fff8" stroke-width="1.6" />
                <rect x="5" y="34" width="13" height="32" fill="none" stroke="#f5fff8" stroke-width="1.5" />
                <rect x="82" y="34" width="13" height="32" fill="none" stroke="#f5fff8" stroke-width="1.5" />
            @elseif ($design === 'science-lab')
                <rect width="100" height="100" fill="#e8f1f4" />
                <rect x="7" y="8" width="86" height="84" rx="5" fill="#f8fbfc" stroke="#b7cbd3" stroke-width="1.5" />
                @foreach ([[27,27],[73,27],[27,72],[73,72]] as $spot)
                    <rect x="{{ $spot[0] - 16 }}" y="{{ $spot[1] - 9 }}" width="32" height="18" rx="3" fill="#d6e4e8" stroke="#829eaa" stroke-width="1.4" />
                    <circle cx="{{ $spot[0] }}" cy="{{ $spot[1] }}" r="4.5" fill="#60a5a8" stroke="#39757a" stroke-width="1" />
                @endforeach
                <path d="M46 42L54 42L58 57H42Z" fill="#a6d9d3" stroke="#5d9c96" stroke-width="1.2" />
            @elseif ($design === 'language-lab')
                <rect width="100" height="100" fill="#e9eef8" />
                @foreach ([[24,24],[76,24],[24,76],[76,76]] as $spot)
                    <rect x="{{ $spot[0] - 13 }}" y="{{ $spot[1] - 9 }}" width="26" height="18" rx="3" fill="#d4deec" stroke="#7e94ad" stroke-width="1.2" />
                    <rect x="{{ $spot[0] - 8 }}" y="{{ $spot[1] - 5 }}" width="16" height="9" rx="1" fill="#294b6c" />
                    <path d="M{{ $spot[0] - 4 }} {{ $spot[1] + 10 }}Q{{ $spot[0] }} {{ $spot[1] + 18 }} {{ $spot[0] + 4 }} {{ $spot[1] + 10 }}" fill="none" stroke="#4a6c92" stroke-width="2" />
                @endforeach
                <rect x="39" y="43" width="22" height="14" rx="4" fill="#9ab5d0" />
            @elseif ($design === 'auditorium')
                <rect width="100" height="100" fill="#eee7dc" />
                <rect x="12" y="7" width="76" height="18" rx="3" fill="#896b59" stroke="#654f43" stroke-width="1.5" />
                @foreach ([38,52,66,80] as $cy)
                    @foreach ([20,36,52,68,84] as $cx)
                        <rect x="{{ $cx - 4 }}" y="{{ $cy - 3 }}" width="8" height="6" rx="2" fill="#7185a0" stroke="#4d6078" stroke-width=".8" />
                    @endforeach
                @endforeach
                <path d="M18 30H82" stroke="#c6a789" stroke-width="2" />
            @elseif ($design === 'security-post')
                <rect width="100" height="100" fill="#e4edf4" />
                <rect x="9" y="9" width="82" height="82" rx="5" fill="#f8fbfe" stroke="#9cb1c4" stroke-width="1.5" />
                <rect x="18" y="24" width="64" height="24" rx="3" fill="#c2d2df" stroke="#7892a7" stroke-width="1.4" />
                <rect x="24" y="29" width="52" height="14" rx="2" fill="#8bb7c9" />
                <rect x="31" y="59" width="38" height="18" rx="3" fill="#b88e68" stroke="#8b684d" stroke-width="1.4" />
                <circle cx="50" cy="68" r="4" fill="#e9d3b6" />
            @elseif ($design === 'canteen-kitchen')
                <rect width="100" height="100" fill="#f5ecdf" />
                <rect x="8" y="8" width="84" height="23" rx="3" fill="#c9d8dd" stroke="#839ca3" stroke-width="1.4" />
                <rect x="12" y="39" width="76" height="49" rx="4" fill="#e4d3ba" stroke="#ad9677" stroke-width="1.4" />
                <rect x="18" y="47" width="26" height="30" rx="3" fill="#f8fafc" stroke="#9daeb4" stroke-width="1.2" />
                <circle cx="31" cy="61" r="7" fill="#bdcbd0" stroke="#7c9098" stroke-width="1.2" />
                <rect x="54" y="48" width="27" height="10" rx="2" fill="#d0a66e" stroke="#9f784a" />
                <path d="M57 65H78M57 72H78" stroke="#a17d54" stroke-width="3" stroke-linecap="round" />
            @elseif ($design === 'bicycle-parking')
                <rect width="100" height="100" fill="#e7eef4" />
                <path d="M8 14H92V86H8Z" fill="#f5f8fb" stroke="#9fb2c4" stroke-width="1.4" />
                @foreach ([25,50,75] as $cx)
                    <circle cx="{{ $cx - 7 }}" cy="51" r="8" fill="none" stroke="#526f8a" stroke-width="2" />
                    <circle cx="{{ $cx + 8 }}" cy="51" r="8" fill="none" stroke="#526f8a" stroke-width="2" />
                    <path d="M{{ $cx - 7 }} 51L{{ $cx }} 34L{{ $cx + 8 }} 51L{{ $cx - 7 }} 51M{{ $cx - 2 }} 39H{{ $cx + 5 }}" fill="none" stroke="#2f7898" stroke-width="1.8" />
                @endforeach
            @elseif ($design === 'workshop')
                <rect width="100" height="100" fill="#eee9e0" />
                @foreach ([20,50,80] as $cx)
                    <rect x="{{ $cx - 12 }}" y="18" width="24" height="25" rx="3" fill="#c7a982" stroke="#937550" stroke-width="1.4" />
                    <path d="M{{ $cx - 9 }} 29H{{ $cx + 9 }}M{{ $cx }} 18V43" stroke="#f7eddd" stroke-width="1.5" />
                    <rect x="{{ $cx - 12 }}" y="61" width="24" height="21" rx="3" fill="#b7c2c9" stroke="#738492" stroke-width="1.3" />
                @endforeach
            @elseif ($design === 'lobby')
                <rect width="100" height="100" fill="#e9eff5" />
                <rect x="10" y="16" width="32" height="22" rx="5" fill="#9bb3c8" stroke="#667f98" stroke-width="1.3" />
                <rect x="58" y="16" width="32" height="22" rx="5" fill="#9bb3c8" stroke="#667f98" stroke-width="1.3" />
                <rect x="34" y="52" width="32" height="20" rx="5" fill="#d7bf9f" stroke="#a58a68" stroke-width="1.2" />
                <circle cx="17" cy="79" r="8" fill="#5c9b73" /><circle cx="83" cy="79" r="8" fill="#5c9b73" />
            @elseif ($design === 'cooperative')
                <rect width="100" height="100" fill="#f2eadc" />
                <rect x="9" y="12" width="27" height="76" rx="3" fill="#c29b6b" stroke="#8e6d48" stroke-width="1.4" />
                <rect x="64" y="12" width="27" height="76" rx="3" fill="#c29b6b" stroke="#8e6d48" stroke-width="1.4" />
                @foreach ([25,44,63] as $cy)
                    <path d="M13 {{ $cy }}H32M68 {{ $cy }}H87" stroke="#f8f1e5" stroke-width="5" />
                @endforeach
                <rect x="38" y="62" width="24" height="18" rx="3" fill="#91a8ba" stroke="#637e94" stroke-width="1.2" />
            @elseif ($design === 'reception')
                <rect width="100" height="100" fill="#e9eef5" />
                <rect x="12" y="13" width="76" height="23" rx="5" fill="#c6d6e5" stroke="#8299ad" stroke-width="1.4" />
                <rect x="20" y="18" width="60" height="12" rx="2" fill="#edf4fa" />
                <path d="M17 57H83V80H17Z" fill="#b7c9d9" stroke="#7892a7" stroke-width="1.4" />
                <rect x="38" y="43" width="24" height="12" rx="3" fill="#9ab0c2" stroke="#6c8498" stroke-width="1.2" />
                <circle cx="15" cy="86" r="7" fill="#68a77b" /><circle cx="85" cy="86" r="7" fill="#68a77b" />
            @elseif ($design === 'canteen-seating')
                <rect width="100" height="100" fill="#f4ead5" />
                @foreach ([[27,25],[73,25],[27,72],[73,72]] as $seatTable)
                    <rect x="{{ $seatTable[0] - 10 }}" y="{{ $seatTable[1] - 7 }}" width="20" height="14" rx="3" fill="#c99965" stroke="#916a42" stroke-width="1.4" />
                    @foreach ([-1,1] as $side)
                        <rect x="{{ $seatTable[0] + ($side * 14) - 3 }}" y="{{ $seatTable[1] - 4 }}" width="6" height="8" rx="2" fill="#e7c99d" stroke="#a47b4e" stroke-width=".8" />
                    @endforeach
                @endforeach
                <path d="M7 8H93" stroke="#d7c3a1" stroke-width="3" />
            @elseif ($design === 'science-storage')
                <rect width="100" height="100" fill="#e8edf1" />
                @foreach ([11,39,67] as $rackX)
                    <rect x="{{ $rackX }}" y="12" width="22" height="76" rx="2" fill="#b9c8d2" stroke="#778d9a" stroke-width="1.4" />
                    @foreach ([30,49,68] as $shelfY)
                        <path d="M{{ $rackX + 3 }} {{ $shelfY }}H{{ $rackX + 19 }}" stroke="#edf3f6" stroke-width="2.2" />
                    @endforeach
                @endforeach
            @elseif ($design === 'changing-room')
                <rect width="100" height="100" fill="#e9edf5" />
                @foreach ([12,34,56,78] as $lockerX)
                    <rect x="{{ $lockerX }}" y="10" width="16" height="42" rx="2" fill="#9fb4c9" stroke="#607d98" stroke-width="1.2" />
                    <path d="M{{ $lockerX + 12 }} 17V45" stroke="#e9f0f7" stroke-width="1.2" />
                    <circle cx="{{ $lockerX + 4 }}" cy="31" r="1" fill="#38536e" />
                @endforeach
                <rect x="17" y="68" width="66" height="12" rx="3" fill="#c7a782" stroke="#92734e" stroke-width="1.3" />
            @elseif ($design === 'playground')
                <rect width="100" height="100" fill="#d9efd8" />
                <path d="M9 78Q35 58 60 76T96 61" fill="none" stroke="#d4bd91" stroke-width="9" />
                <path d="M22 21V57M43 21V57M22 21L43 21M22 57L43 57" stroke="#c17d45" stroke-width="3" stroke-linecap="round" />
                <path d="M25 24L40 24L35 39L30 39Z" fill="#f1c96b" stroke="#a97935" stroke-width="1.2" />
                <circle cx="75" cy="30" r="12" fill="#78b17b" stroke="#4c8b58" stroke-width="1.5" />
                <circle cx="73" cy="27" r="4" fill="#b7dfad" />
            @elseif ($design === 'amphitheater')
                <rect width="100" height="100" fill="#eee7dc" />
                <rect x="25" y="8" width="50" height="18" rx="3" fill="#9a7861" stroke="#745844" stroke-width="1.4" />
                @foreach ([38,51,64,77] as $seatY)
                    <path d="M12 {{ $seatY }}H88" stroke="#b4a18a" stroke-width="7" stroke-linecap="round" />
                    <path d="M12 {{ $seatY + 4 }}H88" stroke="#f8f3eb" stroke-width="1.2" />
                @endforeach
            @elseif ($design === 'toilet-public')
                <rect width="100" height="100" fill="#edf4f6" />
                <path d="M5 5H95V95H5Z" fill="none" stroke="#9eb5c0" stroke-width="2" />
                @foreach ([8,39,70] as $bx)
                    <rect x="{{ $bx }}" y="12" width="22" height="42" rx="2" fill="#fff" stroke="#90a8b3" stroke-width="1.5" />
                    <ellipse cx="{{ $bx + 11 }}" cy="32" rx="6" ry="9" fill="#dceaf0" stroke="#6f94a5" stroke-width="1.2" />
                    <path d="M{{ $bx + 5 }} 20H{{ $bx + 17 }}" stroke="#6f94a5" stroke-width="1.2" />
                @endforeach
                <rect x="13" y="69" width="74" height="15" rx="4" fill="#d3e8ed" stroke="#8aabb7" stroke-width="1.5" />
                @foreach ([25,50,75] as $sx)<circle cx="{{ $sx }}" cy="76" r="4" fill="#fff" stroke="#8aabb7" stroke-width="1" />@endforeach
            @elseif ($design === 'classroom-exam')
                <rect width="100" height="100" fill="#edf2f8" />
                <rect x="24" y="7" width="52" height="9" rx="2" fill="#477c68" />
                @foreach ([25,50,75] as $cy)
                    @foreach ([20,50,80] as $cx)
                        <rect x="{{ $cx - 6 }}" y="{{ $cy + 5 }}" width="12" height="9" rx="1.5" fill="#d8bb91" stroke="#98744b" stroke-width="1.1" />
                        <circle cx="{{ $cx }}" cy="{{ $cy + 20 }}" r="3" fill="#8fa5b7" />
                    @endforeach
                @endforeach
            @elseif ($design === 'canteen-counter')
                <rect width="100" height="100" fill="#f6eddd" />
                <rect x="7" y="8" width="86" height="22" rx="3" fill="#bd8d59" stroke="#8f673e" stroke-width="1.6" />
                <path d="M14 19H86" stroke="#f8e9ca" stroke-width="2" stroke-dasharray="4 3" />
                <rect x="12" y="42" width="76" height="10" rx="3" fill="#d7bd98" stroke="#a1845e" stroke-width="1.2" />
                @foreach ([22,50,78] as $cx)
                    <circle cx="{{ $cx }}" cy="72" r="7" fill="#d9e5ed" stroke="#7890a2" stroke-width="1.2" />
                @endforeach
            @elseif ($design === 'motorcycle-parking')
                <rect width="100" height="100" fill="#e8edf2" />
                <path d="M8 8V92M92 8V92" stroke="#91a0ae" stroke-width="2" />
                @foreach ([18,40,62,84] as $cy)
                    <path d="M18 {{ $cy }}H82" stroke="#fff" stroke-width="1.5" stroke-dasharray="3 2" />
                    <g transform="translate(50 {{ $cy + 7 }})" stroke="#34566f" stroke-width="2" fill="none"><circle cx="-7" cy="0" r="4"/><circle cx="7" cy="0" r="4"/><path d="M-7 0L-2 -7H5L7 0M-2 -7L1 -11H5"/></g>
                @endforeach
            @elseif ($design === 'garden-courtyard')
                <rect width="100" height="100" fill="#dff0dd" />
                <path d="M0 62C25 54 34 25 63 29S84 53 100 45V60C81 69 70 45 59 43S32 76 0 79Z" fill="#dfd2af" stroke="#b8a984" stroke-width="1.4" />
                @foreach ([[17,18],[79,17],[20,83],[84,82]] as $tree)
                    <circle cx="{{ $tree[0] }}" cy="{{ $tree[1] }}" r="10" fill="#4c9660" stroke="#327248" stroke-width="1.4" />
                    <circle cx="{{ $tree[0] - 3 }}" cy="{{ $tree[1] - 3 }}" r="3" fill="#b5df9c" />
                @endforeach
            @elseif ($design === 'reading-lounge')
                <rect width="100" height="100" fill="#f3ecdf" />
                @foreach ([8,34,60] as $sx)
                    <rect x="{{ $sx }}" y="8" width="20" height="28" rx="2" fill="#bd9a70" stroke="#876947" stroke-width="1.4" />
                    @foreach ([14,21,28] as $sy)<path d="M{{ $sx + 3 }} {{ $sy }}H{{ $sx + 17 }}" stroke="#f6ead7" stroke-width="3" />@endforeach
                @endforeach
                <rect x="18" y="57" width="64" height="19" rx="5" fill="#9fb7c8" stroke="#617e94" stroke-width="1.5" />
                <circle cx="23" cy="84" r="5" fill="#c7a47d"/><circle cx="77" cy="84" r="5" fill="#c7a47d"/>
            @elseif ($design === 'science-practical')
                <rect width="100" height="100" fill="#e8f1f5" />
                <rect x="7" y="12" width="86" height="16" rx="3" fill="#c2d6df" stroke="#7795a4" stroke-width="1.4" />
                <rect x="7" y="72" width="86" height="16" rx="3" fill="#c2d6df" stroke="#7795a4" stroke-width="1.4" />
                @foreach ([23,50,77] as $cx)
                    <path d="M{{ $cx - 5 }} 39H{{ $cx + 5 }}L{{ $cx + 8 }} 58Q{{ $cx + 8 }} 65 {{ $cx }} 65Q{{ $cx - 8 }} 65 {{ $cx - 8 }} 58Z" fill="#8dc8d4" stroke="#4c8795" stroke-width="1.4" />
                    <path d="M{{ $cx - 4 }} 52H{{ $cx + 4 }}" stroke="#efffff" stroke-width="2" />
                @endforeach
            @elseif ($design === 'school-gate')
                <rect width="100" height="100" fill="#e7eef5" />
                <rect x="7" y="18" width="15" height="70" rx="2" fill="#b3c0cc" stroke="#647789" stroke-width="1.5" />
                <rect x="78" y="18" width="15" height="70" rx="2" fill="#b3c0cc" stroke="#647789" stroke-width="1.5" />
                <path d="M22 28H78V78H22Z" fill="#cad7e2" stroke="#6d8498" stroke-width="1.5" />
                @foreach ([30,40,50,60,70] as $gx)<path d="M{{ $gx }} 30V77" stroke="#60798d" stroke-width="2.3" />@endforeach
                <path d="M7 18H93" stroke="#a47a43" stroke-width="5" />
            @elseif ($design === 'flag-field')
                <rect width="100" height="100" fill="#dcefd9" />
                <rect x="6" y="6" width="88" height="88" rx="2" fill="none" stroke="#6fa876" stroke-width="1.5" stroke-dasharray="3 2" />
                <path d="M50 12V88" stroke="#f8fff7" stroke-width="1.7" />
                <circle cx="50" cy="50" r="11" fill="none" stroke="#f8fff7" stroke-width="1.5" />
                <path d="M50 12V3M50 3L73 9L50 16Z" fill="#e8bd57" stroke="#a47d36" stroke-width="1.1" />
            @elseif ($design === 'staff-room')
                <rect width="100" height="100" fill="#e9eef4" />
                @foreach ([[25,30],[75,30],[25,70],[75,70]] as $desk)
                    <rect x="{{ $desk[0] - 14 }}" y="{{ $desk[1] - 8 }}" width="28" height="16" rx="2" fill="#c4d2de" stroke="#748a9b" stroke-width="1.3" />
                    <rect x="{{ $desk[0] - 4 }}" y="{{ $desk[1] - 5 }}" width="8" height="6" rx="1" fill="#fff" stroke="#90a0ae" stroke-width=".8" />
                @endforeach
                <rect x="8" y="5" width="28" height="10" rx="2" fill="#a9bdca" />

            @elseif ($design === 'toilet-accessible')
                <rect width="100" height="100" fill="#e5f0f4" />
                <rect x="7" y="7" width="86" height="86" rx="5" fill="#f8fcfd" stroke="#a4bac3" stroke-width="2" />
                <path d="M57 9V91" stroke="#b6c8cf" stroke-width="2" stroke-dasharray="3 3" />
                <rect x="15" y="16" width="32" height="24" rx="5" fill="#d7e7ed" stroke="#8aa5b0" stroke-width="1.5" />
                <ellipse cx="31" cy="54" rx="11" ry="14" fill="#fff" stroke="#829aa6" stroke-width="2" />
                <circle cx="73" cy="32" r="8" fill="none" stroke="#2877b7" stroke-width="3" />
                <path d="M73 40V68M61 52H84M73 68L63 83M73 68L83 83" stroke="#2877b7" stroke-width="3" stroke-linecap="round" />
            @elseif ($design === 'chemistry-lab')
                <rect width="100" height="100" fill="#e5eef4" />
                @foreach ([18,50,82] as $cx)
                    <rect x="{{ $cx - 13 }}" y="12" width="26" height="22" rx="3" fill="#f8fbfd" stroke="#7c9aab" stroke-width="1.6" />
                    <path d="M{{ $cx - 5 }} 18V25L{{ $cx - 1 }} 30H{{ $cx + 7 }}L{{ $cx + 10 }} 22V18" fill="#b7e2e1" stroke="#488e94" stroke-width="1.4" />
                    <rect x="{{ $cx - 14 }}" y="57" width="28" height="24" rx="3" fill="#c6d7e2" stroke="#748da0" stroke-width="1.5" />
                    <path d="M{{ $cx - 9 }} 63H{{ $cx + 9 }}M{{ $cx - 9 }} 70H{{ $cx + 9 }}" stroke="#fff" stroke-width="2" />
                @endforeach
            @elseif ($design === 'biology-lab')
                <rect width="100" height="100" fill="#e4f1e8" />
                @foreach ([[25,25],[75,25],[25,75],[75,75]] as $spot)
                    <rect x="{{ $spot[0] - 16 }}" y="{{ $spot[1] - 10 }}" width="32" height="20" rx="3" fill="#fff" stroke="#7c9e88" stroke-width="1.4" />
                    <circle cx="{{ $spot[0] }}" cy="{{ $spot[1] }}" r="5" fill="#84b7a0" stroke="#477b61" stroke-width="1.2" />
                @endforeach
                <path d="M47 42H53V58H47Z" fill="#a5d5c2" stroke="#568e78" stroke-width="1.3" />
                <path d="M50 42V32M46 32H54" stroke="#568e78" stroke-width="2" />
            @elseif ($design === 'classroom-u-shape')
                <rect width="100" height="100" fill="#e7eef8" />
                <path d="M18 16H82V29H31V71H69V29H82V84H18Z" fill="#a9bdd3" stroke="#637f9c" stroke-width="2" />
                @foreach ([26,43,60,77] as $cx)
                    <rect x="{{ $cx - 5 }}" y="7" width="10" height="7" rx="1.5" fill="#fff" stroke="#7189a0" />
                    <rect x="{{ $cx - 5 }}" y="86" width="10" height="7" rx="1.5" fill="#fff" stroke="#7189a0" />
                @endforeach
                <rect x="38" y="38" width="24" height="20" rx="3" fill="#dce8f3" stroke="#8da4b9" stroke-dasharray="3 2" />
            @elseif ($design === 'canteen-kiosk')
                <rect width="100" height="100" fill="#f6ead8" />
                <rect x="8" y="10" width="84" height="25" rx="4" fill="#c99b67" stroke="#8c6845" stroke-width="2" />
                <path d="M13 27H87" stroke="#fff3df" stroke-width="3" />
                @foreach ([24,50,76] as $cx)
                    <circle cx="{{ $cx }}" cy="65" r="8" fill="#e8c99e" stroke="#a77c4e" stroke-width="1.5" />
                    <path d="M{{ $cx }} 73V87" stroke="#9a744e" stroke-width="2" />
                @endforeach
                <rect x="15" y="43" width="70" height="5" rx="2" fill="#e1ba87" />
            @elseif ($design === 'bus-parking')
                <rect width="100" height="100" fill="#e5ebf2" />
                <path d="M8 8V92M92 8V92" stroke="#fff" stroke-width="2" stroke-dasharray="5 4" />
                <rect x="25" y="9" width="50" height="82" rx="9" fill="#477ca8" stroke="#294e70" stroke-width="2" />
                <rect x="31" y="16" width="38" height="20" rx="3" fill="#d9edf8" />
                <rect x="31" y="42" width="38" height="32" rx="3" fill="#b8d8e9" />
                <path d="M31 78H69" stroke="#f6d36e" stroke-width="3" />
                <circle cx="28" cy="28" r="3" fill="#27394b" /><circle cx="72" cy="28" r="3" fill="#27394b" />
                <circle cx="28" cy="78" r="3" fill="#27394b" /><circle cx="72" cy="78" r="3" fill="#27394b" />
            @elseif ($design === 'tropical-garden')
                <rect width="100" height="100" fill="#dcefdc" />
                <path d="M0 50H100M50 0V100" stroke="#f6f4e8" stroke-width="12" />
                @foreach ([[23,23],[77,23],[23,77],[77,77]] as $tree)
                    <circle cx="{{ $tree[0] }}" cy="{{ $tree[1] }}" r="12" fill="#4c9b68" stroke="#28744b" stroke-width="2" />
                    <path d="M{{ $tree[0] - 8 }} {{ $tree[1] }}Q{{ $tree[0] }} {{ $tree[1] - 14 }} {{ $tree[0] + 8 }} {{ $tree[1] }}Q{{ $tree[0] }} {{ $tree[1] + 14 }} {{ $tree[0] - 8 }} {{ $tree[1] }}Z" fill="#9bd18c" />
                @endforeach
            @elseif ($design === 'school-entrance')
                <rect width="100" height="100" fill="#e5edf4" />
                <path d="M8 88H92" stroke="#8c9ead" stroke-width="5" />
                <rect x="10" y="18" width="13" height="70" rx="2" fill="#71869a" />
                <rect x="77" y="18" width="13" height="70" rx="2" fill="#71869a" />
                <path d="M23 34H77M23 48H77M23 62H77" stroke="#526b80" stroke-width="3" />
                <path d="M23 34L50 48L77 34M23 62L50 48L77 62" stroke="#9bb1c1" stroke-width="1.4" fill="none" />
                <rect x="43" y="10" width="14" height="13" rx="2" fill="#d8b76f" stroke="#8c6e3d" />
            @elseif ($design === 'flag-ceremony')
                <rect width="100" height="100" fill="#e1efdd" />
                <rect x="8" y="8" width="84" height="84" fill="none" stroke="#fff" stroke-width="2" />
                <path d="M50 8V92" stroke="#fff" stroke-width="1.5" />
                <circle cx="50" cy="50" r="10" fill="none" stroke="#fff" stroke-width="1.5" />
                <path d="M50 13L72 18L50 27Z" fill="#e34d4d" stroke="#a92e2e" stroke-width="1" />
                <path d="M50 13V8" stroke="#64748b" stroke-width="3" />
            @elseif ($design === 'multipurpose-hall')
                <rect width="100" height="100" fill="#e9e5f2" />
                <rect x="20" y="7" width="60" height="17" rx="3" fill="#8c6cb1" stroke="#604782" stroke-width="1.6" />
                @foreach ([37,63] as $cx)
                    @foreach ([39,59,79] as $cy)
                        <rect x="{{ $cx - 7 }}" y="{{ $cy - 5 }}" width="14" height="10" rx="2" fill="#b6a5d0" stroke="#796596" stroke-width="1" />
                    @endforeach
                @endforeach
                <path d="M10 31H90" stroke="#c4b6d8" stroke-width="2" stroke-dasharray="3 3" />
            @elseif ($design === 'first-aid-room')
                <rect width="100" height="100" fill="#e5f1f2" />
                <rect x="12" y="25" width="76" height="52" rx="6" fill="#fff" stroke="#91b5bb" stroke-width="2" />
                <rect x="18" y="33" width="46" height="35" rx="5" fill="#d4e9ec" stroke="#88adb3" stroke-width="1.4" />
                <path d="M41 40V60M31 50H51" stroke="#db5b63" stroke-width="6" stroke-linecap="round" />
                <rect x="70" y="36" width="10" height="28" rx="2" fill="#b5d8d6" stroke="#72a5a4" />
                <path d="M75 43V57M69 50H81" stroke="#fff" stroke-width="2" />

            @elseif ($design === 'library-study')
                <rect width="100" height="100" fill="#f1eadc" />
                <rect x="8" y="9" width="23" height="82" rx="3" fill="#b99468" stroke="#816344" stroke-width="1.5" />
                <rect x="69" y="9" width="23" height="82" rx="3" fill="#b99468" stroke="#816344" stroke-width="1.5" />
                @foreach ([20,38,56,74] as $cy)
                    <path d="M12 {{ $cy }}H27M73 {{ $cy }}H88" stroke="#f8f1e6" stroke-width="4" />
                @endforeach
                <rect x="37" y="29" width="26" height="42" rx="4" fill="#d7c5a6" stroke="#967a53" stroke-width="1.5" />
                <rect x="43" y="36" width="14" height="28" rx="2" fill="#f8f5ed" stroke="#b39b77" />
            @elseif ($design === 'art-room')
                <rect width="100" height="100" fill="#f3e9ef" />
                <rect x="9" y="12" width="82" height="24" rx="4" fill="#fff" stroke="#b98ca6" stroke-width="1.5" />
                <path d="M17 29L29 17L40 29L52 17L64 29L78 17" fill="none" stroke="#d28aa9" stroke-width="3" />
                @foreach ([25,50,75] as $cx)
                    <rect x="{{ $cx - 9 }}" y="56" width="18" height="22" rx="3" fill="#d6c5d0" stroke="#987b90" stroke-width="1.3" />
                    <circle cx="{{ $cx }}" cy="49" r="5" fill="#f0c46b" stroke="#a5803c" />
                @endforeach
            @elseif ($design === 'drama-room')
                <rect width="100" height="100" fill="#eee6f4" />
                <rect x="12" y="8" width="76" height="24" rx="3" fill="#8b6b9f" stroke="#5f4771" stroke-width="1.5" />
                <path d="M12 35Q30 48 50 35Q70 48 88 35V47H12Z" fill="#c9a8cf" />
                @foreach ([28,50,72] as $cx)
                    <rect x="{{ $cx - 8 }}" y="62" width="16" height="12" rx="5" fill="#c3b3d1" stroke="#78628f" />
                    <path d="M{{ $cx - 8 }} 79H{{ $cx + 8 }}" stroke="#78628f" stroke-width="2" />
                @endforeach
            @elseif ($design === 'teacher-meeting')
                <rect width="100" height="100" fill="#e8edf5" />
                <rect x="18" y="30" width="64" height="40" rx="10" fill="#b8c9dc" stroke="#758ba4" stroke-width="1.8" />
                @foreach ([[28,18],[50,16],[72,18],[28,82],[50,84],[72,82],[8,50],[92,50]] as $seat)
                    <rect x="{{ $seat[0] - 5 }}" y="{{ $seat[1] - 4 }}" width="10" height="8" rx="2" fill="#fff" stroke="#8196ac" stroke-width="1.2" />
                @endforeach
                <rect x="45" y="42" width="10" height="16" rx="2" fill="#e8f1f8" stroke="#839bb3" />
            @elseif ($design === 'toilet-stall')
                <rect width="100" height="100" fill="#e7f0f3" />
                @foreach ([8,39,70] as $x)
                    <rect x="{{ $x }}" y="12" width="22" height="76" rx="3" fill="#f9fcfd" stroke="#8da6b1" stroke-width="1.5" />
                    <ellipse cx="{{ $x + 11 }}" cy="48" rx="6" ry="10" fill="#fff" stroke="#78939f" stroke-width="1.4" />
                    <path d="M{{ $x + 3 }} 12V23M{{ $x + 19 }} 12V23" stroke="#78939f" stroke-width="1.3" />
                @endforeach
                <path d="M12 91H88" stroke="#5da8b8" stroke-width="3" />
            @elseif ($design === 'garden-pond')
                <rect width="100" height="100" fill="#dff0e9" />
                <path d="M10 0V100M90 0V100" stroke="#f8f4df" stroke-width="9" />
                <ellipse cx="50" cy="50" rx="27" ry="20" fill="#8ed1d0" stroke="#378e91" stroke-width="2" />
                <path d="M32 50Q50 35 68 50Q50 65 32 50Z" fill="#bce9dc" />
                @foreach ([[21,20],[79,20],[21,80],[79,80]] as $plant)
                    <circle cx="{{ $plant[0] }}" cy="{{ $plant[1] }}" r="7" fill="#65a96e" stroke="#36774b" stroke-width="1.2" />
                @endforeach
            @elseif ($design === 'bike-shelter')
                <rect width="100" height="100" fill="#e7edf3" />
                <path d="M8 25L50 8L92 25" fill="#b8c8d6" stroke="#71879b" stroke-width="2" />
                <path d="M14 25V88M86 25V88" stroke="#71879b" stroke-width="3" />
                @foreach ([28,50,72] as $cx)
                    <circle cx="{{ $cx - 7 }}" cy="68" r="7" fill="none" stroke="#3d718b" stroke-width="2" />
                    <circle cx="{{ $cx + 7 }}" cy="68" r="7" fill="none" stroke="#3d718b" stroke-width="2" />
                    <path d="M{{ $cx - 7 }} 68L{{ $cx }} 51L{{ $cx + 7 }} 68L{{ $cx - 7 }} 68M{{ $cx }} 51L{{ $cx + 3 }} 47" fill="none" stroke="#3d718b" stroke-width="2" />
                @endforeach
            @elseif ($design === 'bus-stop')
                <rect width="100" height="100" fill="#eaf0f6" />
                <path d="M12 35L50 12L88 35" fill="#aebfce" stroke="#617b92" stroke-width="2" />
                <path d="M18 35V78M82 35V78" stroke="#617b92" stroke-width="3" />
                <rect x="24" y="58" width="52" height="8" rx="2" fill="#a8794f" stroke="#765538" />
                <path d="M29 66V80M71 66V80" stroke="#765538" stroke-width="2.5" />
                <rect x="42" y="39" width="16" height="14" rx="3" fill="#d5e9f5" stroke="#5682a0" stroke-width="1.4" />
            @elseif ($design === 'basketball-training')
                <rect width="100" height="100" fill="#d9eadf" />
                <rect x="6" y="6" width="88" height="88" rx="2" fill="#4d9c7a" stroke="#fff" stroke-width="2" />
                <path d="M6 50H94M50 6V94" stroke="#fff" stroke-width="1.6" />
                <circle cx="50" cy="50" r="12" fill="none" stroke="#fff" stroke-width="1.5" />
                <path d="M6 29H20V71H6M94 29H80V71H94" fill="none" stroke="#fff" stroke-width="1.5" />
                <circle cx="13" cy="50" r="3" fill="#f6c56d" /><circle cx="87" cy="50" r="3" fill="#f6c56d" />
            @elseif ($design === 'ceremony-stage')
                <rect width="100" height="100" fill="#eee7dc" />
                <rect x="12" y="16" width="76" height="36" rx="4" fill="#b78f69" stroke="#7f5e40" stroke-width="2" />
                <path d="M20 52V70H80V52M25 70V82H75V70" fill="#d7c0a2" stroke="#947653" stroke-width="1.5" />
                <rect x="44" y="7" width="12" height="9" fill="#e8bd65" stroke="#9b7539" />
                <path d="M50 7V2" stroke="#64748b" stroke-width="2" />
            @elseif ($design === 'prayer-wash')
                <rect width="100" height="100" fill="#e3f0f3" />
                <rect x="8" y="12" width="84" height="76" rx="5" fill="#f8fcfd" stroke="#a1bac2" stroke-width="1.5" />
                @foreach ([22,50,78] as $cx)
                    <rect x="{{ $cx - 8 }}" y="25" width="16" height="35" rx="4" fill="#c9e4e9" stroke="#75aab7" stroke-width="1.3" />
                    <path d="M{{ $cx }} 11V22M{{ $cx - 5 }} 22H{{ $cx + 5 }}" stroke="#428ca1" stroke-width="2" />
                    <path d="M{{ $cx }} 61V75" stroke="#428ca1" stroke-width="2" />
                @endforeach
                <path d="M12 80H88" stroke="#a4cbd4" stroke-width="3" />
            @endif
            </g>
        </g>
    </svg>
@endif
