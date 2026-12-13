<?php

namespace App\Http\Controllers\Api;

use App\Models\M_GymReview;
use App\Models\M_GymReviewPhoto;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class C_GymReview
{
	protected $M_GymReview;

	public function __construct()
	{
		$this->M_GymReview = new M_GymReview();
	}

	private function currentUser()
	{
		return request()->user();
	}

	public function index(Request $request)
	{
		// ✅ Pagination
		$perPage = $request->get('per_page', 10);
		$page    = $request->get('page', 1);

		// Query base
		if (isAdminRole($this->currentUser())) {
			$query = $this->M_GymReview->getAllDataApi();
		} else {
			$query = $this->M_GymReview->getDataByUserIdApi($this->currentUser()->id);
		}

		/**
		 * Optional filter SEBELUM paginate!
		 * status = 1 (published) | 0 (unpublished)
		 */
		if ($request->has('status')) {
			$query->where('gr.gr_is_approved', $request->status);
		}

		// Paginate
		$reviews = $query->paginate($perPage, ['*'], 'page', $page);

		// ✅ Transform data
		$data = $reviews->getCollection()->map(function ($row) {
			return [
				'id'           => $row->id,
				'plan_name'    => $row->pl_name,
				'plan_type'    => $row->pl_type,
				'rating'       => (int) $row->gr_rating,
				'review'       => $row->gr_review,
				'date_review'  => Carbon::parse($row->date_review)->format('Y-m-d H:i'),
				'is_published' => (bool) $row->gr_is_approved,
				'created_by'   => $row->created_by,
			];
		});

		return response()->json([
			'status' => true,
			'message' => 'Gym review data retrieved successfully.',
			'data' => $data,
			'meta' => [
				'current_page' => $reviews->currentPage(),
				'per_page'     => $reviews->perPage(),
				'total'        => $reviews->total(),
				'last_page'    => $reviews->lastPage(),
			],
		]);
	}

	public function store(Request $request)
	{
		// ✅ Validation
		$validator = Validator::make($request->all(), [
			'membership_id'  => 'required|exists:tbl_memberships,id',
			'gym_id'         => 'required|exists:tbl_gyms,id',
			'gr_review'      => 'required|string|max:1000',
			'gr_rating'      => 'required|integer|min:1|max:5',
			'slide_photos.*' => 'image|mimes:jpg,jpeg,png|max:2048',
		]);

		if ($validator->fails()) {
			return response()->json([
				'status' => false,
				'errors' => $validator->errors()
			], 422);
		}

		/**
		 * ✅ Check user already review this gym on this membership
		 */
		$exists = M_GymReview::where('membership_id', $request->membership_id)
			->where('gym_id', $request->gym_id)
			->where('created_by', $this->currentUser()->id)
			->exists();

		if ($exists) {
			return response()->json([
				'status'  => false,
				'message' => 'You have already reviewed this gym for this membership.'
			], 409);
		}

		try {
			DB::beginTransaction();

			// ✅ Save review

			$review = M_GymReview::create([
				'membership_id'  => $request->membership_id,
				'gym_id'         => $request->gym_id,
				'gr_review'      => $request->gr_review,
				'gr_rating'      => $request->gr_rating,
				'gr_is_approved' => 0,
				'created_by'     => $this->currentUser()->id,
				'created_at'     => now(),
			]);


			// ✅ Upload multiple photos (if exists)

			if ($request->hasFile('slide_photos')) {
				uploadMultipleImages(
					modelClass: M_GymReviewPhoto::class,
					foreignKey: 'gym_review_id',
					foreignId: $review->id,
					files: $request->file('slide_photos'),
					photoField: 'grp_photo',
					folderPath: 'uploads/review',
					userId: $this->currentUser()->id
				);
			}

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Gym review submitted successfully. Waiting for approval.',
				'data'    => [
					'id' => $review->id
				]
			], 201);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to submit gym review.',
				'error' => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
		}
	}

	public function show(Request $request, $idEncrypted)
	{
		// ✅ Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		// ✅ Get data (query builder)
		$data = M_GymReview::with([
			'gym',
			'membership',
			'photos'
		])->find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Gym review not found.'
			], 404);
		}

		// Authorization: Admin bebas, Customer hanya data miliknya sendiri
		if (!isAdminRole($this->currentUser()) && (int) $data->created_by !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		/**
		 * ✅ Build response (clean API format)
		 */
		return response()->json([
			'status'  => true,
			'message' => 'Gym review retrieved successfully.',
			'data'    => [
				'id'            => $data->id,
				'gym'           => [
					'id'   => $data->gym->id ?? null,
					'name' => $data->gym->name ?? null,
				],
				'membership'    => [
					'id'   => $data->membership->id ?? null,
					'name' => $data->membership->name ?? null,
				],
				'review'        => $data->gr_review,
				'rating'        => (int) $data->gr_rating,
				'is_approved'   => (bool) $data->gr_is_approved,
				'review_date'   => $data->created_at->format('Y-m-d H:i:s'),
				'photos'        => $data->photos->map(function ($photo) {
					return [
						'id'  => $photo->id,
						'url' => asset($photo->grp_photo)
					];
				})
			]
		], 200);
	}

	public function edit(Request $request, $idEncrypted)
	{
		// ✅ Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		// ✅ Get review
		$data = M_GymReview::with([
			'gym',
			'membership',
			'photos'
		])->find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Gym review not found.'
			], 404);
		}

		// Authorization: Admin bebas, Customer hanya data miliknya sendiri
		if (!isAdminRole($this->currentUser()) && (int) $data->created_by !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		/**
		 * ✅ Response for edit form
		 */
		return response()->json([
			'status'  => true,
			'message' => 'Gym review edit data retrieved successfully.',
			'data'    => [
				'id'              => $data->id,
				'gym_id'          => $data->gym_id,
				'membership_id'   => $data->membership_id,
				'gr_review'       => $data->gr_review,
				'gr_rating'       => (int) $data->gr_rating,
				'gr_is_approved'  => (bool) $data->gr_is_approved,
				'photos'          => $data->photos->map(function ($photo) {
					return [
						'id'  => $photo->id,
						'url' => asset($photo->grp_photo)
					];
				}),
				'created_at'      => $data->created_at->format('Y-m-d H:i:s')
			]
		], 200);
	}

	public function update(Request $request, $idEncrypted)
	{
		// ✅ Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		// ✅ Find review
		$data = M_GymReview::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Gym review not found.'
			], 404);
		}

		// Authorization: Admin bebas, Customer hanya data miliknya sendiri
		if (!isAdminRole($this->currentUser()) && (int) $data->created_by !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		// ✅ Validation
		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

		// Hanya admin yang boleh mengubah gr_is_approved
		$isApproved = isAdminRole($this->currentUser())
			? (bool) ($request->has('gr_is_approved') ? $request->gr_is_approved : $data->gr_is_approved)
			: $data->gr_is_approved;

			$data->update([
				'membership_id'  => $request->membership_id,
				'gym_id'         => $request->gym_id,
				'gr_review'      => $request->gr_review,
				'gr_rating'      => $request->gr_rating,
				'gr_is_approved' => $isApproved,
				'updated_by'     => $this->currentUser()->id,
				'updated_at'     => Carbon::now(),
			]);

			// ✅ Upload photos (optional)
			if ($request->hasFile('slide_photos')) {
				uploadMultipleImages(
					modelClass: M_GymReviewPhoto::class,
					foreignKey: 'gym_review_id',
					foreignId: $data->id,
					files: $request->file('slide_photos'),
					photoField: 'grp_photo',
					folderPath: 'uploads/review',
					userId: $this->currentUser()->id
				);
			}

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Gym review updated successfully.'
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update gym review.',
				'error'   => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
		}
	}

	public function destroy(Request $request, $idEncrypted)
	{
		// ✅ Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		// Find review (Eloquent model)
		$data = M_GymReview::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Gym review not found.'
			], 404);
		}

		// Authorization
		if (!isAdminRole($this->currentUser()) && (int) $data->created_by !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		// Get photos
		$photos = M_GymReviewPhoto::where('gym_review_id', $id)->get();

		try {
			DB::beginTransaction();

			// Delete physical image files
			if ($photos->count() > 0) {
				deleteMultiplePhotos($photos, 'grp_photo');
			}

			M_GymReviewPhoto::where('gym_review_id', $id)->delete();
			$data->delete();

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Gym review deleted successfully.'
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to delete gym review.',
				'error'   => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
		}
	}

	private function validationData(Request $request)
	{
		return Validator::make($request->all(), [
			'membership_id'  => 'required|exists:tbl_memberships,id',
			'gym_id'         => 'required|exists:tbl_gyms,id',
			'gr_review'      => 'required|string|max:1000',
			'gr_rating'      => 'required|integer|min:1|max:5',
			'gr_is_approved' => 'nullable|boolean',
		], [
			'membership_id.required' => 'Must Be Filled.',
			'gym_id.required' => 'Must Be Filled.',
			'gr_review.required' => 'Must Be Filled.',
			'gr_rating.required' => 'Must Be Filled.',
		]);
	}

	public function getShowByGymId($id)
	{
		$data = $this->M_GymReview->getShowByGymId($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Gym Review not found.'
			], 404);
		}

		// Format data sesuai kebutuhan Flutter
		$formattedData = $data->map(function ($gymReview) {
			return [
				'id' => $gymReview->id,
				'name' => $gymReview->name,
				'rating' => $gymReview->gr_rating,
				'review' => $gymReview->gr_review,
				'created_at' => $gymReview->date_review,
			];
		});

		return response()->json([
			'status'  => true,
			'message' => 'Gym Review retrieved successfully.',
			'data'    => $formattedData
		], 200);
	}
}
