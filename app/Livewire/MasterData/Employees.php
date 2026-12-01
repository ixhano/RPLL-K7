<?php

namespace App\Livewire\MasterData;

use App\Domain\Support\AuditLogger;
use App\Models\Employee;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Master Data — Pegawai')]
class Employees extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $employee_name = '';

    public string $role = 'DRIVER';

    public string $phone = '';

    public bool $is_active = true;

    // Akun login hanya untuk Admin
    public bool $createAccount = false;

    public string $username = '';

    public string $password = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->reset(['editingId', 'employee_name', 'phone', 'username', 'password', 'createAccount']);
        $this->role = 'DRIVER';
        $this->is_active = true;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $employee = Employee::query()->with('user')->findOrFail($id);

        $this->editingId = $employee->employee_id;
        $this->employee_name = $employee->employee_name;
        $this->role = $employee->role->value;
        $this->phone = $employee->phone ?? '';
        $this->is_active = $employee->is_active;
        $this->createAccount = $employee->user !== null;
        $this->username = $employee->user->username ?? '';
        $this->password = '';

        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $rules = [
            'employee_name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'in:ADMIN,DRIVER'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ];

        $isAdmin = $this->role === 'ADMIN';
        $accountRequired = $isAdmin || $this->createAccount;

        if ($accountRequired) {
            $rules['username'] = [
                'required', 'string', 'min:3', 'max:60', 'alpha_dash',
                Rule::unique('users', 'username')->ignore($this->editingAccountId()),
            ];
            $rules['password'] = $this->editingAccountId()
                ? ['nullable', 'string', 'min:8']
                : ['required', 'string', 'min:8'];
        }

        $data = $this->validate($rules);

        if (! $isAdmin) {
            $this->createAccount = false;
        }

        $employee = $this->editingId
            ? Employee::query()->findOrFail($this->editingId)
            : new Employee;

        $old = $this->editingId ? $employee->only(['employee_name', 'role', 'phone', 'is_active']) : null;

        $employee->fill([
            'employee_name' => $data['employee_name'],
            'role' => $data['role'],
            'phone' => $data['phone'] ?: null,
            'is_active' => $data['is_active'],
        ])->save();

        AuditLogger::log($this->editingId ? 'UPDATE' : 'CREATE', 'Employee', $employee->employee_id, $old,
            $employee->only(['employee_name', 'role', 'phone', 'is_active']),
            ($this->editingId ? 'Memperbarui' : 'Menambah').' pegawai '.$employee->employee_name);

        if ($accountRequired) {
            $account = User::query()->firstOrNew(['employee_id' => $employee->employee_id]);
            $account->name = $employee->employee_name;
            $account->username = $this->username;

            if ($this->password !== '') {
                $account->password = Hash::make($this->password);
            }

            $account->save();
        }

        $this->showModal = false;
        session()->flash('status', 'Data pegawai tersimpan.');
    }

    private function editingAccountId(): ?int
    {
        if (! $this->editingId) {
            return null;
        }

        return User::query()->where('employee_id', $this->editingId)->value('id');
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        $employee = Employee::query()->findOrFail($this->deletingId);

        if ($employee->employee_id === auth()->user()->employee_id) {
            $this->showDeleteModal = false;
            session()->flash('status', 'Akun yang sedang dipakai tidak dapat dinonaktifkan dari halaman ini.');

            return;
        }

        $hasHistory = $employee->routes()->exists()
            || SalesOrder::query()->where('processed_by_employee_id', $employee->employee_id)->exists();

        if ($hasHistory) {
            $employee->update(['is_active' => false]);
            $employee->user?->delete();
            AuditLogger::log('DEACTIVATE', 'Employee', $employee->employee_id, null, null,
                'Pegawai dinonaktifkan karena memiliki riwayat transaksi');
            session()->flash('status', 'Pegawai memiliki riwayat, jadi dinonaktifkan dan akun loginnya dicabut.');
        } else {
            $employee->user?->delete();
            $employee->delete();
            AuditLogger::log('DELETE', 'Employee', $employee->employee_id, null, null, 'Menghapus pegawai '.$employee->employee_name);
            session()->flash('status', 'Pegawai dihapus.');
        }

        $this->deletingId = null;
        $this->showDeleteModal = false;
    }

    public function render()
    {
        return view('livewire.master-data.employees', [
            'employees' => Employee::query()
                ->with('user')
                ->when($this->search !== '', fn ($q) => $q->where(function ($sub) {
                    $sub->where('employee_name', 'like', '%'.$this->search.'%')
                        ->orWhere('phone', 'like', '%'.$this->search.'%');
                }))
                ->orderBy('role')
                ->orderBy('employee_name')
                ->paginate(10),
        ]);
    }
}
