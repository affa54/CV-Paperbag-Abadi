@props([
    'title' => 'Dashboard',
    'pageTitle' => null,
    'pageDescription' => null,
    'breadcrumbs' => [],
])

@php
    $user = auth()->user();
    $user?->loadMissing(['role', 'divisi']);
    $menuSections = \App\Support\NavigationMenu::forUser($user);
    $unreadNotifications = $user ? $user->unreadNotifications()->limit(5)->get() : collect();
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name', 'ISCP Paperbag Abadi') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F6F7FB] text-[#253047] min-h-screen antialiased">
    <div
        x-data="{
            sidebarCollapsed: localStorage.getItem('iscp_sidebar_collapsed') === 'true',
            mobileMenuOpen: false,
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('iscp_sidebar_collapsed', this.sidebarCollapsed);
            }
        }"
        x-on:keydown.escape.window="mobileMenuOpen = false" class="min-h-screen flex"
    >
        {{-- Mobile Sidebar Overlay --}}
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-on:click="mobileMenuOpen = false"
            class="fixed inset-0 z-40 bg-[#253047]/50 lg:hidden"
        ></div>

        {{-- Sidebar Navigasi Dinamis Berdasarkan Role --}}
        <aside
            :class="[
                sidebarCollapsed ? 'lg:w-20' : 'lg:w-68',
                mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
            ]"
            class="fixed inset-y-0 left-0 z-50 w-68 bg-[#333E5B] text-white flex flex-col shrink-0 lg:sticky lg:top-0 lg:h-screen"
        >
            {{-- Brand Header --}}
            <div class="h-16 px-4 flex items-center justify-between border-b border-white/10">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#F4C542] text-[#253047]">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                            <path d="M3 6h18" />
                            <path d="M16 10a4 4 0 0 1-8 0" />
                        </svg>
                    </div>
                    <div x-show="!sidebarCollapsed || mobileMenuOpen" x-cloak class="min-w-0">
                        <p class="text-sm font-bold tracking-tight text-white truncate">Paperbag Abadi</p>
                        <p class="text-[11px] text-white/70 truncate">Integrated Management System</p>
                    </div>
                </a>

                <button
                    type="button"
                    x-on:click="mobileMenuOpen = false"
                    class="lg:hidden p-1.5 rounded-lg text-white/80 hover:bg-white/10"
                    aria-label="Tutup menu"
                >
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            {{-- Role Badge in Sidebar --}}
            <div class="px-4 py-3 border-b border-white/10" x-show="!sidebarCollapsed || mobileMenuOpen" x-cloak>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#F4C542]">
                    {{ $user?->role?->nama ?? 'Pegawai' }}
                </p>
                <p class="text-xs text-white/75 truncate mt-0.5">{{ $user?->divisi?->nama ?? '-' }}</p>
            </div>

            {{-- Navigation Menu --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Menu Utama">
                @foreach($menuSections as $section)
                    <div class="space-y-1">
                        <p
                            x-show="!sidebarCollapsed || mobileMenuOpen"
                            x-cloak
                            class="px-3 text-[11px] font-semibold uppercase tracking-wider text-white/50 mb-2"
                        >
                            {{ $section['section'] }}
                        </p>

                        @foreach($section['items'] as $item)
                            @php
                                $isSoon = ! empty($item['soon']) || empty($item['route']);
                                $isActive = ! $isSoon && ! empty($item['active']) && request()->routeIs(...explode('|', $item['active']));
                            @endphp

                            @if($isSoon)
                                <div
                                    title="{{ $item['label'] }} (Tersedia pada {{ $item['soon'] ?? 'tahap berikutnya' }})"
                                    class="flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-lg text-sm text-white/55 cursor-not-allowed select-none"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0"></i>
                                        <span x-show="!sidebarCollapsed || mobileMenuOpen" x-cloak class="truncate">{{ $item['label'] }}</span>
                                    </div>
                                    <span x-show="!sidebarCollapsed || mobileMenuOpen" x-cloak class="text-[10px] px-1.5 py-0.5 rounded bg-white/10 text-white/70 shrink-0">
                                        {{ $item['soon'] }}
                                    </span>
                                </div>
                            @else
                                <a
                                    href="{{ route($item['route']) }}"
                                        @if($isActive) aria-current="page" @endif
                                    @class([
                                        'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors',
                                        'bg-[#F4C542] text-[#253047] font-semibold' => $isActive,
                                        'text-white/90 hover:bg-[#283149] hover:text-white' => ! $isActive,
                                    ])
                                    title="{{ $item['label'] }}"
                                >
                                    <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0"></i>
                                    <span x-show="!sidebarCollapsed || mobileMenuOpen" x-cloak class="truncate">{{ $item['label'] }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </nav>

            {{-- Sidebar Footer User --}}
            <div class="p-3 border-t border-white/10">
                <div class="flex items-center gap-3 px-2 py-2 rounded-lg bg-white/5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#F4C542] text-[#253047] text-xs font-bold">
                        {{ strtoupper(mb_substr($user?->name ?? 'U', 0, 2)) }}
                    </div>
                    <div x-show="!sidebarCollapsed || mobileMenuOpen" x-cloak class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-white truncate">{{ $user?->name }}</p>
                        <p class="text-[11px] text-white/65 truncate">{{ $user?->kode_pegawai }}</p>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Main Area --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Topbar --}}
            <header class="h-16 bg-white border-b border-[#E5E7EB] px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    {{-- Mobile Menu Toggle --}}
                    <button
                        type="button"
                        x-on:click="mobileMenuOpen = true"
                        class="lg:hidden p-2 rounded-lg text-[#253047] hover:bg-gray-100"
                        aria-label="Buka navigasi"
                    >
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>

                    {{-- Desktop Sidebar Collapse Toggle --}}
                    <button
                        type="button"
                        x-on:click="toggleSidebar()"
                        class="hidden lg:inline-flex p-2 rounded-lg text-[#6B7280] hover:bg-gray-100 hover:text-[#253047]"
                        title="Ciutkan atau perluas sidebar"
                        aria-label="Ubah lebar navigasi"
                    >
                        <i data-lucide="panel-left" class="w-5 h-5"></i>
                    </button>

                    <div class="min-w-0">
                        <x-ui.breadcrumb :items="$breadcrumbs" />
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    {{-- Notifications Dropdown --}}
                    <div x-data="{ openNotif: false }" class="relative">
                        <button
                            type="button"
                            x-on:click="openNotif = !openNotif"
                            class="relative p-2 rounded-lg text-[#6B7280] hover:bg-gray-100 hover:text-[#253047]"
                            aria-label="Notifikasi"
                        >
                            <i data-lucide="bell" class="w-5 h-5"></i>
                            @if($unreadNotifications->count() > 0)
                                <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-[#DC2626]"></span>
                            @endif
                        </button>

                        <div
                            x-show="openNotif"
                            x-cloak
                            x-on:click.outside="openNotif = false"
                            class="absolute -right-14 sm:right-0 mt-2 w-80 max-w-[90vw] rounded-xl bg-white border border-[#E5E7EB] overflow-hidden z-40"
                        >
                            <div class="px-4 py-3 border-b border-[#E5E7EB] flex items-center justify-between">
                                <span class="text-sm font-semibold text-[#253047]">Notifikasi</span>
                                <span class="text-xs text-[#6B7280]">{{ $unreadNotifications->count() }} belum dibaca</span>
                            </div>
                            <div class="max-h-64 overflow-y-auto divide-y divide-[#E5E7EB]">
                                @forelse($unreadNotifications as $notif)
                                    <div class="px-4 py-3 text-xs">
                                        <p class="font-medium text-[#253047]">{{ $notif->data['title'] ?? 'Pemberitahuan Sistem' }}</p>
                                        <p class="mt-0.5 text-[#6B7280]">{{ $notif->data['message'] ?? '' }}</p>
                                    </div>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-[#6B7280]">
                                        Tidak ada notifikasi baru saat ini.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Profile & Logout Dropdown --}}
                    <div x-data="{ openProfile: false }" class="relative">
                        <button
                            type="button"
                            aria-label="Menu akun" x-on:click="openProfile = !openProfile"
                            class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg hover:bg-gray-100 transition-colors"
                        >
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#333E5B] text-white text-xs font-semibold">
                                {{ strtoupper(mb_substr($user?->name ?? 'U', 0, 2)) }}
                            </div>
                            <div class="hidden sm:block text-left">
                                <p class="text-xs font-semibold text-[#253047] leading-tight">{{ $user?->name }}</p>
                                <p class="text-[11px] text-[#6B7280] leading-tight">{{ $user?->role?->nama }}</p>
                            </div>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-[#6B7280]"></i>
                        </button>

                        <div
                            x-show="openProfile"
                            x-cloak
                            x-on:click.outside="openProfile = false"
                            class="absolute right-0 mt-2 w-60 rounded-xl bg-white border border-[#E5E7EB] overflow-hidden z-40"
                        >
                            <div class="px-4 py-3 border-b border-[#E5E7EB] bg-[#F6F7FB]">
                                <p class="text-sm font-semibold text-[#253047]">{{ $user?->name }}</p>
                                <p class="text-xs text-[#6B7280]">{{ $user?->email }}</p>
                                <p class="mt-1 text-[11px] font-medium text-[#333E5B]">{{ $user?->role?->nama }} • {{ $user?->kode_pegawai }}</p>
                            </div>
                            <div class="p-2">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium text-[#DC2626] hover:bg-red-50 transition-colors"
                                    >
                                        <i data-lucide="log-out" class="w-4 h-4"></i>
                                        <span>Keluar dari Sistem</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Main Content --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-6 max-w-screen-2xl w-full min-w-0 mx-auto space-y-5">
                @if($errors->any())
                    <x-ui.alert type="danger" title="Periksa kembali isian" role="alert">
                        <ul class="list-disc pl-4">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                    </x-ui.alert>
                @endif
                @if(session('status'))
                    <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
                @endif
                @if(session('error'))
                    <x-ui.alert type="danger">{{ session('error') }}</x-ui.alert>
                @endif

                {{-- Page Title & Primary Action --}}
                @if($pageTitle || isset($primaryAction))
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-[#253047] tracking-tight">
                                {{ $pageTitle ?? $title }}
                            </h1>
                            @if($pageDescription)
                                <p class="mt-1 text-sm text-[#6B7280]">{{ $pageDescription }}</p>
                            @endif
                        </div>

                        @isset($primaryAction)
                            <div class="flex flex-wrap items-center gap-2.5">
                                {{ $primaryAction }}
                            </div>
                        @endisset
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
