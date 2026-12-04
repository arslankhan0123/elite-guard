@extends('dashboardLayouts.main')
@section('title', 'Edit Asset Assignment')

@section('breadcrumbTitle', 'Edit Asset Assignment')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('uniform-assignments.index') }}">Assignments</a></li>
<li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row">
    <div class="col-xl-12">
        <div class="card card-h-100">
            <div class="card-header justify-content-between d-flex align-items-center">
                <h4 class="card-title">Edit Asset Assignment</h4>
                <a href="{{ route('uniform-assignments.index') }}" class="btn btn-sm btn-secondary-subtle"><i class="mdi mdi-arrow-right align-middle"></i> Back</a>
            </div>
            <div class="card-body">
                @include('admin.uniform-assignments._form')
            </div>
        </div>
    </div>
</div>
@endsection
