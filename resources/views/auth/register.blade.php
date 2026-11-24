@extends('layouts.auth')

@section('title', 'Daftar')
@section('content')
    <header class="page-heading">
        <h1>Daftar akun pelanggan</h1>
        <p>Buat akun untuk melaporkan gangguan dan memantau statusnya.</p>
    </header>
    <form method="POST" action="{{ route('register.store') }}" class="form-flow" novalidate>
        @csrf
        <x-field name="name" label="Nama lengkap" :value="old('name')" autocomplete="name" maxlength="100" required />
        <x-field name="username" label="Username" :value="old('username')" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="32" required />
        <x-field name="password" label="Password" type="password" hint="Gunakan minimal 6 karakter." autocomplete="new-password" maxlength="128" required />
        <button type="submit" class="button button--primary button--full">Daftar</button>
    </form>
    <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
