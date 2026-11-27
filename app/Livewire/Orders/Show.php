<?php

namespace App\Livewire\Orders;

use App\Models\MaterialRequest;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Order detail: materials, photos, notes and the full status history.
 */
#[Layout('components.layouts.kronos')]
class Show extends Component
{
    /** Name written to the status log by the dev-only advance action. */
    public const DEV_CHANGED_BY = 'Escritório (teste)';

    #[Locked]
    public int $requestId;

    public function mount(MaterialRequest $materialRequest): void
    {
        // Drafts are not orders yet.
        abort_if($materialRequest->isDraft(), 404);

        $this->requestId = $materialRequest->id;
    }

    /**
     * Dev-only: move the order to its next status, as the back office will.
     * Shown when config('kronos.dev_tools') is on (local environment by default).
     */
    public function advanceStatus(): void
    {
        abort_unless(config('kronos.dev_tools'), 403);

        $request = MaterialRequest::submitted()->findOrFail($this->requestId);

        if ($request->status->next() !== null) {
            $request->advanceStatus(self::DEV_CHANGED_BY);
            $this->dispatch('toast', message: 'Estado alterado para «'.$request->status->label().'»');
        }
    }

    public function render()
    {
        $request = MaterialRequest::submitted()
            ->with(['items', 'statusLogs'])
            ->findOrFail($this->requestId);

        return view('livewire.orders.show', [
            'request' => $request,
            'devTools' => (bool) config('kronos.dev_tools'),
        ])->title($request->reference);
    }
}
