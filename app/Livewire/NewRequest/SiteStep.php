<?php

namespace App\Livewire\NewRequest;

use App\Models\MaterialRequest;
use App\Models\Site;
use App\Support\RequestDraft;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Novo pedido — passo 1: choose the site and the delivery address.
 */
#[Layout('components.layouts.kronos')]
#[Title('Novo pedido')]
class SiteStep extends Component
{
    public ?int $siteId = null;

    public string $deliveryAddress = '';

    public function mount(RequestDraft $drafts): void
    {
        if ($draft = $drafts->current()) {
            $this->siteId = $draft->site_id;
            $this->deliveryAddress = $draft->delivery_address;

            return;
        }

        // Start from the site of the last order (usually the same site), else the first one.
        $lastSiteId = MaterialRequest::submitted()->latest('requested_at')->value('site_id');
        $site = $this->sites->firstWhere('id', $lastSiteId) ?? $this->sites->first();

        $this->siteId = $site?->id;
        $this->deliveryAddress = $site?->address ?? '';
    }

    #[Computed]
    public function sites()
    {
        return Site::active()->orderBy('name')->get();
    }

    /** Choosing a site prefills its address (still editable). */
    public function updatedSiteId($value): void
    {
        $site = $this->sites->firstWhere('id', (int) $value);
        $this->deliveryAddress = $site?->address ?? '';
        $this->resetValidation('deliveryAddress');
    }

    public function next(RequestDraft $drafts)
    {
        $this->deliveryAddress = trim($this->deliveryAddress);

        $this->validate([
            'siteId' => ['required', Rule::exists('sites', 'id')->where('is_active', true)],
            'deliveryAddress' => ['required', 'string', 'max:255'],
        ], [
            'siteId.required' => 'Escolha a obra.',
            'siteId.exists' => 'Escolha uma obra da lista.',
            'deliveryAddress.required' => 'Indique a morada de entrega.',
            'deliveryAddress.max' => 'A morada não pode ter mais de 255 caracteres.',
        ]);

        $site = Site::findOrFail($this->siteId);

        $drafts->currentOrCreate()->update([
            'site_id' => $site->id,
            'site_name' => $site->name,
            'delivery_address' => $this->deliveryAddress,
        ]);

        return $this->redirectRoute('requests.materials', navigate: true);
    }

    public function render()
    {
        return view('livewire.new-request.site-step');
    }
}
