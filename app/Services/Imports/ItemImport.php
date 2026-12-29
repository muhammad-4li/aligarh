<?php

namespace App\Services\Imports;

use App\Http\Controllers\Spa\V1\Finance\ItemController;
use App\Model\Item;
use Illuminate\Support\Arr;

/** Stock items, with the rules of the "Add an item" form. */
class ItemImport extends ListImport
{
    public function permission(): string { return 'items.add'; }

    protected function model(): string { return Item::class; }

    protected function words(): array { return ['item', 'items']; }

    protected function sameBy(): array { return ['name', 'category']; }

    protected function rules(): array { return ItemController::RULES; }

    protected function messages(): array { return ItemController::MESSAGES; }

    protected function record(array $cells): array { return Arr::except($cells, 'reorder_level') + ['qty_level' => $cells['reorder_level']]; }

    public function columns(): array
    {
        return [
            self::column('name', 'Name', true, example: 'White chalk'),
            self::column('category', 'Category', true, example: 'Stationery'),
            self::column('qty', 'Quantity', kind: 'number', hint: 'In stock now.', example: '40'),
            self::column('reorder_level', 'Low when at', kind: 'number', hint: 'The item shows as low at this quantity.', example: '10'),
            self::column('location', 'Location', example: 'Store room'),
        ];
    }

    protected function used(array $ids): array
    {
        return self::pointedAt('item_id', $ids)->all();
    }
}
