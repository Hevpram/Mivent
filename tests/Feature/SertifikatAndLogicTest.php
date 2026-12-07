<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Kategori;
use App\Models\Registration;
use App\Models\RegistrationFile;
use App\Models\Sertifikat;
use App\Support\Files;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SertifikatAndLogicTest extends TestCase
{
    private function event(array $extra = []): Event
    {
        return Event::create(array_merge([
            'user_id' => $this->ormawa()->id,
            'organisasi_id' => $this->ormawa()->organisasi_id,
            'kategori_id' => Kategori::first()->id,
            'peran' => 'peserta',
            'judul' => 'Uji Sertifikat',
            'nama_kegiatan' => 'Kegiatan Sertifikat',
            'kategori_pendaftar' => 'mhsFMIPA',
            'narahubung_nama' => 'Ayu',
            'narahubung_telp' => '081234567890',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
            'lokasi' => 'Gedung FMIPA',
            'deskripsi_singkat' => 'Deskripsi singkat',
            'deskripsi' => 'Deskripsi lengkap',
            'status' => 'disetujui',
            'tahap' => 'selesai',
        ], $extra));
    }

    private function accepted(Event $event, $user = null): Registration
    {
        return Registration::create([
            'event_id' => $event->id,
            'user_id' => ($user ?? $this->mahasiswa())->id,
            'phone' => '081234567890',
            'status' => 'diterima',
        ]);
    }

    public function test_cannot_mark_berkas_salah_without_catatan(): void
    {
        $event = $this->event(['tahap' => 'seleksi_berkas']);
        $reg = Registration::create([
            'event_id' => $event->id,
            'user_id' => $this->mahasiswa()->id,
            'phone' => '081234567890',
            'status' => 'diproses',
        ]);
        $file = RegistrationFile::create([
            'registration_id' => $reg->id,
            'label' => 'KTM',
            'path' => 'berkas/ktm.pdf',
        ]);

        $this->actingAs($this->ormawa())
            ->post(route('manage.keputusan', [$event, $reg]), [
                'keputusan' => 'tolak',
                'salah' => [$file->id],
            ])
            ->assertSessionHasErrors('catatan.'.$file->id);

        $this->actingAs($this->ormawa())
            ->post(route('manage.keputusan', [$event, $reg]), [
                'keputusan' => 'tolak',
                'salah' => [$file->id],
                'catatan' => [$file->id => 'Berkas buram'],
            ])
            ->assertRedirect();
        $this->assertTrue($file->fresh()->salah);
        $this->assertSame('Berkas buram', $file->fresh()->catatan);
    }

    public function test_perbaikan_ditolak_setelah_tahap_wawancara(): void
    {
        $event = $this->event(['tahap' => 'seleksi_wawancara']);
        $reg = Registration::create([
            'event_id' => $event->id,
            'user_id' => $this->mahasiswa()->id,
            'phone' => '081234567890',
            'status' => 'lolos_berkas',
        ]);
        $file = RegistrationFile::create([
            'registration_id' => $reg->id,
            'label' => 'KTM',
            'path' => 'berkas/ktm.pdf',
            'salah' => true,
            'catatan' => 'Buram',
        ]);

        $this->actingAs($this->mahasiswa())
            ->post(route('registrations.berkas', $reg), [
                'berkas' => [$file->id => UploadedFile::fake()->create('baru.pdf', 80, 'application/pdf')],
            ])
            ->assertSessionHas('error');
        $this->assertTrue($file->fresh()->salah);
    }

    public function test_mahasiswa_cannot_see_sertifikat_before_send(): void
    {
        $event = $this->event();
        $reg = $this->accepted($event);
        $path = Files::store(UploadedFile::fake()->create('sertif.pdf', 80, 'application/pdf'), 'sertifikat-event');
        $sertif = Sertifikat::create([
            'event_id' => $event->id,
            'registration_id' => $reg->id,
            'judul' => 'Sertifikat Kegiatan Sertifikat',
            'file_sertif' => $path,
        ]);

        $this->actingAs($this->mahasiswa())->get(route('files.sertifikat', $sertif))->assertForbidden();
        $this->assertNull($reg->sertifikat(true));

        $this->actingAs($this->ormawa())->post(route('manage.sertifikat.kirim', $event))->assertRedirect();
        $this->assertNotNull($sertif->fresh()->sent_at);
        $this->actingAs($this->mahasiswa())->get(route('files.sertifikat', $sertif))->assertOk();
        $this->assertTrue($this->mahasiswa()->notifications()->where('data->judul', 'Sertifikat tersedia')->exists());
    }

    public function test_generate_and_send_sertifikat_otomatis(): void
    {
        $event = $this->event();
        $reg = $this->accepted($event);
        $this->actingAs($this->ormawa())
            ->post(route('manage.sertifikat.template', $event), [
                'template' => UploadedFile::fake()->image('template.png', 800, 600),
                'sertifikat_name_x' => 50,
                'sertifikat_name_y' => 55,
            ])
            ->assertRedirect();
        $this->assertNotNull($event->fresh()->sertifikat_template);

        $this->actingAs($this->ormawa())->post(route('manage.sertifikat.generate', $event))->assertRedirect();
        $this->assertSame(1, $event->sertifikat()->count());
        $this->assertNull($event->sertifikat()->first()->sent_at);

        $this->actingAs($this->ormawa())->post(route('manage.sertifikat.kirim', $event))
            ->assertSessionHas('sertifikat_terkirim', 1)
            ->assertSessionHas('success', '1 sertifikat berhasil dikirim');
        $this->assertNotNull($event->sertifikat()->first()->sent_at);
        $this->assertNotNull($reg->fresh()->sertifikat(true));
    }

    public function test_ormawa_can_delete_own_avatar_is_mahasiswa_only(): void
    {
        $this->actingAs($this->ormawa())->delete(route('account.avatar.destroy'))->assertForbidden();
    }
}
