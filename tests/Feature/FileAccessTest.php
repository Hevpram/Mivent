<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\RegistrationFile;
use App\Notifications\MiventNotification;
use App\Support\Files;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileAccessTest extends TestCase
{
    private function eventDenganSik(): Event
    {
        $file = UploadedFile::fake()->create('sik.pdf', 40, 'application/pdf');
        $path = Files::store($file, 'sik');
        $event = Event::where('status', 'disetujui')->firstOrFail();
        $event->update(['surat_izin_kegiatan' => $path, 'user_id' => $this->ormawa()->id, 'organisasi_id' => $this->ormawa()->organisasi_id]);

        return $event->fresh();
    }

    public function test_fmipa_and_owning_ormawa_can_preview_sik_others_forbidden(): void
    {
        $event = $this->eventDenganSik();
        $this->actingAs($this->fmipa())->get(route('files.sik', $event))->assertOk();
        $this->actingAs($this->ormawa())->get(route('files.sik', $event))->assertOk();
        $this->actingAs($this->ormawaLain())->get(route('files.sik', $event))->assertForbidden();
        $this->actingAs($this->mahasiswa())->get(route('files.sik', $event))->assertForbidden();
        auth()->logout();
        $this->get(route('files.sik', $event))->assertRedirect(route('login'));
    }

    public function test_registration_file_visible_to_owner_ormawa_and_fmipa(): void
    {
        $event = Event::where('status', 'disetujui')->where('organisasi_id', $this->ormawa()->organisasi_id)->first()
            ?? Event::where('status', 'disetujui')->firstOrFail();
        $event->update(['user_id' => $this->ormawa()->id, 'organisasi_id' => $this->ormawa()->organisasi_id]);
        $reg = Registration::create([
            'event_id' => $event->id,
            'user_id' => $this->mahasiswa()->id,
            'phone' => '081234567890',
            'status' => 'diproses',
        ]);
        $path = Files::store(UploadedFile::fake()->create('ktm.pdf', 20, 'application/pdf'), 'berkas');
        $file = $reg->files()->create(['label' => 'KTM', 'path' => $path]);

        $this->actingAs($this->mahasiswa())->get(route('files.registration', [$reg, $file]))->assertOk();
        $this->actingAs($this->ormawa())->get(route('files.registration', [$reg, $file]))->assertOk();
        $this->actingAs($this->fmipa())->get(route('files.registration', [$reg, $file]))->assertOk();
        $this->actingAs($this->mahasiswa2())->get(route('files.registration', [$reg, $file]))->assertForbidden();
        $this->actingAs($this->ormawaLain())->get(route('files.registration', [$reg, $file]))->assertForbidden();
    }

    public function test_beranda_search_with_empty_kategori_still_finds_events(): void
    {
        $nama = Event::published()->firstOrFail()->nama_kegiatan;
        $this->get(route('events.index', ['q' => substr($nama, 0, 6), 'kategori' => ['']]))
            ->assertOk()
            ->assertDontSee('Event tidak ditemukan', false);
    }

    public function test_deactivated_ormawa_cannot_login_and_can_be_reactivated(): void
    {
        $akun = $this->ormawa();
        $akun->update(['is_active' => false]);
        $this->post('/login', ['identifier' => $akun->username ?? $akun->email, 'password' => 'Mivent@123'])
            ->assertSessionHasErrors('identifier');
        $this->assertGuest();
        $akun->update(['is_active' => true]);
        $this->post('/login', ['identifier' => $akun->username ?? $akun->email, 'password' => 'Mivent@123'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($akun->fresh());
    }

    public function test_validation_messages_are_indonesian(): void
    {
        $this->actingAs($this->fmipa())
            ->put(route('account.password'), [
                'current_password' => 'salah',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrorsIn('password', ['current_password']);
        $pesan = session('errors')->getBag('password')->first('current_password');
        $this->assertNotEmpty($pesan);
        $this->assertStringNotContainsString('The current password field', $pesan);
    }

    public function test_403_page_has_back_and_home_actions(): void
    {
        $this->actingAs($this->mahasiswa())->get(route('dashboard'))
            ->assertForbidden()
            ->assertSee('Kembali')
            ->assertSee('Ke Beranda')
            ->assertSee('target="_top"', false);
    }

    public function test_ormawa_can_cancel_pending_event_and_fmipa_is_notified(): void
    {
        $event = Event::create([
            'user_id' => $this->ormawa()->id,
            'organisasi_id' => $this->ormawa()->organisasi_id,
            'kategori_id' => \App\Models\Kategori::first()->id,
            'peran' => 'peserta',
            'judul' => 'Uji Batal',
            'nama_kegiatan' => 'Kegiatan Uji Batal',
            'kategori_pendaftar' => 'mhsFMIPA',
            'narahubung_nama' => 'Ayu',
            'narahubung_telp' => '081234567890',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
            'lokasi' => 'Gedung FMIPA',
            'deskripsi_singkat' => 'Deskripsi singkat',
            'deskripsi' => 'Deskripsi lengkap',
            'status' => 'menunggu',
            'tahap' => 'pendaftaran',
        ]);
        $this->actingAs($this->mahasiswa())->post(route('manage.batal', $event))->assertForbidden();
        $this->actingAs($this->ormawa())->post(route('manage.batal', $event))->assertRedirect(route('manage.index'));
        $this->assertSame('dibatalkan', $event->fresh()->status);
        $this->assertTrue($this->fmipa()->notifications()->where('data->judul', 'Pengajuan dibatalkan')->exists());
        $this->actingAs($this->ormawa())->post(route('manage.batal', $event))->assertStatus(422);
    }

    public function test_ormawa_cannot_change_own_password(): void
    {
        $this->actingAs($this->ormawa())
            ->put(route('account.password'), [
                'current_password' => 'Mivent@123',
                'password' => 'BaruPass@123',
                'password_confirmation' => 'BaruPass@123',
            ])
            ->assertForbidden();
    }

    public function test_mahasiswa_can_check_current_password(): void
    {
        $this->actingAs($this->mahasiswa())
            ->postJson(route('account.password.check'), ['current_password' => 'salah'])
            ->assertOk()
            ->assertJson(['ok' => false]);
        $this->actingAs($this->mahasiswa())
            ->postJson(route('account.password.check'), ['current_password' => 'Mivent@123'])
            ->assertOk()
            ->assertJson(['ok' => true]);
    }
}
