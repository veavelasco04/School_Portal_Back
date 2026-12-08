<?php

namespace Database\Seeders;

use App\Enums\CopyStatus;
use App\Models\Library\Author;
use App\Models\Library\Book;
use App\Models\Library\BookCopy;
use App\Models\Library\Category;
use Illuminate\Database\Seeder;

class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            [
                'isbn' => '9780000000011',
                'title' => 'Computer Networking: A Top-Down Approach',
                'category' => 'Computer Science',
                'publisher' => 'Pearson',
                'year' => 2021,
                'authors' => ['James Kurose', 'Keith Ross'],
                'copies' => 3,
            ],
            [
                'isbn' => '9780000000028',
                'title' => 'Clean Code',
                'category' => 'Computer Science',
                'publisher' => 'Prentice Hall',
                'year' => 2008,
                'authors' => ['Robert C. Martin'],
                'copies' => 2,
            ],
            [
                'isbn' => '9780000000035',
                'title' => 'Discrete Mathematics and Its Applications',
                'category' => 'Mathematics',
                'publisher' => 'McGraw-Hill',
                'year' => 2018,
                'authors' => ['Kenneth Rosen'],
                'copies' => 2,
            ],
            [
                'isbn' => '9780000000042',
                'title' => 'Introduction to Algorithms',
                'category' => 'Computer Science',
                'publisher' => 'MIT Press',
                'year' => 2022,
                'authors' => ['Thomas Cormen', 'Charles Leiserson'],
                'copies' => 2,
            ],
        ];

        foreach ($books as $data) {
            $category = Category::firstOrCreate(['name' => $data['category']]);

            $book = Book::updateOrCreate(
                ['isbn' => $data['isbn']],
                [
                    'category_id' => $category->id,
                    'title' => $data['title'],
                    'publisher' => $data['publisher'],
                    'published_year' => $data['year'],
                ]
            );

            $authorIds = collect($data['authors'])
                ->map(fn($name) => Author::firstOrCreate(['name' => $name])->id);
            $book->authors()->syncWithoutDetaching($authorIds);

            for ($n = 1; $n <= $data['copies']; $n++) {
                BookCopy::updateOrCreate(
                    ['accession_no' => sprintf('LIB-%04d-%02d', $book->id, $n)],
                    ['book_id' => $book->id, 'book_condition' => 'good', 'status' => CopyStatus::Available]
                );
            }
        }
    }
}