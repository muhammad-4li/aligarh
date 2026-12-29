<?php

namespace App\Http\Controllers\Spa\V1;

use App\Http\Controllers\Controller;
use App\Model\AcademicSession;
use App\Model\ImportRun;
use App\OpenApi\Spa\ImportCheckResponse;
use App\OpenApi\Spa\ImportReadResponse;
use App\OpenApi\Spa\ImportRowsInput;
use App\OpenApi\Spa\ImportRunResponse;
use App\OpenApi\Spa\ImportSetupResponse;
use App\Services\Imports\BookImport;
use App\Services\Imports\EmployeeImport;
use App\Services\Imports\ExpenseImport;
use App\Services\Imports\Importer;
use App\Services\Imports\ItemImport;
use App\Services\Imports\Spreadsheet;
use App\Services\Imports\StudentImport;
use App\Services\Imports\TeacherImport;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Adding many records from an Excel file: download the template, send the filled file (`read`), correct
 * rows on screen (`check`), then save them all. Nothing is saved before the last step, and nothing at all
 * while a row has a mistake. An import can be undone while its records are unused.
 */
class ImportController extends Controller
{
    /** Each needs the permission of its one-by-one form; see Importer::permission(). */
    public const TYPES = [
        'students' => StudentImport::class,
        'teachers' => TeacherImport::class,
        'employees' => EmployeeImport::class,
        'books' => BookImport::class,
        'items' => ItemImport::class,
        'expenses' => ExpenseImport::class,
    ];

    public function __construct(private Permissions $permissions) {}

    #[OA\Operation\Get(path: '/imports/{type}', operationId: 'importSetup', summary: 'What an import needs, and the latest ones', description: 'Needs the permission to add one such record.', tags: ['Imports'])]
    #[OA\Parameter\Path(name: 'type', schema: new OA\Schema(type: 'string', enum: ['students', 'teachers', 'employees', 'books', 'items', 'expenses']))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ImportSetupResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function show(Request $request, string $type): JsonResponse
    {
        $importer = $this->importer($request, $type);

        return response()->json(['data' => [
            'columns' => array_map(fn (array $column) => array_diff_key($column, ['example' => 0]), $importer->columns()),
            'most_rows' => Importer::MOST_ROWS,
            'recent' => ImportRun::query()->with('creator:id,name')->where('type', $type)->latest('id')->limit(5)->get()->map($this->run(...)),
        ]]);
    }

