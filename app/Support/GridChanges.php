<?php

namespace App\Support;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * What the shared entry grid sends: only the cells that were changed, each with the text it had when the
 * page was opened (`from`) and the new text (`to`). A cell someone else changed in between is never
 * overwritten unseen: the whole save is refused (409) and the grid shows what the cell holds now.
 * An empty text means "nothing entered", never 0.
 */
final class GridChanges
{
    /** @param Collection<int, array{row: int, column: string, from: string, to: string}> $changes */
    private function __construct(public readonly Collection $changes) {}

    public static function read(Request $request, int $max = 5000): self
    {
        $data = $request->validate([
            'changes' => ['required', 'array', "max:{$max}"],
            'changes.*.row' => ['required', 'integer'],
            'changes.*.column' => ['required', 'string', 'max:255'],
            'changes.*.from' => ['present', 'nullable', 'string', 'max:4096'],
            'changes.*.to' => ['present', 'nullable', 'string', 'max:4096'],
        ]);

        return new self(collect($data['changes'])->map(fn (array $change) => [
            'row' => (int) $change['row'],
            'column' => (string) $change['column'],
            'from' => trim((string) $change['from']),
            'to' => trim((string) $change['to']),
        ])->keyBy(fn (array $change) => self::key($change['row'], $change['column'])));
    }

    /** The new texts of each row: [row id => [column => text]]. */
    public function byRow(): Collection
    {
        return $this->changes->groupBy('row')->map(fn (Collection $cells) => $cells->pluck('to', 'column'));
    }

    /**
     * Refuses the save when a cell no longer holds what the user saw. Call it inside the transaction,
     * after locking the rows. $now gives a cell's present text, written as the grid was given it.
     *
     * @param callable(int, string): string $now
     */
    public function refuseIfChanged(callable $now): void
    {
        $changed = $this->changes->filter(function (array $change) use ($now) {
            $text = trim($now($change['row'], $change['column']));

            return $text !== $change['from'] && $text !== $change['to'];
        })->count();
        if ($changed > 0) {
            $what = $changed === 1 ? 'one of these entries' : "{$changed} of these entries";
            throw new HttpResponseException(response()->json(['message' => "Someone else changed {$what} while you were working. Nothing is saved yet: check the marked entries and save again."], 409));
        }
    }

    /** @param array<string, string> $problems cell key => message, see key() */
    public static function refuse(array $problems): void
    {
        if ($problems !== []) {
            throw ValidationException::withMessages(array_map(fn (string $message) => [$message], $problems));
        }
    }

    /** How a cell is named in the errors sent back to the grid. */
    public static function key(int $row, string $column): string
    {
        return "{$row}|{$column}";
    }
}
