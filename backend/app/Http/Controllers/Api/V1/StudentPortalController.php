<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PortalService;
use Illuminate\Http\Request;

class StudentPortalController extends Controller
{
    public function __construct(private PortalService $portal) {}

    /** Full overview for the logged-in student. */
    public function me(Request $request)
    {
        $student = $this->portal->currentStudent($request->user());

        abort_unless($student, 404, 'This account is not linked to a student record.');

        return response()->json([
            'data' => $this->portal->studentOverview($student),
        ]);
    }
}
