<?php

namespace Tests\Feature;

use App\Http\Middleware\EnforceIdleTimeout;
use App\Models\Application;
use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\Major;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Database\Seeders\MajorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PklokaSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MajorSeeder::class);
    }

    private function createAdmin(string $email = 'admin@test.com'): User
    {
        return User::create([
            'name' => 'Admin Test',
            'email' => $email,
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'approval_status' => User::STATUS_APPROVED,
        ]);
    }

    /** @return array{0: User, 1: CompanyProfile} */
    private function createCompany(
        string $email = 'comp@test.com',
        string $companyName = 'PT Mitra Lampung',
        string $approvalStatus = User::STATUS_APPROVED,
        ?string $rejectionReason = null
    ): array {
        $user = User::create([
            'name' => 'PIC '.$companyName,
            'email' => $email,
            'password' => 'password',
            'role' => User::ROLE_COMPANY,
            'approval_status' => $approvalStatus,
        ]);

        $profile = CompanyProfile::create([
            'user_id' => $user->id,
            'company_name' => $companyName,
            'description' => 'Perusahaan teknologi di Bandar Lampung',
            'address' => 'Jl. Sudirman No. 1, Bandar Lampung',
            'contact' => '0812-7000-0001',
            'rejection_reason' => $rejectionReason,
        ]);

        return [$user, $profile];
    }

    /** @return array{0: User, 1: StudentProfile} */
    private function createStudent(
        Major $major,
        string $email = 'siswa@test.com',
        string $nisn = '0061111111',
        string $name = 'Siswa Uji'
    ): array {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => User::ROLE_STUDENT,
            'approval_status' => User::STATUS_APPROVED,
        ]);

        $profile = StudentProfile::create([
            'user_id' => $user->id,
            'nisn' => $nisn,
            'school_name' => config('pkloka.school_name'),
            'major_id' => $major->id,
            'address' => 'Jl. Kartini, Bandar Lampung',
            'phone' => '0812-7111-1111',
        ]);

        return [$user, $profile];
    }

    public function test_guest_can_see_public_and_auth_pages(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('PKLoka')
            ->assertSee(config('pkloka.school_name'))
            ->assertDontSee('Siap dilamar siswa')
            ->assertDontSee('Cari posisi, perusahaan, atau jurusan...')
            ->assertDontSee('Proses Mudah &amp; Cepat', false)
            ->assertDontSee('Jelajahi Lowongan')
            ->assertDontSee('Daftar Lowongan PKL Terbaru')
            ->assertDontSee('Mitra Industri PKLoka')
            ->assertDontSee('Pertanyaan Umum (FAQ)');
        $this->get('/login')->assertStatus(200)->assertSee('Email atau NISN')->assertSee('Lupa kata sandi?');
        $this->get('/forgot-password')->assertStatus(200)->assertSee('Lupa Kata Sandi?');
        $this->get('/register-company')->assertStatus(200)->assertSee('Formulir Registrasi Perusahaan');
    }

    public function test_student_can_login_with_email_or_nisn(): void
    {
        $major = Major::first();
        [$studentUser, $student] = $this->createStudent($major, 'budi@siswa.test', '0065554443', 'Budi Santoso');

        // Login menggunakan NISN
        $this->post('/login', [
            'email' => $student->nisn,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($studentUser);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        // Login menggunakan Email
        $this->post('/login', [
            'email' => $studentUser->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($studentUser);

        $this->post('/logout');

        // Salah sandi ditolak
        $this->post('/login', [
            'email' => $student->nisn,
            'password' => 'salahpassword',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_based_access_control_isolates_admin_company_and_student(): void
    {
        $major = Major::first();
        $admin = $this->createAdmin();
        [$compAUser, $compA] = $this->createCompany('compa@test.com', 'PT Alpha Lampung');
        [$compBUser, $compB] = $this->createCompany('compb@test.com', 'PT Beta Lampung');
        [$studentUser, $student] = $this->createStudent($major);

        $postB = InternshipPost::create([
            'company_id' => $compB->id,
            'major_id' => $major->id,
            'title' => 'Lowongan Beta',
            'description' => 'Deskripsi Beta',
            'quota' => 2,
            'deadline' => now()->addDays(15)->toDateString(),
        ]);

        $appB = Application::create([
            'student_id' => $student->id,
            'post_id' => $postB->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
        ]);

        // Guest diarahkan ke login
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('company.dashboard'))->assertRedirect(route('login'));
        $this->get(route('student.dashboard'))->assertRedirect(route('login'));

        // Siswa tidak boleh akses admin maupun perusahaan
        $this->actingAs($studentUser)->get(route('admin.dashboard'))->assertStatus(403)->assertSee('Akses Ditolak');
        $this->actingAs($studentUser)->get(route('company.dashboard'))->assertStatus(403);

        // Perusahaan tidak boleh akses admin maupun siswa
        $this->actingAs($compAUser)->get(route('admin.dashboard'))->assertStatus(403);
        $this->actingAs($compAUser)->get(route('student.dashboard'))->assertStatus(403);

        // Admin tidak boleh akses dashboard perusahaan maupun siswa
        $this->actingAs($admin)->get(route('company.dashboard'))->assertStatus(403);
        $this->actingAs($admin)->get(route('student.dashboard'))->assertStatus(403);

        // Perusahaan A tidak boleh mengelola lowongan atau pelamar Perusahaan B
        $this->actingAs($compAUser)->get(route('company.posts.edit', $postB))->assertStatus(403);
        $this->actingAs($compAUser)->delete(route('company.posts.destroy', $postB))->assertStatus(403);
        $this->actingAs($compAUser)->get(route('company.posts.applicants.index', $postB))->assertStatus(403);
        $this->actingAs($compAUser)->patch(route('company.applications.accept', $appB))->assertStatus(403);
        $this->actingAs($compAUser)->patch(route('company.applications.reject', $appB))->assertStatus(403);

        // Halaman 404 berbahasa Indonesia
        $this->get('/halaman-tidak-ada-xyz')->assertStatus(404)->assertSee('Halaman Tidak Ditemukan');
    }

    public function test_company_register_reject_with_reason_then_approve_and_login(): void
    {
        $admin = $this->createAdmin();

        // 1. Perusahaan mendaftar mandiri
        $this->post('/register-company', [
            'name' => 'John PIC',
            'email' => 'john@company.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'company_name' => 'PT Cipta Karya Lampung',
            'address' => 'Jl. Merdeka No. 10, Bandar Lampung',
            'contact' => '0812-7456-7890',
            'description' => 'Software agency',
        ])->assertRedirect('/login')->assertSessionHas('status');

        $companyUser = User::where('email', 'john@company.test')->firstOrFail();
        $this->assertEquals(User::STATUS_PENDING, $companyUser->approval_status);

        // Tidak bisa login saat pending
        $this->post('/login', [
            'email' => 'john@company.test',
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // 2. Admin menolak tanpa alasan -> gagal validasi
        $this->actingAs($admin)
            ->patch(route('admin.companies.reject', $companyUser), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        // 3. Admin menolak dengan alasan yang jelas
        $reason = 'Alamat kantor dan bidang keahlian belum tercantum lengkap.';
        $this->actingAs($admin)
            ->patch(route('admin.companies.reject', $companyUser), ['rejection_reason' => $reason])
            ->assertSessionHas('success');

        $companyUser->refresh();
        $this->assertEquals(User::STATUS_REJECTED, $companyUser->approval_status);
        $this->assertEquals($reason, $companyUser->companyProfile->rejection_reason);

        // Di tab Ditolak dan Semua Perusahaan, tombol Setujui Mitra tidak ditampilkan untuk perusahaan ditolak
        $this->actingAs($admin)
            ->get(route('admin.companies.index', ['status' => 'rejected']))
            ->assertStatus(200)
            ->assertSee('PT Cipta Karya Lampung')
            ->assertSee($reason)
            ->assertDontSee('Setujui Mitra');

        // Mencoba approve langsung perusahaan yang sudah ditolak harus ditolak oleh server
        $this->actingAs($admin)
            ->patch(route('admin.companies.approve', $companyUser))
            ->assertSessionHas('error');

        $companyUser->refresh();
        $this->assertEquals(User::STATUS_REJECTED, $companyUser->approval_status);
        $this->assertEquals($reason, $companyUser->companyProfile->rejection_reason);

        // Logout admin, lalu perusahaan mencoba login -> ditolak dan melihat alasan penolakan
        $this->post('/logout');
        $loginRejected = $this->post('/login', [
            'email' => 'john@company.test',
            'password' => 'secret123',
        ]);
        $loginRejected->assertSessionHasErrors('email');
        $loginRejected->assertSessionHas('rejection_reason', $reason);
        $this->assertGuest();

        // 4. Perusahaan mendaftar ulang dengan data lengkap -> status kembali pending dan alasan lama dibersihkan
        $this->post('/register-company', [
            'name' => 'John HRD',
            'email' => 'john@company.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'company_name' => 'PT Cipta Karya Lampung',
            'description' => 'Perusahaan teknologi dan pembimbingan PKL PPLG.',
            'address' => 'Jl. Raden Intan No. 10, Bandar Lampung',
            'contact' => '081234567890',
        ])->assertRedirect(route('login'));

        $companyUser->refresh();
        $this->assertEquals(User::STATUS_PENDING, $companyUser->approval_status);
        $this->assertNull($companyUser->companyProfile->rejection_reason);

        // Di tab Menunggu Persetujuan, tombol Setujui Mitra tersedia kembali
        $this->actingAs($admin)
            ->get(route('admin.companies.index', ['status' => 'pending']))
            ->assertStatus(200)
            ->assertSee('PT Cipta Karya Lampung')
            ->assertSee('Setujui Mitra');

        // 5. Admin menyetujui perusahaan yang mendaftar ulang -> disetujui
        $this->actingAs($admin)
            ->patch(route('admin.companies.approve', $companyUser))
            ->assertSessionHas('success');

        $companyUser->refresh();
        $this->assertEquals(User::STATUS_APPROVED, $companyUser->approval_status);
        $this->assertNull($companyUser->companyProfile->rejection_reason);

        // 6. Perusahaan kini bisa login dan membuka dashboard perusahaan
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'john@company.test',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($companyUser);
        $this->get(route('company.dashboard'))->assertStatus(200)->assertSee('PT Cipta Karya Lampung');

        // 7. Di admin panel "Perusahaan Mitra" -> tab "Daftar Perusahaan" tampil tombol "Hapus Mitra" (bukan "Tolak Mitra")
        $this->post('/logout');
        $this->actingAs($admin)
            ->get(route('admin.companies.index', ['status' => 'approved']))
            ->assertStatus(200)
            ->assertSee('Perusahaan Mitra')
            ->assertSee('Daftar Perusahaan')
            ->assertSee('PT Cipta Karya Lampung')
            ->assertSee('Hapus Mitra')
            ->assertDontSee('Tolak Mitra')
            ->assertDontSee('Setujui Mitra');

        // 8. Admin menghapus mitra dari Daftar Perusahaan -> akun dan profil perusahaan terhapus
        $companyId = $companyUser->id;
        $profileId = $companyUser->companyProfile->id;
        $this->actingAs($admin)
            ->delete(route('admin.companies.destroy', $companyUser))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $companyId]);
        $this->assertDatabaseMissing('company_profiles', ['id' => $profileId]);
    }

    public function test_application_validation_and_private_cv_storage_authorization(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $major1 = Major::first();
        $major2 = Major::skip(1)->first();

        $admin = $this->createAdmin();
        [$comp1User, $comp1] = $this->createCompany('c1@test.com', 'PT Satu Lampung');
        [$comp2User, $comp2] = $this->createCompany('c2@test.com', 'PT Dua Lampung');
        [, $pendingComp] = $this->createCompany('pending@test.com', 'PT Pending', User::STATUS_PENDING);

        [$student1User, $student1] = $this->createStudent($major1, 's1@test.com', '0061000001', 'Siswa Satu');
        [$student2User] = $this->createStudent($major1, 's2@test.com', '0061000002', 'Siswa Dua');
        [$studentDiffMajorUser] = $this->createStudent($major2, 's3@test.com', '0061000003', 'Siswa Beda Jurusan');

        $openPost = InternshipPost::create([
            'company_id' => $comp1->id,
            'major_id' => $major1->id,
            'title' => 'Junior Web Dev',
            'description' => 'Deskripsi',
            'quota' => 2,
            'deadline' => now()->addDays(10)->toDateString(),
        ]);

        $expiredPost = InternshipPost::create([
            'company_id' => $comp1->id,
            'major_id' => $major1->id,
            'title' => 'Lowongan Tutup',
            'description' => 'Deskripsi',
            'quota' => 2,
            'deadline' => now()->subDay()->toDateString(),
        ]);

        $pendingCompanyPost = InternshipPost::create([
            'company_id' => $pendingComp->id,
            'major_id' => $major1->id,
            'title' => 'Lowongan Belum Diverifikasi',
            'description' => 'Deskripsi',
            'quota' => 2,
            'deadline' => now()->addDays(10)->toDateString(),
        ]);

        // Tidak boleh melamar ke perusahaan belum disetujui (404)
        $this->actingAs($student1User)
            ->post(route('student.posts.apply', $pendingCompanyPost))
            ->assertStatus(404);

        // Tidak boleh melamar ke jurusan berbeda
        $this->actingAs($studentDiffMajorUser)
            ->post(route('student.posts.apply', $openPost))
            ->assertSessionHas('error');

        // Tidak boleh melamar ke lowongan yang lewat batas waktu
        $this->actingAs($student1User)
            ->post(route('student.posts.apply', $expiredPost))
            ->assertSessionHas('error');

        // Tidak boleh unggah berkas CV atau portofolio non-PDF
        $this->actingAs($student1User)
            ->post(route('student.posts.apply', $openPost), [
                'resume_file' => UploadedFile::fake()->create('cv.docx', 100, 'application/msword'),
                'portfolio_file' => UploadedFile::fake()->create('portofolio.png', 100, 'image/png'),
            ])
            ->assertSessionHasErrors(['resume_file', 'portfolio_file']);

        // Halaman detail lowongan sebelum melamar menyediakan input unggah PDF + tombol Hapus file pilihan
        $this->actingAs($student1User)
            ->get(route('student.posts.show', $openPost))
            ->assertStatus(200)
            ->assertSee('name="portfolio_file"', false)
            ->assertSee('btn-clear-portfolio', false)
            ->assertDontSee('name="portfolio_url"', false);

        // Melamar dengan CV & Portofolio PDF valid -> tersimpan di disk privat ('local'), BUKAN 'public'
        $pdfFile = UploadedFile::fake()->create('cv-siswa.pdf', 200, 'application/pdf');
        $portfolioPdf = UploadedFile::fake()->create('portofolio-siswa.pdf', 300, 'application/pdf');
        $this->actingAs($student1User)
            ->post(route('student.posts.apply', $openPost), [
                'notes' => 'Siap belajar',
                'portfolio_file' => $portfolioPdf,
                'resume_file' => $pdfFile,
            ])
            ->assertRedirect(route('student.applications.index'))
            ->assertSessionHas('success');

        $application = Application::where('student_id', $student1->id)
            ->where('post_id', $openPost->id)
            ->firstOrFail();

        $this->assertNotNull($application->resume_file);
        $this->assertNotNull($application->portfolio_file);
        $this->assertNull($application->portfolio_url);
        Storage::disk('local')->assertExists($application->resume_file);
        Storage::disk('public')->assertMissing($application->resume_file);
        Storage::disk('local')->assertExists($application->portfolio_file);
        Storage::disk('public')->assertMissing($application->portfolio_file);

        // Tidak boleh melamar dua kali pada lowongan yang sama
        $this->actingAs($student1User)
            ->post(route('student.posts.apply', $openPost))
            ->assertSessionHas('error');

        // Uji hak akses route CV & Portofolio privat
        $resumeUrl = route('applications.resume', $application);
        $portfolioUrl = route('applications.portfolio', $application);

        $this->actingAs($student1User)->get($resumeUrl)->assertStatus(200);
        $this->actingAs($comp1User)->get($resumeUrl)->assertStatus(200);
        $this->actingAs($admin)->get($resumeUrl)->assertStatus(200);

        $this->actingAs($student1User)->get($portfolioUrl)->assertStatus(200);
        $this->actingAs($comp1User)->get($portfolioUrl)->assertStatus(200);
        $this->actingAs($comp1User)->get(route('applications.portfolio', ['application' => $application, 'download' => 1]))->assertStatus(200);
        $this->actingAs($admin)->get($portfolioUrl)->assertStatus(200);

        $this->actingAs($student2User)->get($resumeUrl)->assertStatus(403);
        $this->actingAs($comp2User)->get($resumeUrl)->assertStatus(403);
        $this->actingAs($student2User)->get($portfolioUrl)->assertStatus(403);
        $this->actingAs($comp2User)->get($portfolioUrl)->assertStatus(403);

        // Pastikan tampilan siswa, perusahaan, dan admin menampilkan dokumen PDF (bukan link eksternal)
        $this->actingAs($student1User)
            ->get(route('student.applications.index'))
            ->assertStatus(200)
            ->assertSee('Lihat Portofolio (PDF)')
            ->assertDontSee('Tautan Portofolio')
            ->assertDontSee('name="portfolio_file"', false);

        $this->actingAs($comp1User)
            ->get(route('company.posts.applicants.index', $openPost))
            ->assertStatus(200)
            ->assertSee('Lihat Portofolio (PDF)')
            ->assertSee('Unduh Portofolio')
            ->assertDontSee('Tautan Portofolio');

        $this->actingAs($admin)
            ->get(route('admin.applications.index'))
            ->assertStatus(200)
            ->assertSee('Portofolio (PDF)')
            ->assertDontSee('Tautan Portofolio');

        // Setelah diterima perusahaan, siswa tetap bisa melihat portofolio PDF-nya, tetapi tidak bisa edit/hapus/unggah ulang
        $this->actingAs($comp1User)
            ->patch(route('company.applications.accept', $application))
            ->assertSessionHas('success');

        $this->actingAs($student1User)->get($portfolioUrl)->assertStatus(200);
        $this->actingAs($student1User)
            ->get(route('student.dashboard'))
            ->assertStatus(200)
            ->assertSee('Lihat Portofolio (PDF)');
        $this->actingAs($student1User)
            ->get(route('student.applications.index'))
            ->assertStatus(200)
            ->assertSee('Lihat Portofolio (PDF)')
            ->assertDontSee('name="portfolio_file"', false);
        $this->actingAs($student1User)
            ->get(route('student.posts.show', $openPost))
            ->assertStatus(200)
            ->assertSee('Sudah Ditempatkan PKL')
            ->assertDontSee('name="portfolio_file"', false);

        $this->post('/logout');
        $this->get($resumeUrl)->assertRedirect(route('login'));             // Tamu -> diarahkan ke login
        $this->get($portfolioUrl)->assertRedirect(route('login'));          // Tamu -> diarahkan ke login
    }

    public function test_accepting_applicant_enforces_quota_auto_rejects_pending_and_locks_student(): void
    {
        $major = Major::first();
        [$comp1User, $comp1] = $this->createCompany('c1@test.com', 'PT Satu');
        [$comp2User, $comp2] = $this->createCompany('c2@test.com', 'PT Dua');

        $post1 = InternshipPost::create([
            'company_id' => $comp1->id,
            'major_id' => $major->id,
            'title' => 'Posisi Kuota 1',
            'description' => 'Desc',
            'quota' => 1,
            'deadline' => now()->addDays(10)->toDateString(),
        ]);

        $post2 = InternshipPost::create([
            'company_id' => $comp2->id,
            'major_id' => $major->id,
            'title' => 'Posisi 2',
            'description' => 'Desc',
            'quota' => 2,
            'deadline' => now()->addDays(10)->toDateString(),
        ]);

        $post3 = InternshipPost::create([
            'company_id' => $comp2->id,
            'major_id' => $major->id,
            'title' => 'Posisi 3',
            'description' => 'Desc',
            'quota' => 2,
            'deadline' => now()->addDays(10)->toDateString(),
        ]);

        [$student1User, $student1] = $this->createStudent($major, 's1@test.com', '0062000001', 'Siswa Pertama');
        [$student2User, $student2] = $this->createStudent($major, 's2@test.com', '0062000002', 'Siswa Kedua');

        $app1Post1 = Application::create([
            'student_id' => $student1->id,
            'post_id' => $post1->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
        ]);

        $app1Post2 = Application::create([
            'student_id' => $student1->id,
            'post_id' => $post2->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
        ]);

        $app2Post1 = Application::create([
            'student_id' => $student2->id,
            'post_id' => $post1->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
        ]);

        // Perusahaan 1 menerima Siswa 1 -> kuota 1 terisi penuh, lamaran Siswa 1 di PT Dua otomatis ditolak
        $this->actingAs($comp1User)
            ->patch(route('company.applications.accept', $app1Post1))
            ->assertSessionHas('success');

        $this->assertEquals(Application::STATUS_ACCEPTED, $app1Post1->fresh()->status);
        $this->assertEquals(Application::STATUS_REJECTED, $app1Post2->fresh()->status);
        $this->assertStringContainsString('Otomatis dibatalkan', (string) $app1Post2->fresh()->rejection_reason);

        // Kuota post1 sudah penuh -> Perusahaan 1 tidak dapat menerima Siswa 2
        $this->actingAs($comp1User)
            ->patch(route('company.applications.accept', $app2Post1))
            ->assertSessionHas('error', 'Kuota lowongan sudah penuh.');
        $this->assertEquals(Application::STATUS_PENDING, $app2Post1->fresh()->status);

        // Siswa 1 terkunci -> tidak boleh melamar ke lowongan lain
        $this->actingAs($student1User)
            ->post(route('student.posts.apply', $post3))
            ->assertSessionHas('error');

        // Siswa 2 tidak bisa melamar ke post1 yang kuotanya sudah penuh (buat siswa 3 untuk uji kuota penuh)
        [$student3User] = $this->createStudent($major, 's3@test.com', '0062000003', 'Siswa Ketiga');
        $this->actingAs($student3User)
            ->post(route('student.posts.apply', $post1))
            ->assertSessionHas('error', 'Kuota lowongan ini sudah penuh.');

        // Perusahaan 1 tidak boleh menghapus lowongan yang sudah memiliki siswa diterima
        $this->actingAs($comp1User)
            ->delete(route('company.posts.destroy', $post1))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('internship_posts', ['id' => $post1->id]);

        // Perusahaan 1 menolak Siswa 2 tanpa alasan -> ditolak validasi
        $this->actingAs($comp1User)
            ->patch(route('company.applications.reject', $app2Post1), [
                'rejection_reason' => '',
            ])
            ->assertSessionHasErrors('rejection_reason');

        // Perusahaan 1 menolak Siswa 2 dengan alasan -> alasan terlihat siswa
        $this->actingAs($comp1User)
            ->patch(route('company.applications.reject', $app2Post1), [
                'rejection_reason' => 'Kuota gelombang ini sudah terpenuhi.',
            ])
            ->assertSessionHas('success');
        $this->assertEquals('Kuota gelombang ini sudah terpenuhi.', $app2Post1->fresh()->rejection_reason);

        $this->actingAs($student2User)
            ->get(route('student.applications.index'))
            ->assertStatus(200)
            ->assertSee('Kuota gelombang ini sudah terpenuhi.');
    }

    public function test_password_reset_flow_works_for_email_and_nisn(): void
    {
        Notification::fake();

        $major = Major::first();
        [$studentUser, $student] = $this->createStudent($major, 'reset@siswa.test', '0063334445', 'Siswa Reset');

        // Permintaan reset menggunakan NISN
        $this->post(route('password.email'), ['email' => $student->nisn])
            ->assertSessionHas('status');

        $capturedToken = null;
        Notification::assertSentTo($studentUser, ResetPasswordNotification::class, function ($notification) use (&$capturedToken) {
            $capturedToken = $notification->token;

            return true;
        });

        $this->assertNotNull($capturedToken);

        // Buka halaman reset password
        $this->get(route('password.reset', ['token' => $capturedToken, 'email' => $studentUser->email]))
            ->assertStatus(200)
            ->assertSee('Atur Ulang Kata Sandi');

        // Token tidak valid ditolak
        $this->post(route('password.update'), [
            'token' => 'token-salah',
            'email' => $studentUser->email,
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertSessionHasErrors('email');

        // Reset dengan token valid berhasil
        $this->post(route('password.update'), [
            'token' => $capturedToken,
            'email' => $studentUser->email,
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('sandibaru123', $studentUser->fresh()->password));

        // Login menggunakan kata sandi baru
        $this->post('/login', [
            'email' => $student->nisn,
            'password' => 'sandibaru123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($studentUser);
    }

    public function test_major_seeder_matches_official_eight_majors_from_report(): void
    {
        $expectedMajors = [
            'Akuntansi dan Keuangan Lembaga',
            'Bisnis Ritel',
            'Desain Komunikasi Visual',
            'Otomatisasi dan Tata Kelola Perkantoran',
            'Pengembangan Perangkat Lunak',
            'Perhotelan',
            'Tata Boga',
            'Usaha Perjalanan Wisata',
        ];

        $actualMajors = Major::orderBy('name')->pluck('name')->all();

        $this->assertSame($expectedMajors, $actualMajors);
    }

    public function test_deleting_application_student_post_and_company_cleans_up_only_owned_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $major = Major::where('name', 'Pengembangan Perangkat Lunak')->firstOrFail();
        $admin = $this->createAdmin();

        [$comp1User, $comp1] = $this->createCompany('clean-comp1@test.com', 'PT Hapus Satu');
        [$comp2User, $comp2] = $this->createCompany('clean-comp2@test.com', 'PT Tetap Dua');

        $logo1 = 'company-logos/logo-hapus-1.png';
        $logo2 = 'company-logos/logo-tetap-2.png';
        Storage::disk('public')->put($logo1, 'logo1-bytes');
        Storage::disk('public')->put($logo2, 'logo2-bytes');
        $comp1->update(['logo_path' => $logo1]);
        $comp2->update(['logo_path' => $logo2]);

        $post1A = InternshipPost::create([
            'company_id' => $comp1->id,
            'major_id' => $major->id,
            'title' => 'Lowongan Hapus Langsung',
            'description' => 'Desc',
            'quota' => 2,
            'deadline' => now()->addDays(15)->toDateString(),
        ]);

        $post1B = InternshipPost::create([
            'company_id' => $comp1->id,
            'major_id' => $major->id,
            'title' => 'Lowongan Ikut Hapus Perusahaan',
            'description' => 'Desc',
            'quota' => 2,
            'deadline' => now()->addDays(15)->toDateString(),
        ]);

        $post2 = InternshipPost::create([
            'company_id' => $comp2->id,
            'major_id' => $major->id,
            'title' => 'Lowongan Tetap Ada',
            'description' => 'Desc',
            'quota' => 2,
            'deadline' => now()->addDays(15)->toDateString(),
        ]);

        [$student1User, $student1] = $this->createStudent($major, 'clean-s1@test.com', '0068800001', 'Siswa Hapus App');
        [$student2User, $student2] = $this->createStudent($major, 'clean-s2@test.com', '0068800002', 'Siswa Hapus Akun');
        [$student3User, $student3] = $this->createStudent($major, 'clean-s3@test.com', '0068800003', 'Siswa Tetap Ada');

        $cvAppDirect = 'resumes/cv-app-direct.pdf';
        $cvStudentDelete = 'resumes/cv-student-delete.pdf';
        $cvPostDelete = 'resumes/cv-post-delete.pdf';
        $cvCompanyDelete = 'resumes/cv-company-delete.pdf';
        $cvKeep = 'resumes/cv-keep.pdf';

        $pfAppDirect = 'portfolios/pf-app-direct.pdf';
        $pfStudentDelete = 'portfolios/pf-student-delete.pdf';
        $pfPostDelete = 'portfolios/pf-post-delete.pdf';
        $pfCompanyDelete = 'portfolios/pf-company-delete.pdf';
        $pfKeep = 'portfolios/pf-keep.pdf';

        foreach ([
            $cvAppDirect, $cvStudentDelete, $cvPostDelete, $cvCompanyDelete, $cvKeep,
            $pfAppDirect, $pfStudentDelete, $pfPostDelete, $pfCompanyDelete, $pfKeep,
        ] as $pdfPath) {
            Storage::disk('local')->put($pdfPath, '%PDF-1.4 dummy');
        }

        // 1. Hapus Application langsung -> hanya CV & portofolio milik application itu yang terhapus
        $appDirect = Application::create([
            'student_id' => $student1->id,
            'post_id' => $post2->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
            'resume_file' => $cvAppDirect,
            'portfolio_file' => $pfAppDirect,
        ]);

        // Lamaran yang harus tetap ada sepanjang pengujian
        Application::create([
            'student_id' => $student3->id,
            'post_id' => $post2->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
            'resume_file' => $cvKeep,
            'portfolio_file' => $pfKeep,
        ]);

        $appDirect->delete();
        Storage::disk('local')->assertMissing($cvAppDirect);
        Storage::disk('local')->assertMissing($pfAppDirect);
        Storage::disk('local')->assertExists($cvKeep);
        Storage::disk('local')->assertExists($pfKeep);

        // 2. Hapus akun siswa lewat Admin -> CV & portofolio milik siswa itu terhapus, berkas lain tetap utuh
        Application::create([
            'student_id' => $student2->id,
            'post_id' => $post2->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
            'resume_file' => $cvStudentDelete,
            'portfolio_file' => $pfStudentDelete,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.students.destroy', $student2))
            ->assertRedirect(route('admin.students.index'));

        Storage::disk('local')->assertMissing($cvStudentDelete);
        Storage::disk('local')->assertMissing($pfStudentDelete);
        Storage::disk('local')->assertExists($cvKeep);
        Storage::disk('local')->assertExists($pfKeep);

        // 3. Hapus lowongan lewat Perusahaan -> CV & portofolio pelamar pada lowongan itu terhapus, berkas lain tetap utuh
        Application::create([
            'student_id' => $student1->id,
            'post_id' => $post1A->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
            'resume_file' => $cvPostDelete,
            'portfolio_file' => $pfPostDelete,
        ]);

        $this->actingAs($comp1User)
            ->delete(route('company.posts.destroy', $post1A))
            ->assertRedirect(route('company.posts.index'));

        Storage::disk('local')->assertMissing($cvPostDelete);
        Storage::disk('local')->assertMissing($pfPostDelete);
        Storage::disk('local')->assertExists($cvKeep);
        Storage::disk('local')->assertExists($pfKeep);

        // 4. Hapus akun perusahaan -> logo perusahaan & CV/portofolio pelamar pada lowongannya terhapus, milik perusahaan lain tetap utuh
        Application::create([
            'student_id' => $student1->id,
            'post_id' => $post1B->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
            'resume_file' => $cvCompanyDelete,
            'portfolio_file' => $pfCompanyDelete,
        ]);

        $comp1User->delete();

        Storage::disk('public')->assertMissing($logo1);
        Storage::disk('local')->assertMissing($cvCompanyDelete);
        Storage::disk('local')->assertMissing($pfCompanyDelete);
        Storage::disk('public')->assertExists($logo2);
        Storage::disk('local')->assertExists($cvKeep);
        Storage::disk('local')->assertExists($pfKeep);
    }

    public function test_admin_can_crud_reset_password_import_csv_and_export_recap(): void
    {
        $admin = $this->createAdmin();
        $majorPerangkatLunak = Major::where('name', 'Pengembangan Perangkat Lunak')->firstOrFail();
        $majorDesain = Major::where('name', 'Desain Komunikasi Visual')->firstOrFail();

        // 1. CRUD Tambah Siswa
        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'name' => 'Siswa Manual',
                'email' => 'manual@siswa.test',
                'password' => 'password123',
                'nisn' => '0069990001',
                'major_id' => $majorPerangkatLunak->id,
                'phone' => '0812-7999-0001',
                'address' => 'Bandar Lampung',
            ])
            ->assertRedirect(route('admin.students.index'));

        $studentProfile = StudentProfile::where('nisn', '0069990001')->firstOrFail();
        $this->assertEquals(config('pkloka.school_name'), $studentProfile->school_name);

        // 2. Admin Reset Sandi Siswa (kustom & otomatis)
        $this->actingAs($admin)
            ->patch(route('admin.students.reset-password', $studentProfile), [
                'new_password' => 'ResetOlehAdmin99',
            ])
            ->assertSessionHas('success')
            ->assertSessionHas('reset_credentials');

        $this->assertTrue(Hash::check('ResetOlehAdmin99', $studentProfile->user->fresh()->password));

        // Reset otomatis tanpa mengisi new_password
        $resetAutoResp = $this->actingAs($admin)
            ->patch(route('admin.students.reset-password', $studentProfile), ['new_password' => '']);
        $resetAutoResp->assertSessionHas('reset_credentials');
        $generatedPass = session('reset_credentials.password');
        $this->assertNotEmpty($generatedPass);
        $this->assertTrue(Hash::check($generatedPass, $studentProfile->user->fresh()->password));

        // 3. Unduh template CSV
        $this->actingAs($admin)
            ->get(route('admin.students.import.template'))
            ->assertStatus(200)
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // 4. Impor CSV (2 baris valid + 2 baris tidak valid: duplikat NISN & jurusan tidak dikenal)
        $csvContent = implode("\n", [
            'name,email,nisn,major,school_name,phone,address,password',
            "Citra Kirana,citra@siswa.test,0069990002,{$majorPerangkatLunak->name},SMKN 4 Bandar Lampung,081270001,Enggal,citra1234",
            "Doni Saputra,doni@siswa.test,0069990003,{$majorDesain->name},,081270002,Kedaton,",
            "Duplikat NISN,dup@siswa.test,0069990001,{$majorPerangkatLunak->name},SMKN 4 Bandar Lampung,,,pass12345",
            'Jurusan Salah,salah@siswa.test,0069990004,Jurusan Tidak Ada,SMKN 4 Bandar Lampung,,,pass12345',
        ]);

        $csvUpload = UploadedFile::fake()->createWithContent('siswa.csv', $csvContent);

        $this->actingAs($admin)
            ->post(route('admin.students.import'), ['csv_file' => $csvUpload])
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('import_errors');

        $this->assertDatabaseHas('student_profiles', ['nisn' => '0069990002']);
        $this->assertDatabaseHas('student_profiles', ['nisn' => '0069990003']);
        $this->assertDatabaseMissing('student_profiles', ['nisn' => '0069990004']);

        // Siswa hasil impor dengan kolom password kosong bisa login dengan NISN sebagai sandi awal
        $doniUser = User::where('email', 'doni@siswa.test')->firstOrFail();
        $this->assertTrue(Hash::check('0069990003', $doniUser->password));

        // 5. Ekspor Rekap Penempatan (ditempatkan vs belum)
        [, $comp] = $this->createCompany('mitra@test.com', 'PT Mitra Ekspor Lampung');
        $post = InternshipPost::create([
            'company_id' => $comp->id,
            'major_id' => $majorPerangkatLunak->id,
            'title' => 'Developer Intern',
            'description' => 'Desc',
            'quota' => 2,
            'deadline' => now()->addDays(20)->toDateString(),
        ]);
        Application::create([
            'student_id' => $studentProfile->id,
            'post_id' => $post->id,
            'application_date' => today(),
            'status' => Application::STATUS_ACCEPTED,
        ]);

        $exportAll = $this->actingAs($admin)->get(route('admin.students.export'));
        $exportAll->assertStatus(200);
        $csvAll = $exportAll->streamedContent();
        $this->assertStringContainsString('Siswa Manual', $csvAll);
        $this->assertStringContainsString('Sudah Ditempatkan', $csvAll);
        $this->assertStringContainsString('PT Mitra Ekspor Lampung', $csvAll);
        $this->assertStringContainsString('Citra Kirana', $csvAll);
        $this->assertStringContainsString('Belum Ditempatkan', $csvAll);

        $exportPlaced = $this->actingAs($admin)->get(route('admin.students.export', ['penempatan' => 'sudah']));
        $csvPlaced = $exportPlaced->streamedContent();
        $this->assertStringContainsString('Siswa Manual', $csvPlaced);
        $this->assertStringNotContainsString('Citra Kirana', $csvPlaced);

        $exportUnplaced = $this->actingAs($admin)->get(route('admin.students.export', ['penempatan' => 'belum']));
        $csvUnplaced = $exportUnplaced->streamedContent();
        $this->assertStringContainsString('Citra Kirana', $csvUnplaced);
        $this->assertStringNotContainsString('Siswa Manual', $csvUnplaced);
    }

    public function test_all_role_dashboards_and_pages_render_with_real_data(): void
    {
        $major = Major::first();
        $admin = $this->createAdmin();
        [$compUser, $comp] = $this->createCompany('comp@test.com', 'PT Tech Bandar Lampung');
        [$studentUser, $student] = $this->createStudent($major, 'student@test.com', '1234567890', 'Siswa Test');

        $post = InternshipPost::create([
            'company_id' => $comp->id,
            'major_id' => $major->id,
            'title' => 'Web Dev Lampung',
            'description' => 'Test Desc',
            'quota' => 2,
            'deadline' => now()->addDays(15)->toDateString(),
        ]);

        $acceptedApp = Application::create([
            'student_id' => $student->id,
            'post_id' => $post->id,
            'application_date' => today(),
            'status' => Application::STATUS_ACCEPTED,
        ]);

        // Helper untuk memastikan teks nama sekolah tidak ada di panel navigasi sidebar semua peran
        // serta sidebar selalu tetap (fixed h-screen, tidak ikut scroll konten utama)
        $assertSidebarFixedAndNoSchoolName = function (string $html): void {
            $this->assertSame(1, preg_match('/<aside id="sidebar".*?<\/aside>/s', $html, $match));
            $this->assertStringNotContainsString(config('pkloka.school_name'), $match[0]);
            $this->assertStringContainsString('fixed inset-y-0 left-0', $match[0]);
            $this->assertStringContainsString('h-screen', $match[0]);
            $this->assertStringNotContainsString('lg:static', $match[0]);
            $this->assertStringContainsString('lg:pl-64', $html);
        };

        // Admin pages + real dashboard analytics
        $adminDashboard = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Progres Penempatan PKL')
            ->assertSee('Semester Ganjil')
            ->assertSee('Total periode ini:')
            ->assertDontSee('Semester Genap')
            ->assertSee('Persentase Status Lamaran')
            ->assertSee('Tren Penyerapan Siswa per Jurusan')
            ->assertSee('100%')
            ->assertSee('Total Lowongan')
            ->assertSee('export-dropdown-menu')
            ->assertSee('Ekspor Sudah Ditempatkan')
            ->assertSee('Ekspor Belum Ditempatkan')
            ->assertDontSee('Lihat Website')
            ->assertDontSee('Verifikasi Mitra (');
        $assertSidebarFixedAndNoSchoolName($adminDashboard->getContent());

        // Bagian Tren Penyerapan Siswa per Jurusan menampilkan persentase, Diterima, Menunggu, dan Total Lowongan + Kuota
        $this->assertSame(
            1,
            preg_match('/id="majors-absorption-section".*?<!-- Bottom Row:/s', $adminDashboard->getContent(), $majorsSectionMatch)
        );
        $this->assertStringContainsString('Diterima', $majorsSectionMatch[0]);
        $this->assertStringContainsString('Menunggu', $majorsSectionMatch[0]);
        $this->assertStringContainsString('Total Lowongan', $majorsSectionMatch[0]);
        $this->assertStringContainsString('Kuota 2 Siswa', $majorsSectionMatch[0]);
        $this->assertStringContainsString('100%', $majorsSectionMatch[0]);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertStatus(200)
            ->assertDontSee('Lihat Website')
            ->assertDontSee('Impor CSV')
            ->assertDontSee('csv-import-panel');
        $this->actingAs($admin)->get(route('admin.students.create'))->assertStatus(200);
        $this->actingAs($admin)
            ->get(route('admin.students.edit', $student))
            ->assertStatus(200)
            ->assertSee('Jurusan terkunci karena siswa sudah diterima di tempat PKL.');

        // Admin tidak dapat mengubah jurusan siswa yang sudah diterima PKL
        $otherMajorCheck = Major::where('id', '!=', $student->major_id)->first();
        $this->actingAs($admin)
            ->put(route('admin.students.update', $student), [
                'name' => $studentUser->name,
                'email' => $studentUser->email,
                'nisn' => $student->nisn,
                'major_id' => $otherMajorCheck->id,
                'school_name' => $student->school_name,
            ])
            ->assertSessionHasErrors('major_id');
        $this->assertEquals($major->id, $student->fresh()->major_id);
        $this->actingAs($admin)->get(route('admin.companies.index'))->assertStatus(200);

        // Lowongan dengan kuota penuh (kuota 1, sudah diterima 1) vs aktif (kuota 2, diterima 1)
        $fullPost = InternshipPost::create([
            'company_id' => $comp->id,
            'major_id' => $major->id,
            'title' => 'Lowongan Penuh Lampung',
            'description' => 'Kuota sudah terisi penuh',
            'quota' => 1,
            'deadline' => now()->addDays(15)->toDateString(),
        ]);
        [$studentFullUser, $studentFull] = $this->createStudent($major, 'student-full@test.com', '1234567892', 'Siswa Kuota Penuh');
        Application::create([
            'student_id' => $studentFull->id,
            'post_id' => $fullPost->id,
            'application_date' => today(),
            'status' => Application::STATUS_ACCEPTED,
        ]);

        // Panel Lowongan PKL admin: dropdown hanya Semua, Aktif, dan Kuota Penuh (bukan Non Aktif)
        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertStatus(200)
            ->assertSee('Semua')
            ->assertSee('Aktif')
            ->assertSee('Kuota Penuh')
            ->assertDontSee('Non Aktif')
            ->assertDontSee('Masih Dibuka')
            ->assertDontSee('Sudah Ditutup / Berakhir')
            ->assertSee('Web Dev Lampung')
            ->assertSee('Lowongan Penuh Lampung');

        // Filter Aktif hanya menampilkan lowongan yang masih memiliki sisa kuota
        $this->actingAs($admin)
            ->get(route('admin.posts.index', ['status' => 'open']))
            ->assertStatus(200)
            ->assertSee('Web Dev Lampung')
            ->assertDontSee('Lowongan Penuh Lampung');

        // Filter Kuota Penuh hanya menampilkan lowongan dengan kuota sudah penuh
        $this->actingAs($admin)
            ->get(route('admin.posts.index', ['status' => 'full']))
            ->assertStatus(200)
            ->assertSee('Lowongan Penuh Lampung')
            ->assertDontSee('Web Dev Lampung');

        // Pengajuan status Diterima/Menunggu tidak menampilkan tombol Keterangan
        $this->actingAs($admin)
            ->get(route('admin.applications.index'))
            ->assertStatus(200)
            ->assertDontSee('openRejectionModal(this)');

        // Pengajuan status Ditolak menampilkan tombol Keterangan hanya-baca (pop-up tanpa form edit)
        [$student2User, $student2] = $this->createStudent($major, 'student2@test.com', '1234567891', 'Siswa Ditolak');
        $pendingApp = Application::create([
            'student_id' => $student2->id,
            'post_id' => $post->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
        ]);
        $this->actingAs($admin)
            ->get(route('admin.applications.index'))
            ->assertStatus(200)
            ->assertDontSee('openRejectionModal(this)');

        $reasonText = 'Portofolio proyek web belum memenuhi kriteria minimal kompetensi magang.';
        $pendingApp->update([
            'status' => Application::STATUS_REJECTED,
            'rejection_reason' => $reasonText,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.applications.index'))
            ->assertStatus(200)
            ->assertSee('openRejectionModal(this)')
            ->assertSee('Keterangan')
            ->assertSee($reasonText)
            ->assertDontSee('<textarea', false)
            ->assertDontSee('Simpan Keterangan');

        $this->actingAs($student2User)
            ->get(route('student.applications.index'))
            ->assertStatus(200)
            ->assertSee($reasonText);

        // Company pages + filter lowongan (posisi & jurusan) + tombol Lowongan Saya di luar card pelamar
        $otherMajor = Major::where('id', '!=', $major->id)->first();
        $otherPost = InternshipPost::create([
            'company_id' => $comp->id,
            'major_id' => $otherMajor->id,
            'title' => 'Staf Administrasi & Pembukuan',
            'description' => 'Test Desc 2',
            'quota' => 2,
            'deadline' => now()->addDays(15)->toDateString(),
        ]);

        $companyDashboard = $this->actingAs($compUser)->get(route('company.dashboard'))->assertStatus(200)->assertSee('Pelamar Terbaru')->assertDontSee('Lihat Website');
        $assertSidebarFixedAndNoSchoolName($companyDashboard->getContent());

        // Tanpa filter -> kedua lowongan muncul
        $this->actingAs($compUser)
            ->get(route('company.posts.index'))
            ->assertStatus(200)
            ->assertSee('Web Dev Lampung')
            ->assertSee('Staf Administrasi & Pembukuan');

        // Filter berdasarkan posisi lowongan
        $this->actingAs($compUser)
            ->get(route('company.posts.index', ['q' => 'pembukuan']))
            ->assertStatus(200)
            ->assertSee('Staf Administrasi & Pembukuan')
            ->assertDontSee('Web Dev Lampung');

        // Filter berdasarkan jurusan
        $this->actingAs($compUser)
            ->get(route('company.posts.index', ['major_id' => $major->id]))
            ->assertStatus(200)
            ->assertSee('Web Dev Lampung')
            ->assertDontSee('Staf Administrasi & Pembukuan');

        $this->actingAs($compUser)->get(route('company.posts.create'))->assertStatus(200);
        $this->actingAs($compUser)->get(route('company.posts.edit', $post))->assertStatus(200);

        $applicantsResp = $this->actingAs($compUser)
            ->get(route('company.posts.applicants.index', $otherPost))
            ->assertStatus(200)
            ->assertSee('Lowongan Saya')
            ->assertSee('Staf Administrasi & Pembukuan');
        $applicantsHtml = $applicantsResp->getContent();
        $this->assertLessThan(
            strpos($applicantsHtml, '<!-- Header Ringkasan Lowongan -->'),
            strpos($applicantsHtml, 'Lowongan Saya')
        );

        $this->actingAs($compUser)->get(route('company.profile.edit'))->assertStatus(200);

        // Student pages: dashboard memiliki card Status Penempatan PKL (tanpa Status Lamaran Terakhir), lowongan tampilkan semua + filter di atas, profil terkunci
        $studentDashboard = $this->actingAs($studentUser)
            ->get(route('student.dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Lihat Website')
            ->assertDontSee('Status Lamaran Terakhir')
            ->assertSee('Status Penempatan PKL')
            ->assertSee('Sudah Ditempatkan')
            ->assertSee('PT Tech Bandar Lampung')
            ->assertSee('Web Dev Lampung');
        $assertSidebarFixedAndNoSchoolName($studentDashboard->getContent());

        // Siswa yang belum diterima menampilkan card Status Penempatan PKL dengan status Belum Ditempatkan
        $this->actingAs($student2User)
            ->get(route('student.dashboard'))
            ->assertStatus(200)
            ->assertSee('Status Penempatan PKL')
            ->assertSee('Belum Ditempatkan')
            ->assertDontSee('Status Lamaran Terakhir');

        // Panel Lowongan PKL siswa menampilkan semua lowongan tersedia secara bawaan dengan filter di atas
        $studentPostsResp = $this->actingAs($studentUser)
            ->get(route('student.posts.index'))
            ->assertStatus(200)
            ->assertSee('Web Dev Lampung')
            ->assertSee('Staf Administrasi & Pembukuan')
            ->assertSee('Filter Lowongan');
        $studentPostsHtml = $studentPostsResp->getContent();
        $this->assertLessThan(
            strpos($studentPostsHtml, '<!-- Daftar Lowongan Tersedia -->'),
            strpos($studentPostsHtml, '<!-- Filter Lowongan (Posisi di Atas) -->')
        );
        $this->assertStringNotContainsString('lg:col-span-8', $studentPostsHtml);

        // Filter jurusan tertentu di Lowongan PKL siswa tetap berfungsi
        $this->actingAs($studentUser)
            ->get(route('student.posts.index', ['major_id' => $otherMajor->id]))
            ->assertStatus(200)
            ->assertSee('Staf Administrasi & Pembukuan')
            ->assertDontSee('Web Dev Lampung');

        $this->actingAs($studentUser)->get(route('student.posts.show', $post))->assertStatus(200);
        $this->actingAs($studentUser)->get(route('student.applications.index'))->assertStatus(200);

        // Profil siswa mengunci nama, NISN, asal sekolah, dan kompetensi keahlian/jurusan (UI & server)
        $this->actingAs($studentUser)
            ->get(route('student.profile.edit'))
            ->assertStatus(200)
            ->assertDontSee('name="name"', false)
            ->assertDontSee('name="nisn"', false)
            ->assertDontSee('name="school_name"', false)
            ->assertDontSee('name="major_id"', false);

        $originalName = $studentUser->name;
        $originalNisn = $student->nisn;
        $originalSchool = $student->school_name;
        $originalMajorId = $student->major_id;

        $this->actingAs($studentUser)
            ->put(route('student.profile.update'), [
                'name' => 'Nama Diubah Paksa',
                'nisn' => '9999999999',
                'school_name' => 'Sekolah Lain',
                'major_id' => $otherMajor->id,
                'phone' => '0812-9988-7766',
                'address' => 'Jl. Baru Bandar Lampung',
            ])
            ->assertSessionHas('success');

        $studentUser->refresh();
        $student->refresh();
        $this->assertEquals($originalName, $studentUser->name);
        $this->assertEquals($originalNisn, $student->nisn);
        $this->assertEquals($originalSchool, $student->school_name);
        $this->assertEquals($originalMajorId, $student->major_id);
        $this->assertEquals('0812-9988-7766', $student->phone);
        $this->assertEquals('Jl. Baru Bandar Lampung', $student->address);
    }

    public function test_idle_for_one_hour_and_expired_session_silently_logout_to_landing_page(): void
    {
        $admin = $this->createAdmin('idle-admin@test.com');

        // Login normal -> tercatat last_activity_at dan cookie penanda sesi
        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);

        // Tidak ada interaksi 59 menit -> masih aktif di dashboard
        $this->travel(59)->minutes();
        $this->get(route('admin.dashboard'))->assertStatus(200);
        $this->assertAuthenticatedAs($admin);

        // Tidak ada interaksi tepat 60 menit (1 jam) sejak aktivitas terakhir -> logout otomatis ke landing page tanpa notifikasi
        $this->travel(60)->minutes();
        $timeoutResp = $this->get(route('admin.dashboard'));
        $timeoutResp->assertRedirect(route('home'));
        $timeoutResp->assertSessionMissing('error');
        $timeoutResp->assertSessionMissing('status');
        $timeoutResp->assertSessionMissing('success');
        $timeoutResp->assertSessionHasNoErrors();
        $this->assertGuest();

        // Jika sesi sudah kedaluwarsa di server namun cookie penanda masih ada -> langsung ke landing page tanpa notifikasi
        $expiredCookieResp = $this->withCookie(EnforceIdleTimeout::AUTH_FLAG_COOKIE, '1')
            ->get(route('admin.dashboard'));
        $expiredCookieResp->assertRedirect(route('home'));
        $expiredCookieResp->assertSessionMissing('error');
        $expiredCookieResp->assertSessionMissing('status');

        // Endpoint session-timeout dari timer browser -> logout otomatis ke landing page tanpa notifikasi
        $this->actingAs($admin);
        $clientTimeoutResp = $this->post(route('session.timeout'));
        $clientTimeoutResp->assertRedirect(route('home'));
        $clientTimeoutResp->assertSessionMissing('error');
        $clientTimeoutResp->assertSessionMissing('status');
        $this->assertGuest();

        // Simulasi 419 / sesi kedaluwarsa saat submit -> langsung logout ke landing page tanpa halaman 419 atau notifikasi
        $this->actingAs($admin);
        $this->app->make('router')->get('/_test-trigger-419', fn () => abort(419))->middleware('web');
        $csrfResp = $this->get('/_test-trigger-419');
        $csrfResp->assertRedirect(route('home'));
        $csrfResp->assertSessionMissing('error');
        $csrfResp->assertSessionMissing('status');
        $this->assertGuest();
    }

    public function test_all_roles_can_upload_replace_remove_and_cleanup_profile_photo(): void
    {
        Storage::fake('public');

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $makePng = fn (string $name) => UploadedFile::fake()->createWithContent($name, $pngBytes);

        $major = Major::first();
        $admin = $this->createAdmin('photo-admin@test.com');
        [$companyUser, $company] = $this->createCompany('photo-comp@test.com', 'PT Avatar Lampung');
        [$studentUser, $student] = $this->createStudent($major, 'photo-siswa@test.com', '0069991111', 'Siswa Avatar');

        // 1. Admin: halaman profil, unggah foto, ganti foto (foto lama terhapus), dan hapus foto
        $this->actingAs($admin)
            ->get(route('admin.profile.edit'))
            ->assertStatus(200)
            ->assertSee('Foto Profil Akun')
            ->assertSee('profile-photo-editor-modal');

        // File non-gambar ditolak
        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => $admin->name,
                'profile_photo' => UploadedFile::fake()->create('bukan-gambar.pdf', 50, 'application/pdf'),
            ])
            ->assertSessionHasErrors('profile_photo');

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Baru',
                'profile_photo' => $makePng('admin-1.png'),
            ])
            ->assertSessionHas('success');

        $admin->refresh();
        $adminPhoto1 = $admin->profile_photo_path;
        $this->assertNotNull($adminPhoto1);
        $this->assertStringStartsWith('profile-photos/', $adminPhoto1);
        Storage::disk('public')->assertExists($adminPhoto1);

        // Foto tampil pada topbar/sidebar dashboard admin
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee($adminPhoto1);

        // Ganti foto admin -> foto lama dibersihkan
        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Baru',
                'profile_photo' => $makePng('admin-2.png'),
            ])
            ->assertSessionHas('success');

        $admin->refresh();
        $adminPhoto2 = $admin->profile_photo_path;
        $this->assertNotEquals($adminPhoto1, $adminPhoto2);
        Storage::disk('public')->assertMissing($adminPhoto1);
        Storage::disk('public')->assertExists($adminPhoto2);

        // Hapus foto admin -> kembali null dan berkas terhapus
        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Baru',
                'remove_profile_photo' => '1',
            ])
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertNull($admin->profile_photo_path);
        Storage::disk('public')->assertMissing($adminPhoto2);

        // 2. Perusahaan: unggah & tampilkan foto profil, lalu hapus akun membersihkan foto profil
        $this->actingAs($companyUser)
            ->get(route('company.profile.edit'))
            ->assertStatus(200)
            ->assertSee('Foto Profil Akun')
            ->assertSee('profile-photo-editor-modal');

        $this->actingAs($companyUser)
            ->put(route('company.profile.update'), [
                'name' => $companyUser->name,
                'company_name' => $company->company_name,
                'address' => $company->address,
                'contact' => $company->contact,
                'profile_photo' => $makePng('comp-avatar.png'),
            ])
            ->assertSessionHas('success');

        $companyUser->refresh();
        $compPhoto = $companyUser->profile_photo_path;
        $this->assertNotNull($compPhoto);
        Storage::disk('public')->assertExists($compPhoto);
        $this->actingAs($companyUser)
            ->get(route('company.dashboard'))
            ->assertStatus(200)
            ->assertSee($compPhoto);

        // 3. Siswa: unggah foto profil tanpa bisa mengubah identitas akademik, lalu hapus siswa membersihkan foto
        $this->actingAs($studentUser)
            ->get(route('student.profile.edit'))
            ->assertStatus(200)
            ->assertSee('Foto Profil Akun')
            ->assertSee('profile-photo-editor-modal');

        $this->actingAs($studentUser)
            ->put(route('student.profile.update'), [
                'phone' => '0812-3333-4444',
                'address' => 'Jl. Avatar Bandar Lampung',
                'profile_photo' => $makePng('student-avatar.png'),
            ])
            ->assertSessionHas('success');

        $studentUser->refresh();
        $studentPhoto = $studentUser->profile_photo_path;
        $this->assertNotNull($studentPhoto);
        Storage::disk('public')->assertExists($studentPhoto);
        $this->actingAs($studentUser)
            ->get(route('student.dashboard'))
            ->assertStatus(200)
            ->assertSee($studentPhoto);

        // Hapus akun siswa -> foto profilnya ikut dibersihkan, foto milik perusahaan tetap aman
        $studentUser->delete();
        Storage::disk('public')->assertMissing($studentPhoto);
        Storage::disk('public')->assertExists($compPhoto);
    }

    public function test_logout_blocks_back_cache_and_forces_login_for_all_roles(): void
    {
        $major = Major::first();
        $admin = $this->createAdmin('back-admin@test.com');
        [$companyUser] = $this->createCompany('back-company@test.com', 'PT NoBack Lampung');
        [$studentUser] = $this->createStudent($major, 'back-student@test.com', '0068881111', 'Siswa NoBack');

        $cases = [
            [$admin, route('admin.dashboard')],
            [$companyUser, route('company.dashboard')],
            [$studentUser, route('student.dashboard')],
        ];

        foreach ($cases as [$user, $dashboardUrl]) {
            // Login dan buka halaman utama peran -> wajib mengirim header anti-cache (no-store) agar browser tidak menyimpan bfcache
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route('dashboard'));

            $dashResp = $this->get($dashboardUrl)->assertStatus(200);
            $cacheControl = (string) $dashResp->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertStringContainsString('no-cache', $cacheControl);
            $this->assertEquals('no-cache', $dashResp->headers->get('Pragma'));

            // Logout -> diarahkan ke halaman login dengan penanda penjaga tombol Back
            $logoutResp = $this->post(route('logout'));
            $logoutResp->assertRedirect(route('login'));
            $logoutResp->assertSessionHas('just_logged_out', true);
            $this->assertGuest();

            // Halaman login memuat penjaga popstate saat baru logout
            $this->get(route('login'))
                ->assertStatus(200)
                ->assertSee('pkloka_post_logout_guard');

            // Mencoba kembali (back) ke halaman utama/dashboard setelah logout -> wajib kembali ke halaman login
            $this->get($dashboardUrl)->assertRedirect(route('login'));
        }
    }

    public function test_company_can_evaluate_accepted_student_and_student_admin_can_view_scores(): void
    {
        $major = Major::first();
        $admin = $this->createAdmin('eval-admin@test.com');
        [$companyUserA, $companyProfileA] = $this->createCompany('eval-comp-a@test.com', 'PT Penilai A');
        [$companyUserB] = $this->createCompany('eval-comp-b@test.com', 'PT Penilai B');
        [$studentUser1, $studentProfile1] = $this->createStudent($major, 'eval-s1@test.com', '0069990001', 'Siswa Dinilai');
        [, $studentProfile2] = $this->createStudent($major, 'eval-s2@test.com', '0069990002', 'Siswa Pending');

        $post = InternshipPost::create([
            'company_id' => $companyProfileA->id,
            'major_id' => $major->id,
            'title' => 'Junior Laravel Developer',
            'description' => 'Lowongan pengujian penilaian siswa PKL.',
            'quota' => 2,
            'deadline' => now()->addDays(10)->toDateString(),
        ]);

        $acceptedApp = Application::create([
            'student_id' => $studentProfile1->id,
            'post_id' => $post->id,
            'application_date' => today(),
            'status' => Application::STATUS_ACCEPTED,
        ]);

        $pendingApp = Application::create([
            'student_id' => $studentProfile2->id,
            'post_id' => $post->id,
            'application_date' => today(),
            'status' => Application::STATUS_PENDING,
        ]);

        // Perusahaan A bisa melihat daftar siswa diterima & membuka form penilaian
        $this->actingAs($companyUserA)
            ->get(route('company.evaluations.index'))
            ->assertStatus(200)
            ->assertSee('Siswa Dinilai')
            ->assertSee('Belum Dinilai')
            ->assertDontSee('Siswa Pending');

        $this->actingAs($companyUserA)
            ->get(route('company.evaluations.edit', $acceptedApp))
            ->assertStatus(200)
            ->assertSee('Form Penilaian PKL Siswa');

        // Validasi angka di luar 0-100 ditolak
        $this->actingAs($companyUserA)
            ->put(route('company.evaluations.update', $acceptedApp), [
                'discipline_score' => 105,
                'skill_score' => 90,
                'attitude_score' => 88,
                'teamwork_score' => 92,
            ])
            ->assertSessionHasErrors('discipline_score');

        // Perusahaan A tidak boleh menilai siswa yang belum diterima (pending)
        $this->actingAs($companyUserA)
            ->get(route('company.evaluations.edit', $pendingApp))
            ->assertStatus(403);
        $this->actingAs($companyUserA)
            ->put(route('company.evaluations.update', $pendingApp), [
                'discipline_score' => 80,
                'skill_score' => 80,
                'attitude_score' => 80,
                'teamwork_score' => 80,
            ])
            ->assertStatus(403);

        // Perusahaan B tidak boleh menilai siswa milik Perusahaan A
        $this->actingAs($companyUserB)
            ->get(route('company.evaluations.edit', $acceptedApp))
            ->assertStatus(403);
        $this->actingAs($companyUserB)
            ->put(route('company.evaluations.update', $acceptedApp), [
                'discipline_score' => 70,
                'skill_score' => 70,
                'attitude_score' => 70,
                'teamwork_score' => 70,
            ])
            ->assertStatus(403);

        // Perusahaan A menyimpan nilai -> kolom di tabel applications terisi & final_score dihitung
        $this->actingAs($companyUserA)
            ->put(route('company.evaluations.update', $acceptedApp), [
                'discipline_score' => 90,
                'skill_score' => 88,
                'attitude_score' => 94,
                'teamwork_score' => 92,
                'evaluation_notes' => 'Sangat disiplin dan cepat beradaptasi dengan tim.',
            ])
            ->assertRedirect(route('company.evaluations.index'))
            ->assertSessionHas('success');

        $acceptedApp->refresh();
        $this->assertEquals(90, $acceptedApp->discipline_score);
        $this->assertEquals(88, $acceptedApp->skill_score);
        $this->assertEquals(94, $acceptedApp->attitude_score);
        $this->assertEquals(92, $acceptedApp->teamwork_score);
        $this->assertEquals(91.0, $acceptedApp->final_score);
        $this->assertEquals('Sangat Baik', $acceptedApp->evaluationPredicate());
        $this->assertEquals('Sangat disiplin dan cepat beradaptasi dengan tim.', $acceptedApp->evaluation_notes);
        $this->assertNotNull($acceptedApp->evaluated_at);

        // Perusahaan A bisa memperbarui nilai yang sudah ada
        $this->actingAs($companyUserA)
            ->put(route('company.evaluations.update', $acceptedApp), [
                'discipline_score' => 85,
                'skill_score' => 85,
                'attitude_score' => 85,
                'teamwork_score' => 85,
                'evaluation_notes' => 'Performa konsisten sepanjang PKL.',
            ])
            ->assertRedirect(route('company.evaluations.index'));

        $acceptedApp->refresh();
        $this->assertEquals(85.0, $acceptedApp->final_score);
        $this->assertEquals('Baik', $acceptedApp->evaluationPredicate());

        // Siswa melihat nilainya di dashboard dan halaman lamaran
        $this->actingAs($studentUser1)
            ->get(route('student.dashboard'))
            ->assertStatus(200)
            ->assertSee('Nilai Evaluasi PKL Sudah Tersedia')
            ->assertSee('85.00');

        $this->actingAs($studentUser1)
            ->get(route('student.applications.index'))
            ->assertStatus(200)
            ->assertSee('Hasil Penilaian PKL Perusahaan')
            ->assertSee('Performa konsisten sepanjang PKL.');

        // Admin melihat nilai siswa di halaman monitoring pengajuan
        $this->actingAs($admin)
            ->get(route('admin.applications.index'))
            ->assertStatus(200)
            ->assertSee('85.00')
            ->assertSee('Baik');
    }
}
