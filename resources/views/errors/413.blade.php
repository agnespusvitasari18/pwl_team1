@extends('errors.layout')

@section('code', '413')
@section('title', 'Ukuran Berkas Terlalu Besar')
@section('message')
    {{ $message ?? 'Total ukuran berkas yang Anda unggah melebihi batas server. Pastikan masing-masing file PDF berukuran maksimal 2 MB.' }}
@endsection

@section('actions')
    <button type="button" onclick="window.history.back()" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-[#0F4C3A] hover:bg-[#0A3629] text-white text-xs font-bold transition shadow-xs">
        Kembali &amp; Pilih Ulang Berkas
    </button>
    <a href="{{ url('/') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-bold transition">
        Ke Halaman Beranda
    </a>
@endsection
