@extends('iot.layouts.app')

@section('content')
<div class="text-center">
    <h1>Sistem Autentikasi Multi Role</h1>
    <p>Silakan login atau daftar sebagai client.</p>
    <a href="{{ route('login') }}" class="btn btn-primary">Login</a>
    <a href="{{ route('register') }}" class="btn btn-success">Register</a>
</div>
@endsection