<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Support\Phone;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Perfil (RF-13) e historial de actividad e inicios de sesión (RF-14). */
#[Title('Mi perfil')]
class Profile extends Component
{
    public string $name = '';

    public string $phone = '';

    public function mount(): void
    {
        $this->name = auth()->user()->name;
        $this->phone = Phone::forForm(auth()->user()->phone);
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => Phone::rules(),
        ], ['phone.digits' => Phone::INVALID_MESSAGE]);

        auth()->user()->update(['name' => $data['name'], 'phone' => $data['phone'] ?: null]);
        session()->flash('status', 'Perfil actualizado.');
    }

    public function render()
    {
        return view('livewire.profile', [
            'user' => auth()->user()->load('department'),
            // La actividad solo se muestra al administrador; para los demás ni se consulta.
            'logs' => auth()->user()->isAdmin()
                ? AuditLog::where('user_id', auth()->id())->orderByDesc('id')->limit(25)->get()
                : collect(),
        ]);
    }
}
