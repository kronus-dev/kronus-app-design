<?php

namespace App\Livewire\Orders;

use App\Models\MaterialRequest;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Pedidos — every sent order, grouped by date, with search.
 */
#[Layout('components.layouts.kronos')]
#[Title('Pedidos')]
class Index extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** Orders matching the search, newest first. */
    private function query(): Builder
    {
        return MaterialRequest::submitted()
            ->with('items')
            ->when(trim($this->search) !== '', function (Builder $query) {
                $term = '%'.trim($this->search).'%';

                $query->where(fn (Builder $query) => $query
                    ->where('reference', 'like', $term)
                    ->orWhere('site_name', 'like', $term)
                    ->orWhereHas('items', fn (Builder $items) => $items->where('description', 'like', $term)));
            })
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
        $orders = $this->query()->get();

        return view('livewire.orders.index', [
            'total' => $orders->count(),
            'groups' => $this->groupByDate($orders),
        ]);
    }
}
