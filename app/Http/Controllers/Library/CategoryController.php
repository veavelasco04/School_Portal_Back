<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Http\Requests\Library\CategoryRequest;
use App\Models\Library\Category;
use DomainException;

class CategoryController extends Controller
{
    public function index()
    {
        return $this->Success(Category::withCount('books')->orderBy('name')->get());
    }

    public function store(CategoryRequest $request)
    {
        return $this->Created(Category::create($request->validated()), 'Category created!');
    }

    public function show(Category $category)
    {
        return $this->Success($category->loadCount('books'));
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return $this->Success($category, 'Category updated!');
    }

    public function destroy(Category $category)
    {
        if ($category->books()->exists()) {
            throw new DomainException('This category still has books.');
        }

        $category->delete();

        return $this->Success([], 'Category deleted!');
    }
}