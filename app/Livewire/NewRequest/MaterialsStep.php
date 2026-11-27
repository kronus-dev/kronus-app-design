<?php

namespace App\Livewire\NewRequest;

use App\Models\MaterialRequest;
use App\Support\CurrentUser;
use App\Support\Format;
use App\Support\PhotoStorage;
use App\Support\RequestDraft;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Novo pedido — passo 2: review the materials, add notes and send.
 */
#[Layout('components.layouts.kronos')]
#[Title('Novo pedido')]
class MaterialsStep extends Component
{
    #[Locked]
    public int $draftId;

    public string $notes = '';

    /** Material waiting for the remove confirmation. */
    #[Locked]
    public ?int $removingId = null;

    public function mount(RequestDraft $drafts)
    {
        $draft = $drafts->current();

        if (! $draft?->site_id) {
            return $this->redirectRoute('requests.create', navigate: true);
        }

        $this->draftId = $draft->id;
        $this->notes = (string) $draft->notes;
    }

    private function draft(): MaterialRequest
    {
        return MaterialRequest::drafts()->findOrFail($this->draftId);
    }

    /** Notes are saved as you go so they survive adding a material. */
    public function updatedNotes(): void
    {
        $this->validateOnly('notes', ['notes' => ['nullable', 'string', 'max:2000']], [
            'notes.max' => 'As observações não podem ter mais de 2000 caracteres.',
        ]);

        $this->draft()->update(['notes' => trim($this->notes) ?: null]);
    }

    public function confirmRemove(int $itemId): void
    {
        $this->removingId = $this->draft()->items()->whereKey($itemId)->value('id');

        if ($this->removingId) {
            Flux::modal('confirm-remove')->show();
        }
    }

    public function remove(PhotoStorage $photos): void
    {
        $draft = $this->draft();
        $item = $draft->items()->find($this->removingId);

        if ($item) {
            DB::transaction(function () use ($draft, $item) {
                $item->delete();

                // Keep positions 1, 2, 3… without gaps.
                $draft->items()->get()->each(fn ($item, $index) => $item->update(['position' => $index + 1]));
                $draft->touch();
            });
            $photos->delete($item->photo_path);
            $this->dispatch('toast', message: 'Material removido');
        }

        $this->removingId = null;
        Flux::modal('confirm-remove')->close();
    }

    public function send(RequestDraft $drafts, CurrentUser $user)
    {
        $draft = $this->draft();

        if ($draft->items()->doesntExist()) {
            $this->addError('items', 'Adicione pelo menos um material.');

            return null;
        }

        $this->validate(['notes' => ['nullable', 'string', 'max:2000']], [
            'notes.max' => 'As observações não podem ter mais de 2000 caracteres.',
        ]);

        $draft->update(['notes' => trim($this->notes) ?: null]);
        $draft->send($user->name);
        $drafts->forget();

        session()->flash('toast', 'Pedido enviado');

        return $this->redirectRoute('orders.index', navigate: true);
    }

    public function render()
    {
        $draft = $this->draft()->load('items');
        $count = $draft->items->count();

        return view('livewire.new-request.materials-step', [
            'draft' => $draft,
            'count' => $count,
            'countLabel' => Format::materials($count),
            'removing' => $draft->items->firstWhere('id', $this->removingId),
        ]);
    }
}
