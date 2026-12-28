<?php

namespace Tests\Concerns;

/**
 * Compare the visible text of a rendered page with a stored snapshot.
 *
 * Used for characterization tests of printables (invoices, fee vouchers, result sheets):
 * the framework upgrade must not change the numbers or words a school prints.
 * Markup is ignored on purpose, because the HTML around the text will change.
 *
 * Snapshots live in tests/__snapshots__/<name>.txt. A missing snapshot is written on
 * the first run and the test is marked incomplete, so a new snapshot is always reviewed.
 * Database ids are not stable between runs (auto-increment survives rollbacks), so pass
 * them in \$replace.
 * Run with UPDATE_SNAPSHOTS=1 to rewrite snapshots after an intended change.
 */
trait MatchesTextSnapshots
{
    /**
     * @param  array<string, string>  $replace  exact text that changes between runs (e.g. "Invoice #12") => placeholder
     */
    protected function assertMatchesTextSnapshot(string $name, string $html, array $replace = []): void
    {
        $text = $this->visibleText($html);
        $text = strtr($text, $replace);
        $path = base_path("tests/__snapshots__/{$name}.txt");

        if (! file_exists($path) || getenv('UPDATE_SNAPSHOTS')) {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            file_put_contents($path, $text);

            if (! getenv('UPDATE_SNAPSHOTS')) {
                $this->markTestIncomplete("Snapshot {$name} was created; review it and run again.");
            }

            return;
        }

        $this->assertSame(file_get_contents($path), $text, "Visible text of {$name} changed.");
    }

    /**
     * Like assertMatchesTextSnapshot, but first runs the page's own JavaScript (Vue 2) in
     * jsdom, so values computed in the browser (grades, percentages, totals) are included.
     * Needs Node and `npm ci --prefix tests/js`.
     */
    protected function assertMatchesRenderedSnapshot(string $name, string $html, array $replace = []): void
    {
        $this->assertMatchesTextSnapshot($name, $this->renderWithScripts($html), $replace);
    }

    protected function renderWithScripts(string $html): string
    {
        if (! is_dir(base_path('tests/js/node_modules/jsdom'))) {
            $this->markTestSkipped('Run `npm ci --prefix tests/js` to enable rendered snapshots.');
        }

        $input = tempnam(sys_get_temp_dir(), 'aligarh-page-') . '.html';
        file_put_contents($input, $html);

        try {
            $process = new \Symfony\Component\Process\Process([
                'node', base_path('tests/js/render-page.mjs'), $input, public_path(),
                'http://' . static::TENANT_DOMAIN,
            ], null, ['TZ' => config('app.timezone')]); // dates are formatted in the user's (school's) time zone
            $process->setTimeout(60)->mustRun();
        } finally {
            @unlink($input);
        }

        $this->assertSame('', trim($process->getErrorOutput()), 'JavaScript errors while rendering the page.');

        return $process->getOutput();
    }

    protected function visibleText(string $html): string
    {
        $html = preg_replace('#<(script|style|head)\b[^>]*>.*?</\1>#is', ' ', $html);
        // The Print / Close bar shows on screen only, never on paper.
        $html = preg_replace('#<nav\b[^>]*data-print-toolbar[^>]*>.*?</nav>#is', ' ', $html);
        $html = preg_replace('#<br\s*/?>|</(p|div|tr|li|h[1-6]|table|td|th)>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $lines = array_map(fn ($line) => trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $line)), explode("\n", $text));

        return implode("\n", array_values(array_filter($lines, fn ($line) => $line !== ''))) . "\n";
    }
}
