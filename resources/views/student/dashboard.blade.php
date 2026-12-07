@extends('layouts.app')

@section('title', 'Dashboard Siswa')
@section('page_title', 'Dashboard Siswa')
@section('page_description', 'Portal informasi status pendaftaran dan penempatan PKL')

@section('content')
<div class="space-y-6 sm:space-y-8">

    <!-- Greeting Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="space-y-1">
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                Halo, {{ $student->user->name }}!
            </h2>
            <p class="text-xs sm:text-sm text-slate-500">
                NISN: <span class="font-mono font-semibold text-slate-700">{{ $student->nisn }}</span> &bull;
                Jurusan: <span class="font-semibold text-[#0F4C3A]">{{ $student->major->name ?? 'Siswa' }}</span>
            </p>
        </div>

        @unless ($acceptedApplication)
            <a href="{{ route('student.posts.index') }}"
               class="px-5 py-2.5 rounded-full bg-[#0F4C3A] hover:bg-[#0A3629] text-white text-xs font-bold transition shadow-xs self-start md:self-center inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <span>Cari Lowongan PKL</span>
            </a>
        @endunless
    </div>

    <!-- Card Status Penempatan PKL -->
    @if ($acceptedApplication)
        <div class="bg-white rounded-2xl border-2 border-emerald-200 shadow-xs p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-emerald-100">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                        <span>Sudah Ditempatkan</span>
                    </span>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Status Penempatan PKL</h3>
                </div>
                <span class="text-xs font-medium text-slate-500">
                    Tanggal Pengajuan: <strong class="text-slate-700">{{ $acceptedApplication->application_date->format('d M Y') }}</strong>
                </span>
            </div>

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-[#0F4C3A] font-black text-lg border border-emerald-200 flex items-center justify-center shrink-0 overflow-hidden">
                        @if ($acceptedApplication->post->company?->logo_path)
                            <img src="{{ asset('storage/'.$acceptedApplication->post->company->logo_path) }}" alt="Logo {{ $acceptedApplication->post->company->company_name }}" class="w-full h-full object-contain p-1">
                        @else
                            {{ strtoupper(substr($acceptedApplication->post->company->company_name ?? 'P', 0, 1)) }}
                        @endif
                    </div>
                    <div class="min-w-0 space-y-1">
                        <p class="text-xs font-bold uppercase tracking-wide text-[#0F4C3A]">
                            {{ $acceptedApplication->post->company->company_name ?? 'Perusahaan Mitra' }}
                        </p>
                        <h4 class="text-base sm:text-lg font-extrabold text-slate-900 leading-snug">
                            {{ $acceptedApplication->post->title }}
                        </h4>
                        <p class="text-xs text-slate-500">
                            Anda telah resmi diterima PKL pada posisi ini. Pengajuan ke lowongan lain dinonaktifkan secara otomatis.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0 self-start md:self-center">
                    @if ($acceptedApplication->portfolio_file)
                        <a href="{{ route('applications.portfolio', $acceptedApplication) }}" target="_blank"
                           class="px-4 py-2.5 rounded-xl bg-[#E8F4EE] hover:bg-[#D5E6DC] text-[#0D4A38] border border-[#C6E2D2] text-xs font-bold transition inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            <span>Lihat Portofolio (PDF)</span>
                        </a>
                    @endif

                    <a href="{{ route('student.applications.index') }}"
                       class="px-4 py-2.5 rounded-xl bg-[#0F4C3A] hover:bg-[#0A3629] text-white text-xs font-bold transition shadow-xs inline-flex items-center gap-1.5">
                        <span>Detail Penempatan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="block text-[10px] font-bold uppercase tracking-wide text-slate-400">Kompetensi Keahlian</span>
                    <span class="block text-xs font-bold text-slate-800 mt-0.5">{{ $acceptedApplication->post->major->name ?? $student->major->name }}</span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="block text-[10px] font-bold uppercase tracking-wide text-slate-400">Alamat Mitra</span>
                    <span class="block text-xs font-semibold text-slate-700 mt-0.5">{{ $acceptedApplication->post->company->address ?? '-' }}</span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="block text-[10px] font-bold uppercase tracking-wide text-slate-400">Kontak Perusahaan</span>
                    <span class="block text-xs font-semibold text-slate-700 mt-0.5">{{ $acceptedApplication->post->company->contact ?? '-' }}</span>
                </div>
            </div>

            @if ($acceptedApplication->isEvaluated())
                <div class="p-4 rounded-xl bg-[#F4F8F6] border border-[#D5E6DC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-extrabold text-[#0D4A38] block">Nilai Evaluasi PKL Sudah Tersedia</span>
                        <span class="text-xs text-slate-600">
                            Disiplin {{ $acceptedApplication->discipline_score }} &bull;
                            Keterampilan {{ $acceptedApplication->skill_score }} &bull;
                            Sikap {{ $acceptedApplication->attitude_score }} &bull;
                            Kerja Sama {{ $acceptedApplication->teamwork_score }}
                        </span>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl bg-[#0F4C3A] text-white text-xs font-bold shrink-0 self-start sm:self-center">
                        Nilai Akhir: {{ number_format((float) $acceptedApplication->final_score, 2) }} ({{ $acceptedApplication->evaluationPredicate() }})
                    </div>
                </div>
            @endif
        </div>
    @elseif (($stats['pending_count'] ?? 0) > 0)
        <div class="bg-white rounded-2xl border border-amber-200 shadow-xs p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1.5 min-w-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                        <span>Menunggu Keputusan</span>
                    </span>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Status Penempatan PKL</h3>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Anda belum ditempatkan secara resmi. Saat ini terdapat <strong class="text-amber-800">{{ $stats['pending_count'] }} lamaran</strong> yang sedang ditinjau oleh perusahaan mitra.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('student.applications.index') }}"
                   class="px-4 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-xs font-bold transition">
                    Pantau Lamaran
                </a>
                <a href="{{ route('student.posts.index') }}"
                   class="px-4 py-2 rounded-xl bg-[#0F4C3A] hover:bg-[#0A3629] text-white text-xs font-bold shadow-xs transition">
                    Lihat Lowongan
                </a>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1.5 min-w-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold">
                        <span class="w-2 h-2 rounded-full bg-slate-400 shrink-0"></span>
                        <span>Belum Ditempatkan</span>
                    </span>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Status Penempatan PKL</h3>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    @if (($stats['rejected_count'] ?? 0) > 0)
                        Anda belum mendapatkan tempat PKL (terdapat {{ $stats['rejected_count'] }} lamaran sebelumnya yang ditolak). Cek keterangan penolakan di Lamaran Saya dan ajukan lamaran ke lowongan lain yang tersedia.
                    @else
                        Anda belum mengajukan lamaran PKL. Silakan jelajahi lowongan yang sesuai dengan kompetensi keahlian Anda dan kirim lamaran.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if (($stats['rejected_count'] ?? 0) > 0)
                    <a href="{{ route('student.applications.index') }}"
                       class="px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-xs font-bold transition">
                        Lihat Keterangan
                    </a>
                @endif
                <a href="{{ route('student.posts.index') }}"
                   class="px-4 py-2 rounded-xl bg-[#0F4C3A] hover:bg-[#0A3629] text-white text-xs font-bold shadow-xs transition">
                    Cari Lowongan PKL
                </a>
            </div>
        </div>
    @endif

    <!-- 4 Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between hover:border-teal-300 transition">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 rounded-xl bg-teal-50 text-[#0F4C3A] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-black text-slate-900">{{ $stats['available_posts_count'] ?? 0 }}</p>
                <p class="text-xs font-semibold text-slate-500 mt-0.5">Lowongan Sesuai</p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between hover:border-teal-300 transition">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                </div>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-black text-slate-900">{{ $stats['pending_count'] ?? 0 }}</p>
                <p class="text-xs font-semibold text-slate-500 mt-0.5">Lamaran Menunggu</p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between hover:border-teal-300 transition">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-black text-slate-900">{{ $stats['accepted_count'] ?? 0 }}</p>
                <p class="text-xs font-semibold text-slate-500 mt-0.5">Diterima</p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between hover:border-teal-300 transition">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 rounded-xl bg-teal-50 text-[#0F4C3A] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-black text-slate-900">{{ $stats['total_applications'] ?? 0 }}</p>
                <p class="text-xs font-semibold text-slate-500 mt-0.5">Total Diajukan</p>
            </div>
        </div>
    </div>

    <!-- Main Grid Section -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">

        <!-- Left: Lowongan Terbaru -->
        <div class="lg:col-span-7 bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0F4C3A]"></span>
                    <h3 class="font-extrabold text-base text-slate-900">Rekomendasi Lowongan Sesuai Jurusan</h3>
                </div>
                <a href="{{ route('student.posts.index') }}" class="text-xs font-bold text-[#0F4C3A] hover:underline shrink-0">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="space-y-3">
                @forelse ($recommendedPosts as $post)
                    <div class="p-4 rounded-xl border border-slate-100 hover:border-teal-200 hover:bg-teal-50/30 transition flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-teal-100 text-[#0F4C3A] font-bold flex items-center justify-center shrink-0 text-sm overflow-hidden">
                                @if ($post->company?->logo_path)
                                    <img src="{{ asset('storage/'.$post->company->logo_path) }}" alt="Logo {{ $post->company->company_name }}" class="w-full h-full object-contain p-1">
                                @else
                                    {{ strtoupper(substr($post->company->company_name ?? 'M', 0, 1)) }}
                                @endif
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 truncate hover:text-[#0F4C3A] transition">
                                    <a href="{{ route('student.posts.show', $post) }}">{{ $post->title }}</a>
                                </h4>
                                <p class="text-xs text-slate-500 truncate">{{ $post->company->company_name ?? 'Perusahaan Mitra' }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-[11px] text-slate-500 hidden sm:inline">
                                Sisa: {{ $post->remainingQuota() }}/{{ $post->quota }}
                            </span>
                            <a href="{{ route('student.posts.show', $post) }}"
                               class="px-3.5 py-1.5 rounded-full bg-teal-50 hover:bg-[#0F4C3A] hover:text-white text-[#0F4C3A] text-xs font-bold transition">
                                Detail
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-6 text-center">Belum ada rekomendasi lowongan baru untuk jurusan Anda saat ini.</p>
                @endforelse
            </div>
        </div>

        <!-- Right: Banner Eksplorasi -->
        <div class="lg:col-span-5">
            <div class="relative overflow-hidden p-6 rounded-2xl bg-gradient-to-br from-[#0F4C3A] to-[#07261D] text-white shadow-md">
                <div class="relative z-10 space-y-3">
                    <span class="inline-block px-2.5 py-1 rounded-md text-[10px] font-bold bg-white/15 text-amber-200 uppercase tracking-wider">
                        Eksplorasi Peluang
                    </span>
                    <h3 class="text-lg font-black tracking-tight leading-tight">
                        Wujudkan Pengalaman PKL Terbaikmu!
                    </h3>
                    <p class="text-xs text-emerald-100/90 leading-relaxed">
                        Temukan kesempatan praktik kerja lapangan dari mitra industri resmi {{ config('pkloka.school_name') }}.
                    </p>
                    <div class="pt-1">
                        <a href="{{ route('student.posts.index') }}"
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white text-[#0F4C3A] text-xs font-bold hover:bg-teal-50 transition shadow-xs">
                            <span>Cari Lowongan Sekarang</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
