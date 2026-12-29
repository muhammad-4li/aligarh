<?php

namespace App\Http\Controllers\Spa\V1\Staff;

use App\Rules\IdCardNumber;
use App\Rules\PhoneNumber;
use App\Http\Controllers\Controller;
use App\Services\Files\Images;
use App\Services\Files\Photos;
use App\Support\Dates;
use App\Support\ListQuery;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Teachers and employees share one shape: personal details, job, salary, ID card number and photo.
 * Each subclass names its table, columns and rules.
 */
abstract class StaffController extends Controller
{
    public const MESSAGES = [
        'id_card.unique' => 'Someone else already has this ID card number.',
        'salary.required' => 'Enter the monthly salary (0 if none).',
        'date_of_joining.before_or_equal' => 'The joining date cannot be in the future.',
    ];

    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** "teachers" or "employees", used in photo addresses. */
    abstract protected function path(): string;

    abstract protected function photoColumn(): string;

    abstract protected function photoUrlColumn(): string;

    /** Extra or changed rules for this kind of staff. */
    abstract protected function rules(?Model $person): array;

    /** The column with their job: a teacher's subject, an employee's role. */
    abstract protected function jobColumn(): string;

    /** Fields only this kind of staff has, for the API. */
    abstract protected function extra(Model $person): array;

    protected function baseQuery(): Builder
    {
        return ($this->model())::query();
    }

