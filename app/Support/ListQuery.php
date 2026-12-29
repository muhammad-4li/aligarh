<?php

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The one way list endpoints read search, sort, filters and paging from the query string:
 *
 *   ?search=ali&sort=-date_of_admission&filter[class_id]=3&filter[gender]=Male,Female&page=2&per_page=25
 *
 * Only whitelisted columns can be searched, sorted or filtered, so the query string can
 * never reach other columns. "-" before a sort column means descending.
 */
final class ListQuery
{
    public const DEFAULT_PER_PAGE = 25;
    public const MAX_PER_PAGE = 100;

    /**
     * @param  array<int, string>  $searchable  columns matched with LIKE %term%
     * @param  array<string, string>|array<int, string>  $sortable  sort key => column (or list of columns)
     * @param  array<string, string>|array<int, string>  $filterable  query key => column (or list of columns)
     */
    public function __construct(
        private Request $request,
        private array $searchable = [],
        private array $sortable = [],
        private array $filterable = [],
        private string $defaultSort = '-id',
        private ?string $dateColumn = null,
    ) {}

    public static function for(Request $request): self
    {
        return new self($request);
    }

    public function searchable(string ...$columns): self
    {
        $this->searchable = $columns;

        return $this;
    }

    /**
     * Columns the list can be sorted by: ->sortable('name', 'gr_no') or, when the column needs a
     * table name, ->sortable(['name' => 'students.name', 'class' => 'classes.numeric_name']).
     */
    public function sortable(string|array ...$columns): self
    {
        $this->sortable = count($columns) === 1 && is_array($columns[0]) ? $columns[0] : $columns;

        return $this;
    }

    /** @param  array<string, string>|array<int, string>  $filters */
    public function filterable(array $filters): self
    {
        $this->filterable = $filters;

        return $this;
    }

    /** filter[from] and filter[to] (YYYY-MM-DD, both days included) limit the list by this date column. */
    public function datedBy(string $column): self
    {
        $this->dateColumn = $column;

        return $this;
    }

