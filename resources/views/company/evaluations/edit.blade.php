@extends('layouts.app')

@section('title', 'Form Penilaian Siswa')
@section('page_title', 'Form Penilaian PKL Siswa')
@section('page_description', 'Berikan nilai akhir PKL dan catatan evaluasi untuk siswa yang telah diterima')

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
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Predikat</span>
                <span id="predicate-preview" class="text-sm font-black text-[#0F4C3A]">
                    {{ $application->evaluationPredicate() ?? '-' }}
                </span>
            </div>
        </div>

        <form action="{{ route('company.evaluations.update', $application) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="final_score" class="block text-xs font-bold text-slate-700 mb-1">
                    Nilai Akhir PKL (0–100) <span class="text-rose-500">*</span>
                </label>
                <input type="number" id="final_score" name="final_score" min="0" max="100" step="0.01" required
                       value="{{ old('final_score', $application->final_score) }}"
                       oninput="updatePredicatePreview()"
                       class="w-full px-3 py-2 text-sm bg-white border border-[#C6E2D2] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0F4C3A]"
                       placeholder="Contoh: 88 atau 90.5">
                @error('final_score')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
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
    function updatePredicatePreview() {
        const input = document.getElementById('final_score');
        const preview = document.getElementById('predicate-preview');
        if (!input || !preview) return;

        const val = input.value;
        const num = Number(val);
        if (val === '' || Number.isNaN(num) || num < 0 || num > 100) {
            preview.textContent = '-';
            return;
        }

        if (num >= 90) preview.textContent = 'Sangat Baik';
        else if (num >= 80) preview.textContent = 'Baik';
        else if (num >= 70) preview.textContent = 'Cukup';
        else preview.textContent = 'Perlu Pembinaan';
    }
    updatePredicatePreview();
</script>
@endsection
