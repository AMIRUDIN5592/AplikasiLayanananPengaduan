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
        <div class="field">
            <label for="district_id">Kecamatan</label>
            @php
                $districtOptions = ($districts ?? collect())->map(fn ($item) => [
                    'value' => (string) $item->id,
                    'label' => $item->name,
                    'sub' => $item->code,
                ])->values()->all();
            @endphp
            <x-select2
                id="district_id"
                name="district_id"
                :options="$districtOptions"
                :value="old('district_id', '')"
                placeholder="Pilih kecamatan"
                search-placeholder="Cari nama atau kode kecamatan…"
                :invalid="$errors->has('district_id')"
            />
            <p class="field-hint">Pilih wilayah kecamatan domisili Anda untuk mempermudah pelaporan gangguan air.</p>
            @error('district_id')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <x-field name="password" label="Password" type="password" hint="Gunakan minimal 6 karakter." autocomplete="new-password" maxlength="128" required />
        <button type="submit" class="button button--primary button--full">Daftar</button>
    </form>
    <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
