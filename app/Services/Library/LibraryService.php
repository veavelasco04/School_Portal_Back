<?php

namespace App\Services\Library;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Enums\ReservationStatus;
use App\Models\Core\Staff;
use App\Models\Library\Book;
use App\Models\Library\BookCopy;
use App\Models\Library\Fine;
use App\Models\Library\Loan;
use App\Models\Library\Reservation;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class LibraryService
{
    // Move these into config/library.php once you want to change them without editing code.
    public const LOAN_DAYS = 7;
    public const MAX_ACTIVE_LOANS = 3;
    public const DAILY_FINE = 5.00;

    public function issue(BookCopy $copy, User $borrower, Staff $librarian): Loan
    {
        return DB::transaction(function () use ($copy, $borrower, $librarian) {
            // Lock the copy so two librarians can't lend the same book at once.
            $copy = BookCopy::lockForUpdate()->findOrFail($copy->id);

            if (! $copy->isAvailable()) {
                throw new DomainException('This copy is not available.');
            }

            if (! $borrower->is_active) {
                throw new DomainException('This account is inactive.');
            }

            if ($this->outstandingFines($borrower) > 0) {
                throw new DomainException('The borrower has unpaid fines.');
            }

            $active = Loan::where('user_id', $borrower->id)->whereNull('returned_at')->count();

            if ($active >= self::MAX_ACTIVE_LOANS) {
                throw new DomainException('The borrower reached the limit of ' . self::MAX_ACTIVE_LOANS . ' active loans.');
            }

            $loan = Loan::create([
                'book_copy_id' => $copy->id,
                'user_id'      => $borrower->id,
                'issued_by'    => $librarian->id,
                'loan_date'    => today(),
                'due_date'     => today()->addDays(self::LOAN_DAYS),
                'status'       => LoanStatus::Borrowed,
            ]);

            $copy->update(['status' => CopyStatus::Borrowed]);

            // If this person was waiting for the book, their reservation is now done.
            Reservation::where('book_id', $copy->book_id)
                ->where('user_id', $borrower->id)
                ->where('status', ReservationStatus::Pending->value)
                ->update(['status' => ReservationStatus::Fulfilled->value]);

            return $loan;
        });
    }

    /**
     * Close a loan. Creates an overdue fine automatically, and a damage fine
     * (and marks the copy damaged) when $damageFee is given.
     */
    public function returnLoan(Loan $loan, ?float $damageFee = null): Loan
    {
        return DB::transaction(function () use ($loan, $damageFee) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($loan->returned_at !== null) {
                throw new DomainException('This loan is already closed.');
            }

            $loan->update([
                'returned_at' => today(),
                'status'      => LoanStatus::Returned,
            ]);

            $days = $loan->daysOverdue();

            if ($days > 0) {
                Fine::create([
                    'loan_id' => $loan->id,
                    'amount'  => $days * self::DAILY_FINE,
                    'reason'  => 'overdue',
                ]);
            }

            $copy = $loan->bookCopy;

            if ($damageFee !== null && $damageFee > 0) {
                Fine::create([
                    'loan_id' => $loan->id,
                    'amount'  => $damageFee,
                    'reason'  => 'damaged',
                ]);
                $copy->update(['status' => CopyStatus::Damaged]);
            } else {
                $copy->update(['status' => CopyStatus::Available]);
            }

            return $loan->load('fines');
        });
    }

    public function markLost(Loan $loan, float $replacementFee): Loan
    {
        return DB::transaction(function () use ($loan, $replacementFee) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($loan->returned_at !== null) {
                throw new DomainException('This loan is already closed.');
            }

            // Closing the loan keeps it out of the borrower's active-loan count.
            $loan->update([
                'returned_at' => today(),
                'status'      => LoanStatus::Lost,
            ]);

            Fine::create([
                'loan_id' => $loan->id,
                'amount'  => $replacementFee,
                'reason'  => 'lost',
            ]);

            $loan->bookCopy->update(['status' => CopyStatus::Lost]);

            return $loan->load('fines');
        });
    }

    public function reserve(Book $book, User $user): Reservation
    {
        if ($book->availableCopies()->exists()) {
            throw new DomainException('A copy is available now, so it can be borrowed instead.');
        }

        $already = Reservation::where('book_id', $book->id)
            ->where('user_id', $user->id)
            ->where('status', ReservationStatus::Pending->value)
            ->exists();

        if ($already) {
            throw new DomainException('You already have a pending reservation for this book.');
        }

        return Reservation::create([
            'book_id'     => $book->id,
            'user_id'     => $user->id,
            'status'      => ReservationStatus::Pending,
            'reserved_at' => now(),
        ]);
    }

    public function cancelReservation(Reservation $reservation): Reservation
    {
        if ($reservation->status !== ReservationStatus::Pending) {
            throw new DomainException('Only a pending reservation can be cancelled.');
        }

        $reservation->update(['status' => ReservationStatus::Cancelled]);

        return $reservation;
    }

    /**
     * First person waiting for a book. Call it after returnLoan() to know who to notify.
     */
    public function nextInQueue(Book $book): ?Reservation
    {
        return Reservation::where('book_id', $book->id)
            ->where('status', ReservationStatus::Pending->value)
            ->orderBy('reserved_at')
            ->first();
    }

    public function payFine(Fine $fine): Fine
    {
        if ($fine->paid_at !== null) {
            throw new DomainException('This fine is already paid.');
        }

        $fine->update(['paid_at' => now()]);

        return $fine;
    }

    public function outstandingFines(User $user): float
    {
        return (float) Fine::unpaid()
            ->whereHas('loan', fn ($q) => $q->where('user_id', $user->id))
            ->sum('amount');
    }

    /**
     * Flip borrowed loans that are past due to "overdue". Returns how many changed.
     * Meant to run once a day from the scheduler.
     */
    public function markOverdue(): int
    {
        return Loan::where('status', LoanStatus::Borrowed->value)
            ->whereNull('returned_at')
            ->whereDate('due_date', '<', today())
            ->update(['status' => LoanStatus::Overdue->value]);
    }
}