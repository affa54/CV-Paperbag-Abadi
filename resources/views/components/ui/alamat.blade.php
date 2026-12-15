@props(['pelanggan'])
@php
    $alamat = $pelanggan->flatMap(fn ($customer) => $customer->alamat->map(fn ($row) => [
        'id' => $row->id, 'customer' => $customer->id, 'label' => $row->label_alamat.' · '.$row->alamat_lengkap.' '.$row->kota,
    ]))->values();
@endphp
<div x-data="{ alamat: @js($alamat) }" class="space-y-1.5">
    <label for="alamat" class="block text-sm font-medium">Alamat pelanggan</label>
    <select id="alamat" name="alamat_pelanggan_id" class="w-full rounded-lg border border-line p-2.5 text-sm" x-model="address">
        <option value="">Tanpa alamat pengiriman</option>
        <template x-for="row in alamat.filter(a => a.customer == customer)" :key="row.id">
            <option :value="row.id" x-text="row.label"></option>
        </template>
    </select>
</div>
