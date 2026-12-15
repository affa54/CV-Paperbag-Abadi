@props(['pelanggan','draft' => null])
@php
    $contacts = $pelanggan->mapWithKeys(fn ($customer) => [$customer->id => [
        'name' => $customer->nama, 'phone' => $customer->no_telepon,
        'addresses' => $customer->alamat->sortByDesc('is_default')->map(fn ($row) => [
            'id' => $row->id, 'label' => $row->label_alamat, 'address' => $row->tujuan(),
            'recipient' => $row->nama_penerima, 'phone' => $row->no_telepon,
        ])->values(),
    ]]);
    $destination = $draft?->tujuan();
    $delivery = [
        'customer' => old('pelanggan_id', $draft?->pelanggan_id ?? ''), 'method' => old('metode_penyerahan', $draft?->metode_penyerahan ?? 'dikirim'),
        'savedId' => old('alamat_pelanggan_id', $draft?->alamat_pelanggan_id ?? ''), 'address' => old('alamat_pengiriman', $destination?->tujuan() ?? ''),
        'recipient' => old('nama_penerima', $destination?->nama_penerima ?? ''), 'phone' => old('telepon_penerima', $destination?->no_telepon ?? ''),
    ];
@endphp
<div x-data="orderDelivery(@js($contacts), @js($delivery))"
    class="grid md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] divide-y md:divide-y-0 md:divide-x divide-line">
    <section class="p-4 sm:p-6 space-y-4">
        <h2 class="font-bold">Data pemesan</h2>
        <x-ui.select label="Nama pelanggan" name="pelanggan_id" x-model="customer" x-on:change="changeCustomer($event.target.value)"
            :options="$pelanggan->mapWithKeys(fn ($p) => [$p->id => $p->nama.' · '.$p->no_telepon])->all()"
            placeholder="Pilih pelanggan" required />
        <x-ui.select label="Pesanan masuk melalui" name="sumber_pelayanan" :placeholder="null"
            :options="['whatsapp' => 'WhatsApp', 'datang_langsung' => 'Datang langsung']" :selected="$draft?->sumber_pelayanan ?? 'whatsapp'" required />
        {{ $slot }}
    </section>
    <section class="p-5 sm:p-6 space-y-4">
        <fieldset>
            <legend class="font-bold mb-3">Cara menerima pesanan</legend>
            <div class="flex flex-wrap gap-2">
                @foreach(['dikirim' => 'Dikirim', 'ambil_sendiri' => 'Ambil sendiri'] as $method => $label)
                    <label class="flex-1 flex items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-line px-3 py-2.5 text-sm cursor-pointer has-checked:border-brand has-checked:bg-canvas has-checked:font-semibold">
                        <input type="radio" name="metode_penyerahan" value="{{ $method }}" x-model="method" required>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <fieldset x-show="method === 'dikirim'" x-bind:disabled="method !== 'dikirim'" class="space-y-4">
            <input type="hidden" name="alamat_pelanggan_id" :value="savedId">
            <div class="grid sm:grid-cols-2 gap-3">
                <x-ui.input name="nama_penerima" label="Nama penerima" maxlength="120" x-model="recipient" placeholder="Nama penerima" />
                <x-ui.input name="telepon_penerima" type="tel" label="Nomor telepon" maxlength="30" x-model="phone" placeholder="Nomor aktif" />
            </div>
            <div>
                <div class="flex items-center flex-wrap gap-2 justify-between mb-1.5">
                    <label for="alamat" class="text-sm font-medium">Alamat pengiriman <span class="text-red-600">*</span></label>
                    <button type="button" x-cloak x-show="addresses.length" class="text-xs font-semibold text-brand underline underline-offset-4"
                        :aria-expanded="showSaved" x-on:click="showSaved = !showSaved" x-text="showSaved ? 'Tutup daftar' : 'Pakai alamat tersimpan'"></button>
                </div>
                <div x-show="showSaved" x-cloak class="border border-line rounded-lg divide-y divide-line mb-2 bg-canvas">
                    <template x-for="row in addresses" :key="row.id">
                        <button type="button" class="text-left block w-full px-3 py-2 text-sm hover:bg-white" x-on:click="useAddress(row)">
                            <strong x-text="row.label + ' · ' + row.recipient"></strong>
                            <span class="block text-slate-600 break-words" x-text="row.address"></span>
                        </button>
                    </template>
                </div>
                <textarea id="alamat" name="alamat_pengiriman" x-model="address" x-on:input="$el.setCustomValidity($el.value.trim() ? '' : 'Ketik alamat pengiriman.')" rows="3" maxlength="1000"
                    x-effect="if (address?.trim()) $el.setCustomValidity('')" :required="method === 'dikirim'" class="block w-full rounded-lg border border-line px-3.5 py-2.5 text-sm"
                    placeholder="Ketik jalan, nomor bangunan, kecamatan, kota dan kode pos"></textarea>
                @error('alamat_pengiriman') <p class="text-xs text-red-700 mt-1">{{ $message }}</p> @enderror
                <input type="hidden" name="simpan_alamat" value="0">
            <label class="mt-3 flex items-center gap-2 text-sm">
                <input type="checkbox" name="simpan_alamat" value="1" @checked(old('simpan_alamat'))>
                Simpan juga di data pelanggan
            </label>
            </div>
        </fieldset>
        <p x-show="method === 'ambil_sendiri'" x-cloak class="text-sm text-slate-600">Pelanggan mengambil pesanan langsung di lokasi. Alamat pengiriman tidak diperlukan.</p>
    </section>
</div>
