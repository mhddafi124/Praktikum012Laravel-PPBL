<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = [
        'judul', 'penulis', 'penerbit', 'tahun_terbit', 'stok', 'cover_path',
    ];

    protected $hidden = ['cover_path'];
    protected $appends = ['cover_url'];

    protected function casts(): array
    {
        return ['tahun_terbit' => 'integer', 'stok' => 'integer'];
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn () => $this->cover_path ? route('books.cover', $this) : null);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }
}
