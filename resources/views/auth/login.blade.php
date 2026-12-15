<x-layouts.guest title="Masuk Pegawai">
    <div class="w-full max-w-md mx-auto space-y-6">
        {{-- Identitas Perusahaan --}}
        <div class="text-center space-y-2">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-[#333E5B] text-[#F4C542]">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                    <path d="M3 6h18" />
                    <path d="M16 10a4 4 0 0 1-8 0" />
                </svg>
            </div>
            <h1 class="text-xl font-bold text-[#253047]">CV Paperbag Abadi</h1>
            <p class="text-sm text-[#6B7280]">
                Sistem Informasi Manajemen Terintegrasi (ISCP)
            </p>
        </div>

        @if(session('status'))
            <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
        @endif

        <x-ui.card>
            <div class="mb-5">
                <h2 class="text-base font-semibold text-[#253047]">Masuk ke Akun Pegawai</h2>
                <p class="mt-1 text-xs text-[#6B7280]">
                    Gunakan email dan kata sandi pegawai yang terdaftar. Halaman kerja akan menyesuaikan jabatan Anda secara otomatis.
                </p>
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
                            id="password"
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
                            aria-label="Tampilkan kata sandi"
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
        </x-ui.card>

        {{-- Daftar Akun Demo dari Database Seeder (Hanya tampil pada environment local) --}}
        @if($demoAccounts->isNotEmpty())
            <x-ui.card title="Akun Demo Pengujian" subtitle="Klik salah satu jabatan untuk mengisi kolom email & kata sandi (password123).">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($demoAccounts as $account)
                        <button
                            type="button"
                            data-account="{{ $account->email }}" onclick="document.getElementById('email').value = this.dataset.account; document.getElementById('password').value = 'password123';"
                            class="text-left p-2.5 rounded-lg border border-[#E5E7EB] hover:border-[#333E5B] hover:bg-[#F6F7FB] transition-colors"
                        >
                            <p class="text-xs font-semibold text-[#333E5B]">{{ $account->role?->nama }}</p>
                            <p class="text-[11px] text-[#6B7280] truncate">{{ $account->name }} ({{ $account->email }})</p>
                        </button>
                    @endforeach
                </div>
            </x-ui.card>
        @endif

        <p class="text-center text-xs text-[#6B7280]">
            Sistem internal CV Paperbag Abadi. Tidak tersedia pendaftaran akun mandiri.
        </p>
    </div>
</x-layouts.guest>
