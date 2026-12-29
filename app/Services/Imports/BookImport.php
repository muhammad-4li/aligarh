<?php

namespace App\Services\Imports;

use App\Http\Controllers\Spa\V1\Library\BookController;
use App\Model\Book;

/** Library books, with the rules of the "Add a book" form. */
class BookImport extends ListImport
{
    public function permission(): string { return 'library.add'; }

    protected function model(): string { return Book::class; }

    protected function words(): array { return ['book', 'books']; }

    protected function sameBy(): array { return ['title', 'author', 'edition']; }

    protected function rules(): array { return BookController::RULES; }

    protected function messages(): array { return BookController::MESSAGES; }

    public function columns(): array
    {
        return [
            self::column('title', 'Title', true, example: 'Oxford English 5'),
            self::column('qty', 'Copies', true, 'number', example: '12'),
            self::column('author', 'Author', example: 'Alison Rose'),
            self::column('publisher', 'Publisher', example: 'Oxford'),
            self::column('edition', 'Edition', example: '3rd'),
            self::column('rate', 'Price', kind: 'number', hint: 'Of one copy.', example: '650'),
            self::column('description', 'Description'),
        ];
    }

    protected function used(array $ids): array
    {
        return self::pointedAt('book_id', $ids)->all();
    }
}
