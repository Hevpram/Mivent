<?php

namespace Tests\Unit;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Tests\TestCase;

/**
 * Pengujian White Box (Basis Path) pada method logika bisnis Model.
 */
class SkplWhiteBoxTest extends TestCase
{
    public function test_registration_status_label_all_basis_paths(): void
    {
        $eventPendaftaran = new Event(['tahap' => 'pendaftaran']);
        $eventSeleksi = new Event(['tahap' => 'seleksi_berkas']);
        $eventSelesai = new Event(['tahap' => 'selesai']);

        // Path 1: status diterima + event selesai -> Acara Selesai
        $r1 = new Registration(['status' => 'diterima']);
        $r1->setRelation('event', $eventSelesai);
        $this->assertSame('Acara Selesai', $r1->statusLabel());

        // Path 2: status diproses + event bukan pendaftaran -> Proses Seleksi
        $r2 = new Registration(['status' => 'diproses']);
        $r2->setRelation('event', $eventSeleksi);
        $this->assertSame('Proses Seleksi', $r2->statusLabel());

        // Path 3: status diproses + event pendaftaran -> Sedang Berlangsung
        $r3 = new Registration(['status' => 'diproses']);
        $r3->setRelation('event', $eventPendaftaran);
        $this->assertSame('Sedang Berlangsung', $r3->statusLabel());

        // Path 4: status ditolak -> Anda Ditolak
        $r4 = new Registration(['status' => 'ditolak']);
        $r4->setRelation('event', $eventSeleksi);
        $this->assertSame('Anda Ditolak', $r4->statusLabel());

        // Path 5: status diterima + event belum selesai -> Diterima
        $r5 = new Registration(['status' => 'diterima']);
        $r5->setRelation('event', $eventSeleksi);
        $this->assertSame('Diterima', $r5->statusLabel());

        // Path 6: status lolos_berkas -> Lolos Berkas
        $r6 = new Registration(['status' => 'lolos_berkas']);
        $r6->setRelation('event', $eventSeleksi);
        $this->assertSame('Lolos Berkas', $r6->statusLabel());
    }

    public function test_event_is_open_and_can_be_managed_by_paths(): void
    {
        $ormawa = $this->ormawa();
        $ormawaLain = $this->ormawaLain();
        $fmipa = $this->fmipa();
        $mahasiswa = $this->mahasiswa();

        // isOpen() basis paths
        $openEvent = new Event(['status' => 'disetujui', 'tahap' => 'pendaftaran']);
        $closedTahap = new Event(['status' => 'disetujui', 'tahap' => 'seleksi_berkas']);
        $pendingEvent = new Event(['status' => 'menunggu', 'tahap' => 'pendaftaran']);

        $this->assertTrue($openEvent->isOpen());
        $this->assertFalse($closedTahap->isOpen());
        $this->assertFalse($pendingEvent->isOpen());

        // canBeManagedBy() basis paths
        $ormawaEvent = Event::where('organisasi_id', $ormawa->organisasi_id)->firstOrFail();
        $this->assertTrue($ormawaEvent->canBeManagedBy($ormawa));
        $this->assertFalse($ormawaEvent->canBeManagedBy($ormawaLain));
        $this->assertFalse($ormawaEvent->canBeManagedBy($fmipa));
        $this->assertFalse($ormawaEvent->canBeManagedBy($mahasiswa));

        $fmipaEvent = Event::whereHas('creator', fn ($q) => $q->where('role', User::FMIPA))->firstOrFail();
        $this->assertTrue($fmipaEvent->canBeManagedBy($fmipa));
        $this->assertFalse($fmipaEvent->canBeManagedBy($ormawa));
    }

    public function test_user_role_helpers_and_home_route(): void
    {
        $mhs = $this->mahasiswa();
        $ormawa = $this->ormawa();
        $fmipa = $this->fmipa();

        $this->assertTrue($mhs->isMahasiswa());
        $this->assertFalse($mhs->isOrmawa());
        $this->assertSame(route('home'), $mhs->homeRoute());
        $this->assertSame('Mahasiswa', $mhs->roleLabel());

        $this->assertTrue($ormawa->isOrmawa());
        $this->assertSame(route('dashboard'), $ormawa->homeRoute());

        $this->assertTrue($fmipa->isFmipa());
        $this->assertSame(route('dashboard'), $fmipa->homeRoute());
        $this->assertSame('Admin FMIPA', $fmipa->roleLabel());
    }
}
