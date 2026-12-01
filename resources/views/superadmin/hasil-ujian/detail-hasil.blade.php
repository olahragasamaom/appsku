@extends($layout ?? 'superadmin.layouts.app')

@section('title', 'Detail Hasil - ' . ($identity['nama'] ?? 'Peserta'))

@section('breadcrumb')
    <a href="{{ route($routePrefix . '.hasil-ujian.index') }}" class="text-secondary-500 hover:text-secondary-700">Hasil Ujian</a>
    <span class="mx-2 text-secondary-400">/</span>
    <a href="{{ route($routePrefix . '.hasil-ujian.show', $ujian) }}" class="text-secondary-500 hover:text-secondary-700">{{ $ujian->nama_ujian }}</a>
    <span class="mx-2 text-secondary-400">/</span>
    <a href="{{ route($routePrefix . '.hasil-ujian.peserta-riwayat', ['ujian' => $ujian, 'peserta' => $peserta->id]) }}" class="text-secondary-500 hover:text-secondary-700">{{ $identity['nama'] ?? 'Peserta' }}</a>
    <span class="mx-2 text-secondary-400">/</span>
    <span class="text-secondary-900 font-medium">Ujian ke-{{ $attemptNumber }}</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="font-semibold text-xl text-secondary-800">Detail Poin & Analisis Kemampuan</h2>
            <p class="text-sm text-secondary-500">
                {{ $identity['nama'] ?? '-' }} ({{ $identity['nomor'] ?? '-' }}) &middot; {{ $ujian->nama_ujian }} &middot; Ujian ke-{{ $attemptNumber }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route($routePrefix . '.hasil-ujian.peserta-riwayat', ['ujian' => $ujian, 'peserta' => $peserta->id]) }}"
               class="btn btn-secondary btn-sm">
                &larr; Kembali ke Riwayat
            </a>
            <a href="{{ route($routePrefix . '.hasil-ujian.peserta-hasil-pdf', ['ujian' => $ujian, 'peserta' => $peserta->id]) }}"
               target="_blank"
               class="btn btn-secondary btn-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak Laporan PDF
            </a>
            <a href="{{ route($routePrefix . '.hasil-ujian.review-peserta', ['ujian' => $ujian, 'peserta' => $peserta->id]) }}"
               class="btn btn-primary btn-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Review Jawaban
            </a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $breakdownList = ! empty($breakdownSubJenis ?? []) ? $breakdownSubJenis : $breakdown;
        $hasFailedSubJenis = collect($breakdownList)->contains(fn ($row) => $row['lulus'] === false);
        $allSubJenisPassed = collect($breakdownList)->every(fn ($row) => $row['lulus'] === true);
        $overallLulus = count($breakdownList) > 0 && $allSubJenisPassed && ! $hasFailedSubJenis;

        $totalSubIndikator = count($breakdownSubIndikator ?? []);
        $subIndikatorKurang = collect($breakdownSubIndikator ?? [])->filter(fn ($i) => $i['is_kurang']);
        $countKurang = $subIndikatorKurang->count();
        $categories = collect($breakdownSubIndikator ?? [])
            ->pluck('sub_jenis_nama')
            ->filter()
            ->unique()
            ->values();
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        {{-- Card Ringkasan Nilai Akhir --}}
        <div class="card">
            <div class="card-body text-center">
                <div class="flex flex-wrap items-center justify-center gap-2 mb-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-primary-50 text-primary-700 border border-primary-200">
                        Ujian ke-{{ $attemptNumber }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $identity['tipe'] === 'offline' ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                        {{ $identity['nama'] }} ({{ $identity['nomor'] }})
                    </span>
                    @if($peserta->waktu_mulai)
                        <span class="text-xs text-slate-500">
                            {{ $peserta->waktu_mulai->format('d M Y, H:i') }} WIB
                        </span>
                    @endif
                </div>

                <h1 class="text-xl font-bold text-slate-800">{{ $ujian->nama_ujian }}</h1>

                <p class="text-4xl font-extrabold {{ $overallLulus ? 'text-success-600' : 'text-danger-600' }} mt-4">
                    {{ number_format((float) ($peserta->total_nilai ?? 0), 2) }}
                </p>
                <p class="text-slate-500 text-sm">Nilai Akhir</p>

                <div class="mt-4">
                    @if($overallLulus)
                        <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-semibold bg-success-500 text-white">LULUS</span>
                    @else
                        <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-semibold bg-danger-500 text-white">TIDAK LULUS</span>
                    @endif
                </div>

                @if(count($breakdownList) > 0)
                    <p class="text-xs text-slate-500 mt-3">
                        Kesimpulan berdasarkan passing grade {{ count($breakdownList) }} kategori ujian
                    </p>
                @endif
            </div>
        </div>

        {{-- Detail Nilai Per Kategori (TWK / TIU / TKP) --}}
        <div class="card">
            <div class="card-body">
                <h2 class="text-lg font-bold text-slate-900 mb-4">Detail Nilai Per Kategori</h2>
                <div class="space-y-3">
                    @forelse($breakdownList as $row)
                        @php
                            $isPassed = $row['lulus'] === true;
                            $pencapaian = $row['pencapaian_persen'] ?? 0;
                            $nilaiMax = $row['nilai_maksimal'] ?? 0;

                            $borderClass = $isPassed ? 'border-success-400 bg-success-50' : 'border-danger-400 bg-danger-50';
                            $textClass = $isPassed ? 'text-success-700' : 'text-danger-700';

                            if ($pencapaian >= 75) {
                                $barClass = 'from-success-400 to-success-600';
                                $pencapaianTextClass = 'text-success-700';
                            } elseif ($pencapaian >= 50) {
                                $barClass = 'from-yellow-400 to-yellow-600';
                                $pencapaianTextClass = 'text-yellow-700';
                            } else {
                                $barClass = 'from-danger-400 to-danger-600';
                                $pencapaianTextClass = 'text-danger-700';
                            }
                        @endphp
                        <div class="border-2 rounded-lg p-4 transition-all {{ $borderClass }}">
                            <div class="flex items-start justify-between mb-3 gap-3">
                                <div class="flex-1">
                                    <div class="flex items-baseline gap-2 flex-wrap">
                                        <h3 class="font-bold text-base {{ $textClass }}">Nilai {{ $row['nama'] }}:</h3>
                                        <span class="text-2xl font-extrabold {{ $textClass }}">{{ $row['nilai'] }}</span>
                                        <span class="text-xs text-slate-500">dari {{ $nilaiMax }}</span>
                                        @if($isPassed)
                                            <span class="text-sm font-semibold text-success-700">(Lulus)</span>
                                        @else
                                            <span class="text-sm font-semibold text-danger-700">(Tidak Lulus)</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-600 mt-1">
                                        @if($row['passing_grade'] !== null)
                                            @if($isPassed)
                                                <span class="text-success-600 font-semibold">*Melewati Passing Grade {{ $row['nama'] }} ({{ $row['passing_grade'] }})</span>
                                            @else
                                                <span class="text-danger-600 font-semibold">*Tidak Melewati Passing Grade {{ $row['nama'] }} ({{ $row['passing_grade'] }})</span>
                                            @endif
                                        @else
                                            <span class="text-slate-500">Passing Grade belum ditentukan</span>
                                        @endif
                                    </p>
                                </div>
                                @if($isPassed)
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-success-500 text-white flex-shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        LULUS
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-danger-500 text-white flex-shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                        TIDAK LULUS
                                    </span>
                                @endif
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs font-medium text-slate-600">Pencapaian Nilai Benar ({{ $row['nilai'] }}/{{ $nilaiMax }})</span>
                                    <span class="text-xs font-bold {{ $pencapaianTextClass }}">{{ $pencapaian }}%</span>
                                </div>
                                <div class="w-full bg-slate-200 rounded-full h-2">
                                    <div class="bg-gradient-to-r h-2 rounded-full transition-all {{ $barClass }}"
                                         style="width: {{ min($pencapaian, 100) }}%"></div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 text-center py-4">Belum ada data breakdown kategori.</p>
                    @endforelse
                </div>

                <div class="mt-6 pt-4 border-t border-slate-200">
                    <div class="flex items-center justify-between">
                        <span class="text-base font-bold text-slate-900">Nilai Akhir:</span>
                        <span class="text-2xl font-extrabold {{ $overallLulus ? 'text-success-600' : 'text-danger-600' }}">
                            {{ number_format((float) ($peserta->total_nilai ?? 0), 2) }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between mt-2">
                        <span class="text-sm font-semibold text-slate-700">Kesimpulan:</span>
                        @if($overallLulus)
                            <span class="text-sm font-bold text-success-700">LULUS (semua kategori memenuhi passing grade)</span>
                        @else
                            <span class="text-sm font-bold text-danger-700">TIDAK LULUS (ada kategori di bawah passing grade)</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Analisis Penguasaan Materi (Sub Indikator) --}}
        @if(!empty($breakdownSubIndikator))
            <div class="card border-l-4 {{ $countKurang > 0 ? 'border-l-danger-500' : 'border-l-success-500' }}"
                 x-data="{
                     activeCategory: 'all',
                     onlyKurang: false,
                     searchQuery: '',
                     matches(item) {
                         const matchCategory = this.activeCategory === 'all' || item.sub_jenis_nama === this.activeCategory;
                         const matchKurang = !this.onlyKurang || item.is_kurang;
                         const matchSearch = !this.searchQuery || item.nama.toLowerCase().includes(this.searchQuery.toLowerCase());
                         return matchCategory && matchKurang && matchSearch;
                     }
                 }">
                <div class="card-body">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                                <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                Analisis Penguasaan Materi (Sub Indikator)
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Diurutkan dari penguasaan tertinggi ke terendah untuk bahan bimbingan peserta
                            </p>
                        </div>
                    </div>

                    {{-- Ringkasan Indikator (Memanjang 1 baris per metrik) --}}
                    <div class="space-y-2.5 mb-5">
                        <div class="rounded-lg px-4 py-3 border flex items-center justify-between gap-3"
                             style="background-color: #f8fafc; border-color: #e2e8f0;">
                            <span class="text-sm font-medium text-slate-600">Total Topik Diuji</span>
                            <span class="text-base font-bold text-slate-800">{{ $totalSubIndikator }} Materi</span>
                        </div>
                        <div class="rounded-lg px-4 py-3 border flex items-center justify-between gap-3"
                             style="background-color: #f0fdfa; border-color: #99f6e4;">
                            <span class="text-sm font-medium" style="color: #0f766e;">Dikuasai (≥ 60%)</span>
                            <span class="text-base font-bold" style="color: #0f766e;">{{ $totalSubIndikator - $countKurang }} Materi</span>
                        </div>
                        <div class="rounded-lg px-4 py-3 border flex items-center justify-between gap-3"
                             style="{{ $countKurang > 0 ? 'background-color: #fff1f2; border-color: #fecdd3; color: #be123c;' : 'background-color: #f8fafc; border-color: #e2e8f0; color: #475569;' }}">
                            <span class="text-sm font-medium">Perlu Evaluasi (&lt; 60%)</span>
                            <span class="text-base font-bold">{{ $countKurang }} Materi</span>
                        </div>
                    </div>

                    {{-- Filter Controls --}}
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-200">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    @click="activeCategory = 'all'"
                                    :style="activeCategory === 'all'
                                        ? 'background-color: #2563eb; color: #ffffff; border-color: #2563eb;'
                                        : 'background-color: #ffffff; color: #334155; border-color: #cbd5e1;'"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold border transition-all cursor-pointer">
                                <span>Semua ({{ $totalSubIndikator }})</span>
                            </button>
                            @foreach($categories as $cat)
                                @php
                                    $catCount = collect($breakdownSubIndikator)->where('sub_jenis_nama', $cat)->count();
                                @endphp
                                <button type="button"
                                        @click="activeCategory = '{{ $cat }}'"
                                        :style="activeCategory === '{{ $cat }}'
                                            ? 'background-color: #2563eb; color: #ffffff; border-color: #2563eb;'
                                            : 'background-color: #ffffff; color: #334155; border-color: #cbd5e1;'"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold border transition-all cursor-pointer">
                                    <span>{{ $cat }} ({{ $catCount }})</span>
                                </button>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer select-none"
                                   :style="onlyKurang ? 'border-color: #f87171; background-color: #fef2f2; color: #b91c1c;' : 'border-color: #cbd5e1; background-color: #ffffff; color: #475569;'">
                                <input type="checkbox" x-model="onlyKurang" class="rounded text-danger-600 w-3.5 h-3.5">
                                <span>Hanya Kurang (&lt; 60%)</span>
                            </label>
                            <input type="text"
                                   x-model="searchQuery"
                                   placeholder="Cari materi..."
                                   class="text-xs px-3 py-1.5 border border-slate-300 rounded-lg text-slate-800 bg-white focus:ring-2 focus:ring-primary-500">
                        </div>
                    </div>

                    {{-- Daftar Sub-Indikator --}}
                    <div class="space-y-3">
                        @foreach($breakdownSubIndikator as $index => $item)
                            @php
                                $persen = $item['pencapaian_persen'];
                                if ($persen >= 80) {
                                    $cardStyle = 'border-color: #a7f3d0; background-color: rgba(236, 253, 245, 0.35);';
                                    $barStyle = 'background: linear-gradient(90deg, #10b981 0%, #059669 100%);';
                                    $badgeStyle = 'background-color: #ecfdf5; color: #065f46; border-color: #a7f3d0;';
                                    $persenStyle = 'color: #059669;';
                                } elseif ($persen >= 60) {
                                    $cardStyle = 'border-color: #fde68a; background-color: rgba(255, 251, 235, 0.35);';
                                    $barStyle = 'background: linear-gradient(90deg, #f59e0b 0%, #d97706 100%);';
                                    $badgeStyle = 'background-color: #fffbeb; color: #92400e; border-color: #fde68a;';
                                    $persenStyle = 'color: #d97706;';
                                } else {
                                    $cardStyle = 'border-color: #fecdd3; background-color: rgba(255, 241, 242, 0.55);';
                                    $barStyle = 'background: linear-gradient(90deg, #ef4444 0%, #dc2626 100%);';
                                    $badgeStyle = 'background-color: #fef2f2; color: #991b1b; border-color: #fca5a5;';
                                    $persenStyle = 'color: #dc2626;';
                                }
                            @endphp
                            <div class="rounded-xl p-4 border transition-all"
                                 style="{{ $cardStyle }}"
                                 x-show="matches({{ json_encode($item) }})">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-xs font-extrabold bg-white text-slate-700 border border-slate-200">
                                            #{{ $index + 1 }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-white text-slate-700 border border-slate-200 uppercase">
                                            {{ $item['sub_jenis_nama'] }}
                                        </span>
                                        <span class="font-bold text-sm text-slate-900">{{ $item['nama'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="text-xs text-slate-600">
                                            Benar: <strong class="text-slate-800">{{ $item['total_benar'] }}/{{ $item['total_soal'] }}</strong>
                                            ({{ $item['nilai'] }}/{{ $item['nilai_maksimal'] }} poin)
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold border" style="{{ $badgeStyle }}">
                                            {{ $item['status_label'] }}
                                        </span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="flex-1 bg-slate-200 rounded-full h-2.5 overflow-hidden">
                                        <div class="h-2.5 rounded-full" style="width: {{ min($persen, 100) }}%; {{ $barStyle }}"></div>
                                    </div>
                                    <span class="text-sm font-extrabold w-14 text-right" style="{{ $persenStyle }}">{{ $persen }}%</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
