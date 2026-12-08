<?php

namespace App\Http\Controllers\Library;

use App\Enums\CopyStatus;
use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Library\BookRequest;
use App\Models\Library\Book;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $books = Book::with(['category:id,name', 'authors:id,name'])
            ->withCount([
                'copies',
                'copies as available_copies_count' => fn($q) => $q->where('status', CopyStatus::Available->value),
            ])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->input('search')) . '%';
                $q->where(fn($w) => $w
                    ->where('title', 'like', $term)
                    ->orWhere('isbn', 'like', $term)
                    ->orWhereHas('authors', fn($a) => $a->where('name', 'like', $term)));
            })
            ->when($request->filled('category_id'), fn($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->boolean('available'), fn($q) => $q->whereHas('copies', fn($c) => $c->where('status', CopyStatus::Available->value)))
            ->orderBy('title')
            ->paginate($this->perPage($request));

        return $this->Paginated($books);
    }

    public function store(BookRequest $request)
    {
        $data = $request->validated();

        $book = DB::transaction(function () use ($data) {
            $book = Book::create(Arr::except($data, 'author_ids'));
            $book->authors()->sync($data['author_ids'] ?? []);

            return $book;
        });

        return $this->Created($book->load(['category', 'authors']), 'Book created!');
    }

    public function show(Book $book)
    {
        return $this->Success($book->load(['category', 'authors', 'copies'])->loadCount([
            'copies',
            'copies as available_copies_count' => fn($q) => $q->where('status', CopyStatus::Available->value),
        ]));
    }

    public function update(BookRequest $request, Book $book)
    {
        $data = $request->validated();

        DB::transaction(function () use ($book, $data) {
            $book->update(Arr::except($data, 'author_ids'));

            if (array_key_exists('author_ids', $data)) {
                $book->authors()->sync($data['author_ids']);
            }
        });

        return $this->Success($book->load(['category', 'authors']), 'Book updated!');
    }

    public function destroy(Book $book)
    {
        if ($book->copies()->exists()) {
            throw new DomainException('Remove all copies of this book before deleting it.');
        }

        $book->delete();

        return $this->Success([], 'Book deleted!');
    }
}