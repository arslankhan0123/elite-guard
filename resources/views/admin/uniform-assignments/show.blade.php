@extends('dashboardLayouts.main')
@section('title', 'Assignment Details')

@section('breadcrumbTitle', 'Assignment #' . $assignment->id)

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('uniform-assignments.index') }}">Assignments</a></li>
<li class="breadcrumb-item active">Details</li>
@endsection

@section('content')
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-header justify-content-between d-flex align-items-center">
                <h4 class="card-title">Assignment #{{ $assignment->id }}</h4>
                <a href="{{ route('uniform-assignments.index') }}" class="btn btn-sm btn-secondary-subtle"><i class="mdi mdi-arrow-right align-middle"></i> Back</a>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4 mb-2"><div class="text-muted small">Assigned to</div>
                        <strong>{{ ucfirst($assignment->assign_type) }}:
                            {{ $assignment->assign_type === 'site' ? ($assignment->site->name ?? 'Deleted site') : ($assignment->user->name ?? 'Deleted user') }}</strong></div>
                    @if($assignment->assign_type === 'site')
                        <div class="col-md-4 mb-2"><div class="text-muted small">Responsible employee / Supervisor</div><strong>{{ $assignment->responsible->name ?? '-' }}</strong></div>
                    @else
                        <div class="col-md-4 mb-2"><div class="text-muted small">Assigned site</div><strong>{{ $assignment->site->name ?? '-' }}</strong></div>
                    @endif
                    <div class="col-md-4 mb-2"><div class="text-muted small">City / Branch</div><strong>{{ $assignment->city->name ?? '-' }}</strong></div>
                    <div class="col-md-4 mb-2"><div class="text-muted small">Assignment date</div><strong>{{ $assignment->assignment_date?->format('d M Y') }}</strong></div>
                    <div class="col-md-4 mb-2"><div class="text-muted small">Expected return</div><strong>{{ $assignment->expected_return_date?->format('d M Y') ?? '-' }}</strong></div>
                    <div class="col-md-4 mb-2"><div class="text-muted small">Issued by</div><strong>{{ $assignment->issued_by ?? '-' }}</strong></div>
                    <div class="col-md-4 mb-2"><div class="text-muted small">Acknowledgment required</div><strong>{{ $assignment->require_acknowledgment ? 'Yes' : 'No' }}</strong></div>
                    <div class="col-md-4 mb-2"><div class="text-muted small">Handover photo required</div><strong>{{ $assignment->require_handover_photo ? 'Yes' : 'No' }}</strong></div>
                    <div class="col-md-12 mb-2"><div class="text-muted small">Remarks</div><strong>{{ $assignment->remarks ?: '-' }}</strong></div>
                </div>

                <h5 class="text-primary">Items</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr><th>#</th><th>Item</th><th>Color</th><th>Size</th><th>Size / Asset ID</th><th>Condition</th><th>Quantity</th></tr>
                        </thead>
                        <tbody>
                            @foreach($assignment->items as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $item->uniform_name }}</td>
                                <td>{{ $item->color ?: '-' }}</td>
                                <td>{{ $item->size ?: '-' }}</td>
                                <td>{{ $item->size_asset_id ?: '-' }}</td>
                                <td>{{ $item->condition }}</td>
                                <td><strong>{{ $item->quantity }}</strong></td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><th colspan="6" class="text-end">Total quantity</th><th>{{ $assignment->total_quantity }}</th></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
