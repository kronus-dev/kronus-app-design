<?php

namespace App\Models;

use App\Enums\MaterialRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * A foreman's order for materials for one site.
 */
class MaterialRequest extends Model
{
    use HasFactory, Prunable;

    protected $fillable = [
        'reference', 'requested_by_user_id', 'requested_by_name', 'site_id', 'site_name',
        'delivery_address', 'status', 'notes', 'requested_at',
    ];

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'status' => MaterialRequestStatus::class,
            'requested_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MaterialRequestItem::class)->orderBy('position');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(MaterialRequestStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    /** Orders that have been sent (everything except drafts). */
    public function scopeSubmitted(Builder $query): void
    {
        $query->where('status', '!=', MaterialRequestStatus::Draft->value);
    }

    public function scopeDrafts(Builder $query): void
    {
        $query->where('status', MaterialRequestStatus::Draft->value);
    }

    /** Drafts untouched for 7 days are removed by `php artisan model:prune`. */
    public function prunable(): Builder
    {
        return static::drafts()->where('updated_at', '<', now()->subDays(7));
    }

    protected function pruning(): void
    {
        Storage::disk('public')->deleteDirectory($this->photoDirectory());
    }

    public function isDraft(): bool
    {
        return $this->status === MaterialRequestStatus::Draft;
    }

    /** Folder on the public disk that holds this order's photos. */
    public function photoDirectory(): string
    {
        return 'material-requests/'.$this->id;
    }

    /** Next free reference for the year, e.g. REQ-2026-0043. */
    public static function nextReference(?int $year = null): string
    {
        $year ??= now()->year;
        $prefix = "REQ-{$year}-";

        $last = static::query()
            ->where('reference', 'like', $prefix.'%')
            ->orderByDesc('reference')
            ->value('reference');

        $number = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    /** Send a draft: assign a reference, mark it requested and log it. */
    public function send(string $changedBy): void
    {
        if (! $this->isDraft()) {
            throw new LogicException('Only drafts can be sent.');
        }

        DB::transaction(function () use ($changedBy) {
            $this->forceFill([
                'reference' => static::nextReference(),
                'status' => MaterialRequestStatus::Requested,
                'requested_at' => now(),
            ])->save();

            $this->statusLogs()->create([
                'from_status' => null,
                'to_status' => MaterialRequestStatus::Requested,
                'changed_by_name' => $changedBy,
                'created_at' => now(),
            ]);
        });
    }

    /** Move to the next workflow status and log the change. */
    public function advanceStatus(string $changedBy, ?string $note = null): void
    {
        $next = $this->status->next();

        if ($this->isDraft() || $next === null) {
            throw new LogicException('This order cannot advance.');
        }

        DB::transaction(function () use ($next, $changedBy, $note) {
            $from = $this->status;
            $this->update(['status' => $next]);

            $this->statusLogs()->create([
                'from_status' => $from,
                'to_status' => $next,
                'changed_by_name' => $changedBy,
                'note' => $note,
                'created_at' => now(),
            ]);
        });
    }
}
