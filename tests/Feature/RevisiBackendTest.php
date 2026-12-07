<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\Sertifikat;
use App\Support\Files;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** Revisi backend: ingat saya, nama berkas asli + ekstensi unduhan, export WITA, verifikasi & akun ormawa. */
class RevisiBackendTest extends TestCase
{
    private function eventMilikOrmawa(array $attr = []): Event
    {
        $event = Event::where('status', 'disetujui')->firstOrFail();
        $event->update(['user_id' => $this->ormawa()->id, 'organisasi_id' => $this->ormawa()->organisasi_id] + $attr);

        return $event->fresh();
    }

    private function pendaftar(Event $event): Registration
    {
        return Registration::create([
            'event_id' => $event->id,
            'user_id' => $this->mahasiswa()->id,
            'phone' => '081234567890',
            'status' => 'diproses',
        ]);
    }

    private function namaUnduhan($response): string
    {
        $cd = (string) $response->headers->get('Content-Disposition');
        if (preg_match("/filename\\*=utf-8''([^;]+)/i", $cd, $m)) {
            return rawurldecode($m[1]);
        }
        preg_match('/filename="?([^";]+)"?/i', $cd, $m);

        return $m[1] ?? '';
    }

    // ---------------- Ingat saya ----------------

    public function test_login_with_remember_sets_recaller_cookie_that_authenticates_alone(): void
    {
        $res = $this->post(route('login'), ['identifier' => '2508561093', 'password' => 'Mivent@123', 'remember' => '1']);
        $res->assertRedirect();
        $recaller = Auth::guard('web')->getRecallerName();
        $res->assertCookie($recaller);
        $res->assertCookie('last_login_id', '2508561093');
        $this->assertNotNull($this->mahasiswa()->fresh()->remember_token);

        $nilai = collect($res->headers->getCookies())->first(fn ($c) => $c->getName() === $recaller);
        $this->assertGreaterThan(now()->addDays(30)->timestamp, $nilai->getExpiresTime(), 'Cookie ingat saya harus berumur panjang');

        // Sesi baru (browser ditutup): hanya cookie recaller
        Auth::forgetGuards();
        $this->flushSession();
        $this->withUnencryptedCookie($recaller, $nilai->getValue())
            ->get(route('login'))
            ->assertRedirect($this->mahasiswa()->homeRoute());
        $this->assertAuthenticatedAs($this->mahasiswa());
    }

    public function test_login_without_remember_sets_no_recaller_and_logout_clears_it(): void
    {
        $res = $this->post(route('login'), ['identifier' => 'bemfmipa', 'password' => 'Mivent@123']);
        $this->assertFalse(collect($res->headers->getCookies())->contains(fn ($c) => $c->getName() === Auth::guard('web')->getRecallerName() && $c->getValue()));

        $this->post(route('logout'));
        Auth::forgetGuards();
        $masuk = $this->post(route('login'), ['identifier' => 'bemfmipa', 'password' => 'Mivent@123', 'remember' => '1']);
        $token = $this->ormawa()->fresh()->remember_token;
        $this->assertNotNull($token);
        $rc = collect($masuk->headers->getCookies())->first(fn ($c) => $c->getName() === Auth::guard('web')->getRecallerName());
        $out = $this->withUnencryptedCookie($rc->getName(), $rc->getValue())->post(route('logout'));
        $out->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertNotSame($token, $this->ormawa()->fresh()->remember_token, 'Logout harus mengganti remember_token');
        $hapus = collect($out->headers->getCookies())->first(fn ($c) => $c->getName() === Auth::guard('web')->getRecallerName());
        $this->assertNotNull($hapus);
        $this->assertTrue($hapus->getExpiresTime() < time(), 'Cookie recaller dihapus saat logout');
    }

