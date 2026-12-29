<?php

namespace App\Http\Controllers\Spa\V1\Library;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Spa\V1\Finance\PagedJson;
use App\Model\Book;
use App\OpenApi\Spa\BookInput;
use App\OpenApi\Spa\BookListResponse;
use App\OpenApi\Spa\BookResponse;
use App\Support\ListQuery;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/** The school library's books: title, author, edition, publisher, how many copies and the price of one. */
class BookController extends Controller
{
    /** Also used by the import. */
    public const RULES = [
        'title' => ['required', 'string', 'max:2048'],
        'author' => ['nullable', 'string', 'max:1024'],
        'edition' => ['nullable', 'string', 'max:1024'],
        'publisher' => ['nullable', 'string', 'max:1024'],
        'description' => ['nullable', 'string', 'max:20000'],
        'qty' => ['required', 'integer', 'min:0', 'max:1000000'],
        'rate' => ['nullable', 'integer', 'min:0', 'max:100000000'],
    ];

    public const MESSAGES = ['title.required' => 'Enter the title.', 'qty.required' => 'Enter how many copies the library has.'];

    use PagedJson;

    #[OA\Operation\Get(path: '/books', operationId: 'listBooks', summary: 'Library books by title', tags: ['Library'])]
    #[OA\Parameter\Query(name: 'search', description: 'Title, author or publisher', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['title', '-title', 'qty', '-qty']))]
    #[OA\Parameter\Query(name: 'filter[copies]', description: '1 with copies, 0 with none left', schema: new OA\Schema(type: 'string', enum: ['1', '0']))]
    #[OA\Parameter\Query(name: 'filter[author]', description: 'One of `authors` in the answer', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[publisher]', description: 'One of `publishers` in the answer', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[price_from]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[price_to]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(BookListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $query = Book::query();
        $filters = ListQuery::filters($request);
        match ($filters['copies'] ?? '') {
            '1' => $query->where('qty', '>', 0),
            '0' => $query->whereRaw('COALESCE(qty, 0) <= 0'),
            default => null,
        };
        ListQuery::applyChoice($query, 'author', $filters['author'] ?? null);
        ListQuery::applyChoice($query, 'publisher', $filters['publisher'] ?? null);
        ListQuery::applyNumbers($query, $filters, 'price', 'rate');
        $page = ListQuery::for($request)->searchable('title', 'author', 'publisher')
            ->sortable(['title' => 'title', 'qty' => 'qty'])->defaultSort('title')->paginate($query);

        return $this->pageJson($page, fn (Book $book) => $this->toApi($book), [
            'copies' => (int) Book::query()->sum('qty'),
            'authors' => ListQuery::choices(Book::query(), 'author'),
            'publishers' => ListQuery::choices(Book::query(), 'publisher'),
        ]);
    }

    #[OA\Operation\Post(path: '/books', operationId: 'addBook', summary: 'Add a book', tags: ['Library'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(BookInput::class))]
    #[OA\Response(response: 201, description: 'Saved', content: new OA\Schema\Ref(BookResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $book = new Book();
        $book->forceFill($this->validated($request) + ['created_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($book)], 201);
    }

    #[OA\Operation\Put(path: '/books/{id}', operationId: 'updateBook', summary: 'Change a book', tags: ['Library'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(BookInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(BookResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $book = Book::query()->findOrFail($id);
        $book->forceFill($this->validated($request) + ['updated_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($book)]);
    }

    private function validated(Request $request): array
    {
        return array_merge(['author' => null, 'edition' => null, 'publisher' => null, 'description' => null, 'rate' => null], $request->validate(self::RULES, self::MESSAGES));
    }

    private function toApi(Book $book): array
    {
        return [
            'id' => $book->id,
            'title' => $book->title,
            'author' => $book->author,
            'edition' => $book->edition,
            'publisher' => $book->publisher,
            'description' => $book->description,
            'qty' => $book->qty === null ? null : (int) $book->qty,
            'rate' => $book->rate === null ? null : Money::toApi($book->rate),
        ];
    }
}
