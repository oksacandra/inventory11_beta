@extends('layouts.auth.master', ['title' => 'Autentikasi Dua Faktor - Inventory'])
@section('content')
    <form action="{{ route('two-factor.login') }}" method="POST" class="card card-md border-0 rounded-3">
        @csrf
        <div class="card-body">
            <h3 class="text-center mb-3">Autentikasi Dua Faktor</h3>
            <p>Masukkan kode autentikator atau satu kode pemulihan.</p>
            <x-input title="Kode Autentikator" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" />
            <x-input title="Kode Pemulihan" name="recovery_code" type="text" />
            <button type="submit" class="btn btn-primary btn-block">Masuk</button>
        </div>
    </form>
@endsection
