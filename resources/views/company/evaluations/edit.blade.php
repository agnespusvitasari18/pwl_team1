@extends('layouts.app')

@section('title', 'Form Penilaian Siswa')
@section('page_title', 'Form Penilaian PKL Siswa')
@section('page_description', 'Isi komponen nilai kedisiplinan, keterampilan, sikap, dan kerja sama tim')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <div>
        <a href="{{ route('company.evaluations.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-white hover:bg-[#E8F4EE] text-[#0D4A38] border border-[#C6E2D2] rounded-xl text-xs font-bold shadow-xs transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Daftar Penilaian</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border-2 border-[#D5E6DC] shadow-xs p-5 sm:p-8 space-y-6">
        <!-- Ringkasan Siswa -->
        <div class="border-b border-[#E0ECE6] pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="inline-block text-[11px] font-bold text-[#0D4A38] bg-[#E8F4EE] px-2.5 py-0.5 rounded border border-[#C6E2D2] mb-1.5">
                    {{ $application->post->title }}
                </span>
                <h2 class="text-lg font-extrabold text-slate-900">{{ $application->student->user->name }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    NISN: <span class="font-mono font-semibold text-slate-700">{{ $application->student->nisn }}</span>
                    &bull; {{ $application->student->major->name }}
                </p>
            </div>

            <div class="px-4 py-2.5 rounded-xl bg-[#F4F8F6] border border-[#D5E6DC] text-center shrink-0">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Rata-Rata Nilai</span>
                <span id="score-preview" class="text-xl font-black text-[#0F4C3A]">
                    {{ $application->isEvaluated() ? number_format((float) $application->final_score, 2) : '-' }}
                </span>
            </div>
        </div>

        <form action="{{ route('company.evaluations.update', $application) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="discipline_score" class="block text-xs font-bold text-slate-700 mb-1">
                        Kedisiplinan (0–100) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="discipline_score" name="discipline_score" min="0" max="100" required
                           value="{{ old('discipline_score', $application->discipline_score) }}"
                           oninput="updateAverageScore()"
                           class="w-full px-3 py-2 text-sm bg-white border border-[#C6E2D2] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0F4C3A]"
                           placeholder="0 - 100">
                    @error('discipline_score')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="skill_score" class="block text-xs font-bold text-slate-700 mb-1">
                        Keterampilan Teknis (0–100) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="skill_score" name="skill_score" min="0" max="100" required
                           value="{{ old('skill_score', $application->skill_score) }}"
                           oninput="updateAverageScore()"
                           class="w-full px-3 py-2 text-sm bg-white border border-[#C6E2D2] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0F4C3A]"
                           placeholder="0 - 100">
                    @error('skill_score')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="attitude_score" class="block text-xs font-bold text-slate-700 mb-1">
                        Sikap &amp; Etika Kerja (0–100) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="attitude_score" name="attitude_score" min="0" max="100" required
                           value="{{ old('attitude_score', $application->attitude_score) }}"
                           oninput="updateAverageScore()"
                           class="w-full px-3 py-2 text-sm bg-white border border-[#C6E2D2] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0F4C3A]"
                           placeholder="0 - 100">
                    @error('attitude_score')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="teamwork_score" class="block text-xs font-bold text-slate-700 mb-1">
                        Kerja Sama Tim (0–100) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="teamwork_score" name="teamwork_score" min="0" max="100" required
                           value="{{ old('teamwork_score', $application->teamwork_score) }}"
                           oninput="updateAverageScore()"
                           class="w-full px-3 py-2 text-sm bg-white border border-[#C6E2D2] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0F4C3A]"
                           placeholder="0 - 100">
                    @error('teamwork_score')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="evaluation_notes" class="block text-xs font-bold text-slate-700 mb-1">
                    Catatan / Umpan Balik Perusahaan (Opsional)
                </label>
                <textarea id="evaluation_notes" name="evaluation_notes" rows="4" maxlength="1000"
                          class="w-full px-3 py-2 text-sm bg-white border border-[#C6E2D2] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0F4C3A]"
                          placeholder="Tuliskan apresiasi, perkembangan kompetensi, atau saran untuk siswa selama PKL...">{{ old('evaluation_notes', $application->evaluation_notes) }}</textarea>
                @error('evaluation_notes')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-3 border-t border-[#E0ECE6] flex items-center justify-end gap-2">
                <a href="{{ route('company.evaluations.index') }}"
                   class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2.5 bg-[#0F4C3A] hover:bg-[#0A3629] text-white text-xs font-bold rounded-xl shadow-xs transition">
                    {{ $application->isEvaluated() ? 'Perbarui Penilaian' : 'Simpan Penilaian' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function updateAverageScore() {
        const ids = ['discipline_score', 'skill_score', 'attitude_score', 'teamwork_score'];
        const values = ids.map((id) => document.getElementById(id)?.value);
        const preview = document.getElementById('score-preview');
        if (!preview) return;

        if (values.some((v) => v === '' || v === null || v === undefined || Number.isNaN(Number(v)))) {
            preview.textContent = '-';
            return;
        }

        const total = values.reduce((acc, v) => acc + Number(v), 0);
        preview.textContent = (total / 4).toFixed(2);
    }
    updateAverageScore();
</script>
@endsection
