<?php

namespace Tests\Feature;

use App\Models\Library\BookCopy;
use App\Models\Library\Fine;
use App\Models\Library\Loan;
use App\Models\Library\Reservation;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\ApiTestCase;

class LibraryTest extends ApiTestCase
{
    // Seeded: 4 books and 9 copies. Book 1 has copies 1-3, book 2 has 4-5, book 3 has 6-7, book 4 has 8-9.
    // Borrowers are the student accounts (student1@school.test ...).

    private function userId(int $student = 1): int
    {
        return User::where('email', "student{$student}@school.test")->value('id');
    }

    private function issue(int $copyId, int $student = 1): TestResponse
    {
        return $this->asLibrarian()->postJson('/api/loans', [
            'book_copy_id' => $copyId,
            'user_id' => $this->userId($student),
        ]);
    }

    private function issueAndGetId(int $copyId = 1, int $student = 1): int
    {
        return $this->issue($copyId, $student)->assertCreated()->json('data.id');
    }

    private function returnLoan(int $loanId, array $body = []): TestResponse
    {
        return $this->asLibrarian()->postJson("/api/loans/{$loanId}/return", $body);
    }

    private function backdate(int $loanId, int $days): void
    {
        Loan::findOrFail($loanId)->update(['due_date' => today()->subDays($days)]);
    }

    // Marks every copy of a book as out on loan, so reserving it becomes possible.
    private function takeAllCopies(int $bookId): void
    {
        BookCopy::where('book_id', $bookId)->update(['status' => 'borrowed']);
    }

    private function reserve(int $bookId, int $student = 1): TestResponse
    {
        return $this->asStudent($student)->postJson('/api/reservations', ['book_id' => $bookId]);
    }

    /* -------------------------------- lending -------------------------------- */

    public function test_a_librarian_can_issue_a_book(): void
    {
        $this->issue(1)->assertCreated();

        $this->assertDatabaseHas('loans', ['book_copy_id' => 1, 'user_id' => $this->userId(1), 'status' => 'borrowed']);
        $this->assertDatabaseHas('book_copies', ['id' => 1, 'status' => 'borrowed']);
        $this->assertSame(today()->addDays(7)->toDateString(), Loan::first()->due_date->toDateString());
    }

    public function test_a_borrowed_copy_cannot_be_issued_again(): void
    {
        $this->issueAndGetId(1, 1);

        $this->issue(1, 2)
            ->assertStatus(422)
            ->assertJsonPath('message', 'This copy is not available.');
    }

    public function test_a_borrower_is_limited_to_three_active_loans(): void
    {
        $this->issue(1)->assertCreated();
        $this->issue(2)->assertCreated();
        $this->issue(3)->assertCreated();

        $this->issue(4)
            ->assertStatus(422)
            ->assertJsonPath('message', 'The borrower reached the limit of 3 active loans.');
    }

    public function test_an_inactive_account_cannot_borrow(): void
    {
        User::where('email', 'student1@school.test')->update(['is_active' => false]);

        $this->issue(1)
            ->assertStatus(422)
            ->assertJsonPath('message', 'This account is inactive.');
    }

    public function test_a_student_cannot_issue_books(): void
    {
        $this->asStudent(1)
            ->postJson('/api/loans', ['book_copy_id' => 1, 'user_id' => $this->userId(1)])
            ->assertForbidden();
    }

    /* -------------------------------- returning -------------------------------- */

    public function test_returning_on_time_creates_no_fine(): void
    {
        $loanId = $this->issueAndGetId();

        $this->returnLoan($loanId)->assertOk();

        $this->assertDatabaseCount('fines', 0);
        $this->assertDatabaseHas('loans', ['id' => $loanId, 'status' => 'returned']);
        $this->assertDatabaseHas('book_copies', ['id' => 1, 'status' => 'available']);
    }

    public function test_returning_late_creates_an_overdue_fine(): void
    {
        $loanId = $this->issueAndGetId();
        $this->backdate($loanId, 3);

        $this->returnLoan($loanId)
            ->assertOk()
            ->assertJsonCount(1, 'data.fines');

        $fine = Fine::first();
        $this->assertSame('15.00', $fine->amount);      // 3 days x 5.00
        $this->assertSame('overdue', $fine->reason);
    }

