@extends('iot.operator.layouts.app')

@section('title', 'Dashboard')
@section('header', 'Dashboard Operator')

@section('content')
<div class="bg-white rounded-xl shadow p-6 text-center">
    <i class="fas fa-user-cog text-6xl text-primary mb-4"></i>
    <h2 class="text-2xl font-bold">Halo, {{ Auth::user()->name }}</h2>
    <p class="text-gray-600 mt-2">Anda login sebagai Operator. Area ini sedang dalam pengembangan.</p>
</div>
@endsection