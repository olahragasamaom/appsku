@extends(request()->is('pembuat-soal*') ? 'pembuat-soal.layouts.app' : 'superadmin.layouts.app')

@section('title', 'Kelola Soal Ujian')

@php
    $isPembuatSoal = request()->is('pembuat-soal*');
    $routePrefix = $isPembuatSoal ? 'pembuat-soal' : 'superadmin';
@endphp

@section('breadcrumb')
    <a href="{{ route($routePrefix . '.ujian.index') }}" class="text-secondary-500 hover:text-secondary-700">Manajemen Ujian</a>
    <span class="mx-2 text-secondary-400">/</span>
    <span class="text-secondary-900 font-medium">Kelola Soal</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-secondary-900">Kelola Soal — {{ $ujian->nama_ujian }}</h1>
            <p class="text-secondary-500 mt-1">
                Total <span class="font-semibold {{ $totalSoal < $ujian->jumlah_soal ? 'text-danger-600' : 'text-success-600' }}">{{ $totalSoal }}</span> / {{ $ujian->jumlah_soal }} soal terisi
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if($ujian->isFinalized())
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-semibold bg-success-50 text-success-700 border border-success-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Final
                </span>
            @endif
            <a href="{{ route($routePrefix . '.ujian.soal.finalisasi', $ujian) }}" class="btn btn-primary">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h10M4 18h10"/></svg>
                Finalisasi &amp; Urutkan
            </a>
            <a href="{{ route($routePrefix . '.ujian.edit', $ujian) }}" class="btn btn-secondary">Kembali ke Ujian</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="{{ $isPembuatSoal ? 'p-6 max-w-7xl mx-auto space-y-6' : '' }}">
    @if($jenisUjians->isEmpty())
        <div class="card">
            <div class="card-body text-center text-secondary-500">
                Ujian ini belum memiliki jenis ujian. Tambahkan jenis ujian terlebih dahulu pada
                <a href="{{ route($routePrefix . '.ujian.edit', $ujian) }}" class="text-primary-600 underline">form ujian</a>.
            </div>
        </div>
    @else
        {{-- Tab Navigasi Jenis Ujian --}}
        <div class="flex flex-wrap gap-2 mb-6 border-b border-secondary-200">
            @foreach($jenisUjians as $jenis)
                <a href="{{ route($routePrefix . '.ujian.soal.index', ['ujian' => $ujian, 'jenis_ujian_id' => $jenis->id]) }}"
                   class="px-4 py-2 -mb-px text-sm font-medium border-b-2 transition-colors {{ $activeJenisId === $jenis->id ? 'border-primary-600 text-primary-600' : 'border-transparent text-secondary-500 hover:text-secondary-700' }}">
                    {{ $jenis->nama_jenis_ujian }}
                </a>
            @endforeach
        </div>

        {{-- PANEL SUB INDIKATOR: tombol per sub indikator dengan jumlah soal + aksi tambah/import --}}
        <div class="card mb-6">
            <div class="card-header">
                <h2 class="text-lg font-semibold text-secondary-900">Sub Indikator</h2>
                <p class="text-sm text-secondary-500">Tambah soal manual atau import Excel per sub indikator</p>
            </div>
            <div class="card-body space-y-5">
                @forelse($subIndikatorGroups as $subJenis)
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-secondary-800">{{ $subJenis->nama_sub_jenis_ujian }}</span>
                                <span class="text-xs bg-secondary-100 text-secondary-600 px-2 py-0.5 rounded-md">
                                    {{ $subJenis->sistem_penilaian === 'benar_salah' ? 'Benar-Salah' : 'Poin per Jawaban' }}
                                </span>
                            </div>
                            <button type="button"
                                    @click="$dispatch('open-create-sub-indikator', {
                                        subJenisUjianId: {{ $subJenis->id }}
                                    })"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-primary-600 hover:text-primary-700 bg-primary-50 hover:bg-primary-100 px-2.5 py-1 rounded-md transition-colors"
                                    title="Tambah Sub Indikator untuk {{ $subJenis->nama_sub_jenis_ujian }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>Tambah Sub Indikator</span>
                            </button>
                        </div>

                        <div class="space-y-2.5">
                            @foreach($subJenis->subIndikator as $indikator)
                                @php
                                    $soalsDiSubIndikator = $soalsBySubIndikatorId[$indikator->id] ?? collect();
                                    $jumlahDiSubIndikator = $jumlahSoalPerSubIndikator[$indikator->id] ?? $soalsDiSubIndikator->count();
                                @endphp
                                <div x-data="{ open: false }"
                                     class="border border-secondary-200 bg-white rounded-lg overflow-hidden shadow-xs transition-colors">
                                    {{-- Baris Header Sub Indikator (1 data 1 baris) --}}
                                    <div class="py-3 px-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                        <div @click="open = !open; if (open) $nextTick(() => window.renderMathFormulas?.())"
                                             class="flex items-center gap-3 flex-1 min-w-0 cursor-pointer select-none">
                                            <span class="w-7 h-7 rounded-md bg-secondary-100 text-secondary-600 flex items-center justify-center flex-shrink-0 transition-colors">
                                                <svg class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </span>
                                            <p class="text-sm font-semibold text-secondary-800">
                                                {{ $indikator->nama_sub_indikator }}
                                            </p>
                                        </div>

                                        <div class="flex items-center gap-1.5 flex-shrink-0 flex-wrap">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $jumlahDiSubIndikator > 0 ? 'bg-primary-50 text-primary-700' : '' }}"
                                                  @if($jumlahDiSubIndikator === 0) style="background-color: #fff1f2; color: #e11d48;" @endif>
                                                {{ $jumlahDiSubIndikator }} soal
                                            </span>

                                            <button type="button"
                                                    @click="open = !open; if (open) $nextTick(() => window.renderMathFormulas?.())"
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs font-medium border border-secondary-200 bg-secondary-50 text-secondary-700 hover:bg-secondary-100 transition-colors"
                                                    title="Tampilkan atau sembunyikan daftar soal">
                                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                                <span x-text="open ? 'Tutup Soal' : 'Lihat Soal'"></span>
                                            </button>

                                            <a href="{{ route($routePrefix . '.soal.create', ['sub_indikator_id' => $indikator->id, 'ujian_id' => $ujian->id]) }}"
                                               class="p-1.5 text-secondary-500 hover:text-primary-600 hover:bg-primary-50 rounded-md transition-colors"
                                               title="Tambah Soal Manual">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                            </a>

                                            <button type="button"
                                                    @click="$dispatch('open-import-soal', {
                                                        subIndikatorId: {{ $indikator->id }},
                                                        subIndikatorNama: '{{ addslashes($indikator->nama_sub_indikator) }}',
                                                        subJenisUjianId: {{ $subJenis->id }}
                                                    })"
                                                    class="p-1.5 text-secondary-500 hover:text-primary-600 hover:bg-primary-50 rounded-md transition-colors"
                                                    title="Import Soal dari Excel">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Collapse Body: Daftar Soal Sub Indikator --}}
                                    <div x-show="open" x-cloak x-transition class="border-t border-secondary-200 bg-secondary-50/60 px-4 py-3">
                                        @if($soalsDiSubIndikator->isEmpty())
                                            <div class="text-xs text-secondary-500 py-2 flex flex-wrap items-center justify-between gap-2">
                                                <span>Belum ada soal pada sub indikator <strong>{{ $indikator->nama_sub_indikator }}</strong> di ujian ini.</span>
                                                <a href="{{ route($routePrefix . '.soal.create', ['sub_indikator_id' => $indikator->id, 'ujian_id' => $ujian->id]) }}"
                                                   class="text-primary-600 hover:text-primary-700 font-medium underline">
                                                    + Tambah Soal Manual
                                                </a>
                                            </div>
                                        @else
                                            <div class="divide-y divide-secondary-200 bg-white rounded-lg border border-secondary-200">
                                                @foreach($soalsDiSubIndikator as $ujianSoalItem)
                                                    @php $soalItem = $ujianSoalItem->soal; @endphp
                                                    <div class="p-3.5 flex flex-col sm:flex-row sm:items-start justify-between gap-3 hover:bg-secondary-50/70 transition-colors">
                                                        <div class="flex items-start gap-3 flex-1 min-w-0">
                                                            <span class="flex-shrink-0 w-6 h-6 rounded-full bg-primary-50 text-primary-700 border border-primary-200 text-xs font-bold flex items-center justify-center mt-0.5">
                                                                {{ $loop->iteration }}
                                                            </span>
                                                            <div class="flex-1 min-w-0">
                                                                <div class="soal-preview-cell text-sm text-secondary-800 leading-relaxed">
                                                                    {!! app('App\Services\FormulaRenderer')->render($soalItem?->soal ?? '') !!}
                                                                </div>
                                                                @if($soalItem && ($soalItem->hasImages() || $soalItem->gambar_soal))
                                                                    <span class="inline-flex items-center mt-1.5 px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                                                        Soal bergambar
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        @if($soalItem)
                                                            <div class="flex items-center justify-end gap-1.5 flex-shrink-0">
                                                                <a href="{{ route($routePrefix . '.soal.edit', $soalItem) }}?ujian_id={{ $ujian->id }}" class="btn btn-ghost btn-sm" title="Edit Soal">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                                    </svg>
                                                                </a>
                                                                <button type="button"
                                                                        @click="$dispatch('confirm-dialog', {
                                                                            title: 'Hapus Soal dari Ujian',
                                                                            message: 'Hapus soal ini dari ujian? Soal tetap ada di bank soal.',
                                                                            confirmText: 'Ya, Hapus',
                                                                            type: 'danger',
                                                                            formAction: '{{ route($routePrefix . '.ujian.soal.detach', ['ujian' => $ujian, 'ujianSoal' => $ujianSoalItem->id]) }}',
                                                                            method: 'DELETE'
                                                                        })"
                                                                        class="btn btn-ghost btn-sm text-danger-600"
                                                                        title="Hapus dari Ujian">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                                    </svg>
                                                                </button>
                                                                <a href="{{ route($routePrefix . '.soal.preview', $soalItem) }}" target="_blank" class="btn btn-primary btn-sm" title="Simulasi Tampilan Soal">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                                </a>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach

                            {{-- Tombol Tambah Sub Indikator (1 baris memanjang) --}}
                            <button type="button"
                                    @click="$dispatch('open-create-sub-indikator', {
                                        subJenisUjianId: {{ $subJenis->id }}
                                    })"
                                    class="w-full border border-dashed border-secondary-300 hover:border-primary-500 hover:bg-primary-50/50 rounded-lg py-2.5 px-4 flex items-center justify-center gap-2 text-sm font-medium text-secondary-500 hover:text-primary-600 transition-all cursor-pointer group"
                                    title="Tambah Sub Indikator Baru untuk {{ $subJenis->nama_sub_jenis_ujian }}">
                                <div class="w-6 h-6 rounded-full bg-secondary-100 group-hover:bg-primary-100 text-secondary-500 group-hover:text-primary-600 flex items-center justify-center transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                </div>
                                <span class="text-xs sm:text-sm font-medium">Tambah Sub Indikator</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-secondary-500">Belum ada sub jenis ujian / sub indikator pada jenis ujian ini.</p>
                @endforelse
            </div>
        </div>

        {{-- TAB DAFTAR SOAL: Semua Soal vs Per Sub Indikator --}}
        <div x-data="{ tab: 'semua' }" class="card">
            <div class="card-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex gap-1 bg-secondary-100 p-1 rounded-lg">
                    <button type="button" @click="tab = 'semua'"
                            :class="tab === 'semua' ? 'bg-white shadow-sm text-primary-600' : 'text-secondary-500'"
                            class="px-4 py-1.5 rounded-md text-sm font-medium transition-colors">
                        Semua Soal
                    </button>
                    <button type="button" @click="tab = 'grup'"
                            :class="tab === 'grup' ? 'bg-white shadow-sm text-primary-600' : 'text-secondary-500'"
                            class="px-4 py-1.5 rounded-md text-sm font-medium transition-colors">
                        Per Sub Indikator
                    </button>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <a href="{{ route($routePrefix . '.ujian.soal.cetak', $ujian) }}" target="_blank" class="btn btn-secondary btn-sm flex items-center gap-1.5" title="Cetak Seluruh Soal &amp; Kunci Jawaban">
                        <svg class="w-4 h-4 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                        <span>Cetak Soal &amp; Jawaban</span>
                    </a>
                    <button type="button" @click="$dispatch('open-bank-soal')" class="btn btn-primary btn-sm">
                        Pilih dari Bank Soal
                    </button>
                </div>
            </div>

            {{-- TAB 1: Semua Soal (flat) --}}
            <div x-show="tab === 'semua'" class="card-body-sm">
                <x-table>
                    <x-slot name="header">
                        <th class="px-6 py-3 text-left w-16">No</th>
                        <th class="px-6 py-3 text-left">Soal</th>
                        <th class="px-6 py-3 text-left">Sub Indikator</th>
                        <th class="px-6 py-3 text-center">Aksi</th>
                    </x-slot>

                    @forelse($ujianSoals as $index => $ujianSoal)
                        <tr class="hover:bg-secondary-50">
                            <td class="px-6 py-4 text-secondary-500">{{ $index + 1 }}</td>
                            <td class="px-6 py-4">
                                <div class="soal-preview-cell text-secondary-900 line-clamp-3 max-w-xl">
                                    {!! app('App\Services\FormulaRenderer')->render($ujianSoal->soal->soal ?? '') !!}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-secondary-700">
                                {{ $ujianSoal->soal->subIndikator?->nama_sub_indikator ?? '-' }}
                                <span class="block text-xs text-secondary-400">{{ $ujianSoal->soal->subIndikator?->subJenisUjian?->nama_sub_jenis_ujian }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route($routePrefix . '.soal.edit', $ujianSoal->soal) }}?ujian_id={{ $ujian->id }}" class="btn btn-ghost btn-sm" title="Edit Soal">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>
                                    <button type="button"
                                            @click="$dispatch('confirm-dialog', {
                                                title: 'Hapus Soal dari Ujian',
                                                message: 'Hapus soal ini dari ujian? Soal tetap ada di bank soal.',
                                                confirmText: 'Ya, Hapus',
                                                type: 'danger',
                                                formAction: '{{ route($routePrefix . '.ujian.soal.detach', ['ujian' => $ujian, 'ujianSoal' => $ujianSoal->id]) }}',
                                                method: 'DELETE'
                                            })"
                                            class="btn btn-ghost btn-sm text-danger-600">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                    <a href="{{ route($routePrefix . '.soal.preview', $ujianSoal->soal) }}" target="_blank" class="btn btn-primary btn-sm" title="Simulasi Tampilan Soal">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-secondary-500">
                                Belum ada soal pada kategori ini
                            </td>
                        </tr>
                    @endforelse
                </x-table>
            </div>

            {{-- TAB 2: Per Sub Indikator (dikelompokkan, read-only) --}}
            <div x-show="tab === 'grup'" x-cloak class="card-body space-y-6">
                @php $nomorUrutGrup = 1; @endphp
                @forelse($ujianSoalsPerSubIndikator as $namaSubIndikator => $soalGroup)
                    <div>
                        <div class="flex items-center gap-2 mb-3">
                            <h3 class="font-semibold text-secondary-800">{{ $namaSubIndikator }}</h3>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-primary-50 text-primary-700">
                                {{ $soalGroup->count() }} soal
                            </span>
                        </div>
                        <div class="space-y-2">
                            @foreach($soalGroup as $index => $ujianSoal)
                                 <div class="flex items-start gap-3 p-3 border border-secondary-100 rounded-lg hover:bg-secondary-50">
                                      <span class="flex-shrink-0 w-6 h-6 rounded-full bg-secondary-100 text-secondary-600 text-xs font-semibold flex items-center justify-center">{{ $nomorUrutGrup++ }}</span>
                                      <div class="flex-1 soal-preview-cell text-sm text-secondary-800 line-clamp-3">
                                         {!! app('App\Services\FormulaRenderer')->render($ujianSoal->soal->soal ?? '') !!}
                                      </div>
                                     <a href="{{ route($routePrefix . '.soal.edit', $ujianSoal->soal) }}?ujian_id={{ $ujian->id }}" class="btn btn-ghost btn-sm flex-shrink-0" title="Edit Soal">
                                         <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                         </svg>
                                     </a>
                                     <a href="{{ route($routePrefix . '.soal.preview', $ujianSoal->soal) }}" target="_blank" class="btn btn-primary btn-sm flex-shrink-0" title="Simulasi Tampilan Soal">
                                         <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                     </a>
                                 </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-center text-secondary-500 py-8">Belum ada soal pada kategori ini</p>
                @endforelse
            </div>
        </div>

        {{-- Modal Import Excel per Sub Indikator --}}
        <div x-data="{ show: false, subIndikatorId: null, subIndikatorNama: '', subJenisUjianId: null }"
             x-on:open-import-soal.window="
                 show = true;
                 subIndikatorId = $event.detail.subIndikatorId;
                 subIndikatorNama = $event.detail.subIndikatorNama;
                 subJenisUjianId = $event.detail.subJenisUjianId;
             "
             x-on:keydown.escape.window="show = false"
             x-effect="document.body.style.overflow = show ? 'hidden' : ''"
             x-show="show"
             x-cloak
             class="modal-backdrop">
            <div @click.outside="show = false" x-show="show" class="modal">
                <div class="modal-header">
                    <h3 class="modal-title">Import Soal Excel</h3>
                    <button type="button" @click="show = false" class="modal-close">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route($routePrefix . '.ujian.soal.import', $ujian) }}" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0">
                    @csrf
                    <input type="hidden" name="sub_indikator_id" :value="subIndikatorId">
                    <div class="modal-body space-y-4">
                        <p class="text-sm text-secondary-600">
                            Import soal ke sub indikator: <span class="font-semibold text-secondary-900" x-text="subIndikatorNama"></span>
                        </p>
                        <div>
                            <label class="block text-sm font-medium text-secondary-700 mb-1">File Excel <span class="text-danger-500">*</span></label>
                            <input type="file" name="file" accept=".xlsx,.xls,.csv" class="input w-full" required>
                            @error('file')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="text-xs text-secondary-500 bg-secondary-50 rounded-lg p-3">
                            <div class="flex items-center justify-between mb-2">
                                <p class="font-medium text-secondary-700">Format kolom header (baris pertama):</p>
                                <a :href="subJenisUjianId && subIndikatorId ? 
                                       `/{{ $routePrefix }}/soal/template-import/${subJenisUjianId}/{{ $ujian->id }}/${subIndikatorId}` : 
                                       (subJenisUjianId ? `/{{ $routePrefix }}/soal/template-import/${subJenisUjianId}` : '{{ route($routePrefix . '.soal.template') }}')" 
                                   class="inline-flex items-center gap-1 text-primary-600 hover:text-primary-700 font-medium">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Download Template
                                </a>
                            </div>
                            <code class="block overflow-x-auto whitespace-nowrap pb-1 text-secondary-600">Lihat file Excel untuk format kolom yang sudah disesuaikan</code>
                        </div>
                    </div>
                    <div class="modal-footer flex items-center justify-end gap-3">
                        <button type="button" @click="show = false" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary">Import Soal</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Bank Soal Lengkap --}}
        <div x-data="bankSoalLengkapPicker({
                bankSoalUrl: '{{ route($routePrefix . '.ujian.soal.bank-lengkap', $ujian) }}',
                ujianId: {{ $ujian->id }},
                jenisUjianId: {{ $activeJenisId ?? 0 }}
              })"
              x-on:open-bank-soal.window="open()"
              x-on:keydown.escape.window="show = false"
              x-effect="document.body.style.overflow = show ? 'hidden' : ''"
              x-show="show"
              x-cloak
              class="modal-backdrop">
            <div @click.outside="show = false" x-show="show" class="modal modal-full" style="max-width: 1280px; width: 95vw; height: 90vh;">
                <div class="modal-header border-b border-secondary-200 px-6 py-4">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h3 class="modal-title">Pilih Soal dari Bank Soal</h3>
                            @if($jenisUjians->firstWhere('id', $activeJenisId))
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-50 text-primary-700 border border-primary-200">
                                    {{ $jenisUjians->firstWhere('id', $activeJenisId)->nama_jenis_ujian }}
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-secondary-500 mt-0.5">
                            Tarik soal dari bank soal atau dari ujian lain. Sisa kapasitas ujian ini:
                            <span class="font-semibold" :class="remainingSlots <= 0 ? 'text-danger-600' : 'text-success-600'" x-text="remainingSlots + ' soal'"></span>
                        </p>
                    </div>
                    <button type="button" @click="show = false" class="modal-close">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route($routePrefix . '.ujian.soal.attach', $ujian) }}" class="flex flex-col flex-1 min-h-0">
                    @csrf
                    <input type="hidden" name="jenis_ujian_id" :value="jenisUjianId">
                    <template x-for="id in selectedIds" :key="'selected-soal-' + id">
                        <input type="hidden" name="soal_id[]" :value="id">
                    </template>

                    {{-- Filter Bar --}}
                    <div class="border-b border-secondary-200 bg-secondary-50 px-6 py-4 space-y-3 flex-shrink-0">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-secondary-700 mb-1">Soal dari Ujian</label>
                                <select x-model="filterUjian" @change="loadBankSoal()" class="input w-full text-sm">
                                    <option value="">Semua Bank Soal</option>
                                    <template x-for="exam in ujianList" :key="exam.id">
                                        <option :value="String(exam.id)" x-text="exam.nama_ujian"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-secondary-700 mb-1">Sub Jenis Ujian</label>
                                <select x-model="filterSubJenis" @change="onSubJenisChange()" class="input w-full text-sm">
                                    <option value="">Semua Sub Jenis</option>
                                    <template x-for="subJenis in subJenisList" :key="subJenis.id">
                                        <option :value="String(subJenis.id)" x-text="subJenis.nama_sub_jenis_ujian"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-secondary-700 mb-1">Sub Indikator</label>
                                <select x-model="filterSubIndikator" @change="loadBankSoal()" class="input w-full text-sm">
                                    <option value="">Semua Sub Indikator</option>
                                    <template x-for="indikator in filteredSubIndikatorOptions" :key="indikator.id">
                                        <option :value="String(indikator.id)" x-text="indikator.nama_sub_indikator"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-secondary-700 mb-1">Cari Teks Soal</label>
                                <input type="text" x-model="search" @input.debounce.350ms="loadBankSoal()" class="input w-full text-sm" placeholder="Ketik kata kunci soal atau opsi...">
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-secondary-600">
                            <div>
                                <span x-show="!loading">
                                    Menampilkan <strong class="text-secondary-900" x-text="items.length"></strong>
                                    <span x-show="totalMatching > items.length">
                                        dari <strong class="text-secondary-900" x-text="totalMatching"></strong>
                                    </span>
                                    soal yang siap ditambahkan
                                </span>
                                <span x-show="loading">Memuat daftar soal...</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <button type="button" x-show="selectedIds.length > 0" @click="selectedIds = []" class="text-danger-600 hover:text-danger-700 font-medium">
                                    Bersihkan Pilihan (<span x-text="selectedIds.length"></span>)
                                </button>
                                <button type="button" x-show="hasActiveFilters" @click="resetFilters()" class="text-primary-600 hover:text-primary-700 font-medium">
                                    Reset Filter
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Tabel Soal --}}
                    <div class="flex-1 overflow-y-auto min-h-0">
                        <template x-if="loading">
                            <div class="flex flex-col items-center justify-center py-16 text-secondary-500">
                                <svg class="w-8 h-8 animate-spin text-primary-500 mb-3" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <p class="text-sm">Memuat daftar bank soal...</p>
                            </div>
                        </template>

                        <template x-if="!loading && errorMessage">
                            <div class="p-8 text-center">
                                <p class="text-sm text-danger-600 font-medium" x-text="errorMessage"></p>
                                <button type="button" @click="loadBankSoal()" class="btn btn-secondary btn-sm mt-3">Coba Lagi</button>
                            </div>
                        </template>

                        <template x-if="!loading && !errorMessage && items.length === 0">
                            <div class="py-16 px-6 text-center text-secondary-500">
                                <p class="text-sm font-medium text-secondary-700">Tidak ada soal yang tersedia sesuai filter.</p>
                                <p class="text-xs text-secondary-400 mt-1">Soal yang sudah ada di ujian ini otomatis disembunyikan.</p>
                            </div>
                        </template>

                        <template x-if="!loading && !errorMessage && items.length > 0">
                            <div class="table-container border-0 rounded-none">
                                <table class="table w-full">
                                    <thead class="sticky top-0 z-10 bg-secondary-50 shadow-xs">
                                        <tr>
                                            <th class="px-4 py-3 text-left w-12">
                                                <input type="checkbox"
                                                       :checked="isAllSelected"
                                                       @change="toggleSelectAll($event.target.checked)"
                                                       title="Pilih semua soal yang tampil"
                                                       class="rounded border-secondary-300 text-primary-600 cursor-pointer">
                                            </th>
                                            <th class="px-4 py-3 text-left w-12">No</th>
                                            <th class="px-4 py-3 text-left min-w-80">Soal</th>
                                            <th class="px-4 py-3 text-left min-w-72">Opsi Jawaban</th>
                                            <th class="px-4 py-3 text-left w-48">Sub Indikator &amp; Sub Jenis</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="(item, idx) in items" :key="item.id">
                                            <tr class="border-b border-secondary-100 transition-colors cursor-pointer"
                                                :class="isSelected(item.id) ? 'bg-primary-50/60' : 'hover:bg-secondary-50'"
                                                @click="toggleItem(item.id)">
                                                <td class="px-4 py-3 align-top" @click.stop>
                                                    <input type="checkbox"
                                                           :checked="isSelected(item.id)"
                                                           @change="toggleItem(item.id)"
                                                           class="rounded border-secondary-300 text-primary-600 cursor-pointer mt-1">
                                                </td>
                                                <td class="px-4 py-3 align-top text-xs font-medium text-secondary-500" x-text="idx + 1"></td>
                                                <td class="px-4 py-3 align-top text-sm text-secondary-800">
                                                    <div class="soal-preview-cell leading-relaxed" x-html="item.soal_preview || '-'"></div>
                                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5" x-show="item.has_images || item.ujian_count > 0">
                                                        <span x-show="item.has_images" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                                            Soal bergambar
                                                        </span>
                                                        <span x-show="item.ujian_count > 0" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-secondary-100 text-secondary-600">
                                                            Dipakai di <span class="mx-0.5" x-text="item.ujian_count"></span> ujian
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3 align-top text-xs text-secondary-700">
                                                    <div class="space-y-1">
                                                        <template x-if="item.opsi_a">
                                                            <div class="flex gap-1.5"><span class="font-bold text-secondary-800">A.</span><span class="soal-preview-cell" x-html="item.opsi_a"></span></div>
                                                        </template>
                                                        <template x-if="item.opsi_b">
                                                            <div class="flex gap-1.5"><span class="font-bold text-secondary-800">B.</span><span class="soal-preview-cell" x-html="item.opsi_b"></span></div>
                                                        </template>
                                                        <template x-if="item.opsi_c">
                                                            <div class="flex gap-1.5"><span class="font-bold text-secondary-800">C.</span><span class="soal-preview-cell" x-html="item.opsi_c"></span></div>
                                                        </template>
                                                        <template x-if="item.opsi_d">
                                                            <div class="flex gap-1.5"><span class="font-bold text-secondary-800">D.</span><span class="soal-preview-cell" x-html="item.opsi_d"></span></div>
                                                        </template>
                                                        <template x-if="item.opsi_e">
                                                            <div class="flex gap-1.5"><span class="font-bold text-secondary-800">E.</span><span class="soal-preview-cell" x-html="item.opsi_e"></span></div>
                                                        </template>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3 align-top">
                                                    <span class="block text-xs font-semibold text-secondary-800" x-text="item.sub_indikator"></span>
                                                    <span class="block text-[11px] text-secondary-500 mt-0.5" x-text="item.sub_jenis_ujian"></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </template>
                    </div>

                    {{-- Footer --}}
                    <div class="border-t border-secondary-200 bg-secondary-50 px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 flex-shrink-0">
                        <div class="flex flex-wrap items-center gap-3 text-sm">
                            <span class="text-secondary-700">
                                <strong class="text-primary-700" x-text="selectedIds.length"></strong> soal dipilih
                            </span>
                            <span x-show="selectedIds.length > remainingSlots" class="text-xs font-semibold text-danger-600 bg-danger-50 border border-danger-200 px-2.5 py-1 rounded-md">
                                Melebihi sisa kapasitas ujian (<span x-text="remainingSlots"></span> soal)
                            </span>
                        </div>
                        <div class="flex items-center justify-end gap-3">
                            <button type="button" @click="show = false" class="btn btn-secondary">Batal</button>
                            <button type="submit"
                                    :disabled="selectedIds.length === 0 || selectedIds.length > remainingSlots"
                                    class="btn btn-primary disabled:opacity-50 disabled:cursor-not-allowed">
                                Tambahkan Soal Terpilih (<span x-text="selectedIds.length"></span>)
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Tambah Sub Indikator --}}
        <div x-data="{
                show: false,
                subJenisUjianId: '',
                namaSubIndikator: ''
             }"
             x-on:open-create-sub-indikator.window="
                 show = true;
                 subJenisUjianId = $event.detail.subJenisUjianId ? String($event.detail.subJenisUjianId) : '';
                 namaSubIndikator = '';
                 $nextTick(() => { $refs.inputNamaSubIndikator?.focus(); });
             "
             x-on:keydown.escape.window="show = false"
             x-effect="document.body.style.overflow = show ? 'hidden' : ''"
             x-show="show"
             x-cloak
             class="modal-backdrop">
            <div @click.outside="show = false" x-show="show" class="modal">
                <div class="modal-header">
                    <h3 class="modal-title">Tambah Sub Indikator</h3>
                    <button type="button" @click="show = false" class="modal-close">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route($routePrefix . '.sub-indikator.store') }}" class="flex flex-col flex-1 min-h-0">
                    @csrf
                    <div class="modal-body space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Sub Jenis Ujian <span class="text-danger-500">*</span></label>
                            <select name="sub_jenis_ujian_id" x-model="subJenisUjianId"
                                    class="input w-full" required>
                                <option value="">-- Pilih Sub Jenis Ujian --</option>
                                @foreach($subIndikatorGroups as $subJenisOpt)
                                    <option value="{{ $subJenisOpt->id }}">
                                        {{ $jenisUjians->firstWhere('id', $activeJenisId)?->nama_jenis_ujian }} - {{ $subJenisOpt->nama_sub_jenis_ujian }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Sub Indikator <span class="text-danger-500">*</span></label>
                            <input type="text" name="nama_sub_indikator" x-ref="inputNamaSubIndikator" x-model="namaSubIndikator"
                                   class="input w-full"
                                   placeholder="Hukum Perdata" required>
                        </div>
                    </div>

                    <div class="modal-footer flex items-center justify-end gap-3">
                        <button type="button" @click="show = false" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    </div>

    <style>
        .soal-preview-cell img { max-height: 60px; width: auto; display: inline-block; vertical-align: middle; margin: 2px 4px; border-radius: 4px; }
        .soal-preview-cell figure { display: inline-block; margin: 0; }
        .soal-preview-cell p { margin: 0; display: inline; }
    </style>
    {!! app('App\Services\FormulaRenderer')->getKaTeXScripts() !!}
@endsection

@push('scripts')
<script>
    function bankSoalLengkapPicker(config) {
        return {
            show: false,
            loading: false,
            errorMessage: '',
            items: [],
            totalMatching: 0,
            remainingSlots: 0,
            selectedIds: [],
            search: '',
            filterUjian: '',
            filterSubJenis: '',
            filterSubIndikator: '',
            ujianList: [],
            subJenisList: [],
            subIndikatorList: [],
            jenisUjianId: config.jenisUjianId,
            ujianId: config.ujianId,
            bankSoalUrl: config.bankSoalUrl,
            get filteredSubIndikatorOptions() {
                if (!this.filterSubJenis) {
                    return this.subIndikatorList;
                }
                const subJenisId = parseInt(this.filterSubJenis, 10);
                return this.subIndikatorList.filter(item => item.sub_jenis_ujian_id === subJenisId);
            },
            get hasActiveFilters() {
                return Boolean(this.filterUjian || this.filterSubJenis || this.filterSubIndikator || this.search.trim());
            },
            get isAllSelected() {
                return this.items.length > 0 && this.items.every(item => this.selectedIds.includes(item.id));
            },
            open() {
                this.show = true;
                this.selectedIds = [];
                this.loadBankSoal();
            },
            onSubJenisChange() {
                if (this.filterSubIndikator) {
                    const validIds = this.filteredSubIndikatorOptions.map(i => String(i.id));
                    if (!validIds.includes(String(this.filterSubIndikator))) {
                        this.filterSubIndikator = '';
                    }
                }
                this.loadBankSoal();
            },
            resetFilters() {
                this.filterUjian = '';
                this.filterSubJenis = '';
                this.filterSubIndikator = '';
                this.search = '';
                this.loadBankSoal();
            },
            async loadBankSoal() {
                this.loading = true;
                this.errorMessage = '';
                try {
                    const url = new URL(this.bankSoalUrl, window.location.origin);
                    url.searchParams.set('jenis_ujian_id', this.jenisUjianId);
                    if (this.filterUjian) url.searchParams.set('ujian_id', this.filterUjian);
                    if (this.filterSubJenis) url.searchParams.set('sub_jenis_id', this.filterSubJenis);
                    if (this.filterSubIndikator) url.searchParams.set('sub_indikator_id', this.filterSubIndikator);
                    if (this.search.trim()) url.searchParams.set('search', this.search.trim());

                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) {
                        throw new Error('Gagal memuat daftar soal dari bank soal.');
                    }
                    const data = await res.json();
                    this.items = data.soals || [];
                    this.totalMatching = data.total_matching ?? this.items.length;
                    this.remainingSlots = data.remaining_slots ?? 0;
                    if (this.ujianList.length === 0) {
                        this.ujianList = data.ujians || [];
                    }
                    if (this.subJenisList.length === 0) {
                        this.subJenisList = data.sub_jenis || [];
                    }
                    if (this.subIndikatorList.length === 0) {
                        this.subIndikatorList = data.sub_indikators || [];
                    }
                    this.$nextTick(() => {
                        if (typeof window.renderMathFormulas === 'function') {
                            window.renderMathFormulas();
                        }
                    });
                } catch (e) {
                    console.error('Error loading bank soal:', e);
                    this.errorMessage = e.message || 'Terjadi kesalahan saat memuat soal.';
                } finally {
                    this.loading = false;
                }
            },
            isSelected(id) {
                return this.selectedIds.includes(id);
            },
            toggleItem(id) {
                if (this.isSelected(id)) {
                    this.selectedIds = this.selectedIds.filter(itemId => itemId !== id);
                } else {
                    this.selectedIds = [...this.selectedIds, id];
                }
            },
            toggleSelectAll(checked) {
                const visibleIds = this.items.map(item => item.id);
                if (checked) {
                    const merged = new Set([...this.selectedIds, ...visibleIds]);
                    this.selectedIds = Array.from(merged);
                } else {
                    this.selectedIds = this.selectedIds.filter(id => !visibleIds.includes(id));
                }
            }
        };
    }
</script>
@endpush
