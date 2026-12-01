<?php

namespace App\Http\Controllers\PembuatSoal;

use App\Http\Controllers\Superadmin\UjianSoalController as SuperadminUjianSoalController;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianSoal;
use App\Services\FormulaRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UjianSoalController extends SuperadminUjianSoalController
{
    public function index(Request $request, Ujian $ujian): View
    {
        $this->authorizeUjian($ujian);

        return parent::index($request, $ujian);
    }

    public function create(Request $request, Ujian $ujian): View
    {
        $this->authorizeUjian($ujian);

        $soalOptions = Soal::query()
            ->select('panritta_soal.*')
            ->leftJoin('panritta_sub_indikator', 'panritta_soal.sub_indikator_id', '=', 'panritta_sub_indikator.id')
            ->leftJoin('panritta_sub_jenis_ujian', 'panritta_sub_indikator.sub_jenis_ujian_id', '=', 'panritta_sub_jenis_ujian.id')
            ->orderByRaw('COALESCE(panritta_sub_jenis_ujian.urutan, 999999) asc')
            ->orderByRaw('COALESCE(panritta_sub_jenis_ujian.id, 999999) asc')
            ->orderByRaw('COALESCE(panritta_sub_indikator.id, 999999) asc')
            ->orderBy('panritta_soal.id', 'asc')
            ->get();

        return view('pembuat-soal.ujian.soal.create', [
            'ujian' => $ujian,
            'soalOptions' => $soalOptions,
        ]);
    }

    public function store(Request $request, Ujian $ujian): RedirectResponse
    {
        return $this->attach($request, $ujian);
    }

    public function detach(Ujian $ujian, UjianSoal $ujianSoal): RedirectResponse
    {
        $this->authorizeUjian($ujian);

        return parent::detach($ujian, $ujianSoal);
    }

    public function attach(Request $request, Ujian $ujian): RedirectResponse
    {
        $this->authorizeUjian($ujian);

        return parent::attach($request, $ujian);
    }

    public function import(Request $request, Ujian $ujian): RedirectResponse
    {
        $this->authorizeUjian($ujian);

        return parent::importExcel($request, $ujian);
    }

    public function cetak(Ujian $ujian): View
    {
        $this->authorizeUjian($ujian);

        return parent::cetak($ujian);
    }

    public function remaining(Ujian $ujian): JsonResponse
    {
        $this->authorizeUjian($ujian);

        return parent::remaining($ujian);
    }

    public function bankSoalOptions(Request $request, Ujian $ujian): JsonResponse
    {
        $this->authorizeUjian($ujian);

        return parent::bankSoalOptions($request, $ujian);
    }

    public function finalisasi(Request $request, Ujian $ujian): View
    {
        $this->authorizeUjian($ujian);

        $response = parent::finalisasi($request, $ujian);

        $data = $response->getData();

        return view('pembuat-soal.ujian.soal.finalisasi', $data);
    }

    public function reorder(Request $request, Ujian $ujian): JsonResponse
    {
        $this->authorizeUjian($ujian);

        return parent::reorder($request, $ujian);
    }

    public function bankSoalLengkap(Request $request, Ujian $ujian, FormulaRenderer $formulaRenderer): JsonResponse
    {
        $this->authorizeUjian($ujian);

        return parent::bankSoalLengkap($request, $ujian, $formulaRenderer);
    }

    public function finalize(Ujian $ujian): RedirectResponse
    {
        $this->authorizeUjian($ujian);

        parent::finalize($ujian);

        return redirect()
            ->route('pembuat-soal.ujian.soal.finalisasi', $ujian)
            ->with('success', 'Ujian berhasil difinalisasi.');
    }

    public function unfinalize(Ujian $ujian): RedirectResponse
    {
        $this->authorizeUjian($ujian);

        parent::unfinalize($ujian);

        return redirect()
            ->route('pembuat-soal.ujian.soal.finalisasi', $ujian)
            ->with('success', 'Finalisasi ujian dibatalkan.');
    }

    protected function soalIndexRouteName(): string
    {
        return 'pembuat-soal.ujian.soal.index';
    }

    private function authorizeUjian(Ujian $ujian): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->isPembuatSoal() || $user->isPengajar() || $ujian->dibuat_oleh === $user->id)) {
            return;
        }

        abort(403);
    }
}
