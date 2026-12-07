<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Registration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Membuat PDF sertifikat dari template (gambar atau PDF) + posisi nama. */
class CertificateGenerator
{
    public static function generate(Event $event, Registration $registration): string
    {
        $template = $event->sertifikat_template;
        abort_unless($template && Files::exists($template), 422, 'Template sertifikat belum diunggah.');

        $image = self::toImageDataUri($template);
        $html = view('pdf.sertifikat-nama', [
            'image' => $image,
            'name' => $registration->user->name,
            'x' => max(0, min(100, (int) $event->sertifikat_name_x)),
            'y' => max(0, min(100, (int) $event->sertifikat_name_y)),
        ])->render();

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'landscape');
        $path = 'sertifikat-event/'.$event->id.'-'.$registration->id.'-'.Str::random(8).'.pdf';
        Storage::disk(Files::diskFor('sertifikat-event'))->put($path, $pdf->output());
        Files::rememberName($path, 'Sertifikat '.$event->nama_kegiatan.' - '.$registration->user->name.'.pdf');

        return $path;
    }

    public static function toImageDataUri(string $path): string
    {
        $disk = Files::diskForPath($path);
        $abs = Storage::disk($disk)->path($path);
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $file = $abs;

        if ($ext === 'pdf') {
            $tmp = sys_get_temp_dir().'/mivent-cert-'.uniqid();
            $cmd = 'pdftoppm -png -f 1 -l 1 -singlefile '.escapeshellarg($abs).' '.escapeshellarg($tmp);
            exec($cmd.' 2>&1', $out, $code);
            $file = $tmp.'.png';
            abort_unless($code === 0 && is_file($file), 422, 'Template PDF tidak dapat dibaca. Unggah ulang sebagai gambar atau PDF yang valid.');
        }

        $mime = mime_content_type($file) ?: 'image/png';
        $uri = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($file));
        if (str_ends_with($file, '.png') && $ext === 'pdf') {
            @unlink($file);
        }

        return $uri;
    }
}
