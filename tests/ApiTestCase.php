<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Sanctum\Sanctum;

abstract class ApiTestCase extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();

        // Every test starts from the same seeded school:
        // roles, one academic year, BSIT 1-A with 5 students, and 4 books.
        $this->seed(DatabaseSeeder::class);
    }

    protected function actingAsEmail(string $email): static
    {
        Sanctum::actingAs(User::where('email', $email)->firstOrFail());

        return $this;
    }

    protected function asAdmin(): static
    {
        return $this->actingAsEmail('admin@school.test');
    }
    protected function asRegistrar(): static
    {
        return $this->actingAsEmail('registrar@school.test');
    }
    protected function asLibrarian(): static
    {
        return $this->actingAsEmail('librarian@school.test');
    }
    protected function asTeacher(int $n = 1): static
    {
        return $this->actingAsEmail("teacher{$n}@school.test");
    }
    protected function asStudent(int $n = 1): static
    {
        return $this->actingAsEmail("student{$n}@school.test");
    }
}