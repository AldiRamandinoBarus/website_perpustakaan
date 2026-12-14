@props([
    'status',
    'label' => null,
])

@php
    $normalized = strtolower((string) $status);

    $classes = match ($normalized) {
        'available', 'tersedia', 'good', 'baik', 'paid', 'lunas', 'returned', 'dikembalikan', 'fulfilled', 'selesai' => 'bg-[#DCFCE7] text-[#166534] border-[#BBF7D0]',
        'borrowed', 'dipinjam', 'waiting', 'menunggu' => 'bg-[#FEF3C7] text-[#92400E] border-[#FDE68A]',
        'reserved', 'direservasi', 'ready', 'siap diambil' => 'bg-[#DBEAFE] text-[#1E40AF] border-[#BFDBFE]',
        'overdue', 'terlambat', 'damaged', 'rusak', 'lost', 'hilang', 'unpaid', 'belum lunas', 'denda', 'expired', 'kedaluwarsa', 'stok habis' => 'bg-[#FEE2E2] text-[#991B1B] border-[#FECACA]',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };

    $text = $label ?? match ($normalized) {
        'available' => 'Tersedia',
        'borrowed' => 'Dipinjam',
        'reserved' => 'Direservasi',
        'returned' => 'Dikembalikan',
        'overdue' => 'Terlambat',
        'good' => 'Baik',
        'damaged' => 'Rusak',
        'lost' => 'Hilang',
        'waiting' => 'Menunggu Antrean',
        'ready' => 'Siap Diambil',
        'fulfilled' => 'Terpenuhi',
        'expired' => 'Kedaluwarsa',
        'paid' => 'Lunas',
        'unpaid' => 'Belum Lunas',
        default => ucfirst($status),
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold tracking-tight {$classes}"]) }}>
    {{ $text }}
</span>
