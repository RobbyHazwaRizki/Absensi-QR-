<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pemberitahuan Ketidakhadiran</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; background-color: #ffffff;">
        <h2 style="color: #dc2626; margin-top: 0;">Pemberitahuan Ketidakhadiran Siswa</h2>
        <p>Yth. Bapak/Ibu Orang Tua / Wali dari:</p>
        <table style="width: 100%; border-collapse: collapse; margin: 16px 0;">
            <tr>
                <td style="padding: 6px 0; color: #6b7280; width: 120px;">Nama Siswa</td>
                <td style="padding: 6px 0; font-weight: bold;">{{ $student->name }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #6b7280;">NIS</td>
                <td style="padding: 6px 0;">{{ $student->nis }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #6b7280;">Kelas</td>
                <td style="padding: 6px 0;">{{ $student->schoolClass?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #6b7280;">Tanggal</td>
                <td style="padding: 6px 0;">{{ $dateStr }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #6b7280;">Status</td>
                <td style="padding: 6px 0; color: #dc2626; font-weight: bold;">Alpa (Tanpa Keterangan)</td>
            </tr>
        </table>
        <p>Berdasarkan catatan sistem kami, putra/putri Bapak/Ibu tidak tercatat hadir dan tidak ada pengajuan izin/sakit pada tanggal tersebut.</p>
        <p>Apabila terdapat kekeliruan atau keterangan susulan, silakan hubungi Wali Kelas terkait.</p>
        <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 20px 0;">
        <p style="font-size: 12px; color: #9ca3af;">Email ini dikirim otomatis oleh sistem AbsensiQR.</p>
    </div>
</body>
</html>
