{{-- Tingkat aktivitas: warna, angka Romawi, dan kata selalu bersama. --}}
@props(['level' => null])
<span {{ $attributes->class(['raksa-level']) }} data-level="{{ $level ?? 0 }}" data-mark="{{ [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'][$level] ?? '?' }}">{{ [1 => 'Normal', 2 => 'Waspada', 3 => 'Siaga', 4 => 'Awas'][$level] ?? 'Belum diketahui' }}</span>
