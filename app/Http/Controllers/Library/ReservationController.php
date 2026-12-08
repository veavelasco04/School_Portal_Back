<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Library\ReserveBookRequest;
use App\Models\Library\Book;
use App\Models\Library\Reservation;
use App\Services\Library\LibraryService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $user = $request->user();

        $reservations = Reservation::with(['book:id,title', 'user:id,name'])
            ->unless($user->can('books.manage'), fn($q) => $q->where('user_id', $user->id))
            ->when($request->filled('book_id'), fn($q) => $q->where('book_id', $request->integer('book_id')))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->input('status')))
            ->latest('reserved_at')
            ->paginate($this->perPage($request));

        return $this->Paginated($reservations);
    }

    public function store(ReserveBookRequest $request, LibraryService $service)
    {
        $reservation = $service->reserve(Book::findOrFail($request->integer('book_id')), $request->user());

        return $this->Created($reservation->load('book:id,title'), 'Book reserved!');
    }

    public function cancel(Request $request, Reservation $reservation, LibraryService $service)
    {
        $user = $request->user();

        if ((int) $reservation->user_id !== (int) $user->id && !$user->can('books.manage')) {
            throw new AuthorizationException('This reservation belongs to someone else.');
        }

        return $this->Success($service->cancelReservation($reservation), 'Reservation cancelled!');
    }

    public function next(Book $book, LibraryService $service)
    {
        return $this->Success($service->nextInQueue($book)?->load('user:id,name,email'));
    }
}