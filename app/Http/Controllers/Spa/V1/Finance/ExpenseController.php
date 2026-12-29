<?php

namespace App\Http\Controllers\Spa\V1\Finance;

use App\Http\Controllers\Controller;
use App\Model\Expense;
use App\OpenApi\Spa\ExpenseInput;
use App\OpenApi\Spa\ExpenseListResponse;
use App\OpenApi\Spa\ExpenseResponse;
use App\OpenApi\Spa\ExpenseSummaryResponse;
use App\Support\ListQuery;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/**
 * The school's expenses: salaries, bills, maintenance and others. Types are saved as the classic form
 * saves them ("Salary", "Bills", ...) and matched without regard to case, as older rows may be lower case.
 */
class ExpenseController extends Controller
{
    use PagedJson;

    public const TYPES = ['Salary', 'Bills', 'Maintenance', 'Others'];

    public const MESSAGES = ['type.in' => 'Choose salary, bills, maintenance or others.', 'amount.min' => 'Enter the amount.'];

    #[OA\Operation\Get(path: '/expenses', operationId: 'listExpenses', summary: 'Expenses, newest first', tags: ['Finance'])]
    #[OA\Parameter\Query(name: 'search', description: 'Words in the description', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['date', '-date', 'amount', '-amount']))]
    #[OA\Parameter\Query(name: 'filter[type]', schema: new OA\Schema(type: 'string', enum: self::TYPES))]
    #[OA\Parameter\Query(name: 'filter[from]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[to]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[amount_from]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[amount_to]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ExpenseListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $filters = ['search' => is_string($search = $request->query('search')) ? $search : ''] + ListQuery::filters($request);
        $query = $this->filtered(Expense::query(), $filters);
        $request->query->set('filter', []);
        $request->query->set('search', null);
        $page = ListQuery::for($request)->sortable(['date' => 'date', 'amount' => 'amount'])->defaultSort('-date')->paginate(clone $query);

        return $this->pageJson($page, fn (Expense $expense) => $this->toApi($expense), ['total_amount' => Money::toApi((clone $query)->sum('amount'))]);
    }

    #[OA\Operation\Get(path: '/expenses/summary', operationId: 'expenseSummary', summary: 'Expenses between two dates, by type', tags: ['Finance'])]
    #[OA\Parameter\Query(name: 'from', required: true, schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', required: true, schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'type', schema: new OA\Schema(type: 'string', enum: self::TYPES))]
    #[OA\Parameter\Query(name: 'search', description: 'Words in the description', schema: new OA\Schema(type: 'string'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ExpenseSummaryResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function summary(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'type' => ['nullable', 'in:' . implode(',', self::TYPES)],
            'search' => ['nullable', 'string', 'max:255'],
        ], ['to.after_or_equal' => 'The last day is before the first day.']);

        $query = $this->filtered(Expense::query(), ['from' => $data['from'], 'to' => $data['to'], 'type' => $data['type'] ?? null, 'search' => $data['search'] ?? null]);
        $sums = (clone $query)->selectRaw('LOWER(type) as kind, SUM(amount) as total, COUNT(*) as count')->groupByRaw('LOWER(type)')->get()->keyBy('kind');

        return response()->json(['data' => [
            'from' => $data['from'],
            'to' => $data['to'],
            'by_type' => collect(self::TYPES)->map(fn (string $type) => [
                'type' => $type,
                'amount' => Money::toApi($sums[strtolower($type)]->total ?? 0),
                'count' => (int) ($sums[strtolower($type)]->count ?? 0),
            ])->values(),
            'total' => Money::toApi($sums->sum('total')),
            'count' => (int) $sums->sum('count'),
        ]]);
    }

    #[OA\Operation\Post(path: '/expenses', operationId: 'addExpense', summary: 'Record an expense', tags: ['Finance'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ExpenseInput::class))]
    #[OA\Response(response: 201, description: 'Saved', content: new OA\Schema\Ref(ExpenseResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $expense = new Expense();
        $expense->forceFill($this->validated($request) + ['created_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($expense->fresh())], 201);
    }

    #[OA\Operation\Put(path: '/expenses/{id}', operationId: 'updateExpense', summary: 'Change an expense', tags: ['Finance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ExpenseInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(ExpenseResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $expense = Expense::query()->findOrFail($id);
        $expense->forceFill($this->validated($request) + ['updated_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($expense->fresh())]);
    }

    /** Also used by the import. */
    public static function rules(): array
    {
        return [
            'type' => ['required', 'in:' . implode(',', self::TYPES)],
            'description' => ['required', 'string', 'max:2048'],
            'amount' => ['required', 'integer', 'min:1', 'max:2000000000'],
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate(self::rules(), self::MESSAGES);
    }

    private function filtered(Builder $query, array $filters): Builder
    {
        ListQuery::applyDates($query, $filters, 'date');
        ListQuery::applyNumbers($query, $filters, 'amount', 'amount');

        return $query
            ->when(! empty($filters['type']), fn ($q) => $q->whereRaw('LOWER(type) = ?', [strtolower((string) $filters['type'])]))
            ->when(trim((string) ($filters['search'] ?? '')) !== '', fn ($q) => $q->where('description', 'like', '%' . addcslashes(trim((string) $filters['search']), '%_\\') . '%'));
    }

    private function toApi(Expense $expense): array
    {
        $type = collect(self::TYPES)->first(fn (string $type) => strcasecmp($type, (string) $expense->type) === 0) ?? (string) $expense->type;

        return [
            'id' => $expense->id,
            'type' => $type,
            'description' => $expense->description,
            'amount' => Money::toApi($expense->amount),
            'date' => $expense->getRawOriginal('date'),
        ];
    }
}
