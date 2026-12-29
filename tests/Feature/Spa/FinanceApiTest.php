<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * Expenses, vendors, stock items and vouchers. Demo: expense 1 (bills, 12000, 20 Oct 2025), vendor 1
 * Karachi Stationers, item 1 Whiteboard marker (50 in stock, reorder at 10), voucher 1 (50 markers at 50).
 */
class FinanceApiTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->developer());
    }

    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    private function db()
    {
        return DB::connection('tenant');
    }

    public function test_expenses_list_filter_and_add_up(): void
    {
        $this->postJson($this->url('expenses'), ['type' => 'Salary', 'description' => 'October salaries', 'amount' => 90000, 'date' => '2025-10-01'])
            ->assertCreated()->assertJsonPath('data.amount', '90000.00')->assertJsonPath('data.date', '2025-10-01');

        $this->getJson($this->url('expenses'))->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.type', 'Bills')->assertJsonPath('total_amount', '102000.00');
        $this->getJson($this->url('expenses?filter[type]=Bills'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('total_amount', '12000.00');
        $this->getJson($this->url('expenses?search=salar&filter[from]=2025-10-01&filter[to]=2025-10-05'))->assertOk()->assertJsonCount(1, 'data');

        $this->getJson($this->url('expenses/summary?from=2025-10-01&to=2025-10-31'))->assertOk()
            ->assertJsonPath('data.total', '102000.00')->assertJsonPath('data.count', 2)
            ->assertJsonPath('data.by_type.0', ['type' => 'Salary', 'amount' => '90000.00', 'count' => 1])
            ->assertJsonPath('data.by_type.1', ['type' => 'Bills', 'amount' => '12000.00', 'count' => 1]);
        $this->getJson($this->url('expenses/summary?from=2025-10-31&to=2025-10-01'))->assertUnprocessable()->assertJsonValidationErrors('to');
    }

    public function test_an_expense_is_saved_as_the_classic_screen_saves_it(): void
    {
        $this->post($this->tenantUrl('expense/add'), ['type' => 'Maintenance', 'description' => 'Fan repair', 'amount' => 1500, 'date' => '15/10/2025'])->assertRedirect();
        $classic = (array) $this->db()->table('expenses')->latest('id')->first(['type', 'description', 'amount', 'date', 'created_by']);

        $id = $this->postJson($this->url('expenses'), ['type' => 'Maintenance', 'description' => 'Fan repair', 'amount' => 1500, 'date' => '2025-10-15'])->assertCreated()->json('data.id');
        $this->assertSame($classic, (array) $this->db()->table('expenses')->where('id', $id)->first(['type', 'description', 'amount', 'date', 'created_by']));

        $this->putJson($this->url("expenses/{$id}"), ['type' => 'Others', 'description' => 'Fan', 'amount' => 0, 'date' => '2025-10-15'])
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
    }

    public function test_vendors_and_items(): void
    {
        $this->getJson($this->url('vendors?search=karachi'))->assertOk()->assertJsonPath('data.0.vouchers', 1)->assertJsonPath('data.0.contact_person', 'Bilal');
        $vendor = $this->postJson($this->url('vendors'), ['name' => 'Paper House', 'contact_person' => 'Sana', 'email' => 'not-an-email'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $vendor = $this->postJson($this->url('vendors'), ['name' => 'Paper House', 'contact_person' => 'Sana', 'phone' => '0300-1234567'])->assertCreated()->json('data.id');
        $this->putJson($this->url("vendors/{$vendor}"), ['name' => 'Paper House Ltd', 'contact_person' => 'Sana'])->assertOk()->assertJsonPath('data.name', 'Paper House Ltd');
        $this->assertSame('Paper House Ltd', $this->db()->table('vendors')->where('id', $vendor)->value('v_name'));

        $item = $this->postJson($this->url('items'), ['name' => 'A4 paper', 'category' => 'Stationery', 'qty' => 3, 'reorder_level' => 5])->assertCreated()
            ->assertJsonPath('data.low', true)->json('data.id');
        $this->getJson($this->url('items?filter[low]=1'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $item)->assertJsonPath('categories', ['Stationery']);
        $this->putJson($this->url("items/{$item}"), ['name' => 'A4 paper', 'category' => 'Paper', 'qty' => 20, 'reorder_level' => 5])->assertOk()->assertJsonPath('data.low', false);
        $this->getJson($this->url('items?filter[category]=Paper'))->assertOk()->assertJsonCount(1, 'data');
    }

    /** Stock, lines and totals as plain rows. */
    private function snapshot(): array
    {
        return [
            $this->db()->table('items')->orderBy('id')->pluck('qty', 'id')->all(),
            $this->db()->table('vouchers')->orderBy('id')->get(['vendor_id', 'voucher_no', 'net_amount', 'voucher_date'])->map(fn ($row) => (array) $row)->all(),
            $this->db()->table('voucher_details')->join('vouchers', 'vouchers.id', '=', 'voucher_details.voucher_id')
                ->orderBy('vouchers.voucher_no')->orderBy('item_id')->get(['vouchers.voucher_no', 'item_id', 'qty', 'rate'])->map(fn ($row) => (array) $row)->all(),
        ];
    }

    public function test_vouchers_change_stock_as_the_classic_screen_does(): void
    {
        $paper = $this->db()->table('items')->insertGetId(['name' => 'A4 paper', 'category' => 'Stationery', 'qty' => 5, 'created_by' => 1]);

        $this->db()->beginTransaction();
        $this->post($this->tenantUrl('vouchers/add'), ['vendor' => 1, 'voucher_no' => 'V-0002', 'voucher_date' => '18/10/2025', 'net_amount' => 3500,
            'items' => [1 => ['id' => 1, 'qty' => 10, 'rate' => 50], 2 => ['id' => $paper, 'qty' => 6, 'rate' => 500]]])->assertRedirect();
        $this->post($this->tenantUrl('vouchers/edit/1'), ['vendor' => 1, 'voucher_no' => 'V-0001', 'voucher_date' => '20/10/2025', 'net_amount' => 2000,
            'items' => [1 => ['id' => 1, 'qty' => 40, 'rate' => 50]]])->assertRedirect();
        $classic = $this->snapshot();
        $this->db()->rollBack();

        $this->postJson($this->url('vouchers'), ['vendor_id' => 1, 'voucher_no' => 'V-0002', 'date' => '2025-10-18',
            'lines' => [['item_id' => 1, 'qty' => 10, 'rate' => 50], ['item_id' => $paper, 'qty' => 6, 'rate' => 500]]])
            ->assertCreated()->assertJsonPath('data.amount', '3500.00')->assertJsonPath('data.lines.1', ['item' => ['id' => $paper, 'name' => 'A4 paper'], 'qty' => 6, 'rate' => '500.00', 'amount' => '3000.00']);
        $this->putJson($this->url('vouchers/1'), ['vendor_id' => 1, 'voucher_no' => 'V-0001', 'date' => '2025-10-20', 'lines' => [['item_id' => 1, 'qty' => 40, 'rate' => 50]]])
            ->assertOk()->assertJsonPath('data.amount', '2000.00');

        $this->assertEquals($classic, $this->snapshot());
        $this->assertSame(50, (int) $this->db()->table('items')->where('id', 1)->value('qty'));
        $this->assertSame(11, (int) $this->db()->table('items')->where('id', $paper)->value('qty'));

        $this->getJson($this->url('vouchers?search=V-0002'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.vendor.name', 'Karachi Stationers')->assertJsonPath('data.0.lines_count', 2);
    }

    public function test_vouchers_check_their_lines_and_permissions(): void
    {
        $this->postJson($this->url('vouchers'), ['vendor_id' => 99, 'voucher_no' => '', 'date' => '2025-10-18',
            'lines' => [['item_id' => 1, 'qty' => 0, 'rate' => 50], ['item_id' => 1, 'qty' => 1, 'rate' => 5]]])
            ->assertUnprocessable()->assertJsonValidationErrors(['vendor_id', 'voucher_no', 'lines.0.qty', 'lines.1.item_id']);

        $this->actingAs($this->userWithPermissions(['vouchers.index', 'vouchers.add']));
        $this->getJson($this->url('items'))->assertOk();
        $this->getJson($this->url('vendors'))->assertOk();
        $this->postJson($this->url('items'), ['name' => 'X', 'category' => 'Y'])->assertForbidden();
        $this->putJson($this->url('vouchers/1'), ['vendor_id' => 1, 'voucher_no' => 'V', 'date' => '2025-10-18', 'lines' => [['item_id' => 1, 'qty' => 1, 'rate' => 5]]])->assertForbidden();
        $this->getJson($this->url('expenses'))->assertForbidden();
    }
}
