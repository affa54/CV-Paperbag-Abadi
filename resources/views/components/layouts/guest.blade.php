@props(['title' => 'Masuk Sistem'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name', 'ISCP Paperbag Abadi') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F6F7FB] text-[#253047] min-h-dvh flex items-center justify-center py-5 px-4 sm:p-8 antialiased">
    {{ $slot }}
</body>
</html>
