@php
    $fotoUrl = $fotoUrl ?? null;
    $alt     = $alt ?? 'Alat';
    $kelas   = $kelas ?? 'w-full h-full object-cover';
@endphp

<img src="{{ $fotoUrl ?: asset('images/tools/default-tool.svg') }}"
     alt="{{ $fotoUrl ? $alt : 'Foto default ' . $alt }}"
     class="{{ $kelas }}"
     loading="lazy">
