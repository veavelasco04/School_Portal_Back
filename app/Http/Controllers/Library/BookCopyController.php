<?php

namespace App\Http\Controllers\Library;

use App\Enums\CopyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Library\BookCopyRequest;
use App\Models\Library\Book;
use App\Models\Library\BookCopy;
use DomainException;
use Illuminate\Support\Arr;

class BookCopyController extends Controller
{
    public function index(Book $book)
    {
        return $this->Success($book->copies()
            ->with('activeLoan:id,book_copy_id,user_id,due_date')
            ->orderBy('accession_no')
            ->get());
    }

    // A new copy always starts as available, whatever the request says.
    public function store(BookCopyRequest $request, Book $book)
    {
        $copy = $book->copies()->create([
            ...Arr::except($request->validated(), 'status'),
            'status' => CopyStatus::Available,
        ]);

        return $this->Created($copy, 'Copy added!');
    }

    public function update(BookCopyRequest $request, BookCopy $bookCopy)
    {
        $data = $request->validated();

        if (isset($data['status']) && $bookCopy->status === CopyStatus::Borrowed) {
            throw new DomainException("This copy is on loan, so its status can't be changed until it's returned.");
        }

        $bookCopy->update($data);

        return $this->Success($bookCopy, 'Copy updated!');
    }

    public function destroy(BookCopy $bookCopy)
    {
        if ($bookCopy->activeLoan()->exists()) {
            throw new DomainException('This copy is on loan.');
        }

        $bookCopy->delete();   // soft delete, so past loans keep their history

        return $this->Success([], 'Copy removed!');
    }
}