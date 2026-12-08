<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Models\Library\Fine;
use App\Models\User;
use App\Services\Library\LibraryService;
use Illuminate\Http\Request;

class FineController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $fines = Fine::with(['loan.borrower:id,name,email', 'loan.bookCopy.book:id,title'])
            ->when($request->boolean('unpaid'), fn($q) => $q->unpaid())
            ->when($request->filled('user_id'), fn($q) => $q->whereHas('loan', fn($l) => $l->where('user_id', $request->integer('user_id'))))
            ->latest()
            ->paginate($this->perPage($request));

        return $this->Paginated($fines);
    }

    public function pay(Fine $fine, LibraryService $service)
    {
        return $this->Success($service->payFine($fine), 'Fine paid!');
    }

    // How much one user currently owes.
    public function outstanding(User $user, LibraryService $service)
    {
        return $this->Success([
            'user_id' => $user->id,
            'outstanding' => $service->outstandingFines($user),
        ]);
    }
}