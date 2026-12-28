<?php

namespace App\Services\Performance;

use Illuminate\Support\Collection;

/**
 * Remarks written by fixed rules: the same figures always give the same remarks. Each has a priority, and only
 * the most important few are shown. Texts are in resources/lang/en/performance.php.
 */
abstract class Remarks
{
    public const MOST = ['strengths' => 3, 'concerns' => 5, 'suggestions' => 4];

    /** The group of texts in the language file. */
    protected const TEXTS = '';

    /** @var array<string, list<array{key: string, priority: int, text: string}>> */
    private array $found;

    public function __construct(protected array $settings) {}

    /** Goes through the rules, calling strength(), concern() and suggest(). */
    abstract protected function look(array $person): void;

    /** @return array{strengths: list<array>, concerns: list<array>, suggestions: list<array>} */
    public function for(array $person): array
    {
        $this->found = ['strengths' => [], 'concerns' => [], 'suggestions' => []];
        $this->look($person);
        if ($person['score'] !== null && ! $this->found['suggestions']) {
            $this->suggest('keep_going', 0);
        }

        return collect($this->found)->map(fn (array $remarks, string $type) => collect($remarks)
            ->sortByDesc('priority')->unique('text')->take(self::MOST[$type])
            ->map(fn ($remark) => ['key' => $remark['key'], 'text' => $remark['text']])->values()->all())->all();
    }

    protected function strength(string $key, int $priority, array $values = []): void
    {
        $this->add('strengths', 'strength', $key, $priority, $values);
    }

    protected function concern(string $key, int $priority, array $values = []): void
    {
        $this->add('concerns', 'concern', $key, $priority, $values);
    }

    protected function suggest(string $key, int $priority, array $values = []): void
    {
        $this->add('suggestions', 'suggestion', $key, $priority, $values);
    }

    protected function add(string $list, string $type, string $key, int $priority, array $values): void
    {
        $this->found[$list][] = ['key' => $key, 'priority' => $priority, 'text' => __("performance." . static::TEXTS . ".{$type}.{$key}", $values)];
    }

    protected function join(Collection $words): string
    {
        $words = $words->values();
        if ($words->count() < 2) {
            return (string) $words->first();
        }

        return __('performance.and', ['list' => $words->slice(0, -1)->implode(', '), 'last' => $words->last()]);
    }

    protected function number(float $percent): string
    {
        return (string) (int) round($percent);
    }
}
