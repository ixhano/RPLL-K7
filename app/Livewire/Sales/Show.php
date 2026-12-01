<?php

namespace App\Livewire\Sales;

use App\Models\SalesOrder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Nota')]
class Show extends Component
{
    public SalesOrder $order;

    public function mount(SalesOrder $order): void
    {
        $this->order = $order->load('lines.product', 'customer', 'processedBy', 'journal', 'deliveries.route.driver');
    }

    public function render()
    {
        return view('livewire.sales.show');
    }
}
