<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;

class SearchEmployee extends Controller
{
	public function index(Request $request)
	{
		$employees = new Employee();
		if ($request->query('s')) {
			$searchFieldable = array_flip($employees->getTableColumns());
			$searchCondition = json_decode("[$request->s]", true);
			foreach ($searchCondition as $key => $condition) {
				if (!isset($searchFieldable[$condition['searchField']])) {
					return response()->json([
						'message' => 'Error getRecords!',
						'errors' => 'The form not have field name: ' . $condition['searchField'],
						'success' => false,
					], 400);
				}

				switch ($condition['searchOperator']) {
					case "Contains":
						$employees = $employees->where($condition['searchField'], 'like', '%' . $condition['searchText'] . '%');
						break;
					case "Between":
						$employees = $employees->whereBetween($condition['searchField'], explode(";", $condition['searchText']));
						break;
					case "Is":
						$employees = $employees->where($condition['searchField'], $condition['searchText']);
						break;
					default:
						$employees = $employees->where($condition['searchField'], $condition['searchText']);
						break;
				}
			}
		}
		$employees = $employees->paginate(200);

		return response()->json([
			'message' => 'Fetch successfully!',
			'result' => $employees,
			'success' => true,
		], 200);
	}
}
