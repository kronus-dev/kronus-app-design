<?php

namespace App\Models;

use App\Enums\MaterialRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialRequestStatusLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['from_status', 'to_status', 'changed_by_name', 'note', 'created_at'];

    protected function casts(): array
    {
        return [
            'from_status' => MaterialRequestStatus::class,
            'to_status' => MaterialRequestStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function materialRequest(): BelongsTo
    {
        return $this->belongsTo(MaterialRequest::class);
    }
}
