@extends('layouts.auth')
@section('title', 'Terlalu banyak percobaan')
@section('content')
    <header class="page-heading">
        <h1>Terlalu banyak percobaan</h1>
        <p>Tunggu sebentar, lalu coba kembali.</p>
    </header>
    <a href="{{ url('/') }}" class="button button--primary">Kembali ke Beranda</a>
@endsection
