<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['judul', 'harga', 'deskripsi', 'genre_id', 'gambar_cover'])]
class Buku extends Model
{
    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => filled($this->gambar_cover)
                ? asset('storage/'.$this->gambar_cover)
                : null
        );
    }
}