    public function index(Request $request): JsonResponse
    {
        $table = (new ($this->model()))->getTable();
        $page = ListQuery::for($request)
            ->searchable(...array_map(fn ($c) => "{$table}.{$c}", $this->searchColumns()))
            ->sortable(['name' => "{$table}.name", 'date_of_joining' => "{$table}.date_of_joining"])
            ->defaultSort('name')
            ->paginate($this->narrow($this->baseQuery()->with('user:id,foreign_id,user_type,active'), ListQuery::filters($request)));

        $page->getCollection()->transform(fn ($person) => $this->toApi($person, false));

        return response()->json([
            'data' => $page->items(),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(),
                'total' => $page->total(), 'from' => $page->firstItem(), 'to' => $page->lastItem(),
            ],
            'jobs' => ListQuery::choices($this->baseQuery(), "{$table}.{$this->jobColumn()}"),
        ]);
    }

    /** @param array<string, string> $filters */
    protected function narrow(Builder $query, array $filters): Builder
    {
        $table = $query->getModel()->getTable();
        if (in_array($filters['gender'] ?? '', ['Male', 'Female'], true)) {
            $query->where("{$table}.gender", $filters['gender']);
        }
        match ($filters['login'] ?? '') {
            '1' => $query->whereHas('user'),
            '0' => $query->whereDoesntHave('user'),
            default => null,
        };
        if (($filters['missing'] ?? '') === 'phone') {
            ListQuery::applyMissing($query, "{$table}.phone");
        }
        ListQuery::applyChoice($query, "{$table}.{$this->jobColumn()}", $filters['job'] ?? null);
        ListQuery::applyDates($query, ['from' => $filters['joined_from'] ?? null, 'to' => $filters['joined_to'] ?? null], "{$table}.date_of_joining");

        return $query;
    }

    /** @return list<string> */
    protected function searchColumns(): array
    {
        return ['name', 'phone', 'email', 'id_card'];
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => $this->toApi($this->find($id), true)]);
    }

    public function store(Request $request): JsonResponse
    {
        $person = new ($this->model());
        $person->forceFill($this->validated($request, null) + ['created_by' => $request->user()->id] + $this->createDefaults())->save();

        return response()->json(['data' => $this->toApi($person->refresh(), true)], 201);
    }

    /** Values a new row needs that the form does not ask for. */
    public function createDefaults(): array
    {
        return [];
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $person = $this->find($id);
        $this->guardEditable($request, $person);
        $person->forceFill($this->validated($request, $person) + ['updated_by' => $request->user()->id])->save();
        $this->syncLogin($person);

        return response()->json(['data' => $this->toApi($person->refresh(), true)]);
    }

    protected function guardEditable(Request $request, Model $person): void {}

    public function photo(int $id): Response
    {
        return app(Photos::class)->response($this->find($id)->{$this->photoColumn()});
    }

    public function uploadPhoto(Request $request, int $id): JsonResponse
    {
        $person = $this->find($id);
        $this->guardEditable($request, $person);
        $request->validate(['photo' => Images::rules('photo')], Images::messages('photo', 'photo'));

        try {
            $legacy = $this->legacyFolder();
            app(Photos::class)->replace($person, $this->photoColumn(), $this->photoUrlColumn(), "{$legacy}/image/{$person->id}", $request->file('photo'), "{$legacy}s");
        } catch (RuntimeException $failure) {
            throw ValidationException::withMessages(['photo' => $failure->getMessage()]);
        }

        return response()->json(['data' => $this->toApi($person->refresh(), true)]);
    }

    public function removePhoto(Request $request, int $id): JsonResponse
    {
        $person = $this->find($id);
        $this->guardEditable($request, $person);
        $old = $person->{$this->photoColumn()};
        $person->forceFill([$this->photoColumn() => $this->emptyPhotoValue(), $this->photoUrlColumn() => $this->emptyPhotoValue()])->save();
        app(Photos::class)->delete($old);

        return response()->json(['data' => $this->toApi($person->refresh(), true)]);
    }

    /** The folder and address the classic screens use ("teacher", "employee"). */
    abstract protected function legacyFolder(): string;

    protected function emptyPhotoValue(): ?string
    {
        return null;
    }

    protected function find(int $id): Model
    {
        return $this->baseQuery()->with('user:id,foreign_id,user_type,active,email')->findOrFail($id);
    }

    private function validated(Request $request, ?Model $person): array
    {
        $rules = $this->fieldRules($person);
        $data = $request->validate($rules, self::MESSAGES);

        return collect(array_keys($rules))->mapWithKeys(fn ($key) => [$key => $data[$key] ?? null])->all();
    }

    /** What the form checks; also used by the import. */
    public function fieldRules(?Model $person = null): array
    {
        $table = (new ($this->model()))->getTable();

        return $this->rules($person) + [
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64', new PhoneNumber()],
            'address' => ['nullable', 'string', 'max:1024'],
            'salary' => ['required', 'integer', 'min:0', 'max:100000000'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'date_of_joining' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'id_card' => ['nullable', 'string', 'max:255', new IdCardNumber(), Rule::unique($table, 'id_card')->ignore($person?->getKey())],
        ];
    }

    /** The login (if any) keeps the same email and phone, as in the classic screens. */
    private function syncLogin(Model $person): void
    {
        if ($person->user) {
            $person->user->forceFill(['email' => $person->email, 'contact_no' => $person->phone])->save();
        }
    }

    protected function toApi(Model $person, bool $full): array
    {
        $data = [
            'id' => $person->getKey(),
            'name' => $person->name,
            'gender' => $person->gender,
            'phone' => $person->phone ?: null,
            'email' => $person->email ?: null,
            'date_of_joining' => Dates::iso($person->getRawOriginal('date_of_joining')),
            'photo_url' => $person->{$this->photoColumn()} ? url("spa-api/v1/{$this->path()}/{$person->getKey()}/photo") : null,
            'has_login' => (bool) $person->user,
            'login_active' => $person->user ? (bool) $person->user->active : null,
            'address' => $person->address ?: null,
            'id_card' => $person->id_card ?: null,
        ] + $this->extra($person);

        if ($full) {
            $data += [
                'religion' => $person->religion ?: null,
                'salary' => Money::toApi((int) $person->salary),
                'date_of_birth' => Dates::iso($person->getRawOriginal('date_of_birth')),
            ];
        }

        return $data;
    }
}
