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

    #[Url(as: 'q', except: '')]
    public string $search = '';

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

                $query->where(fn (Builder $query) => $query
                    ->where('reference', 'like', $term)
                    ->orWhere('site_name', 'like', $term)
                    ->orWhereHas('items', fn (Builder $items) => $items->where('description', 'like', $term)));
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
     * @return Collection<string, Collection<int, MaterialRequest>>
     */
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
            'groups' => $this->groupByDate($orders),
            'activeFilterCount' => count($this->statuses) + ($this->period !== 'tudo' ? 1 : 0),
            'workflow' => MaterialRequestStatus::workflow(),
            'statusCounts' => $statusCounts,
            'sheetTotal' => $this->query($sheetStatuses, $this->sheetPeriod)->count(),
        ]);
    }
}
