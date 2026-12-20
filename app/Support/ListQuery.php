<?php

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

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
     * @param  array<int, string>  $sortable
     * @param  array<string, string>|array<int, string>  $filterable  query key => column (or list of columns)
     */
    public function __construct(
        private Request $request,
        private array $searchable = [],
        private array $sortable = [],
        private array $filterable = [],
        private string $defaultSort = '-id',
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

    public function sortable(string ...$columns): self
    {
        $this->sortable = $columns;

        return $this;
    }

    /** @param  array<string, string>|array<int, string>  $filters */
    public function filterable(array $filters): self
    {
        $this->filterable = $filters;

        return $this;
    }

    public function defaultSort(string $sort): self
    {
        $this->defaultSort = $sort;

        return $this;
    }

    public function apply(EloquentBuilder $query): EloquentBuilder
    {
        $term = trim((string) $this->request->query('search', ''));
        if ($term !== '' && $this->searchable) {
            $query->where(function ($inner) use ($term) {
                foreach ($this->searchable as $column) {
                    $inner->orWhere($column, 'like', '%' . addcslashes($term, '%_\\') . '%');
                }
            });
        }

        foreach ((array) $this->request->query('filter', []) as $key => $value) {
            $column = $this->filterColumn((string) $key);
            if ($column === null || $value === null || $value === '') {
                continue;
            }
            $values = is_array($value) ? $value : explode(',', (string) $value);
            count($values) > 1 ? $query->whereIn($column, $values) : $query->where($column, $values[0]);
        }

        [$column, $direction] = $this->sort();
        if ($column !== null) {
            $query->orderBy($column, $direction);
        }

        return $query;
    }

    public function paginate(EloquentBuilder $query): LengthAwarePaginator
    {
        $perPage = (int) $this->request->query('per_page', self::DEFAULT_PER_PAGE);
        $perPage = max(1, min(self::MAX_PER_PAGE, $perPage));

        $page = max(1, (int) $this->request->query('page', 1));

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
        $sort = (string) $this->request->query('sort', $this->defaultSort);
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, $this->sortable, true)) {
            $column = ltrim($this->defaultSort, '-');
            $direction = str_starts_with($this->defaultSort, '-') ? 'desc' : 'asc';
        }

        return [$column === '' ? null : $column, $direction];
    }

    private function filterColumn(string $key): ?string
    {
        if (array_key_exists($key, $this->filterable) && is_string($this->filterable[$key])) {
            return $this->filterable[$key];
        }

        return in_array($key, $this->filterable, true) ? $key : null;
    }
}
