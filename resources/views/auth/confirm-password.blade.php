@extends('layouts.auth.master', ['title' => 'Konfirmasi Kata Sandi - Inventory'])
@section('content')
    <form action="{{ route('password.confirm') }}" method="POST" class="card card-md border-0 rounded-3">
        @csrf
        <div class="card-body">
            <h3 class="text-center mb-3">Konfirmasi Kata Sandi</h3>
            <x-input title="Kata Sandi" name="password" type="password" required />
            <button type="submit" class="btn btn-primary btn-block">Konfirmasi</button>
        </div>
    </form>
@endsection
