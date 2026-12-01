<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class UjianSoal extends Model
{
    protected $table = 'panritta_ujian_soal';

    protected $fillable = [
        'ujian_id',
        'soal_id',
        'jenis_ujian_id',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'ujian_id' => 'integer',
            'soal_id' => 'integer',
            'jenis_ujian_id' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }

    public function jenisUjian(): BelongsTo
    {
        return $this->belongsTo(JenisUjian::class, 'jenis_ujian_id');
    }

    /**
     * Urutkan koleksi UjianSoal berdasarkan Sub Jenis Ujian (urutan, id),
     * Sub Indikator (id), lalu urutan & id butir soal.
     *
     * @param  Collection<int, self>  $ujianSoals
     * @return Collection<int, self>
     */
    public static function sortBySubJenisAndIndikator(Collection $ujianSoals): Collection
    {
        if ($ujianSoals->contains(fn (self $item) => $item->exists && ! $item->relationLoaded('soal'))) {
            $ujianSoals->load('soal.subIndikator.subJenisUjian');
        }

        return $ujianSoals->sortBy(function (self $item): array {
            $subIndikator = $item->soal?->subIndikator;
            $subJenis = $subIndikator?->subJenisUjian;

            return [
                $subJenis?->urutan ?? PHP_INT_MAX,
                $subJenis?->id ?? PHP_INT_MAX,
                $subIndikator?->id ?? PHP_INT_MAX,
                $item->urutan ?? PHP_INT_MAX,
                $item->id ?? PHP_INT_MAX,
            ];
        })->values();
    }
}
