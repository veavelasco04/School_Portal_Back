<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\ApiTestCase;

class AuthTest extends ApiTestCase
{
    public function test_login_returns_a_token_and_the_profile(): void
    {
        $this->postJson('/api/login', ['email' => 'admin@school.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.roles.0', 'admin')
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'email', 'roles', 'permissions']]]);
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        $this->postJson('/api/login', ['email' => 'admin@school.test', 'password' => 'nope'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid credentials!');
    }

    public function test_an_unknown_email_gets_the_same_answer(): void
    {
        $this->postJson('/api/login', ['email' => 'nobody@school.test', 'password' => 'password'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid credentials!');
    }

    public function test_a_disabled_account_cannot_log_in(): void
    {
        User::where('email', 'student1@school.test')->update(['is_active' => false]);

        $this->postJson('/api/login', ['email' => 'student1@school.test', 'password' => 'password'])
            ->assertStatus(403)
            ->assertJsonPath('message', 'This account is disabled!');
    }

    public function test_login_validates_its_input(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['email', 'password']]);
    }

    public function test_protected_routes_need_a_token(): void
    {
        $this->getJson('/api/students')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Unauthorized!');
    }

    public function test_me_returns_the_logged_in_users_profile(): void
    {
        $this->asStudent()
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'student1@school.test')
            ->assertJsonPath('data.student.student_no', 'STU-2026-0001');
    }

    public function test_logout_deletes_the_token(): void
    {
        $token = $this->postJson('/api/login', ['email' => 'admin@school.test', 'password' => 'password'])
            ->json('data.token');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}