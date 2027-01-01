<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\TicketComment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeders_do_not_create_demo_accounts(): void
    {
        $this->app->instance('env', 'production');

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();
        $this->artisan('db:seed', ['--class' => DemoSeeder::class, '--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_lab_seeder_creates_demo_tickets_and_comments(): void
    {
        $password = 'example-demo-test-password';
        config(['demo.password' => $password]);

        $this->seed(DatabaseSeeder::class);

        foreach (['admin', 'agent', 'user'] as $role) {
            $user = User::where('email', $role.'@ticketing.com')->firstOrFail();
            $this->assertTrue(Hash::check($password, $user->password));
        }

        $this->assertDatabaseCount('users', 16);
        $this->assertDatabaseCount('tickets', 35);
        $this->assertTrue(TicketComment::exists());
    }

    public function test_demo_seeder_blocks_a_database_other_than_the_demo_database(): void
    {
        $this->app->instance('env', 'demo');
        config(['demo.password' => 'example-demo-test-password']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('The demo seeder requires the isolated ticketing_demo database.');
        DemoSeeder::validateDemoConfiguration();
    }

    public function test_admin_command_creates_an_admin_with_a_hashed_password(): void
    {
        $password = 'example-test-password';

        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Test Admin')
            ->expectsQuestion('Email', 'admin@example.test')
            ->expectsQuestion('Password (minimum 12 characters)', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $user = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_admin_command_cannot_overwrite_existing_user(): void
    {
        $user = User::factory()->create(['email' => 'user@example.test']);
        $password = 'example-test-password';

        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Test Admin')
            ->expectsQuestion('Email', 'user@example.test')
            ->expectsQuestion('Password (minimum 12 characters)', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertFailed();

        $this->assertSame(UserRole::User, $user->refresh()->role);
    }
}
