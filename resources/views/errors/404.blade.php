@extends('layouts.auth')
@section('title', 'Halaman tidak ditemukan')
@section('content')
    <header class="page-heading">
        <h1>Halaman tidak ditemukan</h1>
        <p>Periksa alamat atau kembali ke halaman utama.</p>
    </header>
    <a href="{{ url('/') }}" class="button button--primary">Kembali ke Beranda</a>
@endsection
