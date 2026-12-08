<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // registration
            'students.manage',
            'sections.manage',
            'enrollments.manage',
            'subjects.manage',
            'sections.view',
            'academic.manage',
            'staff.manage',
            // attendance
            'attendance.take',
            'attendance.view',
            'attendance.view-own',
            // grades
            'grades.encode',
            'grades.view',
            'grades.finalize',
            'grades.view-own',
            // library
            'books.manage',
            'loans.issue',
            'loans.return',
            'fines.manage',
            'books.borrow',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $roles = [
            'admin' => $permissions,
            'registrar' => [
                'students.manage',
                'sections.manage',
                'enrollments.manage',
                'subjects.manage',
                'academic.manage',
                'attendance.view',
                'grades.view',
                'grades.finalize',
            ],
            'teacher' => ['attendance.take', 'grades.encode', 'sections.view'],
            'librarian' => ['books.manage', 'loans.issue', 'loans.return', 'fines.manage'],
            'student' => ['grades.view-own', 'attendance.view-own', 'books.borrow'],
        ];

        foreach ($roles as $role => $perms) {
            Role::findOrCreate($role, 'web')->syncPermissions($perms);
        }
    }
}