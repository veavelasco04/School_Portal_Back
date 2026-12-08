<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\ApiTestCase;

class PermissionMatrixTest extends ApiTestCase
{
    #[DataProvider('endpoints')]
    public function test_each_role_gets_the_expected_status(string $email, string $method, string $uri, int $expected): void
    {
        $this->actingAsEmail($email)
            ->json($method, $uri)
            ->assertStatus($expected);
    }

    public static function endpoints(): array
    {
        $admin = 'admin@school.test';
        $registrar = 'registrar@school.test';
        $teacher1 = 'teacher1@school.test';
        $teacher2 = 'teacher2@school.test';
        $librarian = 'librarian@school.test';
        $student = 'student1@school.test';

        return [
            // admin can reach everything
            'admin lists students' => [$admin, 'GET', '/api/students', 200],
            'admin lists staff' => [$admin, 'GET', '/api/staff', 200],
            'admin lists enrollments' => [$admin, 'GET', '/api/enrollments', 200],
            'admin lists loans' => [$admin, 'GET', '/api/loans', 200],
            'admin lists fines' => [$admin, 'GET', '/api/fines', 200],
            'admin lists academic years' => [$admin, 'GET', '/api/academic-years', 200],
            'admin views class attendance' => [$admin, 'GET', '/api/section-subjects/1/attendance-sessions', 200],
            'admin views a grade report' => [$admin, 'GET', '/api/enrollments/1/grades', 200],
            'admin reaches book creation' => [$admin, 'POST', '/api/books', 400],

            // registrar: registration and approval, but not staff, library, or marking
            'registrar lists students' => [$registrar, 'GET', '/api/students', 200],
            'registrar lists sections' => [$registrar, 'GET', '/api/sections', 200],
            'registrar views a grade report' => [$registrar, 'GET', '/api/enrollments/1/grades', 200],
            'registrar views class attendance' => [$registrar, 'GET', '/api/section-subjects/1/attendance-sessions', 200],
            'registrar reaches year creation' => [$registrar, 'POST', '/api/academic-years', 400],
            'registrar cannot list staff' => [$registrar, 'GET', '/api/staff', 403],
            'registrar cannot list loans' => [$registrar, 'GET', '/api/loans', 403],
            'registrar cannot take attendance' => [$registrar, 'POST', '/api/section-subjects/1/attendance-sessions', 403],

            // teacher: own classes only
            'teacher lists sections' => [$teacher1, 'GET', '/api/sections', 200],
            'teacher views own attendance' => [$teacher1, 'GET', '/api/section-subjects/1/attendance-sessions', 200],
            'teacher views own grade sheet' => [$teacher1, 'GET', '/api/section-subjects/1/grades?grading_period_id=1', 200],
            'teacher cannot list students' => [$teacher1, 'GET', '/api/students', 403],
            'teacher cannot list staff' => [$teacher1, 'GET', '/api/staff', 403],
            'teacher cannot list enrollments' => [$teacher1, 'GET', '/api/enrollments', 403],
            'teacher cannot see grade reports' => [$teacher1, 'GET', '/api/enrollments/1/grades', 403],
            'teacher cannot list loans' => [$teacher1, 'GET', '/api/loans', 403],
            'teacher cannot create a year' => [$teacher1, 'POST', '/api/academic-years', 403],
            'teacher cannot create a book' => [$teacher1, 'POST', '/api/books', 403],
            'other teacher: no attendance' => [$teacher2, 'GET', '/api/section-subjects/1/attendance-sessions', 403],
            'other teacher: no grade sheet' => [$teacher2, 'GET', '/api/section-subjects/1/grades?grading_period_id=1', 403],

            // librarian: library only
            'librarian lists loans' => [$librarian, 'GET', '/api/loans', 200],
            'librarian lists fines' => [$librarian, 'GET', '/api/fines', 200],
            'librarian lists book copies' => [$librarian, 'GET', '/api/books/1/copies', 200],
            'librarian reaches book creation' => [$librarian, 'POST', '/api/books', 400],
            'librarian reaches issuing' => [$librarian, 'POST', '/api/loans', 400],
            'librarian cannot list students' => [$librarian, 'GET', '/api/students', 403],
            'librarian cannot list sections' => [$librarian, 'GET', '/api/sections', 403],

            // student: their own records and the catalogue
            'student sees own attendance' => [$student, 'GET', '/api/me/attendance', 200],
            'student sees own grades' => [$student, 'GET', '/api/me/grades', 200],
            'student sees own loans' => [$student, 'GET', '/api/me/loans', 200],
            'student browses books' => [$student, 'GET', '/api/books', 200],
            'student lists reservations' => [$student, 'GET', '/api/reservations', 200],
            'student cannot list students' => [$student, 'GET', '/api/students', 403],
            'student cannot list sections' => [$student, 'GET', '/api/sections', 403],
            'student cannot list loans' => [$student, 'GET', '/api/loans', 403],
            'student cannot create a book' => [$student, 'POST', '/api/books', 403],
            'student cannot enroll anyone' => [$student, 'POST', '/api/enrollments', 403],
            'student cannot see class attendance' => [$student, 'GET', '/api/section-subjects/1/attendance-sessions', 403],
        ];
    }
}