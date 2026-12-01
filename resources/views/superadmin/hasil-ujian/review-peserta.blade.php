@extends($layout ?? 'superadmin.layouts.app')

@section('title', 'Review Jawaban - ' . ($identity['nama'] ?? 'Peserta'))

@section('breadcrumb')
    <a href="{{ route($routePrefix . '.hasil-ujian.index') }}" class="text-secondary-500 hover:text-secondary-700">Hasil Ujian</a>
    <span class="mx-2 text-secondary-400">/</span>
    <a href="{{ route($routePrefix . '.hasil-ujian.show', $ujian) }}" class="text-secondary-500 hover:text-secondary-700">{{ $ujian->nama_ujian }}</a>
    <span class="mx-2 text-secondary-400">/</span>
    <a href="{{ route($routePrefix . '.hasil-ujian.peserta-riwayat', ['ujian' => $ujian, 'peserta' => $peserta->id]) }}" class="text-secondary-500 hover:text-secondary-700">{{ $identity['nama'] ?? 'Peserta' }}</a>
    <span class="mx-2 text-secondary-400">/</span>
    <span class="text-secondary-900 font-medium">Review Jawaban</span>
@endsection

@section('content')
    @php
        $formulaRenderer = app('App\Services\FormulaRenderer');
        $namaPeserta = $identity['nama'] ?? ($peserta->user?->name ?? $peserta->pesertaOffline?->nama_peserta ?? 'Peserta');
        $nomorPeserta = $identity['nomor'] ?? '';
        $soalData = [];
        $globalIndex = 0;

        foreach ($ujianSoals as $ujianSoal) {
            $globalIndex++;
            $soal = $ujianSoal->soal;
            if (! $soal) {
                continue;
            }

            $subJenis = $soal->subIndikator?->subJenisUjian;
            $isTkp = ($subJenis?->sistem_penilaian === 'tiap_jawaban_ada_poin')
                || str_contains(strtoupper($subJenis?->nama_sub_jenis_ujian ?? ''), 'TKP')
                || ($soal->nilai_bobot_a > 0 && $soal->nilai_bobot_b > 0);

            $kunciJawaban = strtoupper(trim((string) ($soal->kunci_jawaban ?? '')));
            $jawabanRow = $jawabanMap[$ujianSoal->id] ?? null;
            $jawabanPeserta = $jawabanRow?->jawaban ? strtoupper(trim((string) $jawabanRow->jawaban)) : null;
            $nilaiDiperoleh = $jawabanRow !== null ? (float) ($jawabanRow->nilai ?? 0) : 0.0;
            $nilaiDiperolehFormatted = ($nilaiDiperoleh == (int) $nilaiDiperoleh) ? (int) $nilaiDiperoleh : $nilaiDiperoleh;
            $isDijawab = $jawabanPeserta !== null && $jawabanPeserta !== '';
            $isBenar = ! $isTkp && $isDijawab && ((bool) ($jawabanRow?->benar) || $jawabanPeserta === $kunciJawaban);

            $maxBobotTkp = 0;
            if ($isTkp) {
                $maxBobotTkp = max(
                    (float) ($soal->nilai_bobot_a ?? 0),
                    (float) ($soal->nilai_bobot_b ?? 0),
                    (float) ($soal->nilai_bobot_c ?? 0),
                    (float) ($soal->nilai_bobot_d ?? 0),
                    (float) ($soal->nilai_bobot_e ?? 0),
                );
            }

            $opsi = [];
            $maxHurufTkp = null;
            foreach (['A', 'B', 'C', 'D', 'E'] as $huruf) {
                $teks = $soal->{'opsi_' . strtolower($huruf)};
                if ($teks !== null && $teks !== '') {
                    $bobotVal = $soal->{'nilai_bobot_' . strtolower($huruf)};
                    $bobot = null;
                    if ($bobotVal !== null && $bobotVal !== '') {
                        $floatVal = (float) $bobotVal;
                        $bobot = ($floatVal == (int) $floatVal) ? (int) $floatVal : $floatVal;
                        if ($isTkp && $floatVal === (float) $maxBobotTkp && $maxBobotTkp > 0) {
                            $maxHurufTkp = $huruf;
                        }
                    }

                    $gambarOpsi = $soal->{'gambar_opsi_' . strtolower($huruf)};
                    $gambarOpsiUrl = $gambarOpsi ? \Illuminate\Support\Facades\Storage::disk('uploads')->url($gambarOpsi) : null;

                    $opsi[] = [
                        'huruf' => $huruf,
                        'teks' => $formulaRenderer->render($formulaRenderer->stripParagraphTags($teks)),
                        'gambar' => $gambarOpsiUrl,
                        'bobot' => $bobot,
                        'is_kunci' => ! $isTkp && ($huruf === $kunciJawaban),
                        'is_tkp_max' => $isTkp && $bobot !== null && (float) $bobot === (float) $maxBobotTkp && $maxBobotTkp > 0,
                        'is_dipilih' => $isDijawab && ($huruf === $jawabanPeserta),
                    ];
                }
            }

            $navStatus = 'kosong';
            if ($isDijawab) {
                if ($isTkp) {
                    $navStatus = ($maxBobotTkp > 0 && $nilaiDiperoleh >= $maxBobotTkp) ? 'benar' : 'tkp_parsial';
                } else {
                    $navStatus = $isBenar ? 'benar' : 'salah';
                }
            }

            $gambarSoalUrl = $soal->gambar_soal ? \Illuminate\Support\Facades\Storage::disk('uploads')->url($soal->gambar_soal) : null;
            $pembahasanTeks = ! empty($soal->pembahasan) ? $formulaRenderer->render($soal->pembahasan) : null;
            $gambarPembahasanUrl = $soal->gambar_pembahasan ? \Illuminate\Support\Facades\Storage::disk('uploads')->url($soal->gambar_pembahasan) : null;

            $soalData[] = [
                'id' => $ujianSoal->id,
                'nomor' => $globalIndex,
                'sub_jenis' => $subJenis?->nama_sub_jenis_ujian ?? ($ujianSoal->jenisUjian?->nama_jenis_ujian ?? 'Umum'),
                'sub_indikator' => $soal->subIndikator?->nama_sub_indikator ?? 'Tanpa Kategori',
                'is_tkp' => $isTkp,
                'kunci_jawaban' => $isTkp ? ($maxHurufTkp ?? '-') : ($kunciJawaban ?: '-'),
                'jawaban_peserta' => $jawabanPeserta,
                'is_dijawab' => $isDijawab,
                'is_benar' => $isBenar,
                'nilai_diperoleh' => $nilaiDiperolehFormatted,
                'nav_status' => $navStatus,
                'teks' => $formulaRenderer->render($soal->soal ?? ''),
                'gambar' => $gambarSoalUrl,
                'pembahasan' => $pembahasanTeks,
                'gambar_pembahasan' => $gambarPembahasanUrl,
                'opsi' => $opsi,
            ];
        }

        $navGroups = collect($soalData)->groupBy('sub_jenis');
    @endphp

    <script type="application/json" id="data-review-peserta-soal">{!! json_encode($soalData, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>

    <div x-data="reviewPesertaEngine()" class="max-w-7xl mx-auto pb-12">
        {{-- Top Navigation --}}
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-3 text-sm flex-wrap">
                <a href="{{ route($routePrefix . '.hasil-ujian.peserta-hasil', ['ujian' => $ujian, 'peserta' => $peserta->id]) }}"
                   class="text-slate-600 hover:text-slate-900 font-medium inline-flex items-center gap-1">
                    &larr; Kembali ke Detail Poin
                </a>
                <span class="text-slate-300">|</span>
                <a href="{{ route($routePrefix . '.hasil-ujian.peserta-riwayat', ['ujian' => $ujian, 'peserta' => $peserta->id]) }}"
                   class="text-slate-600 hover:text-slate-900 font-medium">
                    Riwayat Peserta
                </a>
            </div>
            <div class="text-xs text-slate-500">
                Total Soal: <strong class="text-slate-700">{{ count($soalData) }}</strong>
            </div>
        </div>

        {{-- Header Banner Ujian (Gaya Simulasi) --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-primary-600 to-primary-700 shadow-lg shadow-primary-600/20 rounded-2xl px-5 py-4 mb-5">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-white/20 text-white text-[10px] font-bold uppercase tracking-wider">
                        Review Jawaban Peserta
                    </span>
                    @if(isset($attemptNumber) && $attemptNumber > 0)
                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-white text-primary-700 text-[10px] font-bold uppercase tracking-wider">
                            Ujian ke-{{ $attemptNumber }}
                        </span>
                    @endif
                </div>
                <h1 class="font-bold text-base md:text-lg text-white line-clamp-1">{{ $ujian->nama_ujian }}</h1>
                <p class="text-xs text-primary-100 mt-0.5">
                    {{ $namaPeserta }}@if($nomorPeserta && $nomorPeserta !== '-') ({{ $nomorPeserta }})@endif &middot; {{ count($soalData) }} Soal
                </p>
            </div>
            <div class="bg-white/15 backdrop-blur-xs rounded-xl px-4 py-2 text-left sm:text-right flex-shrink-0 border border-white/20">
                <span class="block text-[10px] uppercase tracking-wider text-primary-100 font-semibold">Total Nilai</span>
                <span class="text-xl font-extrabold text-white">{{ number_format((float) ($peserta->total_nilai ?? 0), 2) }}</span>
            </div>
        </div>

        @if(count($soalData) === 0)
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 text-center text-slate-500">
                Belum ada soal yang tersedia untuk ditampilkan pada review ujian ini.
            </div>
        @else
            <div class="flex flex-col lg:flex-row gap-4 items-start relative">
                {{-- Bagian Kiri: Area 1 Soal Aktif --}}
                <div class="flex-1 w-full min-w-0">
                    <template x-if="soalAktif">
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                            <div class="p-4 sm:p-6">
                                {{-- Header Nomor, Kategori, & Status Pengerjaan --}}
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                                    <div class="flex items-center gap-2.5 flex-wrap">
                                        <span class="w-9 h-9 rounded-full bg-primary-100 text-primary-700 font-bold flex items-center justify-center text-sm border border-primary-200 shadow-sm flex-shrink-0"
                                              x-text="soalAktif.nomor"></span>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 tracking-wide uppercase"
                                              x-text="soalAktif.sub_jenis + ' — ' + soalAktif.sub_indikator"></span>
                                        <template x-if="soalAktif.is_tkp">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                                TKP (Skala 1-5)
                                            </span>
                                        </template>
                                    </div>

                                    {{-- Badge Status Jawaban --}}
                                    <div class="flex-shrink-0">
                                        <template x-if="!soalAktif.is_dijawab">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                                Tidak Dikerjakan (0 poin)
                                            </span>
                                        </template>
                                        <template x-if="soalAktif.is_dijawab && !soalAktif.is_tkp && soalAktif.is_benar">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                ✓ Benar (<span x-text="soalAktif.nilai_diperoleh"></span> poin)
                                            </span>
                                        </template>
                                        <template x-if="soalAktif.is_dijawab && !soalAktif.is_tkp && !soalAktif.is_benar">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold"
                                                  style="background-color: #ffe4e6; color: #9f1239; border: 1px solid #fecdd3;">
                                                ✗ Salah (<span x-text="soalAktif.nilai_diperoleh"></span> poin)
                                            </span>
                                        </template>
                                        <template x-if="soalAktif.is_dijawab && soalAktif.is_tkp">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-primary-50 text-primary-700 border border-primary-200">
                                                Skor Diperoleh: <span x-text="soalAktif.nilai_diperoleh"></span> poin
                                            </span>
                                        </template>
                                    </div>
                                </div>

                                {{-- Teks Soal & Gambar --}}
                                <div class="prose prose-slate max-w-none text-slate-800 text-sm leading-relaxed" x-html="soalAktif.teks"></div>
                                <template x-if="soalAktif.gambar">
                                    <img :src="soalAktif.gambar" alt="Gambar soal" class="mt-4 max-h-80 rounded-xl border border-slate-200 shadow-sm">
                                </template>

                                {{-- Opsi Jawaban --}}
                                <div class="mt-5 space-y-2">
                                    <template x-for="op in soalAktif.opsi" :key="op.huruf">
                                        <div class="flex items-start gap-2.5 p-3 rounded-xl border-2 transition-all"
                                             :style="{
                                                 'backgroundColor': (op.is_kunci || op.is_tkp_max) ? 'rgb(209, 250, 229)' : (op.is_dipilih ? (soalAktif.is_tkp ? 'rgb(239, 246, 255)' : 'rgb(254, 226, 226)') : 'white'),
                                                 'borderColor': (op.is_kunci || op.is_tkp_max) ? 'rgb(5, 150, 105)' : (op.is_dipilih ? (soalAktif.is_tkp ? 'rgb(59, 130, 246)' : 'rgb(220, 38, 38)') : 'rgb(226, 232, 240)')
                                             }">
                                            {{-- Ikon Status Opsi --}}
                                            <div class="flex-shrink-0 pt-0.5">
                                                <template x-if="op.is_kunci || op.is_tkp_max">
                                                    <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-bold">✓</span>
                                                </template>
                                                <template x-if="!op.is_kunci && !op.is_tkp_max && op.is_dipilih && !soalAktif.is_tkp">
                                                    <span class="w-5 h-5 rounded-full bg-rose-600 text-white flex items-center justify-center text-xs font-bold">✗</span>
                                                </template>
                                                <template x-if="!op.is_kunci && !op.is_tkp_max && op.is_dipilih && soalAktif.is_tkp">
                                                    <span class="w-5 h-5 rounded-full bg-primary-600 text-white flex items-center justify-center text-xs font-bold">●</span>
                                                </template>
                                                <template x-if="!op.is_kunci && !op.is_tkp_max && !op.is_dipilih">
                                                    <span class="w-5 h-5 rounded-full border-2 border-slate-300 inline-block"></span>
                                                </template>
                                            </div>

                                            <div class="flex-1 min-w-0">
                                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                                    <div class="flex-1 min-w-0 text-sm leading-relaxed">
                                                        <span class="font-bold mr-1.5"
                                                              :class="(op.is_kunci || op.is_tkp_max) ? 'text-emerald-900' : (op.is_dipilih ? (soalAktif.is_tkp ? 'text-primary-800' : 'text-rose-900') : 'text-slate-700')"
                                                              x-text="op.huruf + '.'"></span>
                                                        <span :class="(op.is_kunci || op.is_tkp_max) ? 'text-emerald-950 font-medium' : (op.is_dipilih ? 'font-medium text-slate-900' : 'text-slate-700')"
                                                              x-html="op.teks"></span>
                                                    </div>

                                                    {{-- Badges di belakang opsi --}}
                                                    <div class="flex-shrink-0 flex flex-wrap items-center gap-1.5">
                                                        <template x-if="op.is_dipilih">
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold whitespace-nowrap"
                                                                  :style="(op.is_kunci || op.is_tkp_max || soalAktif.is_tkp) ? 'background-color: #2563eb; color: #ffffff;' : 'background-color: #dc2626; color: #ffffff;'">
                                                                Pilihan Peserta
                                                            </span>
                                                        </template>

                                                        <template x-if="!soalAktif.is_tkp && op.is_kunci">
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold whitespace-nowrap"
                                                                  style="background-color: #059669; color: #ffffff;">
                                                                ✓ Jawaban Benar
                                                            </span>
                                                        </template>

                                                        <template x-if="soalAktif.is_tkp && op.bobot !== null">
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold whitespace-nowrap"
                                                                  :style="op.is_tkp_max ? 'background-color: #059669; color: #ffffff;' : 'background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;'">
                                                                <span x-text="op.is_tkp_max ? '✓ Bobot: ' + op.bobot : 'Bobot: ' + op.bobot"></span>
                                                            </span>
                                                        </template>
                                                    </div>
                                                </div>

                                                <template x-if="op.gambar">
                                                    <img :src="op.gambar" alt="Gambar opsi" class="mt-3 max-h-40 rounded-lg border border-slate-200">
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                {{-- Ringkasan Jawaban Peserta vs Kunci Jawaban --}}
                                <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 text-xs">
                                    <div>
                                        <span class="text-slate-500 block">Jawaban Peserta</span>
                                        <strong class="text-sm"
                                                :class="!soalAktif.is_dijawab ? 'text-amber-600' : (soalAktif.is_benar || soalAktif.is_tkp ? 'text-primary-700' : 'text-rose-600')"
                                                x-text="soalAktif.is_dijawab ? soalAktif.jawaban_peserta : 'Tidak Dijawab'"></strong>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block" x-text="soalAktif.is_tkp ? 'Opsi Bobot Tertinggi' : 'Kunci Jawaban'"></span>
                                        <strong class="text-sm text-emerald-700" x-text="soalAktif.kunci_jawaban"></strong>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block">Poin Diperoleh</span>
                                        <strong class="text-sm text-slate-800" x-text="soalAktif.nilai_diperoleh + ' poin'"></strong>
                                    </div>
                                </div>

                                {{-- Box Penjelasan & Pembahasan (Gaya Simulasi) --}}
                                <div class="mt-4 border border-yellow-300 rounded-2xl overflow-hidden shadow-xs bg-yellow-50">
                                    <div class="px-4 py-2.5 border-b border-yellow-300 flex flex-wrap items-center justify-between gap-2 bg-yellow-100 text-yellow-900">
                                        <div class="flex items-center gap-1.5 font-bold text-xs">
                                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                                            </svg>
                                            <span>Penjelasan &amp; Pembahasan</span>
                                        </div>
                                        <template x-if="!soalAktif.is_tkp && soalAktif.kunci_jawaban !== '-'">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-600 text-white shadow-xs">
                                                Kunci: <span x-text="soalAktif.kunci_jawaban"></span>
                                            </span>
                                        </template>
                                        <template x-if="soalAktif.is_tkp">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-amber-600 text-white shadow-xs">
                                                Sistem Poin TKP (Skala 1-5)
                                            </span>
                                        </template>
                                    </div>

                                    <div class="p-4 space-y-3">
                                        <template x-if="soalAktif.pembahasan">
                                            <div class="prose prose-slate max-w-none text-slate-800 text-sm leading-relaxed" x-html="soalAktif.pembahasan"></div>
                                        </template>
                                        <template x-if="!soalAktif.pembahasan">
                                            <div class="text-xs text-slate-500 italic flex items-center gap-1.5">
                                                <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                Penjelasan detail belum ditambahkan oleh pembuat soal untuk nomor ini.
                                            </div>
                                        </template>
                                        <template x-if="soalAktif.gambar_pembahasan">
                                            <img :src="soalAktif.gambar_pembahasan" alt="Gambar pembahasan" class="mt-3 max-h-72 rounded-xl border border-slate-200 shadow-sm">
                                        </template>
                                    </div>
                                </div>
                            </div>

                            {{-- Tombol Navigasi Prev/Next --}}
                            <div class="bg-slate-50 border-t border-slate-200 px-4 py-3 flex items-center justify-between gap-2">
                                <button type="button" @click="prev()" :disabled="indexAktif === 0"
                                        class="btn btn-secondary btn-sm sm:btn-md" :class="indexAktif === 0 ? 'opacity-50 cursor-not-allowed' : ''">
                                    &larr; Sebelumnya
                                </button>
                                <span class="text-xs text-slate-500 font-medium">
                                    Soal <strong class="text-slate-700" x-text="soalAktif.nomor"></strong> / <span x-text="soalList.length"></span>
                                </span>
                                <button type="button" @click="next()" :disabled="indexAktif === soalList.length - 1"
                                        class="btn btn-primary btn-sm sm:btn-md" :class="indexAktif === soalList.length - 1 ? 'opacity-50 cursor-not-allowed' : ''">
                                    Selanjutnya &rarr;
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Bagian Kanan: Navigasi Nomor (Gaya Simulasi) --}}
                <div class="w-full lg:w-64 flex-shrink-0 lg:sticky lg:top-20 z-10 order-first lg:order-last mb-4 lg:mb-0">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
                        <div class="bg-gradient-to-r from-slate-800 to-slate-700 py-3 px-4 border-b border-slate-200">
                            <h3 class="font-bold text-white text-sm flex items-center gap-2">
                                <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                Navigasi Soal
                            </h3>
                        </div>
                        <div class="p-4 max-h-[48vh] overflow-y-auto">
                            @foreach($navGroups as $groupName => $items)
                                <div class="mb-4 last:mb-0">
                                    <h4 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">{{ $groupName }}</h4>
                                    <div class="grid grid-cols-5 gap-1.5">
                                        @foreach($items as $item)
                                            @php
                                                $navStatus = $item['nav_status'];
                                                $bgCol = match ($navStatus) {
                                                    'benar' => 'rgb(16, 185, 129)',
                                                    'salah' => 'rgb(239, 68, 68)',
                                                    'tkp_parsial' => 'rgb(59, 130, 246)',
                                                    default => 'white',
                                                };
                                                $txtCol = $navStatus === 'kosong' ? 'rgb(55, 65, 81)' : 'white';
                                                $borderDefault = match ($navStatus) {
                                                    'benar' => 'rgb(5, 150, 105)',
                                                    'salah' => 'rgb(220, 38, 38)',
                                                    'tkp_parsial' => 'rgb(37, 99, 235)',
                                                    default => 'rgb(250, 204, 21)',
                                                };
                                            @endphp
                                            <button type="button" @click="goTo({{ $item['nomor'] - 1 }})"
                                                    class="w-full aspect-square flex items-center justify-center rounded-md text-xs font-bold transition-all"
                                                    :style="{
                                                        'backgroundColor': '{{ $bgCol }}',
                                                        'color': '{{ $txtCol }}',
                                                        'borderWidth': indexAktif === {{ $item['nomor'] - 1 }} ? '3px' : '1.5px',
                                                        'borderStyle': 'solid',
                                                        'borderColor': indexAktif === {{ $item['nomor'] - 1 }} ? 'rgb(30, 64, 175)' : '{{ $borderDefault }}',
                                                        'boxShadow': indexAktif === {{ $item['nomor'] - 1 }} ? '0 0 0 2px rgba(59, 130, 246, 0.35)' : 'none'
                                                    }">
                                                {{ $item['nomor'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="bg-slate-50 p-3.5 border-t border-slate-200 space-y-2">
                            <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                                <span class="w-4 h-4 rounded inline-block" style="background-color: white; border: 3px solid rgb(30, 64, 175);"></span> Soal Aktif
                            </div>
                            <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                                <span class="w-4 h-4 rounded inline-block" style="background-color: rgb(16, 185, 129); border: 1.5px solid rgb(5, 150, 105);"></span> Benar / Skor Maks
                            </div>
                            <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                                <span class="w-4 h-4 rounded inline-block" style="background-color: rgb(239, 68, 68); border: 1.5px solid rgb(220, 38, 38);"></span> Salah
                            </div>
                            <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                                <span class="w-4 h-4 rounded inline-block" style="background-color: rgb(59, 130, 246); border: 1.5px solid rgb(37, 99, 235);"></span> TKP (Skor 1–4)
                            </div>
                            <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                                <span class="w-4 h-4 rounded inline-block" style="background-color: white; border: 1.5px solid rgb(250, 204, 21);"></span> Tidak Dijawab
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {!! $formulaRenderer->getKaTeXScripts() !!}
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('reviewPesertaEngine', () => ({
            soalList: JSON.parse(document.getElementById('data-review-peserta-soal')?.textContent || '[]'),
            indexAktif: 0,
            get soalAktif() {
                return this.soalList[this.indexAktif] ?? null;
            },
            init() {
                const renderMath = () => {
                    this.$nextTick(() => {
                        requestAnimationFrame(() => {
                            if (typeof window.renderMathFormulas === 'function') {
                                window.renderMathFormulas();
                            }
                        });
                    });
                };

                this.$watch('indexAktif', () => renderMath());
                renderMath();

                window.addEventListener('keydown', (e) => {
                    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
                    if (e.key === 'ArrowLeft') this.prev();
                    if (e.key === 'ArrowRight') this.next();
                });
            },
            goTo(index) {
                if (index >= 0 && index < this.soalList.length) {
                    this.indexAktif = index;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            },
            next() {
                if (this.indexAktif < this.soalList.length - 1) {
                    this.goTo(this.indexAktif + 1);
                }
            },
            prev() {
                if (this.indexAktif > 0) {
                    this.goTo(this.indexAktif - 1);
                }
            }
        }));
    });
</script>
@endpush
