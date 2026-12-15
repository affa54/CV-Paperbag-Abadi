<fieldset class="space-y-3">
    <legend class="text-sm font-semibold">Bahan yang dipasok</legend>
    <p class="text-xs text-slate-600">Pemasok pertama menjadi pemasok utama. Ganti pilihan utama melalui master bahan.</p>
    @foreach($bahanList as $material)
        @php $pivot = $supplier?->bahanBaku->find($material->id)?->pivot; @endphp
        <div class="border-t border-line pt-2 text-sm">
            <label><input type="checkbox" name="bahan_ids[]" value="{{ $material->id }}" @checked($pivot)> {{ $material->nama }} · {{ $material->satuan?->kode }}</label>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-2">
                <x-ui.input label="Estimasi (Rp)" name="pasokan[{{ $material->id }}][harga_estimasi]" type="number" min="0" step="0.01" :value="$pivot?->harga_estimasi" />
                <x-ui.input label="Minimum" name="pasokan[{{ $material->id }}][min_order_qty]" type="number" min="0" step="0.0001" :value="$pivot?->min_order_qty" />
                <x-ui.input label="Waktu (hari)" name="pasokan[{{ $material->id }}][lead_time_hari]" type="number" min="0" :value="$pivot?->lead_time_hari" />
                <label class="self-center"><input type="checkbox" name="pasokan[{{ $material->id }}][is_utama]" value="1" @checked($pivot?->is_utama)> Utama</label>
            </div>
        </div>
    @endforeach
</fieldset>
