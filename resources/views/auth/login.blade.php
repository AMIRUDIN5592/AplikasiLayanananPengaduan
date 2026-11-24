@extends('layouts.auth')

@section('title', 'Masuk')
@section('content')
    <header class="page-heading">
        <h1>Masuk</h1>
        <p>Gunakan username dan password akun Anda.</p>
    </header>
    <form method="POST" action="{{ route('login.store') }}" class="form-flow" novalidate>
        @csrf
        <x-field name="username" label="Username" :value="old('username')" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="32" required />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <button type="submit" class="button button--primary button--full">Masuk</button>
    </form>
    <p class="auth-switch">Belum punya akun pelanggan? <a href="{{ route('register') }}">Daftar</a></p>
@endsection
