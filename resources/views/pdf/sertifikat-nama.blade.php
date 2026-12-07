{{-- PDF sertifikat otomatis: template sebagai latar, nama peserta di posisi yang ditentukan admin. --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; padding: 0; }
        .halaman { position: relative; width: 297mm; height: 210mm; overflow: hidden; }
        .latar { position: absolute; top: 0; left: 0; width: 297mm; height: 210mm; }
        .nama {
            position: absolute;
            left: {{ (int) $x }}%;
            top: {{ (int) $y }}%;
            width: 80%;
            transform: translate(-50%, -50%);
            text-align: center;
            font-family: DejaVu Sans, sans-serif;
            font-size: 28pt;
            font-weight: bold;
            color: #1a1a1a;
        }
    </style>
</head>
<body>
    <div class="halaman">
        <img class="latar" src="{{ $image }}" alt="">
        <div class="nama">{{ $name }}</div>
    </div>
</body>
</html>
