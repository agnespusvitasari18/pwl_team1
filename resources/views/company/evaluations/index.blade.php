@extends('layouts.app')

@section('title', 'Penilaian Siswa PKL')
@section('page_title', 'Penilaian Siswa PKL')
@section('page_description', 'Berikan dan kelola nilai evaluasi siswa yang sedang melaksanakan PKL di perusahaan Anda')

@section('content')
<div class="space-y-5">

    <!-- Filter & Pencarian -->
    <div class="bg-white p-4 rounded-xl border border-[#D5E6DC] shadow-xs space-y-3">
        <div class="flex flex-wrap gap-1.5">
            <a href="{{ route('company.evaluations.index', ['status' => 'all', 'q' => $search]) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $status === 'all' ? 'bg-[#0F4C3A] text-white' : 'text-slate-600 hover:bg-teal-50' }}">
                Semua ({{ $counts['all'] ?? 0 }})
            </a>
            <a href="{{ route('company.evaluations.index', ['status' => 'pending', 'q' => $search]) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $status === 'pending' ? 'bg-[#0F4C3A] text-white' : 'text-slate-600 hover:bg-teal-50' }}">
                Belum Dinilai ({{ $counts['pending'] ?? 0 }})
            </a>
            <a href="{{ route('company.evaluations.index', ['status' => 'evaluated', 'q' => $search]) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $status === 'evaluated' ? 'bg-[#0F4C3A] text-white' : 'text-slate-600 hover:bg-teal-50' }}">
                Sudah Dinilai ({{ $counts['evaluated'] ?? 0 }})
            </a>
        </div>

        <form method="GET" action="{{ route('company.evaluations.index') }}" class="flex flex-col sm:flex-row gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="text" name="q" value="{{ $search }}"
                   placeholder="Cari nama siswa, NISN, atau posisi lowongan..."
                   class="flex-1 px-3 py-2 text-xs bg-white border border-[#C6E2D2] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0F4C3A] focus:border-[#0F4C3A]">
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="px-4 py-2 bg-[#E8F4EE] hover:bg-[#D5E6DC] border border-[#C6E2D2] text-[#0D4A38] text-xs font-bold rounded-lg transition">
                    Cari
                </button>
                @if ($search !== '' || $status !== 'all')
                    <a href="{{ route('company.evaluations.index') }}"
                       class="px-3 py-2 text-xs text-slate-500 hover:text-slate-800 font-semibold">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Daftar Siswa PKL Diterima -->
    <div class="space-y-4">
        @forelse ($applications as $app)
            @php
                $student = $app->student;
                $predicate = $app->evaluationPredicate();
            @endphp
            <div class="bg-white rounded-xl border border-[#D5E6DC] shadow-xs p-5 sm:p-6 transition hover:border-[#0F4C3A]/40">
                <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                    <div class="space-y-2.5 flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-bold text-slate-900">{{ $student->user->name }}</h3>
                            <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 font-semibold">
                                NISN: {{ $student->nisn }}
                            </span>
                            @if ($app->isEvaluated())
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    Sudah Dinilai &bull; {{ number_format((float) $app->final_score, 2) }} ({{ $predicate }})
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    Belum Dinilai
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-600">
                            <div>
                                <span class="text-slate-400">Posisi PKL:</span>
                                <span class="font-semibold text-slate-800">{{ $app->post->title }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400">Jurusan:</span>
                                <span class="font-semibold text-slate-800">{{ $student->major->name }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400">Asal Sekolah:</span>
                                <span class="text-slate-700">{{ $student->school_name ?? config('pkloka.school_name') }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400">Tanggal Pengajuan:</span>
                                <span class="text-slate-700">{{ $app->application_date->format('d M Y') }}</span>
                            </div>
                        </div>

                        @if ($app->isEvaluated())
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
                                <div class="p-2.5 rounded-lg bg-[#F4F8F6] border border-[#D5E6DC]">
                                    <span class="block text-[10px] font-bold text-slate-500 uppercase">Kedisiplinan</span>
                                    <span class="text-sm font-extrabold text-[#0D4A38]">{{ $app->discipline_score }}</span>
                                </div>
                                <div class="p-2.5 rounded-lg bg-[#F4F8F6] border border-[#D5E6DC]">
                                    <span class="block text-[10px] font-bold text-slate-500 uppercase">Keterampilan</span>
                                    <span class="text-sm font-extrabold text-[#0D4A38]">{{ $app->skill_score }}</span>
                                </div>
                                <div class="p-2.5 rounded-lg bg-[#F4F8F6] border border-[#D5E6DC]">
                                    <span class="block text-[10px] font-bold text-slate-500 uppercase">Sikap &amp; Etika</span>
                                    <span class="text-sm font-extrabold text-[#0D4A38]">{{ $app->attitude_score }}</span>
                                </div>
                                <div class="p-2.5 rounded-lg bg-[#F4F8F6] border border-[#D5E6DC]">
                                    <span class="block text-[10px] font-bold text-slate-500 uppercase">Kerja Sama</span>
                                    <span class="text-sm font-extrabold text-[#0D4A38]">{{ $app->teamwork_score }}</span>
                                </div>
                            </div>

                            @if ($app->evaluation_notes)
                                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 text-xs text-slate-700">
                                    <span class="font-bold text-slate-800 block mb-0.5">Catatan Evaluasi Mentor:</span>
                                    {{ $app->evaluation_notes }}
                                </div>
                            @endif
                        @endif
                    </div>

                    <div class="shrink-0 flex items-center md:flex-col gap-2 pt-2 md:pt-0 border-t md:border-t-0 border-[#E0ECE6] md:min-w-[155px]">
                        <a href="{{ route('company.evaluations.edit', $app) }}"
                           class="w-full px-4 py-2 {{ $app->isEvaluated() ? 'bg-[#E8F4EE] hover:bg-[#D5E6DC] text-[#0D4A38] border border-[#C6E2D2]' : 'bg-[#0F4C3A] hover:bg-[#0A3629] text-white shadow-xs' }} text-xs font-bold rounded-xl transition text-center">
                            {{ $app->isEvaluated() ? 'Edit Nilai' : 'Beri Nilai' }}
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-[#D5E6DC] shadow-xs p-12 text-center text-xs text-slate-500">
                Belum ada siswa yang diterima PKL pada kategori ini.
            </div>
        @endforelse
    </div>

    @if ($applications->hasPages())
        <div class="bg-white px-5 py-3 rounded-xl border border-[#D5E6DC]">
            {{ $applications->links() }}
        </div>
    @endif

</div>
@endsection
