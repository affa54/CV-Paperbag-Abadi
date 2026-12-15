@props([
    'headers' => [],
])

<div class="overflow-x-auto max-w-full" tabindex="0" role="region" aria-label="Tabel data, geser untuk kolom lainnya">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-[#E5E7EB] text-sm']) }}>
        @if(count($headers) > 0)
            <thead class="bg-[#F6F7FB]">
                <tr>
                    @foreach($headers as $header)
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-[#6B7280] whitespace-nowrap">
                            {{ $header }}
                        </th>
                    @endforeach
                </tr>
            </thead>
        @elseif(isset($head))
            <thead class="bg-[#F6F7FB]">
                {{ $head }}
            </thead>
        @endif

        <tbody class="divide-y divide-[#E5E7EB] bg-white">
            {{ $slot }}
        </tbody>
    </table>
</div>
