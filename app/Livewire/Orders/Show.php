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
    #[Locked]
    public int $requestId;

    public function mount(MaterialRequest $materialRequest): void
    {
        // Drafts are not orders yet.
        abort_if($materialRequest->isDraft(), 404);

        $this->requestId = $materialRequest->id;
    }

    public function render()
    {
        $request = MaterialRequest::submitted()
            ->with(['items', 'statusLogs'])
            ->findOrFail($this->requestId);

        return view('livewire.orders.show', [
            'request' => $request,
        ])->title($request->reference);
    }
}
