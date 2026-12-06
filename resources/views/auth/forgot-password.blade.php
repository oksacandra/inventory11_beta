@extends('layouts.auth.master', ['title' => 'Lupa Kata Sandi - Inventory'])
@section('content')
    <form action="{{ route('password.email') }}" method="POST" class="card card-md border-0 rounded-3">
        @csrf
        <div class="card-body">
            <h3 class="text-center mb-3">Lupa Kata Sandi</h3>
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif
            <x-input title="Email" name="email" type="email" :value="old('email')" required />
            <button type="submit" class="btn btn-primary btn-block">Kirim Link Reset</button>
            <a class="d-block mt-3" href="{{ route('login') }}">Kembali ke Login</a>
        </div>
    </form>
@endsection
