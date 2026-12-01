<?php

namespace Tests\Feature;

use App\Enums\EmployeeRole;
use App\Livewire\Auth\Login;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $username = 'admin', string $password = 'rahasia123'): User
    {
        $employee = Employee::factory()->create(['role' => EmployeeRole::ADMIN]);

        return User::factory()->create([
            'employee_id' => $employee->employee_id,
            'username' => $username,
            'password' => Hash::make($password),
        ]);
    }

    public function test_login_page_is_accessible_for_guests(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_login_with_username(): void
    {
        $this->makeAdmin();

        Livewire::test(Login::class)
            ->set('username', 'admin')
            ->set('password', 'rahasia123')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->makeAdmin();

        Livewire::test(Login::class)
            ->set('username', 'admin')
            ->set('password', 'salah')
            ->call('login')
            ->assertHasErrors(['username']);

        $this->assertGuest();
    }

    public function test_driver_without_admin_role_cannot_login(): void
    {
        $driver = Employee::factory()->create(['role' => EmployeeRole::DRIVER]);

        User::factory()->create([
            'employee_id' => $driver->employee_id,
            'username' => 'driver',
            'password' => Hash::make('rahasia123'),
        ]);

        Livewire::test(Login::class)
            ->set('username', 'driver')
            ->set('password', 'rahasia123')
            ->call('login')
            ->assertHasErrors(['username']);

        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_admin_can_open_every_main_page(): void
    {
        $admin = $this->makeAdmin();

        $routes = [
            'dashboard',
            'pos.index',
            'deliveries.index',
            'gallons.index',
            'inventory.index',
            'finance.index',
            'master-data.index',
            'audit.index',
        ];

        foreach ($routes as $route) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk();
        }
    }
}
