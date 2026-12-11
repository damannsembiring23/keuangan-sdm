<?php

namespace App\Livewire\Me;

use App\Models\JobApplication;
use Livewire\Component;

class MyApplications extends Component
{
    public function render()
    {
        return view('livewire.me.my-applications', [
            'apps' => JobApplication::with('opening', 'logs')->where('user_id', auth()->id())->latest('id')->get(),
        ])->layout('components.layouts.app')->title('Lamaran saya');
    }
}
