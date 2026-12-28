<?php

namespace App\Http\Controllers\Spa\V1\Performance;

use App\Http\Controllers\Controller;
use App\OpenApi\Spa\PerformanceRulesInput;
use App\OpenApi\Spa\PerformanceRulesResponse;
use App\Services\Performance\PerformanceSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/** The weights and limits of the performance reports (System settings, Performance). */
class PerformanceSettingsController extends Controller
{
    /** Groups whose shares must add up to 100. */
    private const WEIGHTS = [
        'student_weights' => ['exams', 'quizzes', 'attendance', 'reviews'],
        'subject_weights' => ['exams', 'quizzes'],
        'teacher_weights' => ['appraisal', 'attendance', 'results', 'records'],
        'employee_weights' => ['appraisal', 'attendance'],
    ];

    private const LIMITS = [
        'bands' => ['excellent', 'good', 'satisfactory'],
        'subjects' => ['strong', 'weak', 'below_class', 'drop'],
        'attendance' => ['good', 'low'],
    ];

    /** Limits that must go down in this order. */
    private const ORDER = [
        'bands' => ['excellent', 'good', 'satisfactory'],
        'subjects' => ['strong', 'weak'],
        'attendance' => ['good', 'low'],
    ];

    public function __construct(private PerformanceSettings $settings) {}

    #[OA\Operation\Get(path: '/settings/performance', operationId: 'performanceSettings', summary: 'How the performance reports work out scores', tags: ['Administration'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(PerformanceRulesResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->settings->rules()]);
    }

    #[OA\Operation\Put(path: '/settings/performance', operationId: 'updatePerformanceSettings', summary: 'Change how the performance reports work out scores', description: 'Each set of weights adds up to 100.', tags: ['Administration'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(PerformanceRulesInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(PerformanceRulesResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request): JsonResponse
    {
        $rules = [];
        foreach (self::WEIGHTS + self::LIMITS as $group => $keys) {
            $rules[$group] = ['required', 'array:' . implode(',', $keys)];
            foreach ($keys as $key) {
                $rules["{$group}.{$key}"] = ['required', 'integer', 'between:0,100'];
            }
        }
        $data = $request->validate($rules, ['*.*.required' => 'Enter a number.', '*.*.integer' => 'Enter a whole number.', '*.*.between' => 'Enter a number from 0 to 100.']);

        $errors = [];
        foreach (array_keys(self::WEIGHTS) as $group) {
            if (array_sum($data[$group]) !== 100) {
                $errors[$group] = 'The shares must add up to 100. They add up to ' . array_sum($data[$group]) . '.';
            }
        }
        foreach (self::ORDER as $group => $keys) {
            foreach (array_slice($keys, 1) as $index => $key) {
                if ($data[$group][$key] >= $data[$group][$keys[$index]]) {
                    $errors["{$group}.{$key}"] = "This must be lower than {$data[$group][$keys[$index]]}.";
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $this->settings->save($data);

        return response()->json(['data' => $this->settings->rules()]);
    }
}
