<?php

namespace App\Livewire\Orders;

use App\Enums\MaterialRequestStatus;
use App\Models\MaterialRequest;
use Carbon\CarbonInterface;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Pedidos — every sent order, grouped by date, with search and filters.
 */
#[Layout('components.layouts.kronos')]
#[Title('Pedidos')]
class Index extends Component
{
    public const PERIODS = [
        'hoje' => 'Hoje',
        'semana' => 'Esta semana',
        'mes' => 'Este mês',
        'tudo' => 'Tudo',
    ];

    public const SORTS = [
        'recentes' => 'Mais recentes',
        'antigos' => 'Mais antigos',
        'estado' => 'Por estado',
        'obra' => 'Por obra',
    ];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'ordem', except: 'recentes')]
    public string $sort = 'recentes';

    /** Applied status filter (values of MaterialRequestStatus). */
    #[Url(as: 'estado', except: [])]
    public array $statuses = [];

    /** Applied period filter (a key of PERIODS). */
    #[Url(as: 'periodo', except: 'tudo')]
    public string $period = 'tudo';

    /** Choices being edited in the Filtros sheet, applied with "Ver N pedidos". */
    public array $sheetStatuses = [];

    public string $sheetPeriod = 'tudo';

    public function mount(): void
    {
        $this->sanitizeFilters();
    }

    /** Drop anything in the query string that is not a real status or period. */
    private function sanitizeFilters(): void
    {
        $this->statuses = self::validStatuses($this->statuses);
        $this->period = array_key_exists($this->period, self::PERIODS) ? $this->period : 'tudo';
        $this->sort = array_key_exists($this->sort, self::SORTS) ? $this->sort : 'recentes';
    }

    public function setSort(string $sort): void
    {
        if (array_key_exists($sort, self::SORTS)) {
            $this->sort = $sort;
        }
    }

    private static function validStatuses(array $values): array
    {
        $allowed = array_map(fn ($status) => $status->value, MaterialRequestStatus::workflow());

        // Keep workflow order so chips always read Pedido → Entregue.
        return array_values(array_intersect($allowed, $values));
    }

    public function openFilters(): void
    {
        $this->sheetStatuses = $this->statuses;
        $this->sheetPeriod = $this->period;

        Flux::modal('filters')->show();
    }

    public function setSheetPeriod(string $period): void
    {
        if (array_key_exists($period, self::PERIODS)) {
            $this->sheetPeriod = $period;
        }
    }

    public function clearSheet(): void
    {
        $this->sheetStatuses = [];
        $this->sheetPeriod = 'tudo';
    }

    public function applyFilters(): void
    {
        $this->statuses = self::validStatuses($this->sheetStatuses);
        $this->period = array_key_exists($this->sheetPeriod, self::PERIODS) ? $this->sheetPeriod : 'tudo';

        Flux::modal('filters')->close();
    }

    public function removeStatus(string $status): void
    {
        $this->statuses = array_values(array_diff($this->statuses, [$status]));
    }

    public function clearPeriod(): void
    {
        $this->period = 'tudo';
    }

    /** Orders matching the search and the given filters, newest first. */
    private function query(array $statuses, string $period): Builder
    {
        return MaterialRequest::submitted()
            ->when(trim($this->search) !== '', function (Builder $query) {
                $term = '%'.trim($this->search).'%';

                // whereLike is case-insensitive on SQLite, MySQL and Postgres alike.
                $query->where(fn (Builder $query) => $query
                    ->whereLike('reference', $term)
                    ->orWhereLike('site_name', $term)
                    ->orWhereHas('items', fn (Builder $items) => $items->whereLike('description', $term)));
            })
            ->when($statuses !== [], fn (Builder $query) => $query->whereIn('status', $statuses))
            ->when($period !== 'tudo', fn (Builder $query) => $query->where('requested_at', '>=', match ($period) {
                'hoje' => now()->startOfDay(),
                'semana' => now()->startOfWeek(CarbonInterface::MONDAY),
                'mes' => now()->startOfMonth(),
            }))
            ->orderByDesc('requested_at')
            ->orderByDesc('id');
    }

    /**
     * Groups for the chosen sort: by date (recentes / antigos), by status in
     * workflow order, or by site A–Z. Orders come in newest first.
     *
     * @return Collection<string, Collection<int, MaterialRequest>>
     */
    private function group(Collection $orders): Collection
    {
        return match ($this->sort) {
            'antigos' => $this->groupByDate($orders->reverse()->values()),
            'estado' => $this->groupByStatus($orders),
            'obra' => $this->groupBySite($orders),
            default => $this->groupByDate($orders),
        };
    }

    private function groupByDate(Collection $orders): Collection
    {
        $thisWeek = now()->startOfWeek(CarbonInterface::MONDAY);
        $lastWeek = $thisWeek->copy()->subWeek();

        return $orders->groupBy(fn (MaterialRequest $order) => match (true) {
            $order->requested_at->gte($thisWeek) => 'Esta semana',
            $order->requested_at->gte($lastWeek) => 'Semana passada',
            default => 'Mais antigos',
        });
    }

    private function groupByStatus(Collection $orders): Collection
    {
        $groups = collect();

        foreach (MaterialRequestStatus::workflow() as $status) {
            $matching = $orders->filter(fn (MaterialRequest $order) => $order->status === $status)->values();

            if ($matching->isNotEmpty()) {
                $groups->put($status->label(), $matching);
            }
        }

        return $groups;
    }

    private function groupBySite(Collection $orders): Collection
    {
        $collator = new \Collator('pt_PT');

        return $orders
            ->groupBy(fn (MaterialRequest $order) => $order->site_name !== '' ? $order->site_name : 'Sem obra')
            ->sortKeysUsing(fn (string $a, string $b) => $collator->compare($a, $b));
    }

    public function render()
    {
        $this->sanitizeFilters();

        $orders = $this->query($this->statuses, $this->period)->with('items')->get();

        // Counts shown inside the sheet follow the choices being edited there.
        $sheetStatuses = self::validStatuses($this->sheetStatuses);
        $statusCounts = $this->query([], $this->sheetPeriod)
            ->reorder()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('livewire.orders.index', [
            'total' => $orders->count(),
            'groups' => $this->group($orders),
            'activeFilterCount' => count($this->statuses) + ($this->period !== 'tudo' ? 1 : 0),
            'workflow' => MaterialRequestStatus::workflow(),
            'statusCounts' => $statusCounts,
            'sheetTotal' => $this->query($sheetStatuses, $this->sheetPeriod)->count(),
        ]);
    }
}
