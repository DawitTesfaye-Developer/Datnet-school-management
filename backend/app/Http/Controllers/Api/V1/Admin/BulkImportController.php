<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\NumberGenerator;
use App\Support\SchoolContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BulkImportController extends Controller
{
    public function studentTemplate()
    {
        return response()->streamDownload(function () {
            echo "first_name,middle_name,last_name,date_of_birth,gender,grade_level_name,section_name,guardian_first_name,guardian_last_name,guardian_phone,guardian_email\n";
            echo "Abebe,,Kebede,2008-05-15,male,Grade 9,A,Desta,Kebede,+251911000111,desta@example.com\n";
        }, 'students-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function studentExport(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'school_director', 'registrar']), 403);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422);

        $students = Student::where('school_id', $school->id)->with('guardians')->orderBy('student_number')->get();

        return response()->streamDownload(function () use ($students) {
            echo "student_number,first_name,middle_name,last_name,date_of_birth,gender,status,guardian_name,guardian_phone\n";
            foreach ($students as $s) {
                $g = $s->guardians->first();
                $r = [$s->student_number, $s->first_name, $s->middle_name ?? '', $s->last_name,
                      $s->date_of_birth?->toDateString() ?? '', $s->gender ?? '', $s->status,
                      $g ? trim($g->first_name.' '.$g->last_name) : '', $g?->phone ?? ''];
                echo implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"', $r))."\n";
            }
        }, 'students-'.$school->code.'-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function studentPreview(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'school_director', 'registrar']), 403);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422);
        $request->validate(['csv' => ['required', 'string']]);

        $rows = $this->parseCsv($request->input('csv'));
        if (empty($rows)) return response()->json(['data' => ['rows' => [], 'errors' => ['No rows found']]]);

        $header = array_map(fn ($h) => trim(strtolower($h)), $rows[0]);
        $dataRows = array_slice($rows, 1);
        $req = ['first_name', 'last_name', 'grade_level_name', 'section_name'];
        $missing = array_diff($req, $header);
        if ($missing) {
            return response()->json(['data' => ['rows' => [], 'errors' => ['Missing: '.implode(', ', $missing)]]]);
        }

        $grades = GradeLevel::where('school_id', $school->id)->get()->keyBy('name');
        $sections = Section::where('school_id', $school->id)->get();

        $validated = [];
        $errors = [];
        foreach ($dataRows as $i => $row) {
            if (count($row) < 3) continue;
            $d = [];
            foreach ($header as $j => $c) $d[$c] = $row[$j] ?? '';
            $rowNum = $i + 2;
            $e = [];
            if (empty($d['first_name'])) $e[] = 'first_name required';
            if (empty($d['last_name'])) $e[] = 'last_name required';
            $grade = $grades->get($d['grade_level_name'] ?? '');
            if (!$grade) $e[] = "grade '{$d['grade_level_name']}' not found";
            $section = $grade ? $sections->where('grade_level_id', $grade->id)->where('name', $d['section_name'] ?? '')->first() : null;
            if ($grade && !$section) $e[] = "section '{$d['section_name']}' not found";
            if ($e) $errors[] = ['row' => $rowNum, 'errors' => $e, 'data' => $d];
            else $validated[] = [
                'row' => $rowNum,
                'first_name' => $d['first_name'],
                'last_name' => $d['last_name'],
                'grade_level_name' => $grade->name,
                'section_name' => $section->name,
            ];
        }

        return response()->json(['data' => [
            'total_rows' => count($dataRows),
            'valid_count' => count($validated),
            'error_count' => count($errors),
            'sample' => array_slice($validated, 0, 5),
            'errors' => array_slice($errors, 0, 20),
        ]]);
    }

    public function studentImport(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'school_director', 'registrar']), 403);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422);
        $request->validate(['csv' => ['required', 'string']]);

        $rows = $this->parseCsv($request->input('csv'));
        if (empty($rows)) abort(422, 'No rows.');

        $header = array_map(fn ($h) => trim(strtolower($h)), $rows[0]);
        $dataRows = array_slice($rows, 1);
        $grades = GradeLevel::where('school_id', $school->id)->get()->keyBy('name');
        $sections = Section::where('school_id', $school->id)->get();
        $year = AcademicYear::where('school_id', $school->id)->where('is_current', true)->first();

        $gen = app(NumberGenerator::class);
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($dataRows, $header, $grades, $sections, $school, $year, $gen, &$created, &$skipped) {
            foreach ($dataRows as $row) {
                if (count($row) < 3) continue;
                $d = [];
                foreach ($header as $j => $c) $d[$c] = $row[$j] ?? '';
                $grade = $grades->get($d['grade_level_name'] ?? '');
                $section = $grade ? $sections->where('grade_level_id', $grade->id)->where('name', $d['section_name'] ?? '')->first() : null;
                if (empty($d['first_name']) || empty($d['last_name']) || !$grade || !$section) { $skipped++; continue; }

                $exists = Student::where('school_id', $school->id)
                    ->where('first_name', $d['first_name'])
                    ->where('last_name', $d['last_name'])
                    ->when(!empty($d['date_of_birth']), fn ($q) => $q->whereDate('date_of_birth', $d['date_of_birth']))
                    ->exists();
                if ($exists) { $skipped++; continue; }

                $student = Student::create([
                    'school_id' => $school->id,
                    'student_number' => $gen->next(Student::class, 'student_number', $school, null),
                    'first_name' => $d['first_name'],
                    'middle_name' => $d['middle_name'] ?: null,
                    'last_name' => $d['last_name'],
                    'date_of_birth' => $d['date_of_birth'] ?: null,
                    'gender' => $d['gender'] ?: null,
                    'status' => 'active',
                ]);

                if ($year) {
                    Enrollment::create([
                        'school_id' => $school->id, 'student_id' => $student->id,
                        'academic_year_id' => $year->id, 'section_id' => $section->id,
                        'enrolled_at' => now(), 'status' => 'active',
                    ]);
                }

                if (!empty($d['guardian_first_name']) || !empty($d['guardian_phone'])) {
                    $guardian = null;
                    if (!empty($d['guardian_email'])) {
                        $guardian = Guardian::where('school_id', $school->id)->where('email', $d['guardian_email'])->first();
                    }
                    if (!$guardian) {
                        $guardian = Guardian::create([
                            'school_id' => $school->id,
                            'first_name' => $d['guardian_first_name'] ?? 'Guardian',
                            'last_name' => $d['guardian_last_name'] ?? $d['last_name'],
                            'phone' => $d['guardian_phone'] ?: null,
                            'email' => $d['guardian_email'] ?: null,
                        ]);
                    }
                    $student->guardians()->attach($guardian->id, ['is_primary' => true, 'relation' => 'parent']);
                }

                $created++;
            }
        });

        AuditLogger::log('admin.students.bulk_imported', $school, ['created' => $created, 'skipped' => $skipped]);

        return response()->json(['data' => ['created' => $created, 'skipped' => $skipped]]);
    }

    private function parseCsv(string $csv): array
    {
        $rows = [];
        $h = fopen('php://temp', 'r+');
        fwrite($h, $csv);
        rewind($h);
        while (($line = fgetcsv($h)) !== false) $rows[] = $line;
        fclose($h);
        return $rows;
    }
}
