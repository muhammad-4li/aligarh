<?php

namespace Tests\Feature\Spa;

use App\Model\Student;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Tests\TenantTestCase;

/** Search, sort, filter and paging for list endpoints (demo school has 4 students). */
class ListQueryTest extends TenantTestCase
{
    private function names(array $query, ?ListQuery $list = null): array
    {
        $list ??= ListQuery::for(Request::create('/', 'GET', $query))
            ->searchable('name', 'gr_no')
            ->sortable('name', 'gr_no', 'id')
            ->filterable(['class_id', 'gender', 'class' => 'class_id'])
            ->defaultSort('name');

        return $list->apply(Student::query())->pluck('name')->all();
    }

    public function test_search_matches_any_searchable_column(): void
    {
        $this->assertSame(['Hamza Hussain', 'Zainab Hussain'], $this->names(['search' => 'hussain']));
        $this->assertSame(['Sara Tariq'], $this->names(['search' => 'GR-102']));
    }

    public function test_search_treats_wildcards_as_plain_text(): void
    {
        $this->assertSame([], $this->names(['search' => '%']));
    }

    public function test_sort_ascending_and_descending(): void
    {
        $this->assertSame(['Ali Tariq', 'Hamza Hussain', 'Sara Tariq', 'Zainab Hussain'], $this->names([]));
        $this->assertSame(['GR-104', 'GR-103', 'GR-102', 'GR-101'],
            ListQuery::for(Request::create('/', 'GET', ['sort' => '-gr_no']))->sortable('gr_no')
                ->apply(Student::query())->pluck('gr_no')->all());
    }

    public function test_unknown_sort_column_falls_back_to_the_default(): void
    {
        $this->assertSame($this->names([]), $this->names(['sort' => 'password']));
    }

    public function test_filters_by_single_and_several_values_and_by_alias(): void
    {
        $this->assertSame(['Ali Tariq', 'Hamza Hussain'], $this->names(['filter' => ['class_id' => '1']]));
        $this->assertSame(['Ali Tariq', 'Hamza Hussain'], $this->names(['filter' => ['class' => '1']]));
        $this->assertSame(['Sara Tariq', 'Zainab Hussain'], $this->names(['filter' => ['gender' => 'Female']]));
        $this->assertCount(4, $this->names(['filter' => ['class_id' => '1,2']]));
    }

    public function test_filters_that_are_not_whitelisted_are_ignored(): void
    {
        $this->assertCount(4, $this->names(['filter' => ['user_id' => '999', 'class_id' => '']]));
    }

    public function test_paginate_caps_the_page_size_and_keeps_the_query_string(): void
    {
        $page = ListQuery::for(Request::create('/students', 'GET', ['per_page' => '1000', 'search' => 'a']))
            ->searchable('name')->sortable('name')->defaultSort('name')
            ->paginate(Student::query());

        $this->assertSame(ListQuery::MAX_PER_PAGE, $page->perPage());

        $small = ListQuery::for(Request::create('/students', 'GET', ['per_page' => '2', 'search' => 'a']))
            ->searchable('name')->sortable('name')->defaultSort('name')
            ->paginate(Student::query());

        $this->assertSame(4, $small->total());
        $this->assertSame(2, $small->lastPage());
        $this->assertStringContainsString('search=a', $small->nextPageUrl());
    }

    public function test_a_date_range_keeps_both_days_and_ignores_dates_that_are_not_real(): void
    {
        $dated = fn (array $filters) => ListQuery::for(Request::create('/', 'GET', ['filter' => $filters]))
            ->datedBy('date_of_admission')->defaultSort('name')->apply(Student::query())->count();
        $all = Student::query()->count();
        $first = Student::query()->min('date_of_admission');
        $last = Student::query()->max('date_of_admission');

        $this->assertSame($all, $dated(['from' => substr($first, 0, 10), 'to' => substr($last, 0, 10)]));
        $this->assertSame(0, $dated(['to' => '1990-01-01']));
        $this->assertSame($all, $dated(['from' => '2025-02-30', 'to' => 'yesterday']));
    }
}
