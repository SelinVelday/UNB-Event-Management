{{-- resources/views/certificates/pdf-template.blade.php --}}
<!DOCTYPE html>
<html>
<head>
<style>
    @page { margin: 0; }
    body { font-family: DejaVu Sans, sans-serif; text-align: center; padding: 60px; background: #fff; }
    .box { border: 8px double #1a2035; padding: 50px; height: 520px; }
    h1 { color: #1a2035; font-size: 38px; margin-bottom: 10px; }
    .name { font-size: 32px; font-weight: bold; color: #1572e8; margin: 20px 0; }
    .meta { font-size: 14px; color: #555; margin-top: 30px; }
</style>
</head>
<body>
<div class="box">
    <h1>SERTIFIKAT PENGHARGAAN</h1>
    <p>Nomor: {{ $certificate_number }}</p>
    <p>Diberikan kepada:</p>
    <div class="name">{{ $user->name }}</div>
    <p>Atas partisipasinya dalam acara:</p>
    <h2>{{ $event->title }}</h2>
    <p>Diselenggarakan oleh {{ $event->organizer_unit }} — Universitas Nusa Bangsa</p>
    <p>{{ $event->event_date->format('d F Y') }}</p>
    <div class="meta">Verifikasi keaslian sertifikat: {{ $verify_url }}</div>
</div>
</body>
</html>