    #[OA\Operation\Get(path: '/imports/{type}/template', operationId: 'importTemplate', summary: 'The Excel file to fill in', tags: ['Imports'])]
    #[OA\Parameter\Path(name: 'type', schema: new OA\Schema(type: 'string', enum: ['students', 'teachers', 'employees', 'books', 'items', 'expenses']))]
    #[OA\Response(response: 200, description: 'An .xlsx file')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function template(Request $request, string $type, Spreadsheet $sheets): BinaryFileResponse
    {
        $importer = $this->importer($request, $type);

        return response()->download($sheets->template($importer->columns()), "{$type}.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    #[OA\Operation\Post(path: '/imports/{type}/read', operationId: 'readImport', summary: 'Read and check a filled file', description: 'Nothing is saved.', tags: ['Imports'])]
    #[OA\Parameter\Path(name: 'type', schema: new OA\Schema(type: 'string', enum: ['students', 'teachers', 'employees', 'books', 'items', 'expenses']))]
    #[OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(
        type: 'object',
        required: ['file'],
        properties: [new OA\Property(property: 'file', schema: new OA\Schema(description: '.xlsx or .csv, up to 5 MB', type: 'string', format: 'binary'))],
    )))]
    #[OA\Response(response: 200, description: 'The rows and what is wrong with them', content: new OA\Schema\Ref(ImportReadResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function read(Request $request, string $type, Spreadsheet $sheets): JsonResponse
    {
        $importer = $this->importer($request, $type);
        $request->validate(['file' => ['required', 'file', 'extensions:xlsx,csv', 'max:5120']], [
            'file.extensions' => 'Choose an Excel workbook (.xlsx) or a .csv file. Save an older .xls file as .xlsx first.',
            'file.max' => 'The file must be 5 MB or smaller.',
        ]);
        ['rows' => $rows, 'ignored' => $ignored] = $sheets->read($request->file('file'), $importer->columns());

        return response()->json(['data' => ['ignored' => $ignored, 'check' => $importer->check($rows, [], $request->user())->toApi()]]);
    }

    #[OA\Operation\Post(path: '/imports/{type}/check', operationId: 'checkImport', summary: 'Check the rows again after correcting them; nothing is saved', tags: ['Imports'])]
    #[OA\Parameter\Path(name: 'type', schema: new OA\Schema(type: 'string', enum: ['students', 'teachers', 'employees', 'books', 'items', 'expenses']))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ImportRowsInput::class))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ImportCheckResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function check(Request $request, string $type): JsonResponse
    {
        $importer = $this->importer($request, $type);
        $data = $this->rows($request);

        return response()->json(['data' => $importer->check($data['rows'], $data['answers'], $request->user())->toApi()]);
    }

    #[OA\Operation\Post(path: '/imports/{type}', operationId: 'saveImport', summary: 'Add all the rows', description: 'All or nothing. Mistakes come back as errors named "<row>|<column>".', tags: ['Imports'])]
    #[OA\Parameter\Path(name: 'type', schema: new OA\Schema(type: 'string', enum: ['students', 'teachers', 'employees', 'books', 'items', 'expenses']))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ImportRowsInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(ImportRunResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request, string $type): JsonResponse
    {
        $importer = $this->importer($request, $type);
        $data = $this->rows($request);
        $user = $request->user();

        $run = DB::transaction(function () use ($importer, $type, $data, $user) {
            // One import at a time, so a file sent twice at once cannot add its rows twice.
            AcademicSession::query()->orderBy('id')->lockForUpdate()->first(['id']);
            $check = $importer->check($data['rows'], $data['answers'], $user);
            if (! $check->ready()) {
                throw ValidationException::withMessages(array_map(fn (string $message) => [$message], $check->problems) ?: [
                    'rows' => $check->blocker ?? 'Answer every question first.',
                ]);
            }

            return ImportRun::query()->create([
                'type' => $type, 'file_name' => $data['file_name'], 'rows' => count($check->rows), 'created' => $importer->save($check, $user), 'created_by' => $user->id,
            ]);
        });

        return response()->json(['data' => $this->run($run->load('creator:id,name'))], 201);
    }

    #[OA\Operation\Delete(path: '/imports/runs/{id}', operationId: 'undoImport', summary: 'Take back everything an import added', description: 'Only while the records are unused.', tags: ['Imports'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Undone')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 409, description: 'Some of its records are in use; nothing is removed', content: new OA\Schema\Ref(\App\OpenApi\Spa\Message::class))]
    public function undo(Request $request, int $id): Response|JsonResponse
    {
        $importer = $this->importer($request, ImportRun::query()->findOrFail($id)->type);
        $problem = DB::transaction(function () use ($importer, $id, $request) {
            $run = ImportRun::query()->lockForUpdate()->findOrFail($id);
            if ($run->undone_at !== null) {
                return 'This import is undone already.';
            }
            $problem = $importer->undo($run->created);
            if ($problem === null) {
                $run->update(['undone_at' => now(), 'undone_by' => $request->user()->id]);
            }

            return $problem;
        });

        return $problem === null ? response()->noContent() : response()->json(['message' => $problem], 409);
    }

    private function importer(Request $request, string $type): Importer
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $importer = app(self::TYPES[$type]);
        abort_unless($this->permissions->allows($request->user(), $importer->permission()), 403, 'You do not have permission to do this.');

        return $importer;
    }

    /** @return array{rows: list<array{id: int, cells: array<string, string>}>, answers: array<string, string>, file_name: ?string} */
    private function rows(Request $request): array
    {
        $data = $request->validate([
            'rows' => ['required', 'array', 'list', 'max:' . Importer::MOST_ROWS],
            'rows.*.id' => ['required', 'integer', 'distinct'],
            'rows.*.cells' => ['required', 'array', 'max:60'],
            'rows.*.cells.*' => ['nullable', 'string', 'max:5000'],
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'string', 'max:50'],
            'file_name' => ['nullable', 'string', 'max:255'],
        ]);

        return [
            'rows' => array_map(fn (array $row) => ['id' => (int) $row['id'], 'cells' => array_map(strval(...), $row['cells'])], $data['rows']),
            'answers' => array_filter($data['answers'] ?? [], fn ($answer) => $answer !== null),
            'file_name' => $data['file_name'] ?? null,
        ];
    }

    private function run(ImportRun $run): array
    {
        return [
            'id' => $run->id,
            'file_name' => $run->file_name,
            'rows' => $run->rows,
            'by' => $run->creator?->name,
            'at' => $run->created_at?->toIso8601String(),
            'undone_at' => $run->undone_at?->toIso8601String(),
        ];
    }
}
