<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Perusahaan memberikan dan memperbarui nilai PKL untuk siswa yang sudah diterima. */
class EvaluationController extends Controller
{
    public function index(Request $request): View
    {
        $company = $this->company($request);
        $search = trim((string) $request->input('q', ''));
        $status = $request->input('status', 'all'); // 'all' | 'pending' | 'evaluated'
        if (! in_array($status, ['all', 'pending', 'evaluated'], true)) {
            $status = 'all';
        }

        $baseQuery = Application::query()
            ->accepted()
            ->whereHas('post', fn ($q) => $q->where('company_id', $company->id));

        $totalAccepted = (clone $baseQuery)->count();
        $evaluatedCount = (clone $baseQuery)->whereNotNull('evaluated_at')->count();
        $pendingCount = max(0, $totalAccepted - $evaluatedCount);

        $counts = [
            'all' => $totalAccepted,
            'pending' => $pendingCount,
            'evaluated' => $evaluatedCount,
        ];

        $applications = (clone $baseQuery)
            ->with(['student.user', 'student.major', 'post'])
            ->when($status === 'pending', fn ($q) => $q->whereNull('evaluated_at'))
            ->when($status === 'evaluated', fn ($q) => $q->whereNotNull('evaluated_at'))
            ->when($search !== '', function ($q) use ($search) {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($pattern) {
                    $sub->whereHas('student.user', fn ($u) => $u->whereRaw('LOWER(name) like ?', [$pattern]))
                        ->orWhereHas('student', fn ($s) => $s->whereRaw('LOWER(nisn) like ?', [$pattern]))
                        ->orWhereHas('post', fn ($p) => $p->whereRaw('LOWER(title) like ?', [$pattern]));
                });
            })
            ->latest('applications.updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('company.evaluations.index', compact('applications', 'counts', 'search', 'status'));
    }

    public function edit(Request $request, Application $application): View
    {
        $this->authorizeEvaluation($request, $application);
        $application->loadMissing(['student.user', 'student.major', 'post.company']);

        return view('company.evaluations.edit', compact('application'));
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        $this->authorizeEvaluation($request, $application);

        $data = $request->validate([
            'discipline_score' => ['required', 'integer', 'min:0', 'max:100'],
            'skill_score' => ['required', 'integer', 'min:0', 'max:100'],
            'attitude_score' => ['required', 'integer', 'min:0', 'max:100'],
            'teamwork_score' => ['required', 'integer', 'min:0', 'max:100'],
            'evaluation_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'discipline_score.required' => 'Nilai kedisiplinan wajib diisi.',
            'skill_score.required' => 'Nilai keterampilan teknis wajib diisi.',
            'attitude_score.required' => 'Nilai sikap & etika wajib diisi.',
            'teamwork_score.required' => 'Nilai kerja sama tim wajib diisi.',
            '*.min' => 'Nilai minimal adalah 0.',
            '*.max' => 'Nilai maksimal adalah 100.',
        ]);

        $finalScore = round(
            ($data['discipline_score'] + $data['skill_score'] + $data['attitude_score'] + $data['teamwork_score']) / 4,
            2
        );

        $notes = trim((string) ($data['evaluation_notes'] ?? ''));

        $application->update([
            'discipline_score' => (int) $data['discipline_score'],
            'skill_score' => (int) $data['skill_score'],
            'attitude_score' => (int) $data['attitude_score'],
            'teamwork_score' => (int) $data['teamwork_score'],
            'final_score' => $finalScore,
            'evaluation_notes' => $notes !== '' ? $notes : null,
            'evaluated_at' => now(),
        ]);

        $studentName = $application->student?->user?->name ?? 'siswa';

        return redirect()
            ->route('company.evaluations.index')
            ->with('success', "Penilaian PKL untuk {$studentName} berhasil disimpan (Nilai Akhir: {$finalScore}).");
    }

    private function company(Request $request): CompanyProfile
    {
        $company = $request->user()->companyProfile;
        abort_unless($company, 403, 'Profil perusahaan tidak ditemukan.');

        return $company;
    }

    private function authorizeEvaluation(Request $request, Application $application): void
    {
        $application->loadMissing('post');

        abort_unless(
            $application->post && $application->post->company_id === $this->company($request)->id,
            403,
            'Anda tidak memiliki izin menilai siswa ini.'
        );

        abort_unless(
            $application->status === Application::STATUS_ACCEPTED,
            403,
            'Hanya siswa yang sudah diterima PKL yang dapat diberi penilaian.'
        );
    }
}
