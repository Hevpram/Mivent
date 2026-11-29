<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Organisasi;
use App\Models\Registration;
use App\Models\RegistrationFile;
use App\Models\Sertifikat;
use App\Models\User;
use App\Support\Files;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan berkas dengan otorisasi:
 *  - FMIPA: semua berkas
 *  - Admin ormawa pemilik event / organisasi: berkas miliknya
 *  - Mahasiswa pemilik: berkas profil dan pendaftarannya
 *  - Poster & logo publik (event tayang / logo organisasi)
 */
class FileController extends Controller
{
    public function eventPoster(Request $request, Event $event): StreamedResponse
    {
        $this->authorizeEvent($request, $event, publicIfPublished: true);
        abort_unless($event->poster, 404);

        return Files::response($event->poster, 'Poster '.$event->nama_kegiatan, $request->boolean('unduh'));
    }

    public function eventSik(Request $request, Event $event): StreamedResponse
    {
        $this->authorizeEvent($request, $event, publicIfPublished: false);
        abort_unless($event->surat_izin_kegiatan, 404);

        return Files::response($event->surat_izin_kegiatan, 'Surat Izin Kegiatan '.$event->nama_kegiatan, $request->boolean('unduh'));
    }

    public function registrationFile(Request $request, Registration $registration, RegistrationFile $file): StreamedResponse
    {
        abort_unless($file->registration_id === $registration->id, 404);
        $this->authorizeRegistration($request, $registration);

        return Files::response($file->path, $file->label, $request->boolean('unduh'));
    }

    public function userField(Request $request, User $user, string $field): StreamedResponse
    {
        $allowed = array_merge(array_keys(User::sertifikatFields()), ['avatar']);
        abort_unless(in_array($field, $allowed, true), 404);
        abort_unless($user->{$field}, 404);
        $this->authorizeUserFile($request, $user);

        return Files::response($user->{$field}, User::sertifikatFields()[$field] ?? 'Foto Profil '.$user->name, $request->boolean('unduh'));
    }

    public function orgLogo(Organisasi $organisasi): StreamedResponse
    {
        abort_unless($organisasi->logo, 404);

        return Files::response($organisasi->logo, 'Logo '.$organisasi->nama, false);
    }

    public function orgSk(Request $request, Organisasi $organisasi): StreamedResponse
    {
        abort_unless($organisasi->sk_ormawa, 404);
        $user = $request->user();
        abort_unless($user && ($user->isFmipa() || $user->organisasi_id === $organisasi->id), 403);

        return Files::response($organisasi->sk_ormawa, 'SK '.$organisasi->nama, $request->boolean('unduh'));
    }

    public function sertifikat(Request $request, Sertifikat $sertifikat): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user, 403);
        $sertifikat->load('event');
        $boleh = $user->isFmipa()
            || ($sertifikat->event && $sertifikat->event->canBeManagedBy($user))
            || ($sertifikat->registration_id && $sertifikat->registration?->user_id === $user->id && $sertifikat->sent_at);
        // sertifikat umum (registration_id null) milik peserta diterima setelah dikirim
        if (! $boleh && $user->isMahasiswa() && $sertifikat->sent_at && $sertifikat->registration_id === null) {
            $boleh = $sertifikat->event?->registrations()->where('user_id', $user->id)->where('status', 'diterima')->exists();
        }
        abort_unless($boleh, 403);
        abort_unless($sertifikat->file_sertif, 404);

        return Files::response($sertifikat->file_sertif, $sertifikat->judul, $request->boolean('unduh'));
    }

    private function authorizeEvent(Request $request, Event $event, bool $publicIfPublished): void
    {
        if ($publicIfPublished && $event->status === 'disetujui') {
            return;
        }
        $user = $request->user();
        abort_unless($user && ($user->isFmipa() || $event->canBeManagedBy($user)), 403);
    }

    private function authorizeRegistration(Request $request, Registration $registration): void
    {
        $user = $request->user();
        abort_unless($user, 403);
        $registration->loadMissing('event');
        abort_unless(
            $user->isFmipa()
            || $user->id === $registration->user_id
            || ($registration->event && $registration->event->canBeManagedBy($user)),
            403
        );
    }

    private function authorizeUserFile(Request $request, User $owner): void
    {
        $user = $request->user();
        abort_unless($user, 403);
        if ($user->isFmipa() || $user->id === $owner->id) {
            return;
        }
        // Ormawa boleh melihat berkas mahasiswa yang mendaftar di event-nya
        if ($user->isOrmawa()) {
            $ikut = $owner->registrations()->whereHas('event', fn ($q) => $q->managedBy($user))->exists();
            abort_unless($ikut, 403);

            return;
        }
        abort(403);
    }
}