    public function test_unpaid_fines_block_new_loans_until_they_are_paid(): void
    {
        $loanId = $this->issueAndGetId();
        $this->backdate($loanId, 3);
        $this->returnLoan($loanId)->assertOk();

        $this->issue(2)
            ->assertStatus(422)
            ->assertJsonPath('message', 'The borrower has unpaid fines.');

        $this->asLibrarian()->postJson('/api/fines/' . Fine::first()->id . '/pay')->assertOk();
        $this->assertNotNull(Fine::first()->paid_at);

        $this->issue(2)->assertCreated();
    }

    public function test_a_fine_cannot_be_paid_twice(): void
    {
        $loanId = $this->issueAndGetId();
        $this->backdate($loanId, 1);
        $this->returnLoan($loanId)->assertOk();

        $fineId = Fine::first()->id;
        $this->asLibrarian()->postJson("/api/fines/{$fineId}/pay")->assertOk();

        $this->postJson("/api/fines/{$fineId}/pay")
            ->assertStatus(422)
            ->assertJsonPath('message', 'This fine is already paid.');
    }

    public function test_a_damaged_return_adds_a_damage_fine_and_retires_the_copy(): void
    {
        $loanId = $this->issueAndGetId();

        $this->returnLoan($loanId, ['damage_fee' => 50])->assertOk();

        $this->assertDatabaseCount('fines', 1);
        $this->assertSame('damaged', Fine::first()->reason);
        $this->assertSame('50.00', Fine::first()->amount);
        $this->assertDatabaseHas('book_copies', ['id' => 1, 'status' => 'damaged']);
    }

    public function test_a_lost_book_is_charged_and_the_loan_is_closed(): void
    {
        $loanId = $this->issueAndGetId();

        // the replacement fee is required
        $this->asLibrarian()->postJson("/api/loans/{$loanId}/lost", [])->assertStatus(400);

        $this->postJson("/api/loans/{$loanId}/lost", ['replacement_fee' => 300])->assertOk();

        $this->assertDatabaseHas('loans', ['id' => $loanId, 'status' => 'lost']);
        $this->assertNotNull(Loan::find($loanId)->returned_at);
        $this->assertDatabaseHas('book_copies', ['id' => 1, 'status' => 'lost']);
        $this->assertSame('lost', Fine::first()->reason);
        $this->assertSame('300.00', Fine::first()->amount);
    }

    public function test_a_closed_loan_cannot_be_returned_twice(): void
    {
        $loanId = $this->issueAndGetId();

        $this->returnLoan($loanId)->assertOk();

        $this->returnLoan($loanId)
            ->assertStatus(422)
            ->assertJsonPath('message', 'This loan is already closed.');
    }

    /* ------------------------------- reservations ------------------------------- */

    public function test_a_book_cannot_be_reserved_while_a_copy_is_free(): void
    {
        $this->reserve(1)
            ->assertStatus(422)
            ->assertJsonPath('message', 'A copy is available now, so it can be borrowed instead.');
    }

    public function test_a_book_can_be_reserved_when_every_copy_is_out(): void
    {
        $this->takeAllCopies(1);

        $this->reserve(1)->assertCreated();

        $this->assertDatabaseHas('reservations', [
            'book_id' => 1,
            'user_id' => $this->userId(1),
            'status' => 'pending',
        ]);
    }

    public function test_the_same_book_cannot_be_reserved_twice_by_one_person(): void
    {
        $this->takeAllCopies(1);
        $this->reserve(1)->assertCreated();

        $this->reserve(1)
            ->assertStatus(422)
            ->assertJsonPath('message', 'You already have a pending reservation for this book.');
    }

    public function test_the_queue_is_first_come_first_served(): void
    {
        $this->takeAllCopies(1);

        $this->reserve(1, 2)->assertCreated();
        $this->reserve(1, 1)->assertCreated();

        // Student 2 reserved first, whatever the database insert order was.
        Reservation::where('user_id', $this->userId(2))->update(['reserved_at' => now()->subMinutes(5)]);

        $this->asLibrarian()->getJson('/api/books/1/reservations/next')
            ->assertOk()
            ->assertJsonPath('data.user_id', $this->userId(2));
    }

    public function test_only_the_owner_or_a_librarian_can_cancel_a_reservation(): void
    {
        $this->takeAllCopies(1);
        $reservationId = $this->reserve(1, 1)->assertCreated()->json('data.id');

        $this->asStudent(2)->postJson("/api/reservations/{$reservationId}/cancel")
            ->assertForbidden()
            ->assertJsonPath('message', 'This reservation belongs to someone else.');

        $this->asStudent(1)->postJson("/api/reservations/{$reservationId}/cancel")->assertOk();
        $this->assertDatabaseHas('reservations', ['id' => $reservationId, 'status' => 'cancelled']);
    }

