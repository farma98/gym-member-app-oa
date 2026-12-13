<?php

namespace App\Http\Controllers\Api;

use App\Models\M_Notification;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class C_Notification
{
	protected $M_Notification;

	public function __construct()
	{
		$this->M_Notification = new M_Notification();
	}

	/**
	 * List authenticated user's notifications with unread count.
	 */
	public function index(Request $request)
	{
		$user = $request->user();
		$perPage = (int) $request->get('per_page', 15);
		$page = (int) $request->get('page', 1);

		$query = $this->M_Notification->getDataByUserIdApi((int) $user->id);

		if ($request->boolean('unread_only')) {
			$query->where('n.nt_is_read', false);
		}

		$notifications = $query->paginate($perPage, ['*'], 'page', $page);

		$unreadCount = M_Notification::where('user_id', $user->id)
			->where('nt_is_read', false)
			->count();

		$data = $notifications->getCollection()->map(function ($row) {
			return [
				'id'         => $row->id,
				'title'      => $row->nt_title,
				'message'    => $row->nt_message,
				'type'       => $row->nt_type,
				'is_read'    => (bool) $row->nt_is_read,
				'created_at' => $row->created_at
					? Carbon::parse($row->created_at)->format('d-m-Y H:i')
					: null,
			];
		});

		return response()->json([
			'status'       => true,
			'message'      => 'Notifications retrieved successfully.',
			'unread_count' => $unreadCount,
			'data'         => $data,
			'meta'         => [
				'current_page' => $notifications->currentPage(),
				'per_page'     => $notifications->perPage(),
				'total'        => $notifications->total(),
				'last_page'    => $notifications->lastPage(),
			],
		], 200);
	}

	/**
	 * Mark a single notification as read (supports integer or encrypted ID).
	 */
	public function markRead(Request $request, $idParam)
	{
		$user = $request->user();
		$id = $this->resolveId($idParam);

		if ($id === null) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$notification = M_Notification::find($id);

		if (!$notification) {
			return response()->json([
				'status'  => false,
				'message' => 'Notification not found.',
			], 404);
		}

		if (!isAdminRole($user) && (int) $notification->user_id !== (int) $user->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		$notification->update([
			'nt_is_read' => true,
			'updated_by' => $user->id,
			'updated_at' => now(),
		]);

		return response()->json([
			'status'  => true,
			'message' => 'Notification marked as read.',
		], 200);
	}

	/**
	 * Mark all unread notifications for the authenticated user as read.
	 */
	public function markAllRead(Request $request)
	{
		$user = $request->user();

		$updated = M_Notification::where('user_id', $user->id)
			->where('nt_is_read', false)
			->update([
				'nt_is_read' => true,
				'updated_by' => $user->id,
				'updated_at' => now(),
			]);

		return response()->json([
			'status'  => true,
			'message' => 'All notifications marked as read.',
			'updated' => $updated,
		], 200);
	}

	private function resolveId($idParam): ?int
	{
		if (is_numeric($idParam)) {
			return (int) $idParam;
		}

		try {
			$decrypted = Crypt::decrypt($idParam);
			return is_numeric($decrypted) ? (int) $decrypted : null;
		} catch (DecryptException $e) {
			return null;
		}
	}
}
