<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Siswa — AbsensiQR</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #1f2937;
            margin: 16px;
        }
        .header {
            text-align: center;
            margin-bottom: 16px;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 8px;
        }
        .header h1 {
            margin: 0;
            font-size: 16px;
            color: #1e3a8a;
        }
        .header p {
            margin: 2px 0 0;
            font-size: 10px;
            color: #6b7280;
        }
        .grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px;
        }
        .card-cell {
            width: 50%;
            vertical-align: top;
        }
        .card {
            border: 1.5px solid #2563eb;
            border-radius: 8px;
            overflow: hidden;
            page-break-inside: avoid;
        }
        .card-top {
            background-color: #1d4ed8;
            color: #ffffff;
            padding: 8px 12px;
            font-size: 11px;
            font-weight: bold;
        }
        .card-body {
            padding: 10px;
            background-color: #ffffff;
        }
        .card-inner {
            width: 100%;
            border-collapse: collapse;
        }
        .photo-col {
            width: 68px;
            vertical-align: top;
        }
        .photo-box {
            width: 60px;
            height: 72px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            overflow: hidden;
            background-color: #f3f4f6;
            text-align: center;
        }
        .photo-box img {
            width: 60px;
            height: 72px;
            object-fit: cover;
        }
        .info-col {
            vertical-align: top;
            padding: 0 8px;
        }
        .student-name {
            font-size: 12px;
            font-weight: bold;
            color: #111827;
            margin: 0 0 4px;
        }
        .student-meta {
            font-size: 10px;
            color: #4b5563;
            margin: 2px 0;
        }
        .qr-col {
            width: 96px;
            text-align: right;
            vertical-align: top;
        }
        .qr-col img {
            width: 88px;
            height: 88px;
        }
        .token-text {
            font-size: 7px;
            color: #6b7280;
            margin-top: 2px;
            word-break: break-all;
        }
        .empty {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Kartu Absensi Siswa — AbsensiQR</h1>
        <p>Dicetak pada {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    @if($cards->isEmpty())
        <div class="empty">Tidak ada siswa aktif untuk dicetak.</div>
    @else
        <table class="grid">
            @foreach($cards->chunk(2) as $row)
                <tr>
                    @foreach($row as $item)
                        <td class="card-cell">
                            <div class="card">
                                <div class="card-top">KARTU ABSENSI SISWA</div>
                                <div class="card-body">
                                    <table class="card-inner">
                                        <tr>
                                            <td class="photo-col">
                                                <div class="photo-box">
                                                    @if($item['photo_uri'])
                                                        <img src="{{ $item['photo_uri'] }}" alt="{{ $item['student']->name }}">
                                                    @else
                                                        <div style="padding-top: 26px; font-size: 9px; color: #9ca3af;">No Foto</div>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="info-col">
                                                <p class="student-name">{{ $item['student']->name }}</p>
                                                <p class="student-meta"><strong>NIS:</strong> {{ $item['student']->nis }}</p>
                                                <p class="student-meta"><strong>Kelas:</strong> {{ $item['student']->schoolClass?->name ?? '-' }}</p>
                                            </td>
                                            <td class="qr-col">
                                                <img src="{{ $item['qr_data_uri'] }}" alt="QR">
                                                <div class="token-text">{{ $item['student']->qr_token }}</div>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </td>
                    @endforeach
                    @if($row->count() === 1)
                        <td class="card-cell"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html>
