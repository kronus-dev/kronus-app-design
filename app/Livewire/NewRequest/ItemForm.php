<?php

namespace App\Livewire\NewRequest;

use App\Enums\MaterialUnit;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Support\Format;
use App\Support\PhotoStorage;
use App\Support\RequestDraft;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Adicionar material — add a material to the draft order, or edit one.
 */
#[Layout('components.layouts.kronos')]
class ItemForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $itemId = null;

    public string $description = '';

    /** Kept as text so "2,5" (pt-PT decimal comma) can be typed. */
    public string $quantity = '';

    public string $unit = '';

    public string $notes = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    #[Locked]
    public ?string $existingPhotoPath = null;

    public bool $removeExistingPhoto = false;

    public function mount(RequestDraft $drafts, ?MaterialRequestItem $item = null)
    {
        $draft = $drafts->current();

        if (! $draft?->site_id) {
            return $this->redirectRoute('requests.create', navigate: true);
        }

        if ($item?->exists) {
            abort_unless($item->material_request_id === $draft->id, 404);

            $this->itemId = $item->id;
            $this->description = $item->description;
            $this->quantity = str_replace(Format::THOUSANDS, '', Format::number($item->quantity));
            $this->unit = $item->unit->value;
            $this->notes = (string) $item->notes;
            $this->existingPhotoPath = $item->photo_path;
        }
    }

    protected function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:1000'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'unit' => ['required', Rule::enum(MaterialUnit::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:10240'],
        ];
    }

    protected function messages(): array
    {
        return [
            'description.required' => 'Descreva o material.',
            'description.max' => 'A descrição não pode ter mais de 1000 caracteres.',
            'quantity.required' => 'Indique a quantidade.',
            'quantity.numeric' => 'A quantidade tem de ser um número.',
            'quantity.gt' => 'A quantidade tem de ser maior que zero.',
            'quantity.max' => 'A quantidade é demasiado grande.',
            'unit.required' => 'Escolha a unidade.',
            'unit.enum' => 'Escolha uma unidade da lista.',
            'notes.max' => 'A nota não pode ter mais de 1000 caracteres.',
            'photo.image' => 'O ficheiro tem de ser uma imagem.',
            'photo.max' => 'A foto não pode ter mais de 10 MB.',
            'photo.uploaded' => 'Não foi possível carregar a foto. Tente outra vez.',
        ];
    }

    public function updatedPhoto(): void
    {
        $this->validateOnly('photo');
    }

    public function removePhoto(): void
    {
        $this->photo = null;
        $this->removeExistingPhoto = $this->existingPhotoPath !== null;
        $this->resetValidation('photo');
        $this->dispatch('toast', message: 'Foto removida');
    }

    public function save(RequestDraft $drafts, PhotoStorage $photos)
    {
        $draft = $drafts->current();

        if (! $draft) {
            return $this->redirectRoute('requests.create', navigate: true);
        }

        $this->description = trim($this->description);
        $this->notes = trim($this->notes);
        // Accept "1 200,5" as well as "1200.5".
        $this->quantity = str_replace([' ', Format::THOUSANDS, "\u{00A0}", ','], ['', '', '', '.'], trim($this->quantity));

        $this->validate();

        $item = $this->itemId
            ? $draft->items()->findOrFail($this->itemId)
            : new MaterialRequestItem(['position' => ($draft->items()->max('position') ?? 0) + 1]);

        $photoPath = $item->photo_path;

        if ($this->photo) {
            $photos->delete($photoPath);
            $photoPath = $photos->store($this->photo, $draft->photoDirectory());
        } elseif ($this->removeExistingPhoto) {
            $photos->delete($photoPath);
            $photoPath = null;
        }

        $item->fill([
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'notes' => $this->notes !== '' ? $this->notes : null,
            'photo_path' => $photoPath,
        ]);
        $draft->items()->save($item);
        $draft->touch();

        session()->flash('toast', $this->itemId ? 'Alterações guardadas' : 'Material adicionado');

        return $this->redirectRoute('requests.materials', navigate: true);
    }

    public function render(RequestDraft $drafts)
    {
        $draft = $drafts->current() ?? new MaterialRequest;
        $position = $this->itemId
            ? $draft->items()->whereKey($this->itemId)->value('position')
            : ($draft->items()->max('position') ?? 0) + 1;

        $title = $this->itemId ? 'Editar material' : 'Adicionar material';

        return view('livewire.new-request.item-form', [
            'title' => $title,
            'subtitle' => 'Material '.$position.' · '.$draft->site_name,
            'units' => MaterialUnit::cases(),
            'photoPreviewUrl' => $this->photoPreviewUrl(),
        ])->title($title);
    }

    private function photoPreviewUrl(): ?string
    {
        if ($this->photo instanceof TemporaryUploadedFile) {
            try {
                return $this->photo->temporaryUrl();
            } catch (\Throwable) {
                return null;
            }
        }

        if ($this->existingPhotoPath && ! $this->removeExistingPhoto) {
            return \Illuminate\Support\Facades\Storage::disk('public')->url($this->existingPhotoPath);
        }

        return null;
    }
}
