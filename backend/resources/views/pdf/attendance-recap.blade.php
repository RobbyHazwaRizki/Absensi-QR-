<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Absensi — AbsensiQR</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1f2937; margin: 20px; }
        h1 { font-size: 16px; margin: 0 0 4px; color: #1e3a8a; }
        p.meta { font-size: 10px; color: #6b7280; margin: 0 0 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background-color: #f3f4f6; font-size: 10px; text-transform: uppercase; }
        td.num, th.num { text-align: center; }
    </style>
</head>
<body>
    <h1>Rekap Absensi Siswa</h1>
    <p class="meta">Periode: {{ $from }} s/d {{ $to }} | Dicetak: {{ now()->format('d/m/Y H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th class="num">Hadir</th>
                <th class="num">Terlambat</th>
                <th class="num">Izin</th>
                <th class="num">Sakit</th>
                <th class="num">Alpa</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>{{ $row['nis'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['class_name'] }}</td>
                    <td class="num">{{ $row['hadir'] }}</td>
                    <td class="num">{{ $row['terlambat'] }}</td>
                    <td class="num">{{ $row['izin'] }}</td>
                    <td class="num">{{ $row['sakit'] }}</td>
                    <td class="num">{{ $row['alpa'] }}</td>
                    <td class="num"><strong>{{ $row['total'] }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; color: #6b7280;">Tidak ada data untuk periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
