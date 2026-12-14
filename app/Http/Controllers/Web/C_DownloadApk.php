<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class C_DownloadApk extends Controller
{
	private const APK_DIRECTORY = 'uploads/apk';
	private const MANIFEST_PATH = 'uploads/apk/manifest.json';
	private const DEFAULT_APP_NAME = 'Gym Member OA';
	private const DEFAULT_PACKAGE_ID = 'com.tubanictcode.gymmemberoa';
	private const DEFAULT_API_URL = 'https://tubanictcode.com/gym-member';

	protected $user;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
	}

	/**
	 * Display the Admin Download APK page.
	 */
	public function index()
	{
		checkAccess('download_apk', 'a_read');

		$user = $this->user;
		$apkFiles = $this->listApkFiles();
		$apkInfo = $this->resolveActiveApk($apkFiles);
		$qrCodeDataUri = null;

		if ($apkInfo && !empty($apkInfo['public_url'])) {
			$qrCodeDataUri = $this->generateQrDataUri($apkInfo['public_url']);
		}

		$canUpload = isAllowedAccess('download_apk', 'a_create') || isAllowedAccess('download_apk', 'a_update');
		$canDelete = isAllowedAccess('download_apk', 'a_delete');

		$data = [
			'title'      => 'Download Aplikasi Android (APK)',
			'breadcrumb' => [
				['name' => 'Dashboard', 'link' => route('dashboard')],
				['name' => 'Download APK', 'link' => ''],
			],
		];

		return view('pages.home.download_apk.index', compact(
			'user',
			'data',
			'apkInfo',
			'apkFiles',
			'qrCodeDataUri',
			'canUpload',
			'canDelete'
		));
	}

	/**
	 * Download the active APK or a specific archived APK filename.
	 */
	public function download(Request $request, ?string $filename = null)
	{
		checkAccess('download_apk', 'a_read');

		$disk = Storage::disk('public');

		if ($filename !== null && $filename !== '') {
			$safeName = $this->sanitizeFilename($filename);
			if ($safeName === null) {
				abort(404, 'File APK tidak valid.');
			}
			$relativePath = self::APK_DIRECTORY . '/' . $safeName;
		} else {
			$active = $this->resolveActiveApk($this->listApkFiles());
			if (!$active) {
				if ($request->expectsJson() || $request->ajax()) {
					return response()->json([
						'status'  => false,
						'message' => 'File APK belum tersedia di server.',
					], 404);
				}

				return redirect()->route('download_apk')
					->with('error', 'File APK belum tersedia di server. Silakan upload file APK terlebih dahulu.');
			}

			$safeName = $active['filename'];
			$relativePath = $active['path'];
		}

		if (!$disk->exists($relativePath)) {
			if ($request->expectsJson() || $request->ajax()) {
				return response()->json([
					'status'  => false,
					'message' => 'File APK tidak ditemukan.',
				], 404);
			}

			return redirect()->route('download_apk')
				->with('error', 'File APK tidak ditemukan di storage.');
		}

		return $disk->download($relativePath, $safeName, [
			'Content-Type'  => 'application/vnd.android.package-archive',
			'Cache-Control' => 'no-cache, must-revalidate',
		]);
	}

	/**
	 * Upload a new Android APK release and set it as the active build.
	 */
	public function upload(Request $request)
	{
		if (!isAllowedAccess('download_apk', 'a_create') && !isAllowedAccess('download_apk', 'a_update')) {
			abort(403, 'Access denied, you do not have permission.');
		}

		$validator = Validator::make($request->all(), [
			'apk_file'      => ['required', 'file', 'max:204800'],
			'version'       => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
			'build_number'  => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/'],
			'api_url'       => ['nullable', 'url', 'max:255'],
			'release_notes' => ['nullable', 'string', 'max:2000'],
		], [
			'apk_file.required'  => 'File APK wajib dipilih.',
			'apk_file.file'      => 'File APK tidak valid.',
			'apk_file.max'       => 'Ukuran file APK maksimal 200 MB.',
			'version.required'   => 'Versi aplikasi wajib diisi (contoh: 1.0.0).',
			'version.regex'      => 'Format versi hanya boleh huruf, angka, titik, strip, atau underscore.',
			'build_number.regex' => 'Build number harus berupa angka.',
			'api_url.url'        => 'Target URL API harus berupa URL valid.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'status'  => false,
				'message' => 'Validasi gagal. Periksa kembali data yang diinput.',
				'errors'  => $validator->errors(),
			], 422);
		}

		$file = $request->file('apk_file');
		$extension = strtolower($file->getClientOriginalExtension());
		if ($extension !== 'apk') {
			return response()->json([
				'status'  => false,
				'message' => 'File yang diunggah harus berekstensi .apk.',
				'errors'  => ['apk_file' => ['File yang diunggah harus berekstensi .apk.']],
			], 422);
		}

		// Android APK adalah arsip ZIP — verifikasi magic bytes PK\x03\x04
		$handle = @fopen($file->getRealPath(), 'rb');
		$magic = $handle ? fread($handle, 4) : '';
		if ($handle) {
			fclose($handle);
		}

		if ($magic !== "PK\x03\x04") {
			return response()->json([
				'status'  => false,
				'message' => 'File tidak dikenali sebagai paket Android APK yang valid.',
				'errors'  => ['apk_file' => ['Isi file bukan arsip APK/ZIP yang valid.']],
			], 422);
		}

		try {
			$disk = Storage::disk('public');
			$disk->makeDirectory(self::APK_DIRECTORY);

			$version = trim((string) $request->input('version'));
			$buildNumber = trim((string) $request->input('build_number', '1'));
			$apiUrl = trim((string) $request->input('api_url', self::DEFAULT_API_URL)) ?: self::DEFAULT_API_URL;
			$releaseNotes = trim((string) $request->input('release_notes', ''));

			$safeVersion = preg_replace('/[^A-Za-z0-9._-]/', '-', $version);
			$filename = 'GymMemberOA-v' . $safeVersion . '-release.apk';
			if ($disk->exists(self::APK_DIRECTORY . '/' . $filename)) {
				$filename = 'GymMemberOA-v' . $safeVersion . '-' . Carbon::now()->format('YmdHis') . '.apk';
			}

			$storedPath = $disk->putFileAs(self::APK_DIRECTORY, $file, $filename);
			$fullPath = $disk->path($storedPath);
			$sizeBytes = $disk->size($storedPath);
			$sha256 = is_file($fullPath) ? hash_file('sha256', $fullPath) : null;

			$manifest = [
				'app_name'      => self::DEFAULT_APP_NAME,
				'package_id'    => self::DEFAULT_PACKAGE_ID,
				'filename'      => $filename,
				'version'       => $version,
				'build_number'  => $buildNumber !== '' ? $buildNumber : '1',
				'api_url'       => $apiUrl,
				'release_notes' => $releaseNotes !== '' ? $releaseNotes : 'Rilis aplikasi Android Gym Member OA.',
				'size_bytes'    => $sizeBytes,
				'sha256'        => $sha256,
				'uploaded_by'   => $request->user()->name ?? 'Admin',
				'uploaded_at'   => Carbon::now()->toIso8601String(),
			];

			$disk->put(self::MANIFEST_PATH, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Download APK',
				"Upload APK baru:\n" . json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
			);

			return response()->json([
				'status'  => true,
				'message' => 'File APK v' . $version . ' berhasil diunggah dan ditetapkan sebagai versi aktif.',
				'data'    => $manifest,
			], 200);
		} catch (\Throwable $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Gagal mengunggah file APK.',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	/**
	 * Delete an APK file from public storage.
	 */
	public function destroy(Request $request, string $filename)
	{
		checkAccess('download_apk', 'a_delete');

		$safeName = $this->sanitizeFilename($filename);
		if ($safeName === null) {
			return response()->json([
				'status'  => false,
				'message' => 'Nama file APK tidak valid.',
			], 422);
		}

		$disk = Storage::disk('public');
		$relativePath = self::APK_DIRECTORY . '/' . $safeName;

		if (!$disk->exists($relativePath)) {
			return response()->json([
				'status'  => false,
				'message' => 'File APK tidak ditemukan.',
			], 404);
		}

		try {
			$disk->delete($relativePath);

			$manifest = $this->readManifest();
			if ($manifest && ($manifest['filename'] ?? null) === $safeName) {
				$remaining = $this->listApkFiles();
				if (!empty($remaining)) {
					$latest = $remaining[0];
					$disk->put(self::MANIFEST_PATH, json_encode([
						'app_name'      => self::DEFAULT_APP_NAME,
						'package_id'    => self::DEFAULT_PACKAGE_ID,
						'filename'      => $latest['filename'],
						'version'       => $latest['version'],
						'build_number'  => '1',
						'api_url'       => $manifest['api_url'] ?? self::DEFAULT_API_URL,
						'release_notes' => 'Versi aktif otomatis dialihkan ke build tersisa.',
						'size_bytes'    => $latest['size_bytes'],
						'sha256'        => $latest['sha256'],
						'uploaded_by'   => $request->user()->name ?? 'Admin',
						'uploaded_at'   => $latest['updated_at'],
					], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
				} elseif ($disk->exists(self::MANIFEST_PATH)) {
					$disk->delete(self::MANIFEST_PATH);
				}
			}

			saveLogActivity(
				$request->user()->id,
				'Delete',
				'Download APK',
				"Hapus file APK: {$safeName}"
			);

			return response()->json([
				'status'  => true,
				'message' => 'File APK berhasil dihapus.',
			], 200);
		} catch (\Throwable $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Gagal menghapus file APK.',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	/**
	 * List all .apk files in storage/app/public/uploads/apk sorted newest first.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function listApkFiles(): array
	{
		$disk = Storage::disk('public');
		if (!$disk->exists(self::APK_DIRECTORY)) {
			return [];
		}

		$manifest = $this->readManifest();
		$activeFilename = $manifest['filename'] ?? null;

		$items = [];
		foreach ($disk->files(self::APK_DIRECTORY) as $path) {
			if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'apk') {
				continue;
			}

			$filename = basename($path);
			$sizeBytes = $disk->size($path);
			$lastModified = $disk->lastModified($path);
			$fullPath = $disk->path($path);

			$items[] = [
				'filename'        => $filename,
				'path'            => $path,
				'version'         => $this->extractVersionFromFilename($filename),
				'size_bytes'      => $sizeBytes,
				'size_formatted'  => $this->formatBytes($sizeBytes),
				'sha256'          => is_file($fullPath) ? hash_file('sha256', $fullPath) : null,
				'updated_at'      => Carbon::createFromTimestamp($lastModified)->toIso8601String(),
				'updated_label'   => Carbon::createFromTimestamp($lastModified)->translatedFormat('d M Y H:i') . ' WIB',
				'timestamp'       => $lastModified,
				'public_url'      => asset('storage/' . $path),
				'download_url'    => route('download_apk.download', ['filename' => $filename]),
				'is_active'       => $activeFilename === $filename,
			];
		}

		usort($items, fn(array $a, array $b) => $b['timestamp'] <=> $a['timestamp']);

		if (!empty($items) && !$activeFilename) {
			$items[0]['is_active'] = true;
		}

		return $items;
	}

	/**
	 * Resolve the active APK metadata combining manifest.json and live file status.
	 *
	 * @param array<int, array<string, mixed>> $apkFiles
	 * @return array<string, mixed>|null
	 */
	private function resolveActiveApk(array $apkFiles): ?array
	{
		if (empty($apkFiles)) {
			return null;
		}

		$manifest = $this->readManifest();
		$activeFile = null;

		if ($manifest && !empty($manifest['filename'])) {
			foreach ($apkFiles as $item) {
				if ($item['filename'] === $manifest['filename']) {
					$activeFile = $item;
					break;
				}
			}
		}

		$activeFile = $activeFile ?? $apkFiles[0];

		return [
			'app_name'       => $manifest['app_name'] ?? self::DEFAULT_APP_NAME,
			'package_id'     => $manifest['package_id'] ?? self::DEFAULT_PACKAGE_ID,
			'filename'       => $activeFile['filename'],
			'path'           => $activeFile['path'],
			'version'        => $manifest['version'] ?? $activeFile['version'],
			'build_number'   => $manifest['build_number'] ?? '1',
			'api_url'        => $manifest['api_url'] ?? self::DEFAULT_API_URL,
			'release_notes'  => $manifest['release_notes'] ?? 'Build release Android Gym Member OA (Customer & Admin/Staff QR Scanner).',
			'size_bytes'     => $activeFile['size_bytes'],
			'size_formatted' => $activeFile['size_formatted'],
			'sha256'         => $manifest['sha256'] ?? $activeFile['sha256'],
			'uploaded_by'    => $manifest['uploaded_by'] ?? 'System Build',
			'updated_label'  => !empty($manifest['uploaded_at'])
				? Carbon::parse($manifest['uploaded_at'])->translatedFormat('d M Y H:i') . ' WIB'
				: $activeFile['updated_label'],
			'public_url'     => $activeFile['public_url'],
			'download_url'   => route('download_apk.download'),
		];
	}

	private function readManifest(): ?array
	{
		$disk = Storage::disk('public');
		if (!$disk->exists(self::MANIFEST_PATH)) {
			return null;
		}

		$decoded = json_decode((string) $disk->get(self::MANIFEST_PATH), true);
		return is_array($decoded) ? $decoded : null;
	}

	private function sanitizeFilename(string $filename): ?string
	{
		$base = basename($filename);
		if ($base !== $filename) {
			return null;
		}

		if (!preg_match('/^[A-Za-z0-9._-]+\.apk$/i', $base)) {
			return null;
		}

		return $base;
	}

	private function extractVersionFromFilename(string $filename): string
	{
		if (preg_match('/v([0-9]+(?:\.[0-9]+){1,3})/i', $filename, $matches)) {
			return $matches[1];
		}

		return '1.0.0';
	}

	private function formatBytes(int $bytes): string
	{
		if ($bytes >= 1073741824) {
			return number_format($bytes / 1073741824, 2) . ' GB';
		}
		if ($bytes >= 1048576) {
			return number_format($bytes / 1048576, 2) . ' MB';
		}
		if ($bytes >= 1024) {
			return number_format($bytes / 1024, 1) . ' KB';
		}

		return $bytes . ' B';
	}

	private function generateQrDataUri(string $url): ?string
	{
		try {
			$options = new QROptions([
				'version'     => QRCode::VERSION_AUTO,
				'eccLevel'    => QRCode::ECC_M,
				'outputType'  => QRCode::OUTPUT_MARKUP_SVG,
				'imageBase64' => true,
				'scale'       => 6,
			]);

			return (new QRCode($options))->render($url);
		} catch (\Throwable $e) {
			return null;
		}
	}
}
