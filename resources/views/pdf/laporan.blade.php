<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #253047; }
        .header { border-bottom: 2px solid #333E5B; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 14px; font-weight: bold; color: #333E5B; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #333E5B; color: #fff; padding: 6px 7px; text-align: left; font-size: 9px; }
        td { border: 1px solid #E5E7EB; padding: 5px 7px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">{{ $judul }}</p>
        <p>{{ $period }} · Dicetak {{ now()->format('d/m/Y H:i') }} WIB</p>
    </div>
    @foreach($sections as $title => [$headers, $rows])
    <h2>{{ $title }}</h2>
    <table>
        <thead>
            <tr>
                @foreach($headers as $h)
                    <th>{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
    @endforeach
</body>
</html>
