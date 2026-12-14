<?php

namespace Tests\Feature;

use App\Models\M_Role;
use App\Models\M_User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DownloadApkTest extends TestCase
{
	use RefreshDatabase;

	protected function setUp(): void
	{
		parent::setUp();
		$this->seed();
	}

	public function test_admin_can_view_upload_download_and_delete_apk(): void
	{
		Storage::fake('public');

		// Login sebagai Superadmin
		$this->postJson('/auth/login', [
			'email'    => 'applicator@example.com',
			'password' => 'password123',
		])->assertOk()->assertJsonPath('status', true);

		// Halaman Download APK terbuka (sebelum ada APK)
		$this->get('/download_apk')
			->assertOk()
			->assertSee('Download APK')
			->assertSee('File APK Belum Tersedia');

		// Upload file non-APK (atau bukan ZIP valid) harus ditolak 422
		$fakePhp = UploadedFile::fake()->createWithContent('shell.apk', '<?php echo "bad"; ?>');
		$this->post('/download_apk/upload', [
			'apk_file' => $fakePhp,
			'version'  => '1.0.0',
		], ['Accept' => 'application/json'])
			->assertStatus(422)
			->assertJsonPath('status', false);

		// Upload file APK valid (ZIP magic bytes PK\x03\x04)
		$validApk = UploadedFile::fake()->createWithContent('app-release.apk', "PK\x03\x04dummy-apk-payload");
		$uploadRes = $this->post('/download_apk/upload', [
			'apk_file'      => $validApk,
			'version'       => '1.0.0',
			'build_number'  => '1',
			'api_url'       => 'https://tubanictcode.com/gym-member',
			'release_notes' => 'Rilis perdana Gym Member OA Android.',
		], ['Accept' => 'application/json']);

		$uploadRes->assertOk()
			->assertJsonPath('status', true)
			->assertJsonPath('data.filename', 'GymMemberOA-v1.0.0-release.apk')
			->assertJsonPath('data.version', '1.0.0');

		Storage::disk('public')->assertExists('uploads/apk/GymMemberOA-v1.0.0-release.apk');
		Storage::disk('public')->assertExists('uploads/apk/manifest.json');

		// Halaman Download APK kini menampilkan tombol download & info versi
		$this->get('/download_apk')
			->assertOk()
			->assertSee('APK Siap Diunduh')
			->assertSee('GymMemberOA-v1.0.0-release.apk')
			->assertSee('Rilis perdana Gym Member OA Android.');

		// Download APK aktif mengembalikan MIME Android APK
		$downloadRes = $this->get('/download_apk/download');
		$downloadRes->assertOk();
		$this->assertStringContainsString(
			'application/vnd.android.package-archive',
			(string) $downloadRes->headers->get('Content-Type')
		);

		// Path traversal pada filename ditolak (404)
		$this->get('/download_apk/download/..%2F.env')->assertStatus(404);

		// Hapus file APK
		$this->deleteJson('/download_apk/destroy/GymMemberOA-v1.0.0-release.apk')
			->assertOk()
			->assertJsonPath('status', true);

		Storage::disk('public')->assertMissing('uploads/apk/GymMemberOA-v1.0.0-release.apk');
		Storage::disk('public')->assertMissing('uploads/apk/manifest.json');
	}

	public function test_staff_can_download_apk_but_cannot_upload_or_delete(): void
	{
		Storage::fake('public');
		Storage::disk('public')->put('uploads/apk/GymMemberOA-v1.0.0-release.apk', "PK\x03\x04dummy-apk-payload");

		$staffRoleId = M_Role::where('r_level', 3)->value('id');
		M_User::create([
			'role_id'  => $staffRoleId,
			'name'     => 'Staff Gym',
			'username' => 'staff_apk',
			'email'    => 'staff_apk@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$this->postJson('/auth/login', [
			'email'    => 'staff_apk@example.com',
			'password' => 'Password1!',
		])->assertOk()->assertJsonPath('status', true);

		// Staff dapat melihat halaman & mendownload APK
		$this->get('/download_apk')
			->assertOk()
			->assertSee('GymMemberOA-v1.0.0-release.apk')
			->assertDontSee('Upload / Perbarui Versi APK');

		$this->get('/download_apk/download')->assertOk();

		// Staff tidak diizinkan upload maupun delete (403)
		$validApk = UploadedFile::fake()->createWithContent('app-release.apk', "PK\x03\x04dummy-apk-payload");
		$this->post('/download_apk/upload', [
			'apk_file' => $validApk,
			'version'  => '1.0.1',
		], ['Accept' => 'application/json'])->assertStatus(403);

		$this->deleteJson('/download_apk/destroy/GymMemberOA-v1.0.0-release.apk')
			->assertStatus(403);
	}
}
