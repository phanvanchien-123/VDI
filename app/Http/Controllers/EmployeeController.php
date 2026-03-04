<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = (int) $request->integer('per_page', 10);
        $search = trim((string) $request->get('search', ''));

        $query = Employee::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $digits = preg_replace('/\D+/', '', $search);
                if ($digits !== '' && preg_match('/^\d+$/', $digits) === 1) {
                    // Numeric-like input: match code strictly by digits or prefix
                    $q->whereRaw("regexp_replace(code, '[^0-9]', '', 'g') = ?", [$digits])
                        ->orWhere('code', 'ILIKE', $digits . '%');
                } else {
                    // Text-like input: search by full_name only
                    $q->where('first_name', 'ILIKE', "%{$search}%");
                }
            });
        }

        $paginator = $query
            ->orderBy('first_name')
            ->paginate($perPage)
            ->appends($request->query())
            ->through(function (Employee $e) {
                return [
                    'name' => (string) $e->first_name,
                    'position' => (string) ($e->designation_name ?? ''),
                    'department' => (string) ($e->department_name ?? ''),
                    'email' => $e->email,
                    'phone' => $e->phone,
                    'employeeCode' => $e->code,
                    'status' => $e->status,
                    'location_name' => $e->location_name,
                    'dateOfJoining' => optional($e->date_of_join)->toDateString(),
                    'manager' => $e->report_to_name,
                ];
            });

        return Inertia::render('employee/index', [
            'title' => 'Employee Management',
            'employees' => $paginator,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if ($q === '') {
            return response()->json(['data' => []]);
        }

        $results = Employee::query()
            ->select(['id', 'code', 'first_name', 'department_name', 'designation_name'])
            ->where(function ($query) use ($q) {
                $digits = preg_replace('/\D+/', '', $q);
                if ($digits !== '' && preg_match('/^\d+$/', $digits) === 1) {
                    // Numeric input: suggest by prefix of digits in code, also plain code prefix
                    $query->whereRaw("regexp_replace(code, '[^0-9]', '', 'g') LIKE ?", [$digits . '%'])
                        ->orWhere('code', 'ILIKE', $digits . '%');
                } else {
                    // Text input: suggest by name prefix
                    $query->where('first_name', 'ILIKE', $q . '%');
                }
            })
            ->orderByRaw("CASE WHEN code ILIKE ? THEN 0 ELSE 1 END", [$q . '%'])
            ->orderBy('first_name')
            ->limit(10)
            ->get()
            ->map(function (Employee $e) {
                return [
                    'id' => $e->id,
                    'code' => $e->code,
                    'full_name' => $e->first_name,
                    'subtitle' => trim(($e->designation_name ?? '') . ' · ' . ($e->department_name ?? ''), ' · '),
                ];
            });

        return response()->json(['data' => $results]);
    }
}
