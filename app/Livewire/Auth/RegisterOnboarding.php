<?php

namespace App\Livewire\Auth;

use App\Models\Plan;
use App\Models\Taxpayer;
use App\Models\User;
use App\Services\SatCatalogsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.public', ['title' => 'Crear Cuenta — easyTax'])]
class RegisterOnboarding extends Component
{
    #[Url]
    public string $plan = 'emprendedor';

    public string $name = '';

    public string $email = '';

    public string $rfc = '';

    public string $phone = '';

    public string $country = 'México';

    public string $profile_type = 'taxpayer';

    public string $referral_code = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $terms = false;

    public function mount(): void
    {
        if (! Plan::active()->where('slug', $this->plan)->exists()) {
            $this->plan = Plan::active()->where('is_popular', true)->value('slug') ?? 'personal';
        }
    }

    public function register(SatCatalogsService $catalogs): mixed
    {
        $this->rfc = strtoupper(trim($this->rfc));
        $this->email = strtolower(trim($this->email));

        $validated = $this->validate([
            'plan' => ['required', 'string', 'exists:plans,slug'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'rfc' => [
                'required',
                'string',
                'min:12',
                'max:13',
                function (string $attribute, mixed $value, \Closure $fail) use ($catalogs): void {
                    if (! $catalogs->isValidRfcFormat((string) $value)) {
                        $fail('Ingresa un RFC válido del SAT (12 caracteres Moral o 13 Física).');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^[0-9]{10}$/'],
            'country' => ['required', 'string', 'max:80'],
            'profile_type' => ['required', 'in:taxpayer,accountant,firm,student'],
            'referral_code' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ], [
            'phone.regex' => 'El teléfono celular debe tener exactamente 10 dígitos numéricos.',
            'terms.accepted' => 'Debes aceptar los Términos y Condiciones y el Aviso de Privacidad.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'rfc' => $validated['rfc'],
            'razon_social' => strtoupper($validated['name']),
            'phone' => $validated['phone'],
            'country' => $validated['country'],
            'profile_type' => $validated['profile_type'],
            'referral_code' => $validated['referral_code'] ?: null,
            'terms_accepted_at' => now(),
            'password' => Hash::make($validated['password']),
            'sat_sync_connected' => false,
            'fiel_configurada' => false,
            'csd_configurado' => false,
        ]);

        Taxpayer::create([
            'owner_user_id' => $user->id,
            'rfc' => $validated['rfc'],
            'razon_social' => strtoupper($validated['name']),
            'regimen_fiscal' => 'actividad_empresarial',
            'is_active' => true,
        ]);

        Auth::login($user);

        return $this->redirectRoute('checkout.index', ['plan' => $validated['plan']]);
    }

    public function render()
    {
        return view('livewire.auth.register-onboarding', [
            'plans' => Plan::active()->get(),
            'selectedPlan' => Plan::active()->where('slug', $this->plan)->first(),
        ]);
    }
}
