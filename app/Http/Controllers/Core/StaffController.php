<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\StaffRequest;
use App\Models\Core\Staff;
use App\Services\Core\StaffService;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $staff = Staff::with('user:id,name,email,is_active', 'user.roles:id,name')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->input('search')) . '%';
                $q->where(fn ($w) => $w
                    ->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('employee_no', 'like', $term));
            })
            ->when($request->filled('role'), fn ($q) => $q->whereHas('user.roles', fn ($r) => $r->where('name', $request->input('role'))))
            ->orderBy('last_name')
            ->paginate($this->perPage($request));

        return $this->Paginated($staff);
    }

    public function store(StaffRequest $request, StaffService $service)
    {
        $staff = $service->register($this->cleanNames($request->validated()));

        return $this->Created($staff, 'Staff member registered!');
    }

    public function show(Staff $staff)
    {
        return $this->Success($staff->load('user:id,name,email,is_active', 'user.roles:id,name'));
    }

    public function update(StaffRequest $request, Staff $staff, StaffService $service)
    {
        $staff = $service->update($staff, $this->cleanNames($request->validated()));

        return $this->Success($staff, 'Staff member updated!');
    }

    public function destroy(Staff $staff, StaffService $service)
    {
        $service->remove($staff);

        return $this->Success([], 'Staff member removed!');
    }

    private function cleanNames(array $data): array
    {
        $data['first_name'] = $this->Sanitizer($data['first_name']);
        $data['last_name']  = $this->Sanitizer($data['last_name']);

        return $data;
    }
}