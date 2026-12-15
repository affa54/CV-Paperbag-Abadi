<td class="px-4 py-3 text-xs">
    {{ $tarif->berlaku_mulai->format('d/m/Y') }} – {{ $tarif->berlaku_sampai?->format('d/m/Y') ?? 'seterusnya' }}
    <p class="text-slate-600">{{ $tarif->catatan }}</p>
</td>
<td class="px-4 py-3">{{ $tarif->ditetapkanOleh?->name ?? 'Belum tercatat' }}</td>
<td class="px-4 py-3">
    @if(! $tarif->is_active || $tarif->berlaku_sampai?->lt(today()))
        Riwayat
    @elseif($tarif->berlaku_mulai->gt(today()))
        Terjadwal
    @else
        Dalam periode
    @endif
</td>
