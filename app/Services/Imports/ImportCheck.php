<?php

namespace App\Services\Imports;

/** What an importer found in the rows. Nothing is saved while there is a problem, a blocker or an open question. */
final class ImportCheck
{
    /** @var list<array{id: int, cells: array<string, string>}> the rows, tidied (dates, phones, class names) */
    public array $rows = [];

    /** @var array<string, string> "<row>|<column>" => what is wrong */
    public array $problems = [];

    /** A reason that is not about one cell, e.g. the school has no places left. */
    public ?string $blocker = null;

    /** @var list<string> what will be added */
    public array $summary = [];

    /** @var list<string> worth knowing, but no reason to stop */
    public array $notes = [];

    /** @var list<array{key: string, text: string, options: list<array{value: string, label: string}>, answer: ?string}> */
    public array $questions = [];

    /** @var array<int|string, mixed> what save() needs, worked out while checking */
    public array $plan = [];

    /** @param array<string, string> $answers */
    public function ask(array $answers, string $key, string $text, array $options, ?string $default = null): ?string
    {
        $given = $answers[$key] ?? null;
        $answer = in_array($given, array_map('strval', array_keys($options)), true) ? $given : $default;
        $this->questions[] = [
            'key' => $key, 'text' => $text, 'answer' => $answer,
            'options' => array_map(fn ($value, $label) => ['value' => (string) $value, 'label' => $label], array_keys($options), $options),
        ];

        return $answer;
    }

    public function open(): int
    {
        return count(array_filter($this->questions, fn (array $question) => $question['answer'] === null));
    }

    public function ready(): bool
    {
        return $this->rows !== [] && $this->problems === [] && $this->blocker === null && $this->open() === 0;
    }

    public function toApi(): array
    {
        return [
            'rows' => array_map(fn (array $row) => ['id' => $row['id'], 'cells' => (object) $row['cells']], $this->rows),
            'problems' => (object) $this->problems,
            'blocker' => $this->blocker,
            'summary' => $this->summary,
            'notes' => $this->notes,
            'questions' => $this->questions,
            'ready' => $this->ready(),
        ];
    }
}
