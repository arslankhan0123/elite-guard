@extends('dashboardLayouts.main')
@section('title', 'Guard Availability')

@section('breadcrumbTitle', 'Guard Availability')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Availability</li>
@endsection

@section('content')
    @include('admin.availabilities._grid')
@endsection
