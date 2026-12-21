<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\StatementService;
use Illuminate\Http\Request;

class StatementController extends Controller
{
    public function __construct(private StatementService $statements) {}

    public function student(string $studentId, Request $request)
    {
        $student = Student::findOrFail($studentId);
        abort_unless(
            $request->user()->hasPermissionTo('invoice.view') || $request->user()->hasPermissionTo('finance.report'),
            403
        );
        abort_unless(
            $request->user()->hasRole('super_admin') || $request->user()->school_id === $student->school_id,
            403
        );

        return response()->json([
            'data' => $this->statements->forStudent($student, $request->query('from'), $request->query('to')),
        ]);
    }
}
