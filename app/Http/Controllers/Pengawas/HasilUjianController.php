<?php

namespace App\Http\Controllers\Pengawas;

use App\Http\Controllers\Concerns\ManagesHasilUjianViews;
use App\Http\Controllers\Controller;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Services\Ujian\UjianScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class HasilUjianController extends Controller
{
    use ManagesHasilUjianViews;

    public function __construct(
        private readonly UjianScoringService $scoring
    ) {}

    /**
     * Daftar ujian aktif yang hasilnya dapat dipantau oleh Pengawas.
     */
    public function index(): View
    {
        $this->autoFinalizeExpired();

        $ujians = Ujian::where('status', 'aktif')
            ->orderByDesc('created_at')
            ->get()
            ->each(function (Ujian $ujian): void {
                $ranking = $this->buildFirstAttemptRanking($ujian);
                $ujian->summary_total_peserta = $ranking->count();
                $ujian->summary_lulus_count = $ranking->where('lulus', true)->count();
                $ujian->summary_avg_nilai = $ranking->count() > 0
                    ? round((float) $ranking->avg('total_nilai'), 2)
                    : null;
            });

        return view('pengawas.hasil-ujian.index', compact('ujians'));
    }

    /**
     * Daftar hasil & peringkat peserta (berdasarkan tes pertama) untuk satu ujian.
     */
    public function show(Ujian $ujian): View
    {
        $this->autoFinalizeExpired($ujian);

        $ranking = $this->buildFirstAttemptRanking($ujian);

        return view('pengawas.hasil-ujian.show', compact('ujian', 'ranking'));
    }

    /**
     * Alias papan peringkat akhir untuk konsistensi navigasi antar-tampilan.
     */
    public function finalScore(Ujian $ujian): View
    {
        return $this->show($ujian);
    }

    /**
     * Riwayat semua percobaan peserta pada ujian ini (Ujian ke-1, ke-2, dst).
     */
    public function pesertaRiwayat(Ujian $ujian, UjianPeserta $peserta): View
    {
        return view(
            'superadmin.hasil-ujian.peserta-riwayat',
            $this->buildPesertaRiwayatData($ujian, $peserta, 'pengawas', 'pengawas.layouts.app')
        );
    }

    /**
     * Detail poin per kategori (TWK/TIU/TKP) dan analisis sub-indikator untuk satu percobaan peserta.
     */
    public function detailHasilPeserta(Ujian $ujian, UjianPeserta $peserta): View
    {
        return view(
            'superadmin.hasil-ujian.detail-hasil',
            $this->buildDetailHasilData($ujian, $peserta, 'pengawas', 'pengawas.layouts.app')
        );
    }

    /**
     * Cetak PDF laporan hasil ujian per 1 percobaan (untuk orang tua peserta).
     */
    public function exportHasilPdf(Request $request, Ujian $ujian, UjianPeserta $peserta): Response
    {
        return $this->buildPesertaHasilPdfResponse($request, $ujian, $peserta);
    }

    /**
     * Cetak PDF laporan rangkuman seluruh percobaan peserta pada ujian ini (untuk orang tua peserta).
     */
    public function exportRiwayatPdf(Request $request, Ujian $ujian, UjianPeserta $peserta): Response
    {
        return $this->buildPesertaRiwayatPdfResponse($request, $ujian, $peserta);
    }

    /**
     * Review interaktif jawaban peserta per soal (gaya simulasi + navigasi soal + pembahasan).
     */
    public function reviewPeserta(Ujian $ujian, UjianPeserta $peserta): View
    {
        return view(
            'superadmin.hasil-ujian.review-peserta',
            $this->buildReviewPesertaData($ujian, $peserta, 'pengawas', 'pengawas.layouts.app')
        );
    }

    /**
     * Reset hasil ujian peserta pada ujian ini agar kembali nol / belum mengerjakan.
     */
    public function resetPeserta(Request $request, Ujian $ujian, UjianPeserta $peserta): RedirectResponse
    {
        return $this->executeResetPeserta($request, $ujian, $peserta, 'pengawas');
    }

    /**
     * Fallback untuk route lama pengawas.hasil-ujian.peserta.show -> arahkan ke riwayat peserta.
     */
    public function showPeserta(Ujian $ujian, UjianPeserta $pesertaUjian): View
    {
        return $this->pesertaRiwayat($ujian, $pesertaUjian);
    }
}
