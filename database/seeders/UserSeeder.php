<?php

namespace Database\Seeders;

use App\Models\Core\Guardian;
use App\Models\Core\Program;
use App\Models\Core\Staff;
use App\Models\Core\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->makeUser('System Admin', 'admin@school.test', 'admin');

        // Staff: [name, email, role, employee_no, first, last, position]
        $staff = [
            ['Rina Registrar', 'registrar@school.test', 'registrar', 'EMP-0001', 'Rina', 'Registrar', 'Registrar'],
            ['Tomas Teacher', 'teacher1@school.test', 'teacher', 'EMP-0002', 'Tomas', 'Teacher', 'Instructor'],
            ['Tessa Teacher', 'teacher2@school.test', 'teacher', 'EMP-0003', 'Tessa', 'Teacher', 'Instructor'],
            ['Lara Librarian', 'librarian@school.test', 'librarian', 'EMP-0004', 'Lara', 'Librarian', 'Librarian'],
        ];

        foreach ($staff as [$name, $email, $role, $empNo, $first, $last, $position]) {
            $user = $this->makeUser($name, $email, $role);

            Staff::updateOrCreate(
                ['user_id' => $user->id],
                ['employee_no' => $empNo, 'first_name' => $first, 'last_name' => $last, 'position' => $position]
            );
        }

        $program = Program::where('code', 'BSIT')->firstOrFail();

        $students = [
            ['Ana', 'Reyes'],
            ['Ben', 'Santos'],
            ['Carla', 'Dela Cruz'],
            ['Dan', 'Garcia'],
            ['Ella', 'Mendoza'],
        ];

        foreach ($students as $i => [$first, $last]) {
            $n = $i + 1;
            $user = $this->makeUser("$first $last", "student{$n}@school.test", 'student');

            $student = Student::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'program_id' => $program->id,
                    'student_no' => sprintf('STU-2026-%04d', $n),
                    'first_name' => $first,
                    'last_name' => $last,
                    'birth_date' => '2008-01-15',
                    'status' => 'active',
                ]
            );

            if ($n === 1) {
                $guardian = Guardian::updateOrCreate(
                    ['email' => 'guardian1@school.test'],
                    ['first_name' => 'Maria', 'last_name' => 'Reyes', 'phone' => '09170000001']
                );
                $student->guardians()->syncWithoutDetaching([
                    $guardian->id => ['relationship' => 'mother'],
                ]);
            }
        }
    }

    private function makeUser(string $name, string $email, string $role): User
    {
        $user = User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'is_active' => true]
        );

        $user->syncRoles([$role]);

        return $user;
    }
}