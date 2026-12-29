<?php

namespace App\Services\Imports;

use App\Http\Controllers\Spa\V1\Finance\ExpenseController;
use App\Model\Expense;

/** Expenses, with the rules of the "Record an expense" form. */
class ExpenseImport extends ListImport
{
    public function permission(): string { return 'expense.add'; }

    protected function model(): string { return Expense::class; }

    protected function words(): array { return ['expense', 'expenses']; }

    protected function sameBy(): array { return ['date', 'type', 'description', 'amount']; }

    protected function rules(): array { return ExpenseController::rules(); }

    protected function messages(): array { return ExpenseController::MESSAGES; }

    public function columns(): array
    {
        return [
            self::column('date', 'Date', true, 'date', example: '15/10/2025'),
            self::column('type', 'Type', true, 'choice', options: ExpenseController::TYPES, example: 'Bills'),
            self::column('description', 'Description', true, example: 'Electricity bill, September'),
            self::column('amount', 'Amount', true, 'number', example: '18500'),
        ];
    }
}
