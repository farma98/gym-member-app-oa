<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Notification;
use App\Models\M_Role;
use App\Models\M_User;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_Notification
{
	protected $user;
	protected $M_Notification;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_Notification = new M_Notification();
	}

	/**
	 * Display a listing of notifications.
	 */
	public function index(Request $request)
	{
		checkAccess('gym_notification', 'a_read');

		$user = $this->user;

		$data['title'] = 'Notification Data';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Notification', 'link' => ''],
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination;
			}

			$rows = $this->M_Notification->getAllData();

			return DataTables::of($rows)
				->addIndexColumn()
				->addColumn('nt_type', function ($row) {
					return match ($row->nt_type) {
						'payment'    => '<span class="badge bg-label-success">PAYMENT</span>',
						'membership' => '<span class="badge bg-label-primary">MEMBERSHIP</span>',
						'attendance' => '<span class="badge bg-label-info">ATTENDANCE</span>',
						default      => '<span class="badge bg-label-secondary">SYSTEM</span>',
					};
				})
				->addColumn('nt_is_read', function ($row) {
					return $row->nt_is_read
						? '<span class="badge bg-label-success">READ</span>'
						: '<span class="badge bg-label-warning">UNREAD</span>';
				})
				->addColumn('created_at', function ($row) {
					return $row->created_at
						? Carbon::parse($row->created_at)->translatedFormat('d M Y H:i')
						: '-';
				})
				->addColumn('action', function ($row) {
					$encryptedId = Crypt::encrypt($row->id);

					$dropdown = '
						<div class="dropdown d-inline">
							<button class="btn btn-sm btn-label-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
								<i class="fas fa-ellipsis-v"></i>
							</button>
							<ul class="dropdown-menu dropdown-menu-end shadow-sm">
								<li>
									<a href="javascript:void(0)" class="dropdown-item btn-detail" data-id="' . $encryptedId . '">
										<i class="fas fa-eye text-info me-2"></i> Detail
									</a>
								</li>';

					if (!$row->nt_is_read) {
						$dropdown .= '
								<li>
									<a href="javascript:void(0)" class="dropdown-item btn-read" data-id="' . $encryptedId . '">
										<i class="fas fa-check-double text-success me-2"></i> Mark Read
									</a>
								</li>';
					}

					$dropdown .= '
								<li><hr class="dropdown-divider"></li>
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
				->rawColumns(['nt_type', 'nt_is_read', 'action'])
				->make(true);
		}

		return view('pages.home.notification.index', compact('user', 'data'));
	}

	/**
	 * Send notification to a specific user or broadcast to all active customers.
	 */
	public function store(Request $request)
	{
		checkAccess('gym_notification', 'a_create');

		$targetMode = $request->input('target_mode', 'single');

		$rules = [
			'target_mode' => 'required|in:single,broadcast',
			'nt_type'     => 'required|in:system,payment,membership,attendance',
			'nt_title'    => 'required|string|max:255',
			'nt_message'  => 'required|string|max:2000',
		];

		if ($targetMode === 'single') {
			$rules['user_id'] = 'required|exists:tbl_users,id';
		}

		$validator = Validator::make($request->all(), $rules, [
			'user_id.required'    => 'Recipient user must be selected.',
			'nt_title.required'   => 'Title must be filled.',
			'nt_message.required' => 'Message must be filled.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'status' => false,
				'errors' => $validator->errors(),
			], 422);
		}

		try {
			DB::beginTransaction();

			$actorId = $request->user()->id;
			$sentCount = 0;

			if ($targetMode === 'broadcast') {
				$customerRoleIds = M_Role::where('r_level', 4)->pluck('id');
				$recipients = M_User::where('status', 1)
					->when($customerRoleIds->isNotEmpty(), fn($q) => $q->whereIn('role_id', $customerRoleIds))
					->pluck('id');

				foreach ($recipients as $recipientId) {
					sendUserNotification(
						(int) $recipientId,
						$request->nt_title,
						$request->nt_message,
						$request->nt_type,
						$actorId
					);
					$sentCount++;
				}
			} else {
				sendUserNotification(
					(int) $request->user_id,
					$request->nt_title,
					$request->nt_message,
					$request->nt_type,
					$actorId
				);
				$sentCount = 1;
			}

			saveLogActivity(
				$actorId,
				'Add',
				'Notification Data',
				"Send Notification ({$targetMode}, {$sentCount} recipients): {$request->nt_title}"
			);

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => "Notification sent successfully to {$sentCount} user(s).",
			], 200);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to send notification.',
				'error'   => app()->environment('local') ? $e->getMessage() : null,
			], 500);
		}
	}

	/**
	 * Display notification details.
	 */
	public function show($idEncrypted)
	{
		checkAccess('gym_notification', 'a_read');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = $this->M_Notification->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Data retrieved successfully.',
			'data'    => $data,
		]);
	}

	/**
	 * Mark notification as read.
	 */
	public function markRead(Request $request, $idEncrypted)
	{
		checkAccess('gym_notification', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_Notification::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		$data->update([
			'nt_is_read' => true,
			'updated_by' => $request->user()->id,
			'updated_at' => Carbon::now(),
		]);

		return response()->json([
			'status'  => true,
			'message' => 'Notification marked as read.',
		], 200);
	}

	/**
	 * Remove a notification.
	 */
	public function destroy(Request $request, $idEncrypted)
	{
		checkAccess('gym_notification', 'a_delete');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_Notification::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden, Data not found!',
			], 404);
		}

		try {
			DB::beginTransaction();

			$oldData = $data->toArray();

			saveLogActivity(
				$request->user()->id,
				'Delete',
				'Notification Data',
				"Delete Notification:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
			);

			$data->delete();

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Successfully deleted data!',
			], 200);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to delete data!',
				'error'   => app()->environment('local') ? $e->getMessage() : null,
			], 500);
		}
	}
}
