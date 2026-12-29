<?php

namespace Tests\Feature\Spa;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** Staff, books, items and expenses from a file. */
class ListImportApiTest extends TenantTestCase
{
    private const GOOD = [
        'teachers' => ['teacher.add', 'teachers', ['Name' => 'Nadia Karim', 'Gender' => 'F', 'Qualification' => 'MA', 'Monthly salary' => '45,000', 'ID card number' => '35201-7654321-1', 'Phone' => '3001112223', 'Joining date' => '01/04/2020']],
        'employees' => ['employee.add', 'employees', ['Name' => 'Imran Ali', 'Gender' => 'Male', 'Job' => 'Accountant', 'Religion' => 'Islam', 'Monthly salary' => '0', 'ID card number' => '35201-7654322-1']],
        'books' => ['library.add', 'books', ['Title' => 'Oxford English 5', 'Copies' => '12', 'Price' => 'Rs 650']],
        'items' => ['items.add', 'items', ['Name' => 'White chalk', 'Category' => 'Stationery', 'Quantity' => '', 'Low when at' => '10']],
        'expenses' => ['expense.add', 'expenses', ['Date' => '15/10/2025', 'Type' => 'bills', 'Description' => 'Electricity bill', 'Amount' => '18500']],
    ];

    private function read(string $type, array ...$rows): array
    {
        $lines = [array_keys($rows[0]), ...array_map(array_values(...), $rows)];
        $csv = implode("\n", array_map(fn (array $line) => implode(',', array_map(fn ($cell) => '"' . $cell . '"', $line)), $lines));

        return $this->post($this->tenantUrl("spa-api/v1/imports/{$type}/read"), ['file' => UploadedFile::fake()->createWithContent("{$type}.csv", $csv)], ['Accept' => 'application/json'])->assertOk()->json('data.check');
    }

    private function save(string $type, array $check)
    {
        return $this->postJson($this->tenantUrl("spa-api/v1/imports/{$type}"), ['rows' => $check['rows']]);
    }

    public function test_each_list_is_imported_and_undone_with_its_own_permission(): void
    {
        foreach (self::GOOD as $type => [$permission, $table, $row]) {
            $this->actingAs($this->userWithPermissions(['students.add']));
            $this->getJson($this->tenantUrl("spa-api/v1/imports/{$type}"))->assertForbidden();

            $this->actingAs($this->userWithPermissions([$permission]));
            $this->get($this->tenantUrl("spa-api/v1/imports/{$type}/template"))->assertOk();
            $before = DB::table($table)->count();
            $check = $this->read($type, $row);
            $this->assertSame([], $check['problems'], $type);
            $id = $this->save($type, $check)->assertCreated()->json('data.id');
            $this->assertSame($before + 1, DB::table($table)->count(), $type);
            // The same file again is only pointed out, unless a number may be used once.
            $again = $this->read($type, $row);
            $this->assertStringContainsString('Maybe there already', $again['notes'][0], $type);
            $this->assertSame(isset($row['ID card number']), $again['problems'] !== [], $type);

            $this->deleteJson($this->tenantUrl("spa-api/v1/imports/runs/{$id}"))->assertNoContent();
            $this->assertSame($before, DB::table($table)->count(), $type);
        }
    }

    public function test_values_are_saved_as_the_forms_save_them(): void
    {
        $this->actingAs($this->userWithPermissions(array_column(self::GOOD, 0)));
        foreach (self::GOOD as $type => [, , $row]) {
            $this->save($type, $this->read($type, $row))->assertCreated();
        }
        $this->assertDatabaseHas('teachers', ['name' => 'Nadia Karim', 'gender' => 'Female', 'salary' => '45000', 'phone' => '03001112223', 'date_of_joining' => '2020-04-01'], 'tenant');
        $this->assertDatabaseHas('employees', ['name' => 'Imran Ali', 'role' => 'Accountant', 'salary' => 0, 'img_dir' => ''], 'tenant');
        $this->assertDatabaseHas('books', ['title' => 'Oxford English 5', 'qty' => 12, 'rate' => 650], 'tenant');
        $this->assertDatabaseHas('items', ['name' => 'White chalk', 'qty' => null, 'qty_level' => 10], 'tenant');
        $this->assertDatabaseHas('expenses', ['type' => 'Bills', 'amount' => 18500, 'date' => '2025-10-15'], 'tenant');
    }

    public function test_mistakes_and_used_records(): void
    {
        $this->actingAs($this->userWithPermissions(array_column(self::GOOD, 0)));
        $teacher = self::GOOD['teachers'][2];
        $check = $this->read('teachers', $teacher, array_replace($teacher, ['Name' => '']), array_replace($teacher, ['Gender' => 'x', 'ID card number' => '', 'Joining date' => '01/01/2030']));
        $this->assertSame(['3|name', '3|id_card', '4|gender', '4|date_of_joining'], array_keys($check['problems']));
        $this->save('teachers', $check)->assertUnprocessable();
        $this->assertArrayHasKey('2|amount', $this->read('expenses', array_replace(self::GOOD['expenses'][2], ['Amount' => '0']))['problems']);

        $id = $this->save('teachers', $this->read('teachers', $teacher))->json('data.id');
        DB::table('subjects')->where('id', 1)->update(['teacher_id' => DB::table('teachers')->where('name', 'Nadia Karim')->value('id')]);
        $this->deleteJson($this->tenantUrl("spa-api/v1/imports/runs/{$id}"))->assertStatus(409)->assertJsonPath('message', '1 of these teachers is already in use or changed, so this import can no longer be undone.');
        $this->getJson($this->tenantUrl('spa-api/v1/imports/ghosts'))->assertNotFound();
    }
}
