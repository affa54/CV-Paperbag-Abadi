<x-layouts.app title="Pesanan Custom" pageTitle="Buat pesanan Custom"
    :breadcrumbs="[['label' => 'Penjualan', 'url' => route('penjualan.index')], ['label' => 'Pesanan Custom']]">
    @php
        $templates = $produkList->mapWithKeys(fn ($product) => [$product->id => [
            'image' => \App\Support\ProductImage::source($product),
            'fields' => [
                'jenis_produk' => $product->nama,
                'panjang_cm' => (float) $product->panjang_cm ?: null, 'lebar_cm' => (float) $product->lebar_cm ?: null, 'tinggi_cm' => (float) $product->tinggi_cm ?: null,
                'spesifikasi_bahan' => trim($product->bahan_utama.' '.$product->gramatur),
                'tali' => $product->jenis_tali_default, 'finishing' => $product->finishing_default, 'warna' => $product->warna_default,
            ],
        ]]);
        $selected = $produkList->firstWhere('id', old('produk_id', request()->integer('produk')));
    @endphp
    <form method="POST" action="{{ route('penjualan.custom.store') }}" enctype="multipart/form-data"
        x-data="customOrder(@js($templates), @js($selected?->id ?? ''), @js(route('penjualan.custom.estimasi')))"
        x-on:change="if ($event.target.name === 'opsi_ids[]') estimate()"
        x-on:submit="if (step !== 5 || !quote) $event.preventDefault()"
        x-on:keydown.enter="if (step < 5 && $event.target.matches('input:not([type=file],[type=checkbox],[type=radio])')) { $event.preventDefault(); go(step+1) }"
        class="scroll-mt-20">
        @csrf
        <input type="hidden" name="form_id" value="{{ Str::uuid() }}">
        <nav aria-label="Tahapan pesanan" class="mb-5">
            <div class="flex items-center justify-between text-sm md:hidden">
                <strong x-text="steps[step - 1]"></strong>
                <span x-text="'Tahap ' + step + ' dari ' + steps.length"></span>
            </div>
            <progress aria-label="Tahap saat ini" class="quantity-track mt-2 md:hidden" :max="steps.length" :value="step"></progress>
            <div class="hidden md:flex items-center">
                <template x-for="(label, index) in steps" :key="index">
                    <div class="flex items-center last:flex-none flex-1 group">
                        <button type="button" x-on:click="go(index + 1)" :aria-current="step === index + 1 ? 'step' : null"
                            class="flex items-center gap-2 text-sm py-1"
                            :class="step === index + 1 ? 'font-bold' : 'text-slate-600'">
                            <span class="size-7 rounded-full grid place-items-center font-semibold text-xs border"
                                :class="step > index + 1 ? 'bg-brand text-white border-brand' : step === index + 1 ? 'bg-accent border-accent text-ink' : 'bg-white border-slate-300'"
                                x-text="step > index + 1 ? '✓' : index + 1"></span>
                            <span x-text="label"></span>
                        </button>
                        <span class="mx-3 h-px flex-1 bg-slate-300 group-last:hidden"></span>
                    </div>
                </template>
            </div>
        </nav>

        <div class="bg-white rounded-xl border border-line">
            <section x-show="step === 1" data-step="1">
                <x-ui.alamat :pelanggan="$pelangganList">
                    <template x-if="template">
                        <div class="flex items-center gap-3 text-sm">
                            <img :src="template.image" alt="" class="w-16 h-16 rounded-lg object-contain bg-[#f3f1eb]">
                            <div><p class="text-xs text-slate-600">Contoh terpilih</p><strong x-text="template.fields.jenis_produk"></strong></div>
                        </div>
                    </template>
                    <x-ui.input label="Tanggal penyerahan yang diminta" name="jadwal_pengiriman" type="date" :min="today()->toDateString()" />
                </x-ui.alamat>
            </section>

            <section x-show="step === 2" data-step="2" x-cloak class="p-5 sm:p-6 space-y-5">
                <div class="flex items-center gap-4">
                    <template x-if="template">
                        <img :src="template.image" class="size-20 object-contain rounded-lg bg-[#f3f1eb]" alt="Contoh tas pilihan">
                    </template>
                    <div class="flex-1">
                        <x-ui.select label="Mulai dari contoh katalog" name="produk_id" placeholder="Isi spesifikasi sendiri"
                            x-model="templateId" x-on:change="applyTemplate($event.target.value)" :options="$produkList->pluck('nama','id')->all()" />
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr] gap-4">
                    <x-ui.input label="Nama pesanan" name="jenis_produk" :value="$selected?->nama" placeholder="Misalnya, tas butik Melati" maxlength="120" required />
                    <x-ui.input label="Jumlah" name="jumlah_pcs" type="number" min="1" value="500" suffix="pcs" required />
                    <x-ui.input label="Target selesai" name="target_selesai" type="date" :min="today()->toDateString()" />
                </div>
                <div class="grid sm:grid-cols-3 gap-4">
                    <x-ui.input label="Panjang" name="panjang_cm" type="number" min="1" step="0.01" :value="(float) $selected?->panjang_cm ?: null" suffix="cm" required />
                    <x-ui.input label="Lebar samping" name="lebar_cm" type="number" min="1" step="0.01" :value="(float) $selected?->lebar_cm ?: null" suffix="cm" required />
                    <x-ui.input label="Tinggi" name="tinggi_cm" type="number" min="1" step="0.01" :value="(float) $selected?->tinggi_cm ?: null" suffix="cm" required />
                </div>
                <div class="grid sm:grid-cols-2 gap-4 border-t border-line pt-5">
                    <x-ui.input label="Bahan dan gramatur" name="spesifikasi_bahan" placeholder="Art Carton 230 gsm" maxlength="160"
                        :value="trim($selected?->bahan_utama.' '.$selected?->gramatur)" required />
                    <x-ui.select label="Referensi bahan gudang" name="bahan_baku_id" placeholder="Tanpa referensi"
                        :options="$bahanList->pluck('nama', 'id')->all()" />
                    <x-ui.input label="Warna" name="warna" :value="$selected?->warna_default" placeholder="Putih" maxlength="80" />
                    <x-ui.input label="Cetakan" name="cetakan" placeholder="Sablon satu sisi" maxlength="120" />
                    <x-ui.input label="Tali" name="tali" :value="$selected?->jenis_tali_default" placeholder="Tali kur hitam" maxlength="120" />
                    <x-ui.input label="Finishing" name="finishing" :value="$selected?->finishing_default" placeholder="Laminasi doff" maxlength="120" />
                </div>
                <x-ui.input label="Catatan khusus" name="catatan_khusus" placeholder="Permintaan tambahan pelanggan" />
            </section>

            <section x-show="step === 3" data-step="3" x-cloak class="p-5 sm:p-6 grid md:grid-cols-[minmax(0,1fr)_19rem] gap-6">
                <div>
                    <h2 class="font-bold">Tambahan biaya</h2>
                    <p class="text-sm text-slate-600 mt-1">Centang layanan tambahan yang diminta pelanggan.</p>
                    <div class="divide-y divide-line mt-3">
                        @foreach($opsiList as $opsi)
                            <label class="flex items-center gap-3 py-3 cursor-pointer text-sm">
                                <input type="checkbox" name="opsi_ids[]" value="{{ $opsi->id }}" data-label="{{ $opsi->nama_opsi }}"
                                    @checked(in_array($opsi->id, (array) old('opsi_ids', []))) class="size-4">
                                <span class="flex-1">{{ $opsi->nama_opsi }}</span>
                                <span class="text-sm font-semibold text-brand" x-text="optionCost({{ $opsi->id }})"></span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="space-y-4 bg-canvas rounded-lg p-4">
                    <h2 class="font-bold">Perhitungan harga</h2>
                    <dl x-show="quote" class="text-sm space-y-3" aria-live="polite">
                        <div class="flex justify-between"><dt><span x-text="rupiah(quote?.harga_dasar_per_pcs ?? 0)"></span> per tas</dt><dd x-text="rupiah(quote?.harga_dasar_total ?? 0)"></dd></div>
                        <div class="flex justify-between"><dt>Tambahan</dt><dd x-text="rupiah(quote?.total_biaya_opsi ?? 0)"></dd></div>
                        <div class="border-t border-slate-300 pt-3"><dt>Estimasi total</dt><dd class="text-xl font-bold" x-text="rupiah(quote?.harga_kalkulasi_total ?? 0)"></dd></div>
                    </dl>
                    <p class="text-xs text-slate-600">Tarif mengikuti jumlah, produk, dan bahan yang dipilih. Periksa rincian sebelum membuat penawaran.</p>
                </div>
            </section>

            <section x-show="step === 4" data-step="4" x-cloak class="p-5 sm:p-6 space-y-5">
                <div>
                    <h2 class="font-bold">Desain awal</h2>
                    <p class="mt-1 text-sm text-slate-600">Desain boleh menyusul. Sebelum masuk produksi, desain dan harga perlu disetujui pelanggan.</p>
                </div>
                <div class="grid md:grid-cols-2 gap-5">
                    <div class="space-y-4">
                        <x-ui.input label="Unggah desain" name="desain_file" type="file" x-on:change="$el.setCustomValidity($el.files[0]?.size > 10485760 ? 'Ukuran desain maksimal 10 MB.' : ''); previewDesign($el.files[0]); $el.reportValidity()"
                            accept=".pdf,.png,.jpg,.jpeg,.webp" hint="PDF, PNG, JPG, atau WebP hingga 10 MB." />
                        <x-ui.input label="Catatan desain" name="catatan_desain" placeholder="Misalnya, posisi logo di tengah" />
                    </div>
                    <template x-if="previewUrl">
                        <img :src="previewUrl" alt="Pratinjau desain yang dipilih" class="reference-image">
                    </template>
                </div>
            </section>

            <section x-show="step === 5" data-step="5" x-cloak class="p-5 sm:p-6">
                <h2 class="font-bold text-lg">Periksa penawaran</h2>
                <div class="grid md:grid-cols-2 gap-6 mt-5 text-sm leading-relaxed break-words">
                    <div>
                        <h3 class="text-slate-600 mb-2">Pelanggan · <span x-text="summary.channel"></span></h3>
                        <strong x-text="summary.customer"></strong>
                        <p x-text="summary.recipient"></p>
                        <p x-text="summary.address" class="whitespace-pre-line"></p>
                    </div>
                    <div>
                        <h3 class="text-slate-600 mb-2">Spesifikasi</h3>
                        <strong x-text="summary.product + ' · ' + summary.quantity"></strong>
                        <p x-text="summary.size"></p>
                        <p x-text="summary.material"></p>
                        <p x-text="summary.notes"></p>
                        <p x-show="summary.target" x-text="'Target selesai ' + summary.target"></p>
                    </div>
                    <div>
                        <h3 class="text-slate-600 mb-2">Desain</h3>
                        <p x-text="summary.design"></p>
                        <p x-text="summary.designNote"></p>
                        <template x-if="previewUrl"><img :src="previewUrl" alt="Desain terlampir" class="reference-image mt-2"></template>
                    </div>
                    <div>
                        <h3 class="text-slate-600 mb-2">Nilai penawaran</h3>
                        <p class="text-2xl font-bold" x-show="quote" x-text="finalPrice"></p>
                        <p x-text="summary.options || 'Tanpa layanan tambahan'"></p>
                    </div>
                </div>
                <p class="text-sm text-slate-600 mt-6">Pesanan akan menunggu persetujuan pelanggan setelah penawaran disimpan.</p>
            </section>

            <div x-cloak x-show="step >= 3 && !quote" role="status" class="px-5 pb-4 text-sm">
                <span x-text="error"></span>
                <button type="button" x-show="error !== 'Menghitung tarif…'" x-on:click="estimate()" class="ml-2 underline">Coba lagi</button>
            </div>
            <div class="border-t border-line p-4 sm:px-6 flex items-center justify-between gap-2">
                <x-ui.button variant="ghost" :href="route('penjualan.index')" x-show="step === 1">Batal</x-ui.button>
                <x-ui.button variant="secondary" x-cloak x-show="step > 1" x-on:click="go(step - 1)">Kembali</x-ui.button>
                <x-ui.button x-show="step < 5" x-on:click="go(step + 1)" x-bind:disabled="step >= 3 && !quote">
                    <span x-text="step === 4 ? 'Tinjau pesanan' : 'Lanjut ke ' + steps[step]"></span>
                    <i data-lucide="arrow-right" class="size-4"></i>
                </x-ui.button>
                <x-ui.button x-cloak x-show="step === 5" type="submit" x-bind:disabled="step !== 5 || !quote" icon="save">Simpan penawaran</x-ui.button>
            </div>
        </div>
    </form>
</x-layouts.app>
