<?php

namespace App\Models;

use App\Enums\MaterialUnit;
use App\Support\Format;
use App\Support\PhotoStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialRequestItem extends Model
{
    use HasFactory;

    protected $fillable = ['position', 'description', 'quantity', 'unit', 'photo_path', 'notes'];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit' => MaterialUnit::class,
        ];
    }

    public function materialRequest(): BelongsTo
    {
        return $this->belongsTo(MaterialRequest::class);
    }

    /** "1 200 kg" */
    public function quantityLabel(): string
    {
        return Format::number($this->quantity).' '.$this->unit->label();
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? PhotoStorage::url($this->photo_path) : null;
    }
}
