<?php

namespace App\Http\Controllers\Web;

use App\Models\M_GymReview;
use App\Models\M_GymReviewPhoto;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_GymReview
{
	protected $user;
	protected $M_GymReview;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_GymReview = new M_GymReview();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		checkAccess('gym_review', 'a_read');

		$user = $this->user;

		$data['title'] = 'Gym Review Data';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Gym Review', 'link' => ''],
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];
			$scopedGymIds = getUserScopedGymIds($request->user());
			$data = $this->M_GymReview->getAllData($scopedGymIds);

			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('pl_name', function ($row) {
					return $row->pl_name . ' (' . $row->pl_type . ')';
				})
				->addColumn('rating', function ($row) {
					$rating = max(0, min(5, (int) $row->gr_rating));
					$stars = '<span class="d-inline-flex align-items-center gap-1" title="' . $rating . '/5">';

					for ($i = 1; $i <= 5; $i++) {
						$stars .= $i <= $rating
							? '<i class="bx bxs-star" style="color:#f59e0b; font-size:1.15rem;"></i>'
							: '<i class="bx bx-star" style="color:#cbd5e1; font-size:1.15rem;"></i>';
					}

					return $stars . '</span>';
				})
				->addColumn('date_review', function ($row) {
					return Carbon::parse($row->date_review)->format('d M Y H:i');
				})
				->addColumn('status', function ($row) {
					return $row->gr_is_approved == 1 ? '<span class="badge bg-success">Published</span>' : '<span class="badge bg-danger">Unpublished</span>';
				})
				->addColumn('action', function ($row) {
					$encryptedId = Crypt::encrypt($row->id);

					$dropdown = '
						<div class="dropdown d-inline">
							<button class="btn btn-sm btn-label-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
								<i class="fas fa-ellipsis-v"></i>
							</button>
							<ul class="dropdown-menu dropdown-menu-end shadow-sm">';

					$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-detail" data-id="' . $encryptedId . '">
										<i class="fas fa-eye text-info me-2"></i> Detail
									</a>
								</li>';

					$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-edit" data-id="' . $encryptedId . '">
										<i class="fas fa-pencil-alt text-warning me-2"></i> Edit
									</a>
								</li>';

					$dropdown .= '<li><hr class="dropdown-divider"></li>
								<li>
									<a href="javascript:void(0)" class="dropdown-item text-danger btn-delete" data-id="' . $encryptedId . '">
										<i class="fas fa-trash-alt me-2"></i> Hapus
									</a>
								</li>
							</ul>
						</div>
					';
					return $dropdown;
				})
				->rawColumns(['rating', 'status', 'action'])
				->make(true);
		}

		return view('pages.home.gym_review.index', compact('user', 'data'));
	}

	/**
	 * Show the form for creating a new resource.
	 */
	public function create()
	{
		//
	}

	/**
	 * Store a newly created resource in storage.
	 */
	public function store(Request $request)
	{
		checkAccess('gym_review', 'a_create');

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		// âœ… Check Data 
		$existsDay = M_GymReview::where('membership_id', $request->membership_id)
			->where('gym_id', $request->gym_id)
			->exists();

		if ($existsDay) {
			return response()->json([
				'status' => false,
				'message' => 'This user is already reviewed gym on this membership.'
			]);
		}

		try {
			DB::beginTransaction();

			$data = M_GymReview::create([
				'membership_id' => $request->membership_id,
				'gym_id' => $request->gym_id,
				'gr_review' => $request->gr_review,
				'gr_rating' => $request->gr_rating,
				'gr_is_approved' => $request->gr_is_approved,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'Gym Review Data', "Add Gym Review:\n" . json_encode($data, JSON_PRETTY_PRINT));

			// Upload multiple slide photos
			if ($request->hasFile('slide_photos')) {
				uploadMultipleImages(
					modelClass: M_GymReviewPhoto::class,
					foreignKey: 'gym_review_id',
					foreignId: $data->id,
					files: $request->file('slide_photos'),
					photoField: 'grp_photo',
					folderPath: 'uploads/review',
					userId: $request->user()->id
				);
			}

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => "Data has been saved successfully."
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => 'Failed To Add Data',
				'error' => safeExceptionMessage($e)
			]);
		}
	}

	/**
	 * Display the specified resource.
	 */
	public function show($idEncrypted)
	{
		checkAccess('gym_review', 'a_read');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_GymReview->getDetailDataById($id);

		$detail = DB::table('tbl_gym_review_photos')->where('gym_review_id', $id)->get();

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			]);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $this->user)) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk cabang gym ini.'
			], 403);
		}

		return response()->json([
			'status' => true,
			'message' => 'Data retrieved successfully.',
			'data' => $data,
			'detail' => $detail
		]);
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit($idEncrypted)
	{
		checkAccess('gym_review', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_GymReview->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			]);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $this->user)) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk cabang gym ini.'
			], 403);
		}

		return response()->json([
			'status' => true,
			'message' => 'Data retrieved successfully.',
			'data' => $data,
			'id' => $idEncrypted
		]);
	}

	/**
	 * Update the specified resource in storage.
	 */
	public function update(Request $request, $id)
	{
		checkAccess('gym_review', 'a_update');

		$data = M_GymReview::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $request->user())) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk cabang gym ini.',
			], 403);
		}

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			// ðŸ”¥ take data before updating
			$before = $data->toArray();

			$data->update([
				'membership_id' => $request->membership_id,
				'gym_id' => $request->gym_id,
				'gr_review' => $request->gr_review,
				'gr_rating' => $request->gr_rating,
				'gr_is_approved' => $request->gr_is_approved,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// ðŸ”¥ retrieve data after update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Gym Review Data',
				"Update Gym Review ID: {$id}\n" .
					"Before:\n" . json_encode($before, JSON_PRETTY_PRINT) . "\n\n" .
					"After:\n" . json_encode($after, JSON_PRETTY_PRINT)
			);

			// Upload multiple slide photos
			if ($request->hasFile('slide_photos')) {
				uploadMultipleImages(
					modelClass: M_GymReviewPhoto::class,
					foreignKey: 'gym_review_id',
					foreignId: $id,
					files: $request->file('slide_photos'),
					photoField: 'grp_photo',
					folderPath: 'uploads/review',
					userId: $request->user()->id
				);
			}

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => "Data has been updated successfully."
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => "Failed to update data",
				'error' => safeExceptionMessage($e)
			]);
		}
	}

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy(Request $request, $id)
	{
		checkAccess('gym_review', 'a_delete');

		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data = M_GymReview::find($id);
		$photos = M_GymReviewPhoto::where('gym_review_id', $id)->get();

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $request->user())) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk cabang gym ini.',
			], 403);
		}

		try {
			DB::beginTransaction();

			// save old data before deleting it
			$oldData = $data->toArray();

			saveLogActivity(
				$request->user()->id,
				'Delete',
				'Gym Review Data',
				"Delete Gym Review:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
			);

			// Delete Photo if exists
			deleteMultiplePhotos($photos, 'grp_photo');

			M_GymReviewPhoto::where('gym_review_id', $id)->delete();
			$data->delete();

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => 'Successfully deleted data!'
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => 'Failed to delete data!',
				'error' => safeExceptionMessage($e)
			]);
		}
	}

	private function validationData(Request $request)
	{
		return Validator::make($request->all(), [
			'membership_id'  => 'required|exists:tbl_memberships,id',
			'gym_id'         => 'required|exists:tbl_gyms,id',
			'gr_review'      => 'required|string|max:1000',
			'gr_rating'      => 'required|integer|min:1|max:5',
			'gr_is_approved' => 'required|boolean',
		], [
			'membership_id.required' => 'Must Be Filled.',
			'gym_id.required' => 'Must Be Filled.',
			'gr_review.required' => 'Must Be Filled.',
			'gr_rating.required' => 'Must Be Filled.',
			'gr_is_approved.required' => 'Must Be Filled.',
		]);
	}
}
