@extends('admin.layout')
@section('title', 'Akun Saya')
@section('section', 'Akun Saya')
@section('content')
    <section class="panel">
        <h1>Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="muted mt-3">Akun Anda belum memiliki izin menu. Hubungi pemilik atau admin untuk mengatur hak akses.</p>
    </section>
@endsection
