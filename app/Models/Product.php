<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $guarded = [];
    protected $casts = ['name' => 'array', 'desc' => 'array', 'photos' => 'array', 'data' => 'array', 'available' => 'boolean', 'is_new' => 'boolean', 'visible' => 'boolean', 'serving' => 'float'];

    public function formats(): HasMany
    {
        return $this->hasMany(Format::class)->orderBy('size');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    /** Vendable : marqué disponible et au moins un format non épuisé */
    public function vendable(): bool
    {
        return $this->available && $this->formats->contains(fn ($f) => $f->stock !== 0);
    }

    public function libelle(int $size): array
    {
        return array_map(fn ($u) => "$size $u", config("boutique.unites.$this->unit"));
    }

    public function photo(?Format $f = null): ?string
    {
        return $f?->photo ?: ($this->photos[0] ?? null);
    }

    /** Données lues par la boutique (public/js/boutique.js) */
    public function pourBoutique(): array
    {
        $vendable = $this->vendable();
        $formats = $vendable ? $this->formats->filter(fn ($f) => $f->stock !== 0) : $this->formats;
        return [
            'id' => $this->slug, 'cat' => $this->category, 'brand' => $this->brand, 'n' => $this->name, 'd' => $this->desc,
            'u' => $this->unit, 's' => $this->serving, 'av' => $vendable, 'nv' => $this->is_new, 'ph' => $this->photos,
            'f' => $formats->map(fn ($f) => [$f->size, $f->price])->values(),
            'fp' => (object) $formats->whereNotNull('photo')->pluck('photo', 'size')->all(),
            'z' => (object) $formats->whereNotNull('barcode')->pluck('barcode', 'size')->all(),
        ] + array_filter($this->data, fn ($v) => $v !== null);
    }
}
