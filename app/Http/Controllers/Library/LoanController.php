<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Library\IssueLoanRequest;
use App\Http\Requests\Library\LostLoanRequest;
use App\Http\Requests\Library\ReturnLoanRequest;
use App\Models\Library\BookCopy;
use App\Models\Library\Loan;
use App\Models\User;
use App\Services\Library\LibraryService;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $loans = Loan::with(['borrower:id,name,email', 'bookCopy.book:id,title'])
            ->when($request->filled('user_id'), fn($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->input('status')))
            ->when($request->boolean('overdue'), fn($q) => $q->overdue())
            ->when($request->boolean('active'), fn($q) => $q->active())
            ->latest('loan_date')
            ->paginate($this->perPage($request));

        return $this->Paginated($loans);
    }

    public function show(Loan $loan)
    {
        return $this->Success($loan->load(['borrower:id,name,email', 'issuer', 'bookCopy.book', 'fines']));
    }

    public function store(IssueLoanRequest $request, LibraryService $service)
    {
        $loan = $service->issue(
            BookCopy::findOrFail($request->integer('book_copy_id')),
            User::findOrFail($request->integer('user_id')),
            $this->actingStaff($request)   // the logged-in librarian
        );

        return $this->Created($loan->load(['borrower:id,name,email', 'bookCopy.book:id,title']), 'Book issued!');
    }

    public function returnBook(ReturnLoanRequest $request, Loan $loan, LibraryService $service)
    {
        $fee = $request->filled('damage_fee') ? (float) $request->input('damage_fee') : null;

        return $this->Success($service->returnLoan($loan, $fee), 'Book returned!');
    }

    public function lost(LostLoanRequest $request, Loan $loan, LibraryService $service)
    {
        return $this->Success($service->markLost($loan, (float) $request->input('replacement_fee')), 'Loan marked as lost!');
    }

    public function mine(Request $request)
    {
        $loans = Loan::where('user_id', $request->user()->id)
            ->with(['bookCopy.book:id,title', 'fines'])
            ->latest('loan_date')
            ->paginate($this->perPage($request));

        return $this->Paginated($loans);
    }
}