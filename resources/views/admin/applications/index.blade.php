@extends('layouts.app')

@section('title', 'Data Pengajuan PKL')
@section('page_title', 'Monitoring Pengajuan Lamaran PKL')
@section('page_description', 'Pantau seluruh pendaftaran PKL yang diajukan oleh siswa ke perusahaan mitra')

@section('content')
<div class="space-y-6">

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-xl border border-[#D5E6DC] shadow-xs">
        <form method="GET" action="{{ route('admin.applications.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Cari siswa, NISN, atau mitra..."
                       class="w-full px-3 py-2 text-xs bg-white border border-[#C6E2D2] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0F4C3A] focus:border-[#0F4C3A] placeholder-slate-400">
            </div>

            <div>
                <select name="status" class="w-full px-3 py-2 text-xs bg-white border border-[#C6E2D2] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0F4C3A] focus:border-[#0F4C3A] text-slate-700">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Menunggu Keputusan</option>
                    <option value="accepted" {{ $status === 'accepted' ? 'selected' : '' }}>Diterima</option>
                    <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>

            <div>
                <select name="major_id" class="w-full px-3 py-2 text-xs bg-white border border-[#C6E2D2] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0F4C3A] focus:border-[#0F4C3A] text-slate-700">
                    <option value="">Semua Jurusan</option>
                    @foreach ($majors as $m)
                        <option value="{{ $m->id }}" {{ (string) $majorId === (string) $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#0F4C3A] hover:bg-[#0A3629] text-white text-xs font-bold rounded-lg transition shadow-xs">
                    Terapkan Filter
                </button>
                @if ($search || $status !== 'all' || $majorId)
                    <a href="{{ route('admin.applications.index') }}" class="px-3 py-2 text-xs text-slate-500 hover:text-slate-800 font-semibold">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Pengajuan -->
    <div class="bg-white rounded-xl border border-[#D5E6DC] shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-[#F4F8F6] border-b border-[#E0ECE6] text-xs font-bold text-[#0D4A38] uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Siswa Pelamar</th>
                        <th class="px-5 py-3.5">Jurusan</th>
                        <th class="px-5 py-3.5">Perusahaan &amp; Lowongan</th>
                        <th class="px-5 py-3.5">Tanggal</th>
                        <th class="px-5 py-3.5 text-center">Berkas / Portofolio</th>
                        <th class="px-5 py-3.5 text-center">Nilai PKL</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($applications as $app)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900">{{ $app->student->user->name }}</div>
                                <div class="text-xs text-slate-500 font-mono">NISN: {{ $app->student->nisn }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-block px-2.5 py-0.5 rounded text-xs font-semibold bg-[#E8F4EE] text-[#0D4A38] border border-[#C6E2D2]">
                                    {{ $app->student->major->name }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-800">{{ $app->post->title }}</div>
                                <div class="text-xs text-slate-500">{{ $app->post->company->company_name }}</div>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600 whitespace-nowrap">
                                {{ $app->application_date->format('d M Y') }}
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="inline-flex items-center gap-2 flex-wrap justify-center">
                                    @if ($app->portfolio_file)
                                        <a href="{{ route('applications.portfolio', $app) }}" target="_blank"
                                           class="px-2.5 py-1 text-[11px] rounded-md bg-[#E8F4EE] text-[#0D4A38] hover:bg-[#D5E6DC] font-bold border border-[#C6E2D2]">
                                            Portofolio (PDF)
                                        </a>
                                    @endif

                                    @if ($app->resume_file)
                                        <a href="{{ route('applications.resume', $app) }}" target="_blank"
                                           class="px-2.5 py-1 text-[11px] rounded-md bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold border border-slate-300">
                                            CV (PDF)
                                        </a>
                                    @endif

                                    @if (! $app->portfolio_file && ! $app->resume_file)
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if ($app->status === 'accepted' && $app->isEvaluated())
                                    <div class="font-extrabold text-sm text-[#0F4C3A]">
                                        {{ number_format((float) $app->final_score, 2) }}
                                    </div>
                                    <div class="text-[11px] font-semibold text-slate-500">
                                        {{ $app->evaluationPredicate() }}
                                    </div>
                                @elseif ($app->status === 'accepted')
                                    <span class="text-xs text-amber-700 font-semibold">Belum Dinilai</span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if ($app->status === 'accepted')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        Diterima
                                    </span>
                                @elseif ($app->status === 'rejected')
                                    <div class="inline-flex flex-col items-center gap-1.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                            Ditolak
                                        </span>
                                        <button type="button"
                                                data-student="{{ $app->student->user->name }}"
                                                data-nisn="{{ $app->student->nisn }}"
                                                data-post="{{ $app->post->title }} — {{ $app->post->company->company_name }}"
                                                data-reason="{{ $app->rejection_reason ?? '' }}"
                                                onclick="openRejectionModal(this)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>Keterangan</span>
                                        </button>
                                    </div>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        Menunggu
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-500 text-xs">
                                Tidak ada data pengajuan lamaran yang sesuai kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($applications->hasPages())
            <div class="px-5 py-3 border-t border-[#E0ECE6] bg-[#F4F8F6]">
                {{ $applications->links() }}
            </div>
        @endif
    </div>

</div>

<!-- Modal Keterangan Penolakan (Hanya Baca) -->
<div id="rejection-reason-modal" onclick="if (event.target === this) closeRejectionModal()"
     class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
    <div class="w-full max-w-lg bg-white rounded-2xl border border-slate-200 shadow-xl p-6 space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="text-base font-extrabold text-slate-900">Keterangan Penolakan Lamaran</h3>
                <p id="rejection-modal-student" class="text-xs font-semibold text-slate-700 mt-0.5"></p>
                <p id="rejection-modal-post" class="text-[11px] text-slate-500"></p>
            </div>
            <button type="button" onclick="closeRejectionModal()" class="text-slate-400 hover:text-slate-600 shrink-0" aria-label="Tutup modal">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="space-y-2">
            <p class="text-xs font-bold text-slate-700">Alasan Penolakan:</p>
            <div id="rejection-modal-reason"
                 class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-900 leading-relaxed whitespace-pre-line"></div>
        </div>

        <div class="flex items-center justify-end pt-2 border-t border-slate-100">
            <button type="button" onclick="closeRejectionModal()"
                    class="px-4 py-2 bg-[#0F4C3A] hover:bg-[#0A3629] text-white text-xs font-bold rounded-lg shadow-xs transition">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function openRejectionModal(button) {
        const modal = document.getElementById('rejection-reason-modal');
        const studentEl = document.getElementById('rejection-modal-student');
        const postEl = document.getElementById('rejection-modal-post');
        const reasonEl = document.getElementById('rejection-modal-reason');
        if (!modal) return;

        studentEl.textContent = (button.dataset.student || '') + ' (NISN: ' + (button.dataset.nisn || '-') + ')';
        postEl.textContent = button.dataset.post || '';

        const reason = (button.dataset.reason || '').trim();
        reasonEl.textContent = reason !== ''
            ? reason
            : 'Belum ada keterangan penolakan yang dicantumkan oleh perusahaan.';

        modal.classList.remove('hidden');
    }

    function closeRejectionModal() {
        const modal = document.getElementById('rejection-reason-modal');
        if (modal) modal.classList.add('hidden');
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeRejectionModal();
    });
</script>
@endsection
