<?php

namespace App\Livewire;

use App\Support\SignInSession;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Splash / sign-in: the foreman types a mobile number (any number works for
 * now). The spinner and "Olá" animation run in the browser; see the view.
 */
#[Layout('components.layouts.kronos')]
#[Title('Entrar')]
class SignIn extends Component
{
    public string $phone = '';

    public function mount(SignInSession $signIn)
    {
        if ($signIn->check()) {
            return $this->redirectRoute('home', navigate: true);
        }
    }

    /**
     * Returns ['url' => where to go next] or ['error' => message]. Renderless,
     * so no re-render interrupts the splash animation; the view shows the error.
     */
    #[Renderless]
    public function signIn(SignInSession $signIn): array
    {
        // Accept "912 345 678", "+351 912345678", "00351…".
        $digits = preg_replace('/\D+/', '', $this->phone);
        $digits = preg_replace('/^(00)?351(?=\d{9}$)/', '', $digits);

        $validator = Validator::make(
            ['phone' => $digits],
            ['phone' => ['required', 'digits_between:9,15']],
            [
                'phone.required' => 'Insira o seu número de telemóvel.',
                'phone.digits_between' => 'O número tem de ter pelo menos 9 algarismos.',
            ],
        );

        if ($validator->fails()) {
            return ['error' => $validator->errors()->first('phone')];
        }

        $signIn->signIn($digits);

        return ['url' => session()->pull('url.intended', route('home'))];
    }

    public function render()
    {
        return view('livewire.sign-in', [
            'devTools' => (bool) config('kronos.dev_tools'),
        ]);
    }
}
