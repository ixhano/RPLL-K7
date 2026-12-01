<?php

namespace App\Livewire\MasterData;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Master Data')]
class Index extends Component
{
    public string $tab = 'customers';

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    public function render()
    {
        return view('livewire.master-data.index');
    }
}