    public function test_login_form_prefills_last_login_id_and_uses_browser_autocomplete(): void
    {
        $this->withCookie('last_login_id', 'bemfmipa')->get(route('login'))
            ->assertOk()
            ->assertSee('value="bemfmipa"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertDontSee('autocomplete="new-password"', false);
        $this->assertFalse((bool) config('session.expire_on_close'));
    }

    public function test_unverified_login_keeps_remember_through_otp(): void
    {
        $u = $this->mahasiswa2();
        $u->forceFill(['email_verified_at' => null])->save();
        $this->post(route('login'), ['identifier' => $u->email, 'password' => 'Mivent@123', 'remember' => '1'])
            ->assertRedirect(route('verification.show'));
        $kode = (string) session('dev_code');
        if ($kode === '') {
            $kode = '123456';
            $u->fresh()->forceFill(['verification_code' => bcrypt($kode), 'verification_expires_at' => now()->addMinutes(5)])->save();
        }
        $res = $this->post(route('verification.verify'), ['kode' => $kode]);
        $res->assertRedirect($u->homeRoute());
        $this->assertAuthenticatedAs($u->fresh());
        $res->assertCookie(Auth::guard('web')->getRecallerName());
    }

    // ---------------- Nama asli & ekstensi unduhan ----------------

    public function test_download_uses_original_filename_with_pdf_extension(): void
    {
        $event = $this->eventMilikOrmawa();
        $reg = $this->pendaftar($event);
        $path = Files::store(UploadedFile::fake()->create('KTM Dewa Ayu.pdf', 20, 'application/pdf'), 'berkas');
        $this->assertStringNotContainsString('KTM', $path, 'Path disimpan acak');
        $file = $reg->files()->create(['label' => 'KTM', 'path' => $path]);

        $res = $this->actingAs($this->ormawa())->get(route('files.registration', [$reg, $file, 'unduh' => 1]));
        $res->assertOk();
        $this->assertStringStartsWith('attachment', (string) $res->headers->get('Content-Disposition'));
        $this->assertSame('KTM Dewa Ayu.pdf', $this->namaUnduhan($res));
        $this->assertStringEndsWith('.pdf', $this->namaUnduhan($res));
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));

        $inline = $this->actingAs($this->ormawa())->get(route('files.registration', [$reg, $file]));
        $this->assertStringStartsWith('inline', (string) $inline->headers->get('Content-Disposition'));

