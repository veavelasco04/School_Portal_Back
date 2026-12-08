<?php

namespace App\Services\Core;

use App\Enums\EnrollmentStatus;
use App\Models\Core\Student;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class StudentService
{
    public function register(array $data): Student
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => "{$data['first_name']} {$data['last_name']}",
                'email' => $data['email'],
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $user->assignRole('student');

            $student = Student::create([
                'user_id' => $user->id,
                'program_id' => $data['program_id'],
                'student_no' => $data['student_no'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'birth_date' => $data['birth_date'] ?? null,
                'status' => $data['status'] ?? 'active',
            ]);

            return $student->load(['user:id,name,email,is_active', 'program']);
        });
    }

    public function update(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data) {
            $student->update([
                'program_id' => $data['program_id'],
                'student_no' => $data['student_no'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'birth_date' => $data['birth_date'] ?? null,
                'status' => $data['status'] ?? $student->status,
            ]);

            $account = [
                'name' => "{$data['first_name']} {$data['last_name']}",
                'email' => $data['email'],
            ];

            if (!empty($data['password'])) {
                $account['password'] = $data['password'];
            }

            $student->user->update($account);

            return $student->fresh(['user:id,name,email,is_active', 'program']);
        });
    }

    public function remove(Student $student): void
    {
        $hasActive = $student->enrollments()
            ->where('status', EnrollmentStatus::Enrolled->value)
            ->exists();

        if ($hasActive) {
            throw new DomainException('Drop the active enrollment before removing this student.');
        }

        DB::transaction(function () use ($student) {
            $student->user->tokens()->delete();            // stop any logged-in sessions
            $student->user->update(['is_active' => false]);
            $student->delete();                            // soft delete, history stays intact
        });
    }
}