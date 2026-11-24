@extends('layouts.auth')
@section('title', 'Akses dibatasi')
@section('content')
    <header class="page-heading">
        <h1>Akses dibatasi</h1>
        <p>Gunakan akun yang memiliki akses ke halaman ini.</p>
    </header>
    <a href="{{ url('/') }}" class="button button--primary">Kembali ke Beranda</a>
@endsection
