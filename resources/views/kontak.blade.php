<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak {{ $kampus }}</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; padding: 40px; color: #333; }
        .card { max-width: 560px; margin: auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        h2 { margin-top: 0; color: #2c3e50; border-bottom: 3px solid #2980b9; padding-bottom: 10px; }
        .row { margin-bottom: 12px; line-height: 1.6; }
        .label { font-weight: bold; display: inline-block; width: 110px; color: #555; }
        .btn { display: inline-block; margin-top: 18px; padding: 8px 16px; background: #2c3e50; color: #fff; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Kontak {{ $kampus }}</h2>

        <div class="row"><span class="label">Alamat</span>: {{ $alamat }}</div>
        <div class="row"><span class="label">Telepon</span>: {{ $telepon }}</div>
        <div class="row"><span class="label">Email</span>: {{ $email }}</div>

        <a href="{{ url('/') }}" class="btn">&laquo; Kembali ke Beranda</a>
    </div>
</body>
</html>
