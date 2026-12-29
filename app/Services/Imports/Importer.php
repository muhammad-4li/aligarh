<?php

namespace App\Services\Imports;

use App\Model\User;
use App\Support\GridChanges;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * One kind of record that can be added from an Excel file. A subclass names the columns, checks the rows
 * with the same rules as its own form, and saves them. A file with any mistake is refused whole.
 */
abstract class Importer
{
    public const MOST_ROWS = 1000;

    /** The permission the one-by-one form needs. */
    abstract public function permission(): string;

    /** "students": used in sentences and file names. */
    abstract public function noun(): string;

    /** @return list<array{key: string, label: string, required: bool, kind: string, hint: ?string, options: list<string>, example: string}> */
    abstract public function columns(): array;

    /**
     * @param  list<array{id: int, cells: array<string, string>}>  $rows
     * @param  array<string, string>  $answers
     */
    abstract public function check(array $rows, array $answers, User $by): ImportCheck;

    /** Saves a ready check. @return array<string, list<int>> the ids added, by table */
    abstract public function save(ImportCheck $check, User $by): array;

    /**
     * Takes back what an import added.
     *
     * @param  array<string, list<int>>  $created
     * @return string|null why it cannot be undone; then nothing is changed
     */
    abstract public function undo(array $created): ?string;

    /** @param list<string> $options */
    protected static function column(string $key, string $label, bool $required = false, string $kind = 'text', ?string $hint = null, array $options = [], string $example = ''): array
    {
        return compact('key', 'label', 'required', 'kind', 'hint', 'options', 'example');
    }

    /**
     * Every column of a row, tidied by its kind. Text that cannot be read stays as typed, for the rules to refuse.
     *
     * @param  array<string, string>  $cells
     * @return array<string, string>
     */
    protected function tidy(array $cells): array
    {
        $tidy = [];
        foreach ($this->columns() as $column) {
            $text = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', (string) ($cells[$column['key']] ?? '')));
            $tidy[$column['key']] = match ($column['kind']) {
                'date' => Spreadsheet::date($text) ?? $text,
                'number' => preg_replace('/(\.0+$)|[,\s]/', '', (string) preg_replace('/^rs\.?\s*/i', '', $text)),
                'phone' => self::phone($text),
                'choice' => self::choice($text, $column['options']),
                default => $text,
            };
        }

        return $tidy;
    }

    /** Digits only, as the forms save them. Excel drops a leading 0, so 3001234567 is 03001234567. */
    protected static function phone(string $text): string
    {
        if ($text === '' || preg_match('/[^\d+\s().\-]/', $text)) {
            return $text;
        }
        $digits = preg_replace('/\D/', '', $text);

        return match (true) {
            str_starts_with($text, '+') => "+{$digits}",
            (bool) preg_match('/^3\d{9}$/', $digits) => "0{$digits}",
            default => $digits,
        };
    }

    /** The same number written differently: 0300…, 92300…, +92 300… and 300… give 300…. */
    protected static function samePhone(?string $text): string
    {
        return (string) preg_replace('/^(0092|92|0)(?=\d{9,})/', '', (string) preg_replace('/\D/', '', (string) $text));
    }

    /** @param list<string> $options */
    protected static function choice(string $text, array $options): string
    {
        foreach ($options as $option) {
            if (strcasecmp($option, $text) === 0) {
                return $option;
            }
        }
        if (in_array('Male', $options, true)) {
            return ['m' => 'Male', 'boy' => 'Male', 'f' => 'Female', 'girl' => 'Female'][strtolower($text)] ?? $text;
        }

        return $text;
    }

    /**
     * Checks one row with form rules whose names are column keys, and notes what is wrong.
     *
     * @param  array<string, string>  $cells
     */
    protected function validate(ImportCheck $check, int $row, array $cells, array $rules, array $messages = []): void
    {
        $labels = array_map(fn (string $label) => mb_strtolower($label), array_column($this->columns(), 'label', 'key'));
        $values = array_map(fn (string $text) => $text === '' ? null : $text, $cells);
        $errors = Validator::make($values, $rules, $messages + [
            'required' => 'This is needed.',
            'integer' => 'Enter a whole number.',
            'date_format' => 'Enter a date, e.g. 25/03/2018.',
            'in' => 'Choose :values.',
            'max.string' => 'At most :max letters.',
            'email' => 'Enter a valid email address.',
        ], $labels)->errors();
        foreach ($errors->keys() as $column) {
            $check->problems[GridChanges::key($row, $column)] = $errors->first($column);
        }
    }

    /**
     * Of these ids, the ones another table points at in $column, e.g. student_id. Asks the database which
     * tables have the column, so a table added later counts too.
     *
     * @param  list<int>  $ids
     * @param  list<string>  $except  tables the import fills itself
     */
    protected static function pointedAt(string $column, array $ids, array $except = []): Collection
    {
        return collect(DB::select('SELECT table_name AS name FROM information_schema.columns WHERE table_schema = DATABASE() AND column_name = ?', [$column]))
            ->pluck('name')->diff($except)
            ->flatMap(fn (string $table) => DB::table($table)->whereIn($column, $ids)->distinct()->pluck($column));
    }

    /** Of these people, the ones with a login, a leave or an appraisal. $kind is "student", "teacher"… */
    protected static function peopleInUse(string $kind, array $ids): Collection
    {
        return User::query()->where('user_type', $kind)->whereIn('foreign_id', $ids)->pluck('foreign_id')
            ->concat(collect(['attendance_leaves', 'staff_appraisals'])->flatMap(fn (string $table) => DB::table($table)
                ->whereIn('person_type', array_filter([$kind, Relation::getMorphedModel($kind)]))->whereIn('person_id', $ids)->pluck('person_id')));
    }

    protected static function count(int $number, string $one, string $many): string
    {
        return number_format($number) . ' ' . ($number === 1 ? $one : $many);
    }
}