    public function test_a_librarian_can_cancel_anyones_reservation(): void
    {
        $this->takeAllCopies(1);
        $reservationId = $this->reserve(1, 1)->assertCreated()->json('data.id');

        $this->asLibrarian()->postJson("/api/reservations/{$reservationId}/cancel")->assertOk();
    }

    public function test_borrowing_the_book_completes_the_borrowers_reservation(): void
    {
        $this->takeAllCopies(1);
        $this->reserve(1, 1)->assertCreated();

        BookCopy::find(1)->update(['status' => 'available']);   // a copy comes back

        $this->issue(1, 1)->assertCreated();

        $this->assertDatabaseHas('reservations', ['book_id' => 1, 'user_id' => $this->userId(1), 'status' => 'fulfilled']);
    }

    public function test_students_only_see_their_own_reservations(): void
    {
        $this->takeAllCopies(1);
        $this->reserve(1, 1)->assertCreated();

        $this->asStudent(1)->getJson('/api/reservations')->assertOk()->assertJsonCount(1, 'data');
        $this->asStudent(2)->getJson('/api/reservations')->assertOk()->assertJsonCount(0, 'data');
        $this->asLibrarian()->getJson('/api/reservations')->assertOk()->assertJsonCount(1, 'data');
    }

    /* --------------------------- lists and reports --------------------------- */

    public function test_a_student_sees_only_their_own_loans(): void
    {
        $this->issueAndGetId(1, 1);

        $this->asStudent(1)->getJson('/api/me/loans')->assertOk()->assertJsonCount(1, 'data');
        $this->asStudent(2)->getJson('/api/me/loans')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_the_outstanding_fines_endpoint_totals_what_someone_owes(): void
    {
        $loanId = $this->issueAndGetId();
        $this->backdate($loanId, 3);
        $this->returnLoan($loanId)->assertOk();

        $response = $this->asLibrarian()
            ->getJson('/api/fines/outstanding/' . $this->userId(1))
            ->assertOk();

        $this->assertEquals(15, $response->json('data.outstanding'));
    }

    public function test_the_overdue_filter_only_lists_late_loans(): void
    {
        $loanId = $this->issueAndGetId();

        $this->getJson('/api/loans?overdue=1')->assertOk()->assertJsonCount(0, 'data');

        $this->backdate($loanId, 2);

        $this->getJson('/api/loans?overdue=1')->assertOk()->assertJsonCount(1, 'data');
    }

    /* -------------------------------- catalogue -------------------------------- */

    public function test_the_book_list_shows_how_many_copies_are_available(): void
    {
        $book = fn() => collect($this->asStudent(1)->getJson('/api/books')->assertOk()->json('data'))
            ->firstWhere('isbn', '9780000000011');

        $this->assertSame(3, $book()['available_copies_count']);

        $this->issue(1)->assertCreated();

        $this->assertSame(2, $book()['available_copies_count']);
    }

    public function test_the_available_filter_hides_books_with_no_free_copy(): void
    {
        $this->asStudent(1)->getJson('/api/books')->assertJsonCount(4, 'data');

        $this->takeAllCopies(1);

        $this->getJson('/api/books?available=1')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_books_can_be_searched_by_title(): void
    {
        $this->asStudent(1)->getJson('/api/books?search=clean')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Clean Code');
    }

    public function test_a_book_with_copies_cannot_be_deleted(): void
    {
        $this->asLibrarian()->deleteJson('/api/books/1')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Remove all copies of this book before deleting it.');
    }

    public function test_a_copy_on_loan_cannot_be_removed_or_edited(): void
    {
        $this->issueAndGetId(1);

        $this->asLibrarian()->deleteJson('/api/book-copies/1')
            ->assertStatus(422)
            ->assertJsonPath('message', 'This copy is on loan.');

        $copy = BookCopy::find(1);
        $this->putJson('/api/book-copies/1', [
            'accession_no' => $copy->accession_no,
            'book_condition' => 'good',
            'status' => 'damaged',
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', "This copy is on loan, so its status can't be changed until it's returned.");
    }

    public function test_a_new_copy_always_starts_available(): void
    {
        $this->asLibrarian()->postJson('/api/books/1/copies', [
            'accession_no' => 'LIB-0001-99',
            'book_condition' => 'new',
            'status' => 'lost',
        ])->assertCreated();

        $this->assertDatabaseHas('book_copies', ['accession_no' => 'LIB-0001-99', 'status' => 'available']);
    }
}