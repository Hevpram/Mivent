<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Jurusan;
use App\Models\Kategori;
use App\Models\Organisasi;
use App\Models\Registration;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Pengujian pelengkap skenario SKPL (cari/filter event, riwayat event,
 * validasi registrasi duplikat/ukuran berkas, lupa password error, edit profil, rate limit).
 */
class SkplAdditionalTest extends TestCase
{
    public function test_register_rejects_duplicate_nim_email_and_oversized_certificate(): void
    {
        $oversizedPdf = UploadedFile::fake()->create('besar.pdf', 2500, 'application/pdf'); // > 2048 KB

        $this->post('/registrasi', [
            'name' => 'Duplikat User',
            'nim' => '2508561093', // sudah dipakai seeded mahasiswa
            'jurusan_id' => Jurusan::first()->id,
            'angkatan' => 2025,
            'phone' => '081234567899',
            'email' => 'mahasiswa@mivent.test', // sudah dipakai
            'password' => 'Rahasia@123',
            'password_confirmation' => 'Rahasia@123',
            'sertifikat_lkmm' => $oversizedPdf,
            'setuju' => '1',
        ])->assertSessionHasErrors(['nim', 'email', 'sertifikat_lkmm']);
    }

    public function test_login_rate_limiting_blocks_excessive_attempts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['identifier' => '2508561093', 'password' => 'Salah@123']);
        }
        $this->post('/login', ['identifier' => '2508561093', 'password' => 'Salah@123'])
            ->assertStatus(429);
    }

    public function test_forgot_password_rejects_unknown_account_and_invalid_code(): void
    {
        $this->post(route('password.email'), ['akun' => 'tidakada@mivent.test'])
            ->assertSessionHasErrors('akun');

        $this->post(route('password.email'), ['akun' => 'mahasiswa@mivent.test'])
            ->assertRedirect(route('password.code'));

        $this->post(route('password.verify'), ['kode' => '999999'])
            ->assertSessionHasErrors('kode');
    }

    public function test_mahasiswa_can_update_profile_and_upload_avatar(): void
    {
        $m = $this->mahasiswa();
        $this->actingAs($m)
            ->from(route('account.edit'))
            ->put(route('account.update'), [
                'name' => 'Andika Updated',
                'phone' => '081999111222',
                'email' => $m->email,
                'jurusan_id' => $m->jurusan_id,
                'angkatan' => 2025,
                'avatar' => UploadedFile::fake()->image('foto.png'),
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('success');

        $this->assertSame('Andika Updated', $m->fresh()->name);
        $this->assertNotNull($m->fresh()->avatar);
    }

    public function test_event_search_and_multi_filter_combinations(): void
    {
        $event = Event::published()->firstOrFail();

        // Filter kombinasi peran, organisasi, kategori, dan rentang tanggal
        $this->get(route('events.index', [
            'q' => substr($event->nama_kegiatan, 0, 5),
            'peran' => [$event->peran],
            'organisasi' => [$event->organisasi_id],
            'kategori' => [$event->kategori_id],
            'dari' => $event->tanggal_mulai->toDateString(),
            'sampai' => $event->tanggal_selesai->toDateString(),
        ]))->assertOk()->assertSee($event->nama_kegiatan);

        // Pencarian kata kunci tidak ditemukan
        $this->get(route('events.index', ['q' => 'KegiatanYangTidakAda99999']))
            ->assertOk()
            ->assertSee('Event tidak ditemukan', false);
    }

    public function test_mahasiswa_can_search_and_filter_event_diikuti_history(): void
    {
        $m = $this->mahasiswa();
        $event = Event::published()->firstOrFail();
        Registration::firstOrCreate(
            ['event_id' => $event->id, 'user_id' => $m->id],
            ['phone' => '081353679223', 'status' => 'diproses']
        );

        $this->actingAs($m)
            ->get(route('registrations.index', ['q' => substr($event->nama_kegiatan, 0, 5), 'status' => 'Sedang Berlangsung']))
            ->assertOk()
            ->assertSee($event->nama_kegiatan);

        $this->actingAs($m)
            ->get(route('registrations.index', ['status' => 'Anda Ditolak']))
            ->assertOk()
            ->assertDontSee($event->nama_kegiatan);
    }
}
