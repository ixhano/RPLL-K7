<?php

namespace App\Livewire\AuditLogs;

use App\Models\AuditLog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Audit Log')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $entityType = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingEntityType(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $logs = AuditLog::query()
            ->with('employee')
            ->when($this->search !== '', fn ($q) => $q->where(function ($sub) {
                $sub->where('description', 'like', '%'.$this->search.'%')
                    ->orWhere('action', 'like', '%'.$this->search.'%');
            }))
            ->when($this->entityType !== '', fn ($q) => $q->where('entity_type', $this->entityType))
            ->orderByDesc('id')
            ->paginate(20);

        return view('livewire.audit-logs.index', [
            'logs' => $logs,
            'entityTypes' => AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type'),
        ]);
    }
}
