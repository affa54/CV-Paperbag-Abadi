<x-layouts.guest title="Masuk Pegawai">
    <main class="mx-auto grid w-full max-w-5xl bg-white rounded-2xl border border-line overflow-hidden lg:grid-cols-[.94fr_1.06fr]">
        <div class="bg-brand text-white flex flex-col justify-between px-6 py-5 lg:p-10">
            <div class="flex items-center gap-3">
                <span class="bg-accent text-ink flex size-10 rounded-xl items-center justify-center">
                    <i data-lucide="shopping-bag" class="size-6"></i>
                </span>
                <div>
                    <h1 class="font-bold text-lg tracking-tight">CV Paperbag Abadi</h1>
                    <p class="text-xs text-white/80">Sistem Informasi Manajemen Terintegrasi (ISCP)</p>
                </div>
            </div>
            <svg class="hidden lg:block w-full my-10" viewBox="0 0 380 278" aria-hidden="true" fill="none" stroke-linecap="round" stroke-linejoin="round">
                <g stroke="#8995ad" stroke-dasharray="3 6">
                    <path d="M22 88H358M22 230H358M63 48V258M310 48V258"/>
                </g>
                <path fill="#26314b" d="m29 220 170 45 147-42-168-44Z"/>
                <path d="M80 91V58c0-51 67-43 67 4v32" stroke="#c4cee1" stroke-width="5"/>
                <path d="m63 79 52-11 110 17-58 15Z" fill="#9eabc2"/>
                <path d="m63 79 104 21 1 151-114-29Z" fill="#f6f7fb"/>
                <path d="m167 100 58-15 3 149-60 17Z" fill="#bdc9e0"/>
                <path d="m196 95 1 122-29 34m29-34 31 17" stroke="#8d9bb7"/>
                <path d="M87 106V74c0-55 54-41 54 10v33" stroke="#f6f7fb" stroke-width="6"/>
                <path d="M87 106V74c0-55 54-41 54 10v33" stroke="#333e5b" stroke-width="2"/>
                <path d="m54 209 114 28v14l-114-29Z" fill="#f4c542"/>
                <path d="M218 151v-28c0-41 55-47 55-9v26" stroke="#d1972c" stroke-width="5"/>
                <path d="m174 135 97-18 39 10-94 25Z" fill="#bf862a"/>
                <path d="m174 135 42 13 1 108-47-15Z" fill="#d99b2c"/>
                <path d="m194 142-1 93-23 6m23-6 24 21" stroke="#b37819"/>
                <path d="m216 148 94-21 6 107-99 22Z" fill="#f4c542"/>
                <path d="M238 161v-27c0-41 49-46 49-10v25" stroke="#f4c542" stroke-width="6"/>
                <path d="M238 161v-27c0-41 49-46 49-10v25" stroke="#333e5b" stroke-width="2"/>
            </svg>
            <p class="hidden lg:block text-white/80 text-sm leading-relaxed">Penjualan, produksi, pemeriksaan mutu, dan gudang<br>CV Paperbag Abadi</p>
        </div>
        <div class="p-6 sm:p-9 lg:p-11 self-center space-y-5">

        @if(session('status'))
            <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
        @endif

        <div>
            <h2 class="text-2xl font-bold tracking-tight">Masuk ke Akun Pegawai</h2>
            <p class="mt-2 text-sm text-slate-600">Gunakan email dan kata sandi yang terdaftar.</p>
        </div>

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4" x-data="{ showPassword: false }">
                @csrf

                <x-ui.input
                    label="Email Pegawai"
                    name="email" id="email" autocomplete="username"
                    type="email"
                    placeholder="nama@paperbagabadi.test"
                    required
                    autofocus
                />

                <div class="space-y-1.5">
                    <label for="password" class="block text-sm font-medium text-[#253047]">
                        Kata Sandi <span class="text-[#DC2626]">*</span>
                    </label>
                    <div class="relative">
                        <input
                            id="password" autocomplete="current-password"
                            name="password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            placeholder="Masukkan kata sandi"
                            class="w-full rounded-lg border bg-white px-3.5 py-2.5 pr-11 text-sm text-[#253047] placeholder-[#6B7280]/70 focus:outline-none focus:ring-2 transition-colors {{ $errors->has('password') ? 'border-[#DC2626] focus:border-[#DC2626] focus:ring-[#DC2626]/20' : 'border-[#E5E7EB] focus:border-[#333E5B] focus:ring-[#333E5B]/20' }}"
                        >
                        <button
                            type="button"
                            x-on:click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-[#6B7280] hover:text-[#253047]"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        >
                            <i data-lucide="eye" class="w-4 h-4" x-show="!showPassword"></i>
                            <i data-lucide="eye-off" class="w-4 h-4" x-show="showPassword" x-cloak></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs font-medium text-[#DC2626]">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-[#6B7280] cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-[#E5E7EB] text-[#333E5B] focus:ring-[#333E5B]">
                    <span>Ingat sesi saya di perangkat ini</span>
                </label>

                <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="log-in">
                    Masuk ke Sistem
                </x-ui.button>
            </form>


        {{-- Daftar Akun Demo dari Database Seeder (Hanya tampil pada environment local) --}}
        @if($demoAccounts->isNotEmpty())
            <details class="border-t border-line pt-4">
                <summary class="text-sm font-semibold text-brand">Pilih akun demo lokal</summary>
                <p class="text-xs text-slate-600 mt-2">Pilih peran untuk mengisi formulir, lalu tekan Masuk ke Sistem.</p>
                <div class="grid grid-cols-2 mt-3 gap-2">
                    @foreach($demoAccounts as $account)
                        <button
                            type="button"
                            data-account="{{ $account->email }}" onclick="document.getElementById('email').value = this.dataset.account; document.getElementById('password').value = 'password123'; document.querySelector('details').open = false; document.querySelector('button[type=submit]').focus();"
                            class="text-left p-2.5 rounded-lg border border-[#E5E7EB] hover:border-[#333E5B] hover:bg-[#F6F7FB] transition-colors"
                        >
                            <p class="text-xs font-semibold text-[#333E5B]">{{ $account->role?->nama }}</p>
                            <p class="text-[11px] text-[#6B7280] truncate">{{ $account->name }}</p>
                        </button>
                    @endforeach
                </div>
            </details>
        @endif
        </div>
    </main>
</x-layouts.guest>
