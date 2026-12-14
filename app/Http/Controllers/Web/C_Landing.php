<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class C_Landing
{
	public function index()
	{
		$buildData = function (): array {
			return $this->loadLandingData();
		};

		$payload = app()->environment('testing')
			? $buildData()
			: Cache::remember('landing_page_payload_v2', now()->addMinutes(5), $buildData);

		return view('pages.landing.index', $payload);
	}

	private function loadLandingData(): array
	{
		// 1. Setting sistem (identitas brand & kontak WA)
		$setting = M_Setting::where('id', 1)->first();

		$logoUrl = (!empty($setting?->st_logo) && Storage::disk('public')->exists($setting->st_logo))
			? asset('storage/' . $setting->st_logo)
			: null;

		$faviconUrl = (!empty($setting?->st_favicon) && Storage::disk('public')->exists($setting->st_favicon))
			? asset('storage/' . $setting->st_favicon)
			: null;

		$brand = (object) [
			'name'          => $setting->st_name ?? 'GMA — Gym Member App',
			'phone'         => $setting->st_phone ?? '081234567890',
			'email'         => $setting->st_email ?? 'support@gymmemberoa.local',
			'address'       => $setting->st_address ?? 'Jakarta, Indonesia',
			'website'       => $setting->st_website ?? url('/'),
			'description'   => $setting->st_description ?? 'Satu keanggotaan fleksibel untuk mengakses jaringan gym terbaik di kotamu dengan check-in QR Code cepat melalui aplikasi mobile.',
			'logo_url'      => $logoUrl,
			'favicon_url'   => $faviconUrl,
			'playstore_url' => !empty($setting?->st_playstore_url) ? $setting->st_playstore_url : null,
			'appstore_url'  => !empty($setting?->st_appstore_url) ? $setting->st_appstore_url : null,
		];

		$whatsappNumber = $this->normalizeWhatsappNumber($brand->phone);
		$waConsultUrl = 'https://wa.me/' . $whatsappNumber . '?text=' . rawurlencode(
			"Halo Admin {$brand->name}, saya ingin konsultasi mengenai paket membership gym."
		);

		// 2. Statistik Live
		$totalGyms = DB::table('tbl_gyms')->where('g_is_active', 1)->count();
		$totalPlans = DB::table('tbl_plans')->where('pl_is_active', 1)->count();
		$totalMembers = DB::table('tbl_memberships')->where('m_status', 'completed')->count();
		$reviewAgg = DB::table('tbl_gym_reviews')
			->where('gr_is_approved', 1)
			->selectRaw('COUNT(*) as total_reviews, COALESCE(AVG(gr_rating), 0) as avg_rating')
			->first();

		$stats = [
			'total_gyms'    => $totalGyms,
			'total_plans'   => $totalPlans,
			'total_members' => $totalMembers,
			'total_reviews' => (int) ($reviewAgg->total_reviews ?? 0),
			'avg_rating'    => ($reviewAgg && $reviewAgg->total_reviews > 0)
				? number_format((float) $reviewAgg->avg_rating, 1)
				: '5.0',
		];

		// 3. Daftar Gym Rekanan Aktif + Rating Disetujui
		$gyms = DB::table('tbl_gyms as g')
			->select(
				'g.id',
				'g.g_name',
				'g.g_address',
				'g.g_phone',
				'g.g_opening_time',
				'g.g_closing_time',
				'g.g_photo',
				'g.g_description',
				'g.g_is_open',
				'p.p_name as province',
				'c.c_name as city',
				DB::raw('COALESCE(AVG(gr.gr_rating), 0) as avg_rating'),
				DB::raw('COUNT(DISTINCT gr.id) as total_reviews')
			)
			->leftJoin('tbl_provincies as p', 'g.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'g.city_id', '=', 'c.id')
			->leftJoin('tbl_gym_reviews as gr', function ($join) {
				$join->on('g.id', '=', 'gr.gym_id')
					->where('gr.gr_is_approved', 1);
			})
			->where('g.g_is_active', 1)
			->groupBy(
				'g.id',
				'g.g_name',
				'g.g_address',
				'g.g_phone',
				'g.g_opening_time',
				'g.g_closing_time',
				'g.g_photo',
				'g.g_description',
				'g.g_is_open',
				'p.p_name',
				'c.c_name'
			)
			->orderByDesc('avg_rating')
			->orderByDesc('g.id')
			->limit(12)
			->get()
			->map(function ($gym) {
				$photoUrl = null;
				if (!empty($gym->g_photo) && Storage::disk('public')->exists($gym->g_photo)) {
					$photoUrl = asset('storage/' . $gym->g_photo);
				}

				return [
					'id'            => $gym->id,
					'name'          => $gym->g_name,
					'address'       => $gym->g_address ?: '-',
					'phone'         => $gym->g_phone ?: '-',
					'opening_time'  => $gym->g_opening_time ? substr($gym->g_opening_time, 0, 5) : '06:00',
					'closing_time'  => $gym->g_closing_time ? substr($gym->g_closing_time, 0, 5) : '22:00',
					'photo_url'     => $photoUrl,
					'description'   => $gym->g_description ?: 'Fasilitas gym modern dan nyaman untuk mendukung target kebugaran Anda.',
					'is_open'       => (bool) $gym->g_is_open,
					'province'      => $gym->province ?: 'Indonesia',
					'city'          => $gym->city ?: 'Umum',
					'avg_rating'    => number_format((float) $gym->avg_rating, 1),
					'total_reviews' => (int) $gym->total_reviews,
				];
			})
			->values();

		$cities = $gyms->pluck('city')->filter()->unique()->values();

		// 4. Daftar Paket Membership Aktif + Jumlah Gym Rekanan
		$mostPopularPlanId = DB::table('tbl_memberships')
			->select('plan_id', DB::raw('COUNT(*) as total'))
			->where('m_status', 'completed')
			->groupBy('plan_id')
			->orderByDesc('total')
			->value('plan_id');

		$planGymMap = DB::table('tbl_plan_gyms as pg')
			->join('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
			->where('pg.pg_is_active', 1)
			->where('g.g_is_active', 1)
			->select('pg.plan_id', 'g.g_name')
			->get()
			->groupBy('plan_id');

		$rawPlans = DB::table('tbl_plans')
			->where('pl_is_active', 1)
			->orderBy('pl_price', 'asc')
			->get();

		if (!$mostPopularPlanId && $rawPlans->count() > 0) {
			$middleIndex = (int) floor($rawPlans->count() / 2);
			$mostPopularPlanId = $rawPlans[$middleIndex]->id ?? null;
		}

		$plans = $rawPlans->map(function ($plan) use ($planGymMap, $mostPopularPlanId, $whatsappNumber, $brand) {
			$linkedGyms = $planGymMap->get($plan->id, collect());
			$priceFormatted = formatRupiah($plan->pl_price);
			$typeLabel = $plan->pl_type === 'credit' ? 'Paket Credit' : 'Paket Duration';

			$waText = "Halo Admin {$brand->name}, saya tertarik dengan paket *{$plan->pl_name}* ({$typeLabel} - {$priceFormatted}). Mohon info cara daftarnya.";

			return [
				'id'             => $plan->id,
				'name'           => $plan->pl_name,
				'type'           => $plan->pl_type,
				'description'    => $plan->pl_description ?: 'Akses fleksibel ke berbagai gym rekanan pilihan dengan verifikasi QR Code.',
				'credit_amount'  => (int) ($plan->pl_credit_amount ?? 0),
				'duration_month' => (int) ($plan->pl_duration_month ?? 0),
				'valid_day'      => (int) ($plan->pl_valid_day ?? 0),
				'price'          => (int) $plan->pl_price,
				'price_label'    => $priceFormatted,
				'gym_count'      => $linkedGyms->count(),
				'gym_names'      => $linkedGyms->pluck('g_name')->take(4)->values()->all(),
				'is_popular'     => (int) $plan->id === (int) $mostPopularPlanId,
				'wa_link'        => 'https://wa.me/' . $whatsappNumber . '?text=' . rawurlencode($waText),
			];
		})->values();

		// 5. Testimoni Member (Review Disetujui Admin)
		$reviews = DB::table('tbl_gym_reviews as gr')
			->join('tbl_gyms as g', 'gr.gym_id', '=', 'g.id')
			->join('tbl_memberships as m', 'gr.membership_id', '=', 'm.id')
			->join('tbl_users as u', 'm.user_id', '=', 'u.id')
			->where('gr.gr_is_approved', 1)
			->select(
				'gr.id',
				'gr.gr_rating',
				'gr.gr_review',
				'gr.created_at',
				'g.g_name as gym_name',
				'u.name as member_name',
				'm.m_name as plan_name'
			)
			->orderByDesc('gr.id')
			->limit(6)
			->get();

		// 6. FAQ
		$faqs = [
			[
				'q'    => 'Apa perbedaan paket Duration dan paket Credit?',
				'a'    => 'Paket Duration memberi akses latihan selama periode bulan tertentu (misal 1–12 bulan) dengan batas kunjungan harian/mingguan di tiap gym rekanan. Paket Credit memberi saldo poin kredit dengan masa berlaku tertentu yang terpotong setiap kali Anda check-in sesuai bobot kredit masing-masing gym.',
				'q_en' => 'What is the difference between Duration and Credit plans?',
				'a_en' => 'Duration plans give you workout access for a fixed number of months (e.g. 1–12 months) with daily/weekly visit limits at each partner gym. Credit plans provide a balance of credit points with a set validity period that are deducted each time you check in based on each gym\'s credit weight.',
			],
			[
				'q'    => 'Bagaimana cara check-in di gym rekanan?',
				'a'    => 'Setelah pembayaran dikonfirmasi admin, QR Code membership aktif langsung muncul di aplikasi mobile GMA. Saat tiba di lokasi gym, cukup tunjukkan atau scan QR Code untuk check-in, lalu lakukan check-out setelah selesai latihan.',
				'q_en' => 'How do I check in at a partner gym?',
				'a_en' => 'Once your payment is confirmed by the admin, your active membership QR Code appears immediately in the GMA mobile app. When arriving at the gym, simply show or scan your QR Code to check in, then check out after finishing your workout.',
			],
			[
				'q'    => 'Apakah 1 akun bisa digunakan di lebih dari 1 lokasi gym?',
				'a'    => 'Ya! Setiap paket terhubung dengan beberapa gym rekanan sesuai cakupan paketnya. Anda bebas berpindah lokasi latihan selama gym tersebut terdaftar dalam paket aktif Anda dan masih dalam batas kunjungan.',
				'q_en' => 'Can 1 account be used across multiple gym locations?',
				'a_en' => 'Yes! Each plan connects to multiple partner gyms included in its coverage. You can freely switch workout locations as long as the gym is part of your active plan and within your visit limits.',
			],
			[
				'q'    => 'Bagaimana proses aktivasi setelah saya mendaftar di aplikasi?',
				'a'    => 'Daftar akun di aplikasi mobile GMA, verifikasi kode OTP 6 digit yang dikirim ke email Anda, pilih paket yang diinginkan, unggah bukti pembayaran (atau hubungi admin via WhatsApp), dan membership langsung aktif setelah dikonfirmasi.',
				'q_en' => 'How does activation work after signing up in the app?',
				'a_en' => 'Register your account in the GMA mobile app, verify the 6-digit OTP sent to your email, pick your preferred plan, upload your payment proof (or contact admin via WhatsApp), and your membership activates immediately upon confirmation.',
			],
			[
				'q'    => 'Apakah pemilik gym bisa bergabung menjadi mitra rekanan?',
				'a'    => 'Tentu! Hubungi tim kami melalui tombol Konsultasi WhatsApp untuk informasi kemitraan, skema bagi hasil yang transparan, dan pengelolaan staf gym di platform GMA.',
				'q_en' => 'Can gym owners join as partner gyms?',
				'a_en' => 'Absolutely! Contact our team via the WhatsApp Consultation button for partnership details, transparent revenue sharing, and gym staff management on the GMA platform.',
			],
		];

		return compact(
			'brand',
			'waConsultUrl',
			'stats',
			'gyms',
			'cities',
			'plans',
			'reviews',
			'faqs'
		);
	}

	private function normalizeWhatsappNumber(?string $phone): string
	{
		$digits = preg_replace('/\D+/', '', (string) $phone);

		if ($digits === '') {
			return '6281234567890';
		}

		if (str_starts_with($digits, '0')) {
			return '62' . substr($digits, 1);
		}

		if (str_starts_with($digits, '8')) {
			return '62' . $digits;
		}

		return $digits;
	}
}