        // Halaman menampilkan nama asli, bukan nama acak
        $this->actingAs($this->ormawa())->get(route('manage.registrant', [$event, $reg]))
            ->assertSee('KTM Dewa Ayu.pdf')->assertDontSee(basename($path));
    }

    public function test_old_rows_without_original_name_get_readable_label_with_extension(): void
    {
        $u = $this->mahasiswa();
        \Illuminate\Support\Facades\Storage::disk('local')->put('sertifikat/abc123hash.pdf', '%PDF-1.4 uji');
        $u->forceFill(['sertifikat_lkmm' => 'sertifikat/abc123hash.pdf'])->save();
        $res = $this->actingAs($u)->get(route('files.user', [$u, 'sertifikat_lkmm', 'unduh' => 1]));
        $res->assertOk();
        $this->assertStringEndsWith('.pdf', $this->namaUnduhan($res));
        $this->assertStringContainsString('LKMM', $this->namaUnduhan($res));
    }

    public function test_sertifikat_download_has_pdf_extension(): void
    {
        $event = $this->eventMilikOrmawa();
        $reg = $this->pendaftar($event);
        $reg->update(['status' => 'diterima']);
        $path = Files::store(UploadedFile::fake()->create('sertif.pdf', 10, 'application/pdf'), 'sertifikat');
        $s = Sertifikat::create(['registration_id' => $reg->id, 'user_id' => $reg->user_id, 'event_id' => $event->id, 'judul' => 'Sertifikat ' . $event->nama_kegiatan, 'file_sertif' => $path, 'sent_at' => now()]);
        $res = $this->actingAs($this->mahasiswa())->get(route('files.sertifikat', [$s, 'unduh' => 1]));
        $res->assertOk();
        $this->assertStringEndsWith('.pdf', $this->namaUnduhan($res));
        $this->assertStringStartsWith('attachment', (string) $res->headers->get('Content-Disposition'));
    }

    public function test_export_and_zip_have_extensions_and_wita_time(): void
    {
        $event = $this->eventMilikOrmawa();
        $reg = $this->pendaftar($event);
        $reg->forceFill(['created_at' => \Carbon\Carbon::parse('2026-11-29 09:30:00', 'Asia/Makassar')])->save();
        $path = Files::store(UploadedFile::fake()->create('Transkrip Nilai.pdf', 20, 'application/pdf'), 'berkas');
        $reg->files()->create(['label' => 'Transkrip', 'path' => $path]);

        $this->assertSame('Asia/Makassar', config('app.timezone'));
        $x = $this->actingAs($this->ormawa())->get(route('manage.export', $event));
        $x->assertOk();
        $this->assertStringEndsWith('.xlsx', $this->namaUnduhan($x));
        $xlsx = $x->baseResponse->getFile()->getPathname();
        $zipX = new \ZipArchive();
        $zipX->open($xlsx);
        $sheet = $zipX->getFromName('xl/worksheets/sheet1.xml') . $zipX->getFromName('xl/sharedStrings.xml');
        $zipX->close();
        $this->assertStringContainsString('29/11/2026 09:30', $sheet, 'Waktu export memakai WITA (UTC+8)');

        $z = $this->actingAs($this->ormawa())->get(route('manage.zip', [$event, $reg]));
        $z->assertOk();
        $this->assertStringEndsWith('.zip', $this->namaUnduhan($z));
        $zip = new \ZipArchive();
        $zip->open($z->baseResponse->getFile()->getPathname());
        $this->assertSame('1-Transkrip Nilai.pdf', $zip->getNameIndex(0));
        $zip->close();
    }

    // ---------------- FMIPA: verifikasi & akun ormawa ----------------

    public function test_fmipa_cannot_approve_or_revise_cancelled_event(): void
    {
        $event = $this->eventMilikOrmawa(['status' => 'dibatalkan']);
        $skp = \App\Models\Skp::first();
        $this->actingAs($this->fmipa())->post(route('fmipa.verifikasi.approve', $event), ['skp_id' => $skp?->id])->assertStatus(422);
        $this->actingAs($this->fmipa())->post(route('fmipa.verifikasi.revise', $event), ['catatan_revisi' => 'x'])->assertStatus(422);
        $this->assertSame('dibatalkan', $event->fresh()->status);
    }

    public function test_revisi_notifies_ormawa_with_link_to_perbaiki(): void
    {
        $event = $this->eventMilikOrmawa(['status' => 'menunggu']);
        $this->actingAs($this->fmipa())->post(route('fmipa.verifikasi.revise', $event), ['catatan_revisi' => 'Lengkapi poster'])
            ->assertRedirect(route('fmipa.verifikasi.index'));
        $this->assertSame('revisi', $event->fresh()->status);
        $n = $this->ormawa()->notifications()->latest()->first();
        $this->assertSame('Event perlu revisi', $n->data['judul']);
        $this->actingAs($this->ormawa())->get(route('manage.index'))->assertSee('Perbaiki');
    }

    public function test_fmipa_can_edit_ormawa_username_and_password(): void
    {
        $akun = $this->ormawa();
        $this->actingAs($this->fmipa())->put(route('fmipa.ormawa.update', $akun), [
            'username' => 'bem_baru',
            'password' => 'Baru@12345',
            'password_confirmation' => 'Baru@12345',
        ])->assertRedirect(route('fmipa.ormawa.index'));
        auth()->logout();
        $this->post(route('login'), ['identifier' => 'bem_baru', 'password' => 'Baru@12345'])->assertRedirect();
        $this->assertAuthenticatedAs($akun->fresh());
    }

    public function test_ormawa_and_mahasiswa_cannot_use_fmipa_account_routes(): void
    {
        $akun = $this->ormawaLain();
        $this->actingAs($this->ormawa())->put(route('fmipa.ormawa.update', $akun), ['username' => 'hack'])->assertForbidden();
        $this->actingAs($this->mahasiswa())->post(route('fmipa.ormawa.deactivate', $akun))->assertForbidden();
        $this->assertTrue((bool) $akun->fresh()->is_active);
    }

    public function test_notification_read_and_delete_messages(): void
    {
        $user = $this->mahasiswa();
        $user->notifications()->delete();
        foreach (['a', 'b'] as $i => $id) {
            $user->notifications()->create([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'type' => 'App\\Notifications\\Uji',
                'data' => ['judul' => 'Uji', 'pesan' => 'Pesan '.$id, 'url' => '/'],
            ]);
        }
        $n = $user->notifications()->first();

        $this->actingAs($user)->post(route('notifications.read', $n->id))->assertSessionHas('success', '1 Pesan Telah Terbaca');
        $this->actingAs($user)->post(route('notifications.readAll'))->assertSessionHas('success', '1 Pesan Telah Terbaca');
        $this->actingAs($user->fresh())->post(route('notifications.readAll'))->assertSessionHas('info');
        $this->actingAs($user)->delete(route('notifications.destroy', $n->id))->assertSessionHas('success', '1 Pesan Telah Dihapus');
        $this->assertSame(1, $user->notifications()->count());
    }
}
