@props(['title' => 'Masuk Sistem'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name', 'ISCP Paperbag Abadi') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F6F7FB] text-[#253047] min-h-screen flex flex-col justify-center py-10 px-4 antialiased">
    {{ $slot }}
</body>
</html>
