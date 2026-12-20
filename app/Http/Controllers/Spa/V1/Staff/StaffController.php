<?php

namespace App\Http\Controllers\Spa\V1\Staff;

use App\Http\Controllers\Controller;
use App\Support\Dates;
use App\Support\ListQuery;
use App\Support\Money;
use App\Support\ResizedJpeg;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** "teachers" or "employees", used in photo addresses. */
    abstract protected function path(): string;

    abstract protected function photoColumn(): string;

    abstract protected function photoUrlColumn(): string;

    /** Extra or changed rules for this kind of staff. */
    abstract protected function rules(?Model $person): array;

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
            ->paginate($this->baseQuery()->with('user:id,foreign_id,user_type,active'));

        $page->getCollection()->transform(fn ($person) => $this->toApi($person, false));

        return response()->json([
            'data' => $page->items(),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(),
                'total' => $page->total(), 'from' => $page->firstItem(), 'to' => $page->lastItem(),
            ],
        ]);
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
    protected function createDefaults(): array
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
        $person = $this->find($id);
        $dir = $person->{$this->photoColumn()};
        abort_unless($dir && Storage::exists($dir), 404);

        return response(Storage::get($dir), 200, [
            'Content-Type' => Storage::mimeType($dir) ?: 'image/jpeg',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function uploadPhoto(Request $request, int $id): JsonResponse
    {
        $person = $this->find($id);
        $this->guardEditable($request, $person);
        $request->validate(['photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192']], [
            'photo.mimes' => 'Choose a JPG, PNG or WebP picture.',
            'photo.max' => 'The picture must be 8 MB or smaller.',
        ]);

        try {
            $jpeg = ResizedJpeg::from($request->file('photo'));
        } catch (RuntimeException $failure) {
            throw ValidationException::withMessages(['photo' => $failure->getMessage()]);
        }

        $this->deletePhotoFile($person);
        $legacy = $this->legacyFolder();
        $path = "{$legacy}/{$person->id}.jpg";
        Storage::put($path, $jpeg);
        $person->forceFill([$this->photoColumn() => $path, $this->photoUrlColumn() => "{$legacy}/image/{$person->id}"])->save();

        return response()->json(['data' => $this->toApi($person->refresh(), true)]);
    }

    public function removePhoto(Request $request, int $id): JsonResponse
    {
        $person = $this->find($id);
        $this->guardEditable($request, $person);
        $this->deletePhotoFile($person);
        $person->forceFill([$this->photoColumn() => $this->emptyPhotoValue(), $this->photoUrlColumn() => $this->emptyPhotoValue()])->save();

        return response()->json(['data' => $this->toApi($person->refresh(), true)]);
    }

    /** The folder and address the classic screens use ("teacher", "employee"). */
    abstract protected function legacyFolder(): string;

    protected function emptyPhotoValue(): ?string
    {
        return null;
    }

    private function deletePhotoFile(Model $person): void
    {
        $dir = $person->{$this->photoColumn()};
        if ($dir && Storage::exists($dir)) {
            Storage::delete($dir);
        }
    }

    protected function find(int $id): Model
    {
        return $this->baseQuery()->with('user:id,foreign_id,user_type,active,email')->findOrFail($id);
    }

    private function validated(Request $request, ?Model $person): array
    {
        $table = (new ($this->model()))->getTable();
        $rules = $this->rules($person) + [
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'address' => ['nullable', 'string', 'max:1024'],
            'salary' => ['required', 'integer', 'min:0', 'max:100000000'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'date_of_joining' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'id_card' => ['nullable', 'string', 'max:255', Rule::unique($table, 'id_card')->ignore($person?->getKey())],
        ];

        $data = $request->validate($rules, [
            'id_card.unique' => 'Someone else already has this ID card number.',
            'salary.required' => 'Enter the monthly salary (0 if none).',
            'date_of_joining.before_or_equal' => 'The joining date cannot be in the future.',
        ]);

        return collect(array_keys($rules))->mapWithKeys(fn ($key) => [$key => $data[$key] ?? null])->all();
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
        ] + $this->extra($person);

        if ($full) {
            $data += [
                'religion' => $person->religion ?: null,
                'qualification' => $person->qualification ?: null,
                'address' => $person->address ?: null,
                'salary' => Money::toApi((int) $person->salary),
                'date_of_birth' => Dates::iso($person->getRawOriginal('date_of_birth')),
                'id_card' => $person->id_card ?: null,
                'login_active' => $person->user ? (bool) $person->user->active : null,
            ];
        }

        return $data;
    }
}
