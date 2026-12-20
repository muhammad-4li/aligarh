<?php

namespace App\Http\Controllers\Spa\V1\Students;

use App\Http\Controllers\Controller;
use App\Model\Certificate;
use App\Model\Student;
use App\OpenApi\Spa\CertificateInput;
use App\OpenApi\Spa\CertificateResponse;
use App\OpenApi\Spa\CertificateTemplatesResponse;
use App\Services\Students\CertificateTemplates;
use App\Support\Dates;
use App\Support\SafeHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/** Certificates written for a student (transfer, character, or any other), kept as formatted HTML. */
class CertificateController extends Controller
{
    #[OA\Operation\Get(path: '/students/{student}/certificate-templates', operationId: 'certificateTemplates', summary: 'The school\'s ready-made certificates, filled in for the student', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(CertificateTemplatesResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function templates(Student $student, CertificateTemplates $templates): JsonResponse
    {
        $student->loadMissing('StdClass:id,name');

        return response()->json(['data' => $templates->for($student)]);
    }

    #[OA\Operation\Get(path: '/certificates/{certificate}', operationId: 'showCertificate', summary: 'A saved certificate', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'certificate', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(CertificateResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No such certificate')]
    public function show(Certificate $certificate): JsonResponse
    {
        return response()->json(['data' => $this->toApi($certificate)]);
    }

    #[OA\Operation\Post(path: '/students/{student}/certificates', operationId: 'addCertificate', summary: 'Save a new certificate for the student', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(CertificateInput::class))]
    #[OA\Response(response: 201, description: 'Saved', content: new OA\Schema\Ref(CertificateResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request, Student $student): JsonResponse
    {
        [$title, $html] = $this->validated($request);

        $certificate = new Certificate;
        $certificate->forceFill([
            'student_id' => $student->id,
            'title' => $title,
            'certificate' => $html,
            'created_by' => $request->user()->id,
        ])->save();

        return response()->json(['data' => $this->toApi($certificate)], 201);
    }

    #[OA\Operation\Put(path: '/certificates/{certificate}', operationId: 'updateCertificate', summary: 'Change a saved certificate', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'certificate', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(CertificateInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(CertificateResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, Certificate $certificate): JsonResponse
    {
        [$title, $html] = $this->validated($request);
        $certificate->forceFill(['title' => $title, 'certificate' => $html, 'updated_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($certificate)]);
    }

    /** @return array{0: string, 1: string} */
    private function validated(Request $request): array
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'html' => ['required', 'string', 'max:500000'],
        ], ['title.required' => 'Give the certificate a title.', 'html.required' => 'The certificate is empty.']);

        $html = SafeHtml::clean($request->input('html'));
        if (trim(strip_tags($html)) === '') {
            throw ValidationException::withMessages(['html' => 'The certificate is empty.']);
        }

        return [trim((string) $request->input('title')), $html];
    }

    private function toApi(Certificate $certificate): array
    {
        $certificate->loadMissing('Student:id,name');

        return [
            'id' => $certificate->id,
            'title' => $certificate->title,
            // Older certificates were saved by the classic editor without cleaning.
            'html' => SafeHtml::clean($certificate->certificate),
            'student' => $certificate->Student ? ['id' => $certificate->Student->id, 'name' => $certificate->Student->name] : null,
            'updated_at' => Dates::iso($certificate->getRawOriginal('updated_at') ?? $certificate->getRawOriginal('created_at')),
        ];
    }
}
