<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(); // Seed the database to have basic data
    }

    public function test_regular_user_cannot_access_oauth2()
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get('/oauth2');

        $response->assertStatus(403);
    }

    public function test_regular_user_cannot_access_zoho_people_mapping()
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get('/zoho-people-mapping');

        $response->assertStatus(403);
    }

    public function test_admin_can_access_oauth2()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/oauth2');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_zoho_people_mapping()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/zoho-people-mapping');

        $response->assertStatus(200);
    }

    public function test_superadmin_can_access_oauth2()
    {
        $superAdmin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($superAdmin)->get('/oauth2');

        $response->assertStatus(200);
    }

    public function test_superadmin_can_access_zoho_people_mapping()
    {
        $superAdmin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($superAdmin)->get('/zoho-people-mapping');

        $response->assertStatus(200);
    }

    public function test_superadmin_can_access_users_management()
    {
        $superAdmin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($superAdmin)->get('/users');

        $response->assertStatus(200);
    }

    public function test_admin_cannot_access_users_management()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/users');

        $response->assertStatus(403);
    }

    public function test_regular_user_cannot_access_users_management()
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get('/users');

        $response->assertStatus(403);
    }
}
