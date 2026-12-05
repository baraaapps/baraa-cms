{{-- Gradient placeholder with the first letter of the title (no external images). --}}
@php
    $initial = mb_substr(trim($title ?? 'ب'), 0, 1, 'UTF-8');
    $variant = 'ph-' . ((crc32($title ?? 'ب') % 4) + 1);
    $cls = trim('ph ' . $variant . ' ' . ($class ?? ''));
@endphp
<div class="{{ $cls }}"><span>{{ $initial }}</span></div>
