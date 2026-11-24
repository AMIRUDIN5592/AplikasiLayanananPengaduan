@extends('layouts.auth')
@section('title', 'Layanan sedang bermasalah')
@section('content')
    <header class="page-heading">
        <h1>Layanan sedang bermasalah</h1>
        <p>Coba kembali beberapa saat lagi.</p>
    </header>
    <a href="{{ url('/') }}" class="button button--primary">Kembali ke Beranda</a>
@endsection
