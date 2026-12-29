<?php

namespace App\Services\Imports;

use App\Model\User;
use App\Support\GridChanges;
use Illuminate\Database\Eloquent\Model;

/** An import where each row is one record of one table: staff, books, items, expenses. */
abstract class ListImport extends Importer
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** The form's rules, by column key. */
    abstract protected function rules(): array;

    /** @return array{0: string, 1: string} one, many */
    abstract protected function words(): array;

    /** The columns that together tell that a record is there already. @return list<string> */
    abstract protected function sameBy(): array;

    protected function messages(): array
    {
        return [];
    }

    /** A column whose value may be used once only, e.g. the ID card number. */
    protected function onlyOnce(): ?string
    {
        return null;
    }

    /** A row's values by table column. @param array<string, ?string> $cells */
    protected function record(array $cells): array
    {
        return $cells;
    }

    /** Of these ids, the ones other records point at. @param list<int> $ids */
    protected function used(array $ids): array
    {
        return [];
    }

    public function noun(): string
    {
        return $this->words()[1];
    }

    public function check(array $rows, array $answers, User $by): ImportCheck
    {
        $check = new ImportCheck();
        $once = $this->onlyOnce();
        $seen = [];
        foreach ($rows as $row) {
            $cells = $this->tidy($row['cells']);
            $check->rows[] = ['id' => $row['id'], 'cells' => $cells];
            $this->validate($check, $row['id'], $cells, $this->rules(), $this->messages());
            if ($once !== null && $cells[$once] !== '') {
                $value = mb_strtolower($cells[$once]);
                if (isset($seen[$value])) {
                    $check->problems[GridChanges::key($row['id'], $once)] ??= "The same as in row {$seen[$value]}.";
                }
                $seen[$value] ??= $row['id'];
            }
        }
        $check->summary = [self::count(count($rows), ...$this->words())];
        $this->noteDoubles($check);

        return $check;
    }

    public function save(ImportCheck $check, User $by): array
    {
        $ids = [];
        foreach ($check->rows as $row) {
            $record = new ($this->model())();
            $record->forceFill($this->record(array_map(fn (string $text) => $text === '' ? null : $text, $row['cells'])) + ['created_by' => $by->id])->save();
            $ids[] = $record->getKey();
        }

        return [$record->getTable() => $ids];
    }

    public function undo(array $created): ?string
    {
        $ids = array_merge(...array_values($created));
        $used = collect($this->used($ids))->map(fn ($id) => (int) $id)
            ->concat(($this->model())::query()->whereKey($ids)->whereNotNull('updated_by')->pluck((new ($this->model())())->getKeyName()))->unique()->count();
        if ($used > 0) {
            [$one, $many] = $this->words();

            return ($used === 1 ? "1 of these {$many} is" : number_format($used) . " of these {$many} are") . ' already in use or changed, so this import can no longer be undone.';
        }
        ($this->model())::query()->whereKey($ids)->delete();

        return null;
    }

    /** Rows that look recorded already, in the file or in the school. Not a mistake: two copies may be right. */
    private function noteDoubles(ImportCheck $check): void
    {
        $columns = $this->sameBy();
        $key = fn (array $values) => implode('|', array_map(fn (string $column) => mb_strtolower(trim((string) ($values[$column] ?? ''))), $columns));
        $firsts = collect($check->rows)->pluck("cells.{$columns[0]}")->filter()->unique()->values()->all();
        $here = ($this->model())::query()->toBase()->whereIn($columns[0], $firsts)->get($columns)->map(fn ($record) => $key((array) $record))->flip();
        $seen = [];
        $doubles = collect($check->rows)->filter(function (array $row) use ($key, $here, &$seen) {
            $same = $key($row['cells']);
            $double = $here->has($same) || isset($seen[$same]);
            $seen[$same] = true;

            return $double;
        });
        if ($doubles->isNotEmpty()) {
            $check->notes[] = 'Maybe there already, or twice in the file: rows ' . $doubles->take(15)->pluck('id')->implode(', ') . ($doubles->count() > 15 ? ' and ' . ($doubles->count() - 15) . ' more' : '') . '.';
        }
    }
}
