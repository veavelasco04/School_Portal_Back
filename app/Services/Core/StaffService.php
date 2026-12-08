<?php

namespace App\Services\Core;

use App\Models\Core\Staff;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class StaffService
{
    public function register(array $data): Staff
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name'      => "{$data['first_name']} {$data['last_name']}",
                'email'     => $data['email'],
                'password'  => $data['password'],
                'is_active' => true,
            ]);

            $user->assignRole($data['role']);

            $staff = Staff::create([
                'user_id'     => $user->id,
                'employee_no' => $data['employee_no'],
                'first_name'  => $data['first_name'],
                'last_name'   => $data['last_name'],
                'position'    => $data['position'] ?? null,
            ]);

            return $staff->load('user:id,name,email,is_active');
        });
    }

    public function update(Staff $staff, array $data): Staff
    {
        DB::transaction(function () use ($staff, $data) {
            $staff->update([
                'employee_no' => $data['employee_no'],
                'first_name'  => $data['first_name'],
                'last_name'   => $data['last_name'],
                'position'    => $data['position'] ?? null,
            ]);

            $account = [
                'name'  => "{$data['first_name']} {$data['last_name']}",
                'email' => $data['email'],
            ];

            if (! empty($data['password'])) {
                $account['password'] = $data['password'];
            }

            $staff->user->update($account);
            $staff->user->syncRoles([$data['role']]);
        });

        return $staff->fresh('user:id,name,email,is_active');
    }

    public function remove(Staff $staff): void
    {
        if ($staff->teachingAssignments()->exists() || $staff->advisedSections()->exists()) {
            throw new DomainException("Reassign this staff member's classes and advised sections first.");
        }

        DB::transaction(function () use ($staff) {
            $staff->user->tokens()->delete();              // stop any logged-in sessions
            $staff->user->update(['is_active' => false]);
            $staff->delete();                              // soft delete, history stays intact
        });
    }
}