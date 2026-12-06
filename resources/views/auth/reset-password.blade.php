@extends('layouts.auth.master', ['title' => 'Reset Kata Sandi - Inventory'])
@section('content')
    <form action="{{ route('password.update') }}" method="POST" class="card card-md border-0 rounded-3">
        @csrf
        <div class="card-body">
            <h3 class="text-center mb-3">Reset Kata Sandi</h3>
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-input title="Email" name="email" type="email" :value="old('email', $request->query('email'))" required />
            <x-input title="Kata Sandi Baru" name="password" type="password" required />
            <x-input title="Konfirmasi Kata Sandi" name="password_confirmation" type="password" required />
            <button type="submit" class="btn btn-primary btn-block">Simpan Kata Sandi</button>
        </div>
    </form>
@endsection
