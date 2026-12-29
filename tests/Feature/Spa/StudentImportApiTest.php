<?php

namespace Tests\Feature\Spa;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TenantTestCase;

/** Students from an Excel file. Demo: classes "Class 1" and "Class 2", each with a section; today is 20 Oct 2025. */
class StudentImportApiTest extends TenantTestCase
{
    private const HEADINGS = ['GR number *', 'Student name *', 'Father Name', 'gender', 'Date of birth', 'Class', 'Section', 'Admission date', 'Guardian name', 'Relation', 'Guardian phone', 'Monthly tuition fee', 'Monthly discount'];

    private string $section;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->userWithPermissions(['students.add', 'guardian.add']));
        $this->section = DB::table('sections')->where('class_id', DB::table('classes')->where('name', 'Class 1')->value('id'))->value('name');
    }

    private function url(string $path = ''): string
    {
        return $this->tenantUrl('spa-api/v1/imports/students' . $path);
    }

    private function row(array $changes = []): array
    {
        return array_replace(['1501', 'Usman Raza', 'Raza Ahmed', 'm', new \DateTimeImmutable('2018-03-25'), 'class 1', $this->section, '01/04/2025', '', '', 3331234567, 2500, 0], $changes);
    }

    private function file(array $rows, array $headings = self::HEADINGS): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'test');
        $writer = new Writer();
        $writer->openToFile($path);
        foreach ([$headings, ...$rows] as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return new UploadedFile($path, 'students.xlsx', null, null, true);
    }

    private function read(array $rows): array
    {
        return $this->post($this->url('/read'), ['file' => $this->file($rows)], ['Accept' => 'application/json'])->assertOk()->json('data.check');
    }

    private function save(array $check, array $answers = [])
    {
        return $this->postJson($this->url(), ['rows' => $check['rows'], 'answers' => $answers, 'file_name' => 'students.xlsx']);
    }

    public function test_template_has_every_column_and_reads_back(): void
    {
        $response = $this->get($this->url('/template'))->assertOk();
        $reader = new Reader();
        $reader->open($response->baseResponse->getFile()->getPathname());
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $sheets[] = array_map(fn ($row) => $row->toArray(), iterator_to_array($sheet->getRowIterator(), false));
        }
        $reader->close();
        $labels = array_column($this->getJson($this->url())->assertOk()->json('data.columns'), 'label');
        $this->assertSame($labels, array_map(fn ($heading) => rtrim($heading, ' *'), $sheets[0][0]));
        $this->assertCount(1, $sheets[0]);
        $this->assertCount(count($labels) + 1, $sheets[1]);
    }

    public function test_a_file_is_tidied_checked_and_saved(): void
    {
        $students = DB::table('students')->count();
        $guardians = DB::table('guardians')->count();
        $check = $this->read([
            $this->row(),
            // His sister: the same guardian by phone and name.
            $this->row([0 => '1502', 1 => 'Hira Raza', 3 => 'Girl', 10 => '+92 333-1234567', 11 => '', 12 => 100]),
        ]);
        $this->assertSame([], $check['problems']);
        $this->assertTrue($check['ready']);
        $this->assertSame([2, 3], array_column($check['rows'], 'id'));
        $first = $check['rows'][0]['cells'];
        $this->assertSame(['Male', '2018-03-25', 'Class 1', '2025-04-01', '03331234567', 'Raza Ahmed', 'Father'], [$first['gender'], $first['date_of_birth'], $first['class'], $first['date_of_admission'], $first['guardian_phone'], $first['guardian_name'], $first['guardian_relation']]);
        $this->assertSame(['2 students in 1 class', '1 new guardian'], $check['summary']);
        $this->assertSame($students, DB::table('students')->count());

        $this->save($check)->assertCreated()->assertJsonPath('data.rows', 2);
        $this->assertSame($students + 2, DB::table('students')->count());
        $this->assertSame($guardians + 1, DB::table('guardians')->count());
        $saved = DB::table('students')->where('gr_no', 'like', '%-1501')->first();
        $this->assertSame(['Usman Raza', 2500, 1], [$saved->name, (int) $saved->tuition_fee, (int) $saved->active]);
        $this->assertDatabaseHas('academic_session_history', ['student_id' => $saved->id, 'class_id' => $saved->class_id], 'tenant');
        $this->assertSame($saved->guardian_id, DB::table('students')->where('gr_no', 'like', '%-1502')->value('guardian_id'));

        // The same file again: the GR numbers are taken.
        $again = $this->save($check)->assertUnprocessable();
        $this->assertStringContainsString('Already used by Usman Raza', $again->json('errors')['2|gr_number'][0]);
        $this->assertStringContainsString('Maybe admitted already', implode(' ', $this->read([$this->row([0 => '1700'])])['notes']));
    }

    public function test_any_mistake_refuses_the_whole_file(): void
    {
        $students = DB::table('students')->count();
        $check = $this->read([
            $this->row(),
            $this->row([1 => '', 4 => '31/02/2018', 5 => 'Class 77', 7 => '2025-12-01']),
            $this->row([0 => '15-03', 6 => 'Zzz', 8 => 'Bilal Khan', 11 => 'lots', 12 => 9000]),
            $this->row([0 => '1504', 12 => 99999]),
            $this->row(),
        ]);
        $problems = $check['problems'];
        $this->assertFalse($check['ready']);
        foreach (['3|name', '3|date_of_birth', '3|class', '3|date_of_admission', '4|gr_number', '4|section', '4|guardian_relation', '4|tuition_fee', '5|discount'] as $cell) {
            $this->assertArrayHasKey($cell, $problems);
        }
        $this->assertSame('Twice in the file: rows 2 and 6.', $problems['2|gr_number']);
        $this->save($check)->assertUnprocessable();
        $this->assertSame($students, DB::table('students')->count());

        // Corrected on screen, the rows are checked again.
        $row = $check['rows'][0];
        $row['cells']['gr_number'] = '1599';
        $this->postJson($this->url('/check'), ['rows' => [$row]])->assertOk()->assertJsonPath('data.ready', true);
    }

    public function test_one_phone_with_two_names_is_asked_about(): void
    {
        $known = DB::table('guardians')->insertGetId(['name' => 'Raza A. Khan', 'phone' => '3331234567', 'created_by' => 1]);
        $check = $this->read([$this->row(), $this->row([0 => '1502', 8 => 'Raza A Khan', 9 => 'Uncle'])]);
        $this->assertFalse($check['ready']);
        $question = collect($check['questions'])->firstWhere('key', 'guardian:3331234567');
        $this->assertNull($question['answer']);
        $this->assertStringContainsString('Raza A. Khan (already here) and Raza Ahmed (guardian of Usman Raza)', $question['text']);
        $this->save($check)->assertUnprocessable()->assertJsonPath('errors.rows.0', 'Answer every question first.');

        $this->save($check, ['guardian:3331234567' => 'different'])->assertCreated();
        // The second row has the known guardian's name; the first one got a new guardian.
        $this->assertSame($known, (int) DB::table('students')->where('gr_no', 'like', '%-1502')->value('guardian_id'));
        $new = DB::table('students')->where('gr_no', 'like', '%-1501')->value('guardian_id');
        $this->assertSame('Raza Ahmed', DB::table('guardians')->where('id', $new)->value('name'));

        $this->save($this->read([$this->row([0 => '1601'])]), ['guardian:3331234567' => 'same'])->assertCreated();
    }

    public function test_limits_and_permissions(): void
    {
        $info = tenant('system_info');
        $info['general']['student_capacity'] = DB::table('students')->where('active', 1)->count() + 1;
        tenant()->system_info = $info;
        $check = $this->read([$this->row(), $this->row([0 => '1502'])]);
        $this->assertStringContainsString('room for 1 more student', $check['blocker']);
        $this->save($check)->assertUnprocessable();

        $this->actingAs($this->userWithPermissions(['students.add']));
        $this->assertStringContainsString('may not add guardians', $this->read([$this->row()])['blocker']);
        $this->actingAs($this->userWithPermissions(['students.index']));
        $this->getJson($this->url())->assertForbidden();
        $this->save($check)->assertForbidden();
    }

    public function test_files_that_cannot_be_read(): void
    {
        $send = fn (UploadedFile $file) => $this->post($this->url('/read'), ['file' => $file], ['Accept' => 'application/json'])->assertUnprocessable()->json('errors.file.0');
        $this->assertStringContainsString('.xlsx', $send(UploadedFile::fake()->createWithContent('students.xls', 'x')));
        $this->assertStringContainsString('not an Excel workbook', $send(UploadedFile::fake()->createWithContent('students.xlsx', 'not a workbook')));
        $this->assertStringContainsString('Missing: GR number', $send($this->file([['Ali']], ['Student name'])));
        $this->assertStringContainsString('no rows', $send($this->file([])));

        // A csv saved by Excel in another country: semicolons and old letters.
        $csv = implode(';', self::HEADINGS) . ";House\r\n1801;Ren\xE9 Khan;Raza;Male;25.03.2018;Class 1;{$this->section};1 Apr 2025;;;0333 1234567;;\r\n";
        $data = $this->post($this->url('/read'), ['file' => UploadedFile::fake()->createWithContent('s.csv', $csv)], ['Accept' => 'application/json'])->assertOk()->json('data');
        $this->assertSame(['House'], $data['ignored']);
        $this->assertSame(['René Khan', '2018-03-25'], [$data['check']['rows'][0]['cells']['name'], $data['check']['rows'][0]['cells']['date_of_birth']]);
    }

    public function test_undo_takes_back_unused_records_only(): void
    {
        $before = [DB::table('students')->count(), DB::table('guardians')->count(), DB::table('academic_session_history')->count(), DB::table('additional_fees')->count()];
        $id = $this->save($this->read([$this->row(), $this->row([0 => '1502'])]))->assertCreated()->json('data.id');
        $student = DB::table('students')->where('gr_no', 'like', '%-1502')->value('id');

        $attendance = DB::table('student_attendances')->insertGetId(['student_id' => $student, 'date' => '2025-10-20', 'status' => 1, 'created_by' => 1]);
        $this->deleteJson($this->tenantUrl("spa-api/v1/imports/runs/{$id}"))->assertStatus(409)->assertJsonPath('message', fn ($text) => str_contains($text, '1 of these students is already in use'));
        DB::table('student_attendances')->where('id', $attendance)->delete();

        $this->deleteJson($this->tenantUrl("spa-api/v1/imports/runs/{$id}"))->assertNoContent();
        $this->assertSame($before, [DB::table('students')->count(), DB::table('guardians')->count(), DB::table('academic_session_history')->count(), DB::table('additional_fees')->count()]);
        $this->deleteJson($this->tenantUrl("spa-api/v1/imports/runs/{$id}"))->assertStatus(409);
        $this->assertNotNull($this->getJson($this->url())->json('data.recent.0.undone_at'));
    }
}
