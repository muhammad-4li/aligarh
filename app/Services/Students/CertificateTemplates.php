<?php

namespace App\Services\Students;

use App\Model\Student;
use Carbon\CarbonImmutable;

/**
 * The ready-made certificates in config/certificates.php, filled in for one student, as the classic
 * certificate screen does in the browser. Placeholders look like {{name}}.
 */
class CertificateTemplates
{
    private const TITLES = [
        'transfer_certificate' => 'Transfer certificate',
        'character_certificate' => 'Character certificate',
    ];

    /** @return list<array{key: string, title: string, html: string}> */
    public function for(Student $student): array
    {
        $values = $this->values($student);
        $templates = [];

        foreach ((array) config('certificates') as $key => $html) {
            $filled = preg_replace_callback('/{{\s*([a-z_]+)\s*}}/', fn ($match) => e($values[$match[1]] ?? ''), (string) $html);
            $templates[] = [
                'key' => (string) $key,
                'title' => self::TITLES[$key] ?? ucfirst(str_replace('_', ' ', (string) $key)),
                'html' => (string) $filled,
            ];
        }

        return $templates;
    }

    /** @return array<string, string> */
    private function values(Student $student): array
    {
        $date = fn (?string $raw, string $format = 'd/m/Y') => $raw ? CarbonImmutable::parse($raw)->format($format) : '';
        $male = $student->gender !== 'Female';
        $birth = $student->getRawOriginal('date_of_birth');

        return [
            'name' => (string) $student->name,
            'father_name' => (string) $student->father_name,
            'gr_no' => (string) $student->gr_no,
            'class_name' => (string) $student->StdClass?->name,
            'religion' => (string) $student->religion,
            'place_of_birth' => (string) $student->place_of_birth,
            'last_school' => (string) $student->last_school,
            'cause_of_leaving' => (string) $student->cause_of_leaving,
            'date_of_birth' => $date($birth),
            'date_of_birth_inwords' => $date($birth, 'l jS \\of F Y'),
            'date_of_admission' => $date($student->getRawOriginal('date_of_admission')),
            'date_of_leaving' => $date($student->getRawOriginal('date_of_leaving')),
            'gender_name' => $male ? 'Mr.' : 'Miss.',
            'gender_father' => $male ? 'S/O' : 'D/O',
            'gender_his_her' => $male ? 'His' : 'Her',
        ];
    }
}
