@extends('dashboardLayouts.main')
@section('title', 'Uniform Edit')

@section('breadcrumbTitle', 'Uniform Edit')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('uniforms.index') }}">Uniform</a></li>
<li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row">
    <div class="col-xl-12">
        <div class="card card-h-100">
            <div class="card-header justify-content-between d-flex align-items-center">
                <h4 class="card-title">Uniform Edit</h4>
                <a href="{{ route('uniforms.index') }}" class="btn btn-sm btn-secondary-subtle"><i class="mdi mdi-arrow-right align-middle"></i> Back</a>
            </div>
            <div class="card-body">
                @include('admin.uniforms._form')
            </div>
        </div>
    </div>
</div>
@endsection
