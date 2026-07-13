@extends('layouts.admin_layouts')

@section('content')
<div class="max-w-7xl mx-auto py-4 space-y-6">
    <div class="card bg-white shadow-md rounded-xl p-8 border border-gray-100">
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-2">
            👋 Selamat Datang, {{ auth()->user()->name }}!
        </h1>
        <p class="text-gray-600 mt-2">
            Kamu berhasil masuk ke **Admin Dashboard**. Silahkan gunakan menu navigasi di sidebar sebelah kiri untuk mengelola data aplikasi.
        </p>
    </div>
</div>
@endsection