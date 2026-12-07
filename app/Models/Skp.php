<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/** Referensi kategori SKP yang ditetapkan Admin FMIPA sesuai SK Rektor Unud No. 1205/UN14/HK/2026. */
class Skp extends Model
{
    protected $table = 'skp';

    protected $fillable = ['bidang', 'jenis_skp', 'poin_skp', 'poin_max'];

    protected $casts = [
        'poin_skp' => 'integer',
        'poin_max' => 'integer',
    ];

    /**
     * Daftar sub-kategori & bobot poin SKP berdasarkan Keputusan Rektor Unud No. 1205/UN14/HK/2026
     * (berlaku untuk program S1/D4 dan D3). Format: [bidang, jenis_skp, poin_min, poin_max|null].
     */
    public const REFERENSI_SK_2026 = [
        // 1. Kegiatan Bidang Penalaran/Ilmiah (SKP 5–80 poin)
        ['Penalaran/Ilmiah', 'Penalaran/Ilmiah — Prestasi Individu/Kelompok', 8, 70],
        ['Penalaran/Ilmiah', 'Penalaran/Ilmiah — Kampus Berdampak', 15, 45],
        ['Penalaran/Ilmiah', 'Penalaran/Ilmiah — Seminar/Workshop/Pelatihan', 5, 35],
        ['Penalaran/Ilmiah', 'Penalaran/Ilmiah — Kategori Kegiatan Khusus', 20, 25],
        ['Penalaran/Ilmiah', 'Penalaran/Ilmiah — Partisipan Sebagai Juri', 15, 40],
        ['Penalaran/Ilmiah', 'Penalaran/Ilmiah — Publikasi Ilmiah & Populer', 10, 30],
        ['Penalaran/Ilmiah', 'Penalaran/Ilmiah — Menghasilkan HKI/Paten', 35, null],

        // 2. Kegiatan Bidang Minat dan Bakat (SKP 0–80 poin)
        ['Minat dan Bakat', 'Minat dan Bakat — Prestasi Individu/Kelompok', 8, 70],
        ['Minat dan Bakat', 'Minat dan Bakat — Seminar/Workshop/Pelatihan', 5, 35],
        ['Minat dan Bakat', 'Minat dan Bakat — Kategori Kegiatan Khusus', 20, 25],
        ['Minat dan Bakat', 'Minat dan Bakat — Partisipan Sebagai Juri', 15, 40],

        // 3. Kegiatan Bidang Organisasi dan Kepanitiaan (SKP 0–80 poin)
        ['Organisasi dan Kepanitiaan', 'Organisasi & Kepanitiaan — Pengurus Lembaga Tingkat Universitas', 15, 60],
        ['Organisasi dan Kepanitiaan', 'Organisasi & Kepanitiaan — Pengurus Lembaga Tingkat Fakultas', 15, 50],
        ['Organisasi dan Kepanitiaan', 'Organisasi & Kepanitiaan — Pengurus Lembaga Tingkat Prodi (HIMA)', 10, 25],
        ['Organisasi dan Kepanitiaan', 'Organisasi & Kepanitiaan — Kepanitiaan Tingkat Universitas', 8, 18],
        ['Organisasi dan Kepanitiaan', 'Organisasi & Kepanitiaan — Kepanitiaan Tingkat Fakultas', 6, 13],
        ['Organisasi dan Kepanitiaan', 'Organisasi & Kepanitiaan — Kepanitiaan Tingkat Prodi', 5, 11],
        ['Organisasi dan Kepanitiaan', 'Organisasi & Kepanitiaan — Dikeluarkan Lembaga Universitas (DPM/BEM)', 5, null],
        ['Organisasi dan Kepanitiaan', 'Organisasi & Kepanitiaan — Koordinator Angkatan', 8, null],
        ['Organisasi dan Kepanitiaan', 'Organisasi & Kepanitiaan — Suporter Kegiatan', 3, null],

        // 4. Kegiatan Bidang Pengabdian Pada Masyarakat (SKP 20 poin)
        ['Pengabdian Pada Masyarakat', 'Pengabdian Pada Masyarakat — Pengabdian di Luar Kampus', 15, null],
        ['Pengabdian Pada Masyarakat', 'Pengabdian Pada Masyarakat — Pengabdian di Dalam Kampus', 10, null],
        ['Pengabdian Pada Masyarakat', 'Pengabdian Pada Masyarakat — Promosi Kampus', 5, null],
    ];

    /** Pemetaan kategori SKP lama ke kategori SK Rektor 2026 agar relasi event tetap terjaga. */
    private const LEGACY_MAP = [
        'Kegiatan Bidang Penalaran dan Keilmuan' => 'Penalaran/Ilmiah — Seminar/Workshop/Pelatihan',
        'Kegiatan Bidang Pengabdian Pada Masyarakat' => 'Pengabdian Pada Masyarakat — Pengabdian di Luar Kampus',
        'Kegiatan Bidang Minat dan Bakat' => 'Minat dan Bakat — Prestasi Individu/Kelompok',
        'Kegiatan Bidang Organisasi dan Kepemimpinan' => 'Organisasi & Kepanitiaan — Kepanitiaan Tingkat Fakultas',
        'Kegiatan Wajib Universitas/Fakultas' => 'Organisasi & Kepanitiaan — Kepanitiaan Tingkat Universitas',
        'Kegiatan Bidang Kewirausahaan' => 'Penalaran/Ilmiah — Kategori Kegiatan Khusus',
    ];

    /** Label tampil lengkap untuk dropdown dan tampilan SKP (dipakai via ->nama / pluck('nama', 'id')). */
    protected function nama(): Attribute
    {
        return Attribute::get(function (): string {
            $poin = $this->poin_max && $this->poin_max > $this->poin_skp
                ? "{$this->poin_skp}–{$this->poin_max} Poin"
                : "{$this->poin_skp} Poin";

            return "{$this->jenis_skp} ({$poin})";
        });
    }

    /** Sinkronkan data tabel skp dengan SK Rektor 2026 serta migrasikan data lama jika ada. */
    public static function syncReferensi2026(): void
    {
        $baruIds = [];
        foreach (self::REFERENSI_SK_2026 as [$bidang, $jenis, $min, $max]) {
            $row = self::updateOrCreate(
                ['jenis_skp' => $jenis],
                ['bidang' => $bidang, 'poin_skp' => $min, 'poin_max' => $max]
            );
            $baruIds[$jenis] = $row->id;
        }

        foreach (self::LEGACY_MAP as $lama => $baru) {
            $old = self::where('jenis_skp', $lama)->first();
            if (! $old) {
                continue;
            }
            if (isset($baruIds[$baru])) {
                Event::where('skp_id', $old->id)->update(['skp_id' => $baruIds[$baru]]);
            }
            $old->delete();
        }
    }
}