    /**
     * Keeps rows whose date column is from filter[from] to filter[to], both days included. Anything
     * that is not a real YYYY-MM-DD date is ignored, so a bad link shows the whole list, not an error.
     *
     * @param  array<string, mixed>  $filters
     */
    public static function applyDates(EloquentBuilder $query, array $filters, string $column): EloquentBuilder
    {
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            $value = $filters[$key] ?? null;
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))) {
                $query->whereDate($column, $operator, $value);
            }
        }

        return $query;
    }

    /**
     * The request's filters as trimmed text, for those a list applies itself. Anything that is not a
     * plain value becomes ''.
     *
     * @return array<string, string>
     */
    public static function filters(Request $request): array
    {
        return array_map(fn ($value) => is_scalar($value) ? trim((string) $value) : '', (array) $request->query('filter', []));
    }

    /**
     * Keeps rows whose number is from filter[<name>_from] to filter[<name>_to], both included.
     *
     * @param  array<string, string>  $filters
     */
    public static function applyNumbers(EloquentBuilder $query, array $filters, string $name, string $column): EloquentBuilder
    {
        foreach (["{$name}_from" => '>=', "{$name}_to" => '<='] as $key => $operator) {
            if (preg_match('/^\d{1,10}$/', $filters[$key] ?? '')) {
                $query->where($column, $operator, (int) $filters[$key]);
            }
        }

        return $query;
    }

    /** Keeps rows where this text column is empty. */
    public static function applyMissing(EloquentBuilder $query, string $column): EloquentBuilder
    {
        return $query->where(fn ($inner) => $inner->whereNull($column)->orWhere($column, ''));
    }

    /** The different texts in a column (job titles, authors…), for a filter's choices. $column comes from code, never from the request. */
    public static function choices(EloquentBuilder $query, string $column): Collection
    {
        $text = DB::raw("TRIM({$column}) as choice");

        return $query->toBase()->select($text)->whereNotNull($column)->whereRaw("TRIM({$column}) <> ''")
            ->distinct()->orderBy('choice')->pluck('choice');
    }

    /** Keeps rows with exactly this text, one of choices(). Commas are part of the text. */
    public static function applyChoice(EloquentBuilder $query, string $column, ?string $choice): EloquentBuilder
    {
        return ($choice ?? '') === '' ? $query : $query->whereRaw("TRIM({$column}) = ?", [$choice]);
    }

    public function defaultSort(string $sort): self
    {
        $this->defaultSort = $sort;

        return $this;
    }

    public function apply(EloquentBuilder $query): EloquentBuilder
    {
        // 100 characters is plenty for a name or number; a longer "search" is only load on the database.
        $search = $this->request->query('search', '');
        $term = mb_substr(trim(is_string($search) ? $search : ''), 0, 100);
        if ($term !== '' && $this->searchable) {
            // A phone is found however it was saved or is typed: 0300-1234567, 03001234567 or 3001234567.
            $phone = preg_match('/^[\d\s()+\-]+$/', $term) ? (string) preg_replace('/^0+/', '', Phone::core($term)) : '';
            $query->where(function ($inner) use ($term, $phone) {
                foreach ($this->searchable as $column) {
                    $inner->orWhere($column, 'like', '%' . addcslashes($term, '%_\\') . '%');
                    if (strlen($phone) >= 3 && str_ends_with($column, 'phone')) {
                        // $column comes from code (searchable()), never from the request.
                        $inner->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE({$column}, '-', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$phone}%"]);
                    }
                }
            });
        }

        foreach ((array) $this->request->query('filter', []) as $key => $value) {
            $column = $this->filterColumn((string) $key);
            if ($column === null || $value === null || $value === '') {
                continue;
            }
            // Only plain values: filter[x][][]=... used to reach the database as an array and fail with an error.
            $values = array_values(array_filter(is_array($value) ? $value : explode(',', (string) $value), 'is_scalar'));
            if ($values === []) {
                continue;
            }
            count($values) > 1 ? $query->whereIn($column, $values) : $query->where($column, $values[0]);
        }

        if ($this->dateColumn !== null) {
            self::applyDates($query, (array) $this->request->query('filter', []), $this->dateColumn);
        }

        [$column, $direction] = $this->sort();
        if ($column !== null) {
            $query->orderBy($column, $direction);
        }

        return $query;
    }

    public function paginate(EloquentBuilder $query): LengthAwarePaginator
    {
        $perPage = (int) (is_scalar($raw = $this->request->query('per_page', self::DEFAULT_PER_PAGE)) ? $raw : self::DEFAULT_PER_PAGE);
        $perPage = max(1, min(self::MAX_PER_PAGE, $perPage));

        $page = max(1, (int) (is_scalar($raw = $this->request->query('page', 1)) ? $raw : 1));

        // Page, path and links come from this request (not the global one), so the
        // helper works the same in controllers, jobs and tests.
        return $this->apply($query)
            ->paginate($perPage, ['*'], 'page', $page)
            ->withPath($this->request->url())
            ->appends($this->request->except('page'));
    }

    /** @return array{0: ?string, 1: string} */
    private function sort(): array
    {
        $sort = $this->request->query('sort', $this->defaultSort);
        $sort = is_string($sort) ? $sort : $this->defaultSort;
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = $this->sortColumn(ltrim($sort, '-'));

        if ($column === null) {
            $direction = str_starts_with($this->defaultSort, '-') ? 'desc' : 'asc';
            $column = $this->sortColumn(ltrim($this->defaultSort, '-')) ?? (ltrim($this->defaultSort, '-') ?: null);
        }

        return [$column, $direction];
    }

    private function sortColumn(string $key): ?string
    {
        if ($key === '') {
            return null;
        }
        if (array_key_exists($key, $this->sortable) && is_string($this->sortable[$key])) {
            return $this->sortable[$key];
        }

        return in_array($key, $this->sortable, true) ? $key : null;
    }

    private function filterColumn(string $key): ?string
    {
        if (array_key_exists($key, $this->filterable) && is_string($this->filterable[$key])) {
            return $this->filterable[$key];
        }

        return in_array($key, $this->filterable, true) ? $key : null;
    }
}
