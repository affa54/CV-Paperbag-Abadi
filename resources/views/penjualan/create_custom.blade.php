<x-layouts.app
    title="Buat Penjualan Custom"
    pageTitle="Buat Pesanan Paperbag Custom"
    pageDescription="Formulir bertahap untuk mencatat spesifikasi pelanggan, perhitungan tarif, desain, dan penawaran harga."
    :breadcrumbs="[['label' => 'Penjualan', 'url' => route('penjualan.index')], ['label' => 'Buat Penjualan Custom']]"
>
    <form
        method="POST"
        action="{{ route('penjualan.custom.store') }}"
        enctype="multipart/form-data"
        x-data="customOrder(@js(old('pelanggan_id','')), @js(old('alamat_pelanggan_id','')), @js(route('penjualan.custom.estimasi')))"
        x-on:input.debounce.250ms="estimate()" x-on:change="estimate()"
        x-on:submit="if(step !== 5 || !quote) $event.preventDefault()"

        class="space-y-6"
    >
        @csrf

        {{-- Stepper --}}
        <div class="bg-white rounded-xl border border-[#E5E7EB] p-4">
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                <template x-for="(label, index) in steps" :key="index">
                    <button
                        type="button"
                        x-on:click="go(index + 1)"
                        :class="step === index + 1 ? 'bg-[#333E5B] text-white border-[#333E5B]' : 'bg-[#F6F7FB] text-[#6B7280] border-[#E5E7EB]'"
                        class="px-3 py-2.5 rounded-lg border text-xs font-semibold text-left flex items-center gap-2 transition-colors"
                    >
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px]"
                              :class="step === index + 1 ? 'bg-[#F4C542] text-[#253047]' : 'bg-white text-[#253047]'"
                              x-text="index + 1"></span>
                        <span class="truncate" x-text="label"></span>
                    </button>
                </template>
            </div>
        </div>

        {{-- Tahap 1: Pelanggan --}}
        <x-ui.card title="Tahap 1: Informasi Pelanggan" x-show="step === 1">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-ui.select label="Pelanggan" name="pelanggan_id" x-model="customer" x-on:change="address = ''" :options="$pelangganList->mapWithKeys(fn($p) => [$p->id => $p->nama.' ('.$p->no_telepon.')'])->toArray()" required />
                <x-ui.alamat :pelanggan="$pelangganList" />
                <x-ui.select label="Sumber Pelayanan" name="sumber_pelayanan" :options="['whatsapp' => 'WhatsApp', 'datang_langsung' => 'Datang Langsung']" selected="whatsapp" required />
                <x-ui.select label="Metode Penyerahan" name="metode_penyerahan" :options="['dikirim' => 'Dikirim', 'ambil_sendiri' => 'Ambil Sendiri']" selected="dikirim" required />
            </div>
            <div class="mt-5 flex justify-end">
                <x-ui.button type="button" variant="primary" x-on:click="go(2)">Lanjut ke Spesifikasi</x-ui.button>
            </div>
        </x-ui.card>

        {{-- Tahap 2: Spesifikasi Produk --}}
        <x-ui.card title="Tahap 2: Spesifikasi Produk Custom" x-show="step === 2" x-cloak>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <x-ui.select label="Contoh template" name="produk_id" placeholder="Tanpa template" x-model="templateId" :options="$produkList->pluck('nama','id')->all()" />
                @foreach($produkList as $template)
                    <div x-show="templateId == {{ $template->id }}"><x-ui.berkas jenis="produk" :id="$template->id" :path="$template->foto_path" :label="$template->nama" compact /></div>
                @endforeach
                <x-ui.input label="Jenis / Nama Paperbag Custom" name="jenis_produk" placeholder="Paperbag Boutique Laminasi Doff" required />
                <x-ui.input label="Jumlah Pesanan" name="jumlah_pcs" type="number" min="1" value="500" suffix="pcs" required />
                <x-ui.input label="Target Selesai" name="target_selesai" type="date" />
                <x-ui.input label="Panjang" name="panjang_cm" type="number" step="0.5" value="25" suffix="cm" required />
                <x-ui.input label="Lebar / Gusset" name="lebar_cm" type="number" step="0.5" value="10" suffix="cm" required />
                <x-ui.input label="Tinggi" name="tinggi_cm" type="number" step="0.5" value="32" suffix="cm" required />
                <x-ui.select label="Referensi Bahan Baku" name="bahan_baku_id" placeholder="Pilih bahan utama (opsional)" :options="$bahanList->pluck('nama', 'id')->toArray()" />
                <x-ui.input label="Spesifikasi Bahan & Gramatur" name="spesifikasi_bahan" placeholder="Art Carton 230 gsm" required />
                <x-ui.input label="Warna" name="warna" placeholder="Putih / Full Color" />
                <x-ui.input label="Detail Cetakan" name="cetakan" placeholder="Offset 2 Warna / Sablon 1 Sisi" />
                <x-ui.input label="Jenis Tali" name="tali" placeholder="Tali Kur Hitam 40 cm" />
                <x-ui.input label="Finishing" name="finishing" placeholder="Laminasi Doff + Mata Ayam" />
            </div>
            <div class="mt-4 space-y-1.5">
                <label class="block text-sm font-medium text-[#253047]">Catatan Khusus Pelanggan</label>
                <textarea name="catatan_khusus" rows="2" class="w-full rounded-lg border border-[#E5E7EB] px-3.5 py-2.5 text-sm"></textarea>
            </div>
            <div class="mt-5 flex justify-between">
                <x-ui.button type="button" variant="secondary" x-on:click="go(1)">Kembali</x-ui.button>
                <x-ui.button type="button" variant="primary" x-on:click="go(3)">Lanjut ke Perhitungan Harga</x-ui.button>
            </div>
        </x-ui.card>

        {{-- Tahap 3: Opsi & Tarif Custom --}}
        <x-ui.card title="Tahap 3: Pilihan Opsi Tarif & Harga Kesepakatan" subtitle="Sistem akan menghitung otomatis berdasarkan tarif resmi yang ditetapkan Pimpinan." x-show="step === 3" x-cloak>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                @foreach($opsiList as $opsi)

                    <label class="flex items-start gap-3 p-3 rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] cursor-pointer">
                        <input type="checkbox" name="opsi_ids[]" value="{{ $opsi->id }}" class="mt-1 rounded border-[#E5E7EB] text-[#333E5B]">
                        <div class="text-xs">
                            <p class="font-semibold text-[#253047]">{{ strtoupper($opsi->kategori) }} — {{ $opsi->nama_opsi }}</p>
                            <p class="text-[#6B7280]">
                                    <span x-text="optionCost({{ $opsi->id }})"></span>
                            </p>
                        </div>
                    </label>
                @endforeach
            </div>
            <p class="my-4 font-semibold text-brand" aria-live="polite" x-text="total"></p>
            <x-ui.input
                label="Harga Kesepakatan Total (Opsional, Rp)"
                name="harga_kesepakatan_total"
                type="number"
                step="0.01"
                hint="Kosongkan untuk menggunakan hasil kalkulasi otomatis dari tarif Pimpinan."
            />

            <div class="mt-5 flex justify-between">
                <x-ui.button type="button" variant="secondary" x-on:click="go(2)">Kembali</x-ui.button>
                <x-ui.button type="button" variant="primary" x-on:click="go(4)">Lanjut ke Desain</x-ui.button>
            </div>
        </x-ui.card>

        {{-- Tahap 4: Desain & Penawaran --}}
        <x-ui.card title="Tahap 4: Unggah Desain Awal (Opsional)" x-show="step === 4" x-cloak>
            <div class="space-y-4">
                <x-ui.input label="File Desain (PDF / PNG / JPG / WEBP)" name="desain_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp" />
                <x-ui.input label="Catatan Desain" name="catatan_desain" placeholder="Contoh: Logo di sisi depan & belakang..." />
            </div>
            <div class="mt-5 flex justify-between">
                <x-ui.button type="button" variant="secondary" x-on:click="go(3)">Kembali</x-ui.button>
                <x-ui.button type="button" variant="primary" x-on:click="go(5)">Tinjau & Simpan</x-ui.button>
            </div>
        </x-ui.card>

        {{-- Tahap 5: Ringkasan & Simpan --}}
        <x-ui.card title="Tahap 5: Simpan Pesanan & Penawaran" x-show="step === 5" x-cloak>
            <dl class="grid gap-3 sm:grid-cols-3 mb-5">
                <template x-for="field in summary">
                    <div><dt class="text-xs text-slate-600" x-text="field.label"></dt><dd x-text="field.value" class="font-medium"></dd></div>
                </template>
            </dl>
            <p class="font-semibold mb-4" x-text="total"></p>
            <x-ui.alert type="info" title="Alur Persetujuan & Produksi">
                Setelah disimpan, pesanan berstatus <strong>Menunggu Persetujuan Pelanggan</strong>. SPK tidak akan dibuat otomatis sebelum pelanggan menyetujui desain & harga, transaksi disahkan, dan divalidasi Kepala Produksi.
            </x-ui.alert>

            <div class="mt-5 flex justify-between">
                <x-ui.button type="button" variant="secondary" x-on:click="go(4)">Kembali</x-ui.button>
                <x-ui.button type="submit" x-bind:disabled="!quote" variant="primary" icon="save">
                    Simpan Pesanan Custom & Buat Penawaran
                </x-ui.button>
            </div>
        </x-ui.card>
    </form>
</x-layouts.app>
