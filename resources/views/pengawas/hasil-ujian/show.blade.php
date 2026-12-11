@extends('pengawas.layouts.app')

@section('title', $ujian->nama_ujian)

@section('breadcrumb')
    <a href="{{ route('pengawas.hasil-ujian.index') }}" class="text-secondary-500 hover:text-secondary-700">Hasil Ujian</a>
    <span class="mx-2 text-secondary-400">/</span>
    <span class="text-secondary-900 font-medium">{{ $ujian->nama_ujian }}</span>
@endsection

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="{{ route('pengawas.hasil-ujian.index') }}" class="text-primary-600 hover:text-primary-700 text-sm font-medium mb-2 inline-flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Kembali ke Daftar Ujian
                </a>
                <h1 class="text-2xl sm:text-3xl font-bold text-secondary-900">{{ $ujian->nama_ujian }}</h1>
                <p class="text-secondary-500 mt-1">Peringkat peserta berdasarkan hasil tes pertama &middot; klik Detail untuk melihat riwayat semua percobaan</p>
            </div>
        </div>
    </div>

    {{-- Summary Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="card">
            <div class="card-body">
                <p class="text-secondary-500 text-sm">Total Peserta Selesai</p>
                <p class="text-3xl font-bold text-secondary-900 mt-2">{{ $ranking->count() }}</p>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <p class="text-secondary-500 text-sm">Lulus (Tes Pertama)</p>
                <p class="text-3xl font-bold text-success-600 mt-2">{{ $ranking->where('lulus', true)->count() }}</p>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <p class="text-secondary-500 text-sm">Tidak Lulus (Tes Pertama)</p>
                <p class="text-3xl font-bold text-danger-600 mt-2">{{ $ranking->where('lulus', false)->count() }}</p>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <p class="text-secondary-500 text-sm">Rata-rata Nilai</p>
                <p class="text-3xl font-bold text-primary-600 mt-2">
                    {{ $ranking->count() > 0 ? number_format((float) $ranking->avg('total_nilai'), 2) : '-' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Ranking & Daftar Peserta --}}
    <div class="card">
        <div class="card-body-sm">
            <x-table>
                <x-slot name="header">
                    <th class="px-6 py-3 text-left w-16">Rank</th>
                    <th class="px-6 py-3 text-left">Nama Peserta</th>
                    <th class="px-6 py-3 text-center">Nilai (Tes Pertama)</th>
                    <th class="px-6 py-3 text-center">Percobaan</th>
                    <th class="px-6 py-3 text-center">Kelulusan</th>
                    <th class="px-6 py-3 text-center">Aksi</th>
                </x-slot>
                @forelse($ranking as $index => $item)
                    <tr class="hover:bg-secondary-50 {{ $item->lulus ? 'bg-success-50/30' : '' }}">
                        <td class="px-6 py-4">
                            @if($index === 0)
                                <span class="font-bold text-amber-600 text-lg">🥇 1</span>
                            @elseif($index === 1)
                                <span class="font-bold text-slate-600 text-lg">🥈 2</span>
                            @elseif($index === 2)
                                <span class="font-bold text-orange-600 text-lg">🥉 3</span>
                            @else
                                <span class="font-semibold text-secondary-700">{{ $index + 1 }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-medium text-secondary-900">{{ $item->user?->name ?? $item->pesertaOffline?->nama_peserta ?? '-' }}</span>
                                @if($item->peserta_offline_id)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">Offline</span>
                                @endif
                            </div>
                            <span class="block text-xs text-secondary-400">{{ $item->user?->username ?? $item->user?->email ?? $item->pesertaOffline?->nomor_peserta ?? '' }}</span>
                        </td>
                        <td class="px-6 py-4 text-center font-semibold text-secondary-900">
                            {{ $item->total_nilai !== null ? number_format((float) $item->total_nilai, 2) : '-' }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-50 text-primary-700 border border-primary-200">
                                {{ $item->attempt_count ?? 1 }}x ujian
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($item->lulus === true)
                                <x-badge type="success">✓ Lulus</x-badge>
                            @elseif($item->lulus === false)
                                <x-badge type="danger">✕ Tidak Lulus</x-badge>
                            @else
                                <x-badge type="secondary">-</x-badge>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2 flex-wrap">
                                <a href="{{ route('pengawas.hasil-ujian.peserta-riwayat', ['ujian' => $ujian, 'peserta' => $item->id]) }}"
                                   class="btn btn-primary btn-sm inline-flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    Detail
                                </a>
                                <form action="{{ route('pengawas.hasil-ujian.peserta-reset', ['ujian' => $ujian, 'peserta' => $item->id]) }}"
                                      method="POST"
                                      class="inline"
                                      onsubmit="return confirm('Reset semua hasil ujian peserta {{ addslashes($item->user?->name ?? $item->pesertaOffline?->nama_peserta ?? 'ini') }} pada ujian ini? Seluruh nilai dan jawaban akan dihapus hingga kembali nol / belum mengerjakan.')">
                                    @csrf
                                    <input type="hidden" name="scope" value="all">
                                    <button type="submit"
                                            class="btn btn-sm inline-flex items-center gap-1"
                                            style="background-color: #fff1f2; color: #be123c; border: 1px solid #fecdd3;"
                                            title="Reset hasil peserta ini ke nol">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        Reset
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-secondary-500">Belum ada peserta ujian yang selesai</td>
                    </tr>
                @endforelse
            </x-table>
        </div>
    </div>
</div>
@endsection
