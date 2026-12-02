@php
    $fotoUrl = $fotoUrl ?? null;
    $alt     = $alt ?? 'Alat';
    // object-contain: seluruh foto tetap terlihat, tidak terpotong.
    $kelas   = $kelas ?? 'w-full h-full object-contain';
@endphp

<img src="{{ $fotoUrl ?: asset('images/tools/default-tool.svg') }}"
     alt="{{ $fotoUrl ? $alt : 'Foto default ' . $alt }}"
     class="{{ $kelas }}"
     loading="lazy">
