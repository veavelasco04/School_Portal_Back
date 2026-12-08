<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Core\Staff;
use App\Models\Registration\SectionSubject;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

trait ControllerHelpers
{
    protected function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 15), 1), 100);
    }

    protected function actingStaff(Request $request): Staff
    {
        return $request->user()?->staff
            ?? throw new AuthorizationException('Only staff members can do this.');
    }

    // Users holding $overridePermission may touch any class; everyone else only their own.
    protected function assertClassAccess(Request $request, SectionSubject $offering, string $overridePermission): void
    {
        $user = $request->user();

        if ($user->can($overridePermission)) {
            return;
        }

        $staff = $user->staff;

        if (! $staff || (int) $staff->id !== (int) $offering->staff_id) {
            throw new AuthorizationException('You are not assigned to this class.');
        }
    }
}