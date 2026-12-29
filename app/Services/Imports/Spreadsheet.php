<?php

namespace App\Services\Imports;

use App\Support\DateFormats;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options as ReaderOptions;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Options as WriterOptions;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;
use ZipArchive;

/** Reads the rows of an uploaded .xlsx or .csv file, and writes the template for one. */
class Spreadsheet
{
    private const MOST_UNPACKED = 100 * 1024 * 1024;

    /**
     * The first sheet's rows under its headings. A heading is matched to a column by its label, whatever
     * the capitals, stars or spaces. `id` is the row's number in the file.
     *
     * @param  list<array{key: string, label: string, required: bool}>  $columns
     * @return array{rows: list<array{id: int, cells: array<string, string>}>, ignored: list<string>}
     */
    public function read(UploadedFile $file, array $columns): array
    {
        try {
            $lines = strtolower($file->getClientOriginalExtension()) === 'csv' ? $this->csv($file->getRealPath()) : $this->xlsx($file->getRealPath());
            $keys = $ignored = $rows = [];
            foreach ($lines as $number => $line) {
                if (array_filter($line, fn (string $text) => $text !== '') === []) {
                    continue;
                }
                if ($keys === []) {
                    [$keys, $ignored] = $this->headings($line, $columns);
                    continue;
                }
                if (count($rows) === Importer::MOST_ROWS) {
                    $this->refuse('The file has more than ' . number_format(Importer::MOST_ROWS) . ' rows. Split it into smaller files.');
                }
                $cells = [];
                foreach ($keys as $index => $key) {
                    $cells[$key] = $line[$index] ?? '';
                }
                if (array_filter($cells, fn (string $text) => $text !== '') !== []) {
                    $rows[] = ['id' => $number, 'cells' => $cells];
                }
            }
        } catch (ValidationException $refused) {
            throw $refused;
        } catch (Throwable $failure) {
            report($failure);
            $this->refuse('This file could not be read. Open it in Excel and save it again as an Excel workbook (.xlsx).');
        }
        if ($rows === []) {
            $this->refuse('There are no rows under the headings.');
        }

        return ['rows' => $rows, 'ignored' => $ignored];
    }

    /** An empty workbook with the headings, and a second sheet that explains each column. */
    public function template(array $columns): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'import');
        $options = new WriterOptions();
        foreach ($columns as $index => $column) {
            $options->setColumnWidth(max(14, mb_strlen($column['label']) + 5), $index + 1);
        }
        $bold = (new Style())->setFontBold();
        $writer = new Writer($options);
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Fill in here');
        $writer->addRow(Row::fromValues(array_map(fn (array $column) => $column['label'] . ($column['required'] ? ' *' : ''), $columns), $bold));
        $writer->addNewSheetAndMakeItCurrent()->setName('How to fill it');
        $writer->addRow(Row::fromValues(['Column', 'Needed', 'What to write', 'Example'], $bold));
        foreach ($columns as $column) {
            $what = array_filter([$column['hint'], $column['options'] ? 'One of: ' . implode(', ', $column['options']) : null]);
            $writer->addRow(Row::fromValues([$column['label'], $column['required'] ? 'Yes' : 'No', implode(' ', $what), $column['example']]));
        }
        $writer->close();

        return $path;
    }

    /** A date as people type it, in the school's order of day and month, to YYYY-MM-DD; null when it is not one. */
    public static function date(string $text): ?string
    {
        if (preg_match('/^[1-6]\d{4}$/', $text)) {
            // A date cell without a date format holds Excel's day number.
            return (new DateTimeImmutable('1899-12-30'))->modify("+{$text} days")->format('Y-m-d');
        }
        $value = (string) preg_replace('/[\/.\- ,]+/', '-', trim($text));
        $monthFirst = str_starts_with(DateFormats::current()['date_format'], 'MM');
        foreach (['Y-m-d', $monthFirst ? 'm-d-Y' : 'd-m-Y', 'j-M-Y', 'j-F-Y', 'M-j-Y', 'F-j-Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
            $problems = DateTimeImmutable::getLastErrors();
            if ($date && ! ($problems['warning_count'] ?? 0) && ! ($problems['error_count'] ?? 0) && (int) $date->format('Y') >= 1900) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    /** @return array{0: array<int, string>, 1: list<string>} */
    private function headings(array $line, array $columns): array
    {
        $plain = fn (string $label) => (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($label));
        $known = [];
        foreach ($columns as $column) {
            $known[$plain($column['label'])] = $column['key'];
        }
        $keys = $ignored = [];
        foreach ($line as $index => $label) {
            $key = $known[$plain($label)] ?? null;
            if ($key !== null && ! in_array($key, $keys, true)) {
                $keys[$index] = $key;
            } elseif (trim($label) !== '') {
                $ignored[] = trim($label);
            }
        }
        $missing = array_filter($columns, fn (array $column) => $column['required'] && ! in_array($column['key'], $keys, true));
        if ($missing !== []) {
            $this->refuse('The first row must have the headings of the template. Missing: ' . implode(', ', array_column($missing, 'label')) . '.');
        }

        return [$keys, $ignored];
    }

    /** @return iterable<int, list<string>> */
    private function xlsx(string $path): iterable
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            $this->refuse('This is not an Excel workbook. Save it in Excel as .xlsx or .csv.');
        }
        $unpacked = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $unpacked += $zip->statIndex($index)['size'] ?? 0;
        }
        $zip->close();
        if ($unpacked > self::MOST_UNPACKED) {
            $this->refuse('This workbook is too big. Copy only the list into a new workbook.');
        }

        $options = new ReaderOptions();
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($options);
        $reader->open($path);
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $number => $row) {
                    // Formatting far below the list counts as empty rows; the list itself ends long before.
                    if ($number > Importer::MOST_ROWS * 5) {
                        break;
                    }
                    yield (int) $number => array_map($this->text(...), array_values($row->getCells()));
                }
                break;
            }
        } finally {
            $reader->close();
        }
    }

    /** @return iterable<int, list<string>> */
    private function csv(string $path): iterable
    {
        $text = (string) file_get_contents($path);
        $text = str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $first = strtok($text, "\n") ?: '';
        $counts = array_map(fn (string $mark) => substr_count($first, $mark), [',' => ',', ';' => ';', "\t" => "\t"]);
        arsort($counts);
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $text);
        rewind($handle);
        for ($number = 1; ($line = fgetcsv($handle, null, (string) array_key_first($counts), '"', '')) !== false; $number++) {
            yield $number => array_map(fn ($cell) => trim((string) $cell), $line);
        }
        fclose($handle);
    }

    private function text(Cell $cell): string
    {
        $value = $cell instanceof Cell\FormulaCell ? $cell->getComputedValue() : $cell->getValue();

        return match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_float($value) => rtrim(rtrim(sprintf('%.4F', $value), '0'), '.'),
            is_scalar($value) && ! is_bool($value) => trim((string) $value),
            default => '',
        };
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
