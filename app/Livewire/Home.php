<?php

namespace App\Livewire;

use App\Models\MaterialRequest;
use App\Support\Format;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.kronos')]
#[Title('Início')]
class Home extends Component
{
    public function render()
    {
        $now = now();

        return view('livewire.home', [
            'dateLine' => Format::longDate($now),
            'greeting' => Format::greeting($now),
            'latestRequests' => MaterialRequest::submitted()
                ->with('items')
                ->latest('requested_at')
                ->limit(2)
                ->get(),
        ]);
    }
}
