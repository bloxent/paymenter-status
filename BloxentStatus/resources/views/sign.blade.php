@php
    $wide = fn (string $text): int => (int) ceil(array_sum(array_map(fn (string $one): float => strlen($one) > 2 ? 13 : 7.2, mb_str_split($text))));
    [$a, $b] = [$wide($name), $wide($says)];
    $all = $a + $b + 46;
@endphp
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $all }}" height="28" viewBox="0 0 {{ $all }} 28" role="img" aria-label="{{ $name }}: {{ $says }}"><title>{{ $name }}: {{ $says }}</title><rect width="{{ $all }}" height="28" rx="7" fill="#1f2328"/><g font-family="system-ui,-apple-system,Segoe UI,Roboto,sans-serif" font-size="13" fill="#fff"><text x="10" y="18.5" font-weight="600" textLength="{{ $a }}" lengthAdjust="spacingAndGlyphs">{{ $name }}</text><circle cx="{{ $a + 23 }}" cy="14" r="4" fill="{{ $dot }}"/><text x="{{ $a + 34 }}" y="18.5" textLength="{{ $b }}" lengthAdjust="spacingAndGlyphs">{{ $says }}</text></g></svg>
