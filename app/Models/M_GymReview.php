<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_GymReview extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_gym_reviews';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'gym_id',
		'membership_id',
		'gr_rating',
		'gr_review',
		'gr_is_approved',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'gr_rating' => 'integer',
		'gr_is_approved' => 'boolean',
	];

	/**
	 * Relasi ke Gym
	 */
	public function gym()
	{
		return $this->belongsTo(M_Gym::class, 'gym_id');
	}

	/**
	 * Relasi ke Membership
	 */
	public function membership()
	{
		return $this->belongsTo(M_Membership::class, 'membership_id');
	}

	/**
	 * Relasi ke User yang membuat data review
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke Foto Review
	 */
	public function photos()
	{
		return $this->hasMany(M_GymReviewPhoto::class, 'gym_review_id');
	}

	/**
	 * Relasi ke User yang mengubah data review
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	public function getAllData(?array $gymIds = null)
	{
		$query = DB::table('tbl_gym_reviews as gr')
			->select('gr.id', 'gr.gym_id', 'u.name', 'p.pl_name', 'p.pl_type', 'g.g_name', 'gr.gr_rating', 'gr.gr_is_approved', 'gr.created_at as date_review')
			->leftJoin('tbl_gyms as g', 'g.id', '=', 'gr.gym_id')
			->leftJoin('tbl_memberships as m', 'm.id', '=', 'gr.membership_id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->orderBy('gr.id', 'desc');

		if ($gymIds !== null) {
			if (empty($gymIds)) {
				$query->whereRaw('1 = 0');
			} else {
				$query->whereIn('gr.gym_id', $gymIds);
			}
		}

		return $query;
	}

	public function getAllDataApi()
	{
		return DB::table('tbl_gym_reviews as gr')
			->select(
				'gr.id',
				'gr.gym_id',
				'gr.membership_id',
				'm.user_id',
				'u.name',
				'p.pl_name',
				'p.pl_type',
				'g.g_name',
				'gr.gr_rating',
				'gr.gr_review',
				'gr.gr_is_approved',
				'gr.created_by',
				'gr.created_at as date_review'
			)
			->leftJoin('tbl_gyms as g', 'g.id', '=', 'gr.gym_id')
			->leftJoin('tbl_memberships as m', 'm.id', '=', 'gr.membership_id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->orderBy('gr.id', 'desc');
	}

	public function getDataByUserIdApi($userId)
	{
		return $this->getAllDataApi()->where(function ($q) use ($userId) {
			$q->where('m.user_id', $userId)
				->orWhere('gr.created_by', $userId);
		});
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_gym_reviews as gr')
			->select('gr.id', 'g.id as gym_id', 'm.id as membership_id', 'p.id as plan_id', 'u.name', 'u.address', 'u.phone', 'u.email', 'p.pl_name', 'p.pl_type', 'gr.gr_rating', 'gr.gr_review', 'gr.gr_is_approved', 'gr.created_at', 'g.g_name')
			->leftJoin('tbl_gyms as g', 'g.id', '=', 'gr.gym_id')
			->leftJoin('tbl_memberships as m', 'm.id', '=', 'gr.membership_id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->where('gr.id', $id)
			->first();
	}

	public function getShowByGymId($id)
	{
		return DB::table('tbl_gym_reviews as gr')->where('gym_id', $id)
			->select('gr.id', 'u.name', 'gr.gr_rating', 'gr.gr_review', 'gr.created_at as date_review')
			->join('tbl_users as u', 'gr.created_by', '=', 'u.id')
			->where('gr_is_approved', true)
			->orderBy('gr.id', 'desc')
			->get();
	}
}
