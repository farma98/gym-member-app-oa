<?php

use Illuminate\Http\Request;

if (!function_exists('getDatatablePagination')) {
	function getDatatablePagination(Request $request, $maxLength = 100)
	{
		$start = max(0, (int) $request->input('start', 0));
		$length = (int) $request->input('length', 10);

		if ($length <= 0) {
			$length = 10;
		}

		// limit maximum
		if ($length > $maxLength) {
			return response()->json([
				'message' => "Pagination limit exceeded. Max {$maxLength} rows per page allowed.",
				'status' => 403
			], 403);
		}

		$page = (int) floor($start / $length) + 1;

		return [
			'start' => $start,
			'length' => $length,
			'page' => $page
		];
	}
}
