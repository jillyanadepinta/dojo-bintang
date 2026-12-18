<?php

namespace App\Services;

use App\Enums\JenisKegiatan;
use App\Enums\JenisTransaksiTabungan;
use App\Enums\StatusSiswa;
use App\Models\PembayaranKegiatan;
use App\Models\PembayaranSPP;
use App\Models\Siswa;
use App\Models\TransaksiTabungan;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private readonly StatusPembayaranService $status,
        private readonly TabunganService $tabungan,
    ) {
    }

    public function ringkasan(): array
    {
        $spp = $this->status->ringkasanSpp(now()->format('Y-m'));
        $totalTagihan = $spp['lunas'] + $spp['belum_lunas'] + $spp['terlambat'];
        $persenLunas = $totalTagihan > 0 ? (int) round($spp['lunas'] / $totalTagihan * 100) : 0;

        return [
            'total_siswa' => Siswa::where('status', StatusSiswa::AKTIF->value)->count(),
            'periode_label' => now()->translatedFormat('F Y'),
            'spp_lunas' => $spp['lunas'],
            'spp_belum_lunas' => $spp['belum_lunas'] + $spp['terlambat'],
            'spp_terlambat' => $spp['terlambat'],
            'spp_total' => $totalTagihan,
            'persen_lunas' => $persenLunas,
            'persen_belum' => $totalTagihan > 0 ? 100 - $persenLunas : 0,
            'total_tabungan' => $this->tabungan->totalSaldo(),
            'grafik' => $this->grafik(6),
            'terbaru' => $this->pembayaranTerbaru(5),
        ];
    }

    /** Total pembayaran AKTIF per bulan (rupiah) untuk SPP, Pertandingan, dan Ujian. */
    private function grafik(int $jumlahBulan): array
    {
        $awal = now()->startOfMonth()->subMonths($jumlahBulan - 1);
        $labels = [];
        $kunci = [];

        for ($i = 0; $i < $jumlahBulan; $i++) {
            $bulan = $awal->copy()->addMonths($i);
            $kunci[] = $bulan->format('Y-m');
            $labels[] = $bulan->translatedFormat('M Y');
        }

        $batas = $awal->toDateString();

        $spp = PembayaranSPP::query()
            ->aktif()
            ->where('tanggal_bayar', '>=', $batas)
            ->selectRaw("DATE_FORMAT(tanggal_bayar, '%Y-%m') AS bulan, SUM(nominal) AS total")
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        $pertandingan = $this->totalPerBulanKegiatan(JenisKegiatan::PERTANDINGAN, $batas);
        $ujian = $this->totalPerBulanKegiatan(JenisKegiatan::UJIAN, $batas);

        $isi = fn (Collection $data) => array_map(fn ($k) => (float) ($data[$k] ?? 0), $kunci);

        return [
            'labels' => $labels,
            'spp' => $isi($spp),
            'pertandingan' => $isi($pertandingan),
            'ujian' => $isi($ujian),
        ];
    }

    private function totalPerBulanKegiatan(JenisKegiatan $jenis, string $batas): Collection
    {
        return PembayaranKegiatan::query()
            ->aktif()
            ->join('kegiatan', 'kegiatan.id', '=', 'pembayaran_kegiatan.kegiatan_id')
            ->where('kegiatan.jenis', $jenis->value)
            ->where('pembayaran_kegiatan.tanggal_bayar', '>=', $batas)
            ->selectRaw("DATE_FORMAT(pembayaran_kegiatan.tanggal_bayar, '%Y-%m') AS bulan, SUM(pembayaran_kegiatan.nominal) AS total")
            ->groupBy('bulan')
            ->pluck('total', 'bulan');
    }

    /** Gabungan pembayaran SPP, pertandingan/ujian, dan setoran tabungan; yang terbaru dicatat di atas. */
    private function pembayaranTerbaru(int $jumlah): Collection
    {
        $spp = PembayaranSPP::with('tagihan.siswa')->latest('id')->limit($jumlah)->get()
            ->map(fn ($p) => [
                'siswa' => $p->tagihan->siswa->nama,
                'jenis' => 'SPP ('.$p->tagihan->periode_label.')',
                'tanggal' => $p->tanggal_bayar,
                'nominal' => $p->nominal,
                'status' => $p->status_pencatatan->label(),
                'kelas' => $p->isDibatalkan() ? 'bg-secondary' : 'bg-success',
                'urut' => $p->created_at,
            ]);

        $kegiatan = PembayaranKegiatan::with(['siswa', 'kegiatan'])->latest('id')->limit($jumlah)->get()
            ->map(fn ($p) => [
                'siswa' => $p->siswa->nama,
                'jenis' => $p->kegiatan->jenis->label(),
                'tanggal' => $p->tanggal_bayar,
                'nominal' => $p->nominal,
                'status' => $p->status_pencatatan->label(),
                'kelas' => $p->isDibatalkan() ? 'bg-secondary' : 'bg-success',
                'urut' => $p->created_at,
            ]);

        $setoran = TransaksiTabungan::with(['tabungan.siswa', 'transaksiPembalik'])
            ->where('jenis', JenisTransaksiTabungan::SETORAN->value)
            ->latest('id')->limit($jumlah)->get()
            ->map(fn ($t) => [
                'siswa' => $t->tabungan->siswa->nama,
                'jenis' => 'Tabungan (setoran)',
                'tanggal' => $t->tanggal,
                'nominal' => $t->nominal,
                'status' => $t->transaksiPembalik ? 'Dikoreksi' : 'Tercatat',
                'kelas' => $t->transaksiPembalik ? 'bg-warning text-dark' : 'bg-success',
                'urut' => $t->waktu_dicatat,
            ]);

        return $spp->concat($kegiatan)->concat($setoran)->sortByDesc('urut')->take($jumlah)->values();
    }
}