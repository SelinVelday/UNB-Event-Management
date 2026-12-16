{{-- resources/views/finance/report-pdf.blade.php --}}
<!DOCTYPE html>
<html>
<head><style>body{font-family:sans-serif;font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #333;padding:6px}</style></head>
<body>
<h3>Laporan Pendapatan Event - Universitas Nusa Bangsa</h3>
<table>
    <thead><tr><th>Event</th><th>Unit</th><th>Peserta Lunas</th><th>Total Pendapatan</th><th>Verifikator</th></tr></thead>
    <tbody>
        @foreach($revenue as $r)
        <tr><td>{{ $r->event_title }}</td><td>{{ $r->unit_name }}</td><td>{{ $r->total_verified }}</td><td>Rp {{ number_format($r->total_revenue,0,',','.') }}</td><td>{{ $r->verifiers ?? '-' }}</td></tr>
        @endforeach
    </tbody>
</table>
</body>
</html>