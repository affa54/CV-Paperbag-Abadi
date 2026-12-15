<fieldset class="space-y-3">
    <legend class="text-sm font-bold">Rute produksi</legend>
    <p class="text-xs text-slate-600">Pilih tahap yang diperlukan. Pra-Packing selalu menjadi pemeriksaan terakhir.</p>
    @foreach($tahapMaster as $stage)
        @php($last = $stage->titik_qc_kode === 'qc_pra_packing')
        <div class="border-b border-line pb-2 text-sm" x-data="{ active: @js((bool) ($last || $stage->wajib_default || $custom)) }">
            <label class="flex items-center gap-2 font-medium">
                @if($last)
                    <input type="hidden" name="tahap_ids[]" value="{{ $stage->id }}">
                @endif
                <input type="checkbox" name="tahap_ids[]" value="{{ $stage->id }}" x-model="active" @disabled($last)>
                {{ $stage->nama }}
            </label>
            <details x-show="active" class="ml-5 mt-1 text-xs">
                <summary>Atur urutan, tenaga kerja dan mutu</summary>
                <div class="mt-3 grid sm:grid-cols-2 gap-3">
                    @unless($last)
                        <x-ui.input label="Urutan" name="rute[{{ $stage->id }}][urutan]" type="number" min="1" max="99" :value="$loop->iteration" />
                    @endunless
                    <x-ui.input label="Jumlah pekerja" name="rute[{{ $stage->id }}][tenaga]" type="number" min="1" max="999" />
                </div>
                <x-ui.input label="Standar pemeriksaan" name="rute[{{ $stage->id }}][standar]" :value="$stage->standar_qc_default" />
                @if(!$last && $stage->titik_qc_kode)
                    <div class="my-3 space-y-2" x-data="{ skip: false }">
                        <label><input type="checkbox" value="1" x-model="skip" name="rute[{{ $stage->id }}][tanpa_qc]"> Kecualikan QC tahap ini</label>
                        <div x-show="skip">
                            <x-ui.input label="Alasan pengecualian" name="rute[{{ $stage->id }}][alasan]" maxlength="255" />
                        </div>
                    </div>
                @endif
            </details>
        </div>
    @endforeach
</fieldset>
