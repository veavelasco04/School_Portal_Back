<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Library\AuthorRequest;
use App\Models\Library\Author;
use DomainException;
use Illuminate\Http\Request;

class AuthorController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $authors = Author::withCount('books')
            ->when($request->filled('search'), fn($q) => $q->where('name', 'like', '%' . trim($request->input('search')) . '%'))
            ->orderBy('name')
            ->paginate($this->perPage($request));

        return $this->Paginated($authors);
    }

    public function store(AuthorRequest $request)
    {
        return $this->Created(Author::create(['name' => trim($request->validated()['name'])]), 'Author created!');
    }

    public function show(Author $author)
    {
        return $this->Success($author->load('books:id,title'));
    }

    public function update(AuthorRequest $request, Author $author)
    {
        $author->update(['name' => trim($request->validated()['name'])]);

        return $this->Success($author, 'Author updated!');
    }

    public function destroy(Author $author)
    {
        if ($author->books()->exists()) {
            throw new DomainException('This author still has books.');
        }

        $author->delete();

        return $this->Success([], 'Author deleted!');
    }
}