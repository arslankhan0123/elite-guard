@extends('dashboardLayouts.main')
@section('title', 'Trash')

@section('breadcrumbTitle', 'Trash')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Trash</li>
@endsection

@section('content')
@php $authUser = auth()->user(); @endphp
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header justify-content-between d-flex align-items-center">
                <h4 class="card-title shine">Trash Table <span class="badge bg-danger ms-2">{{ $total }}</span></h4>
                <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
                @if($authUser->hasAdminPermission('trash','delete') && $total > 0)
                @php $deleteCount = $selected ? ($counts[$selected] ?? 0) : $total; @endphp
                @if($deleteCount > 0)
                <form method="POST" action="{{ route('trash.deleteAll', $selected ? ['module' => $selected] : []) }}" class="d-inline"
                      onsubmit="return confirm('Permanently delete {{ $selected ? 'all ' . $deleteCount . ' ' . addslashes($modules[$selected]['label']) . ' record(s)' : 'EVERYTHING in the Trash (' . $deleteCount . ' records)' }} together with all their images and files?\n\nThis cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1">
                        <i class="mdi mdi-delete-forever"></i> Delete All ({{ $deleteCount }})
                    </button>
                </form>
                @endif
                @endif
                <form method="GET" action="{{ route('trash.index') }}" class="d-flex align-items-center">
                    <select name="module" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:230px;">
                        <option value="">All Modules ({{ $total }})</option>
                        @foreach($modules as $key => $cfg)
                            <option value="{{ $key }}" {{ $selected === $key ? 'selected' : '' }}>{{ $cfg['label'] }} ({{ $counts[$key] ?? 0 }})</option>
                        @endforeach
                    </select>
                </form>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="custom-table" class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Module</th>
                                <th>Record</th>
                                <th>Deleted At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $row)
                            <tr>
                                <td>{{ $row->id }}</td>
                                <td><span class="badge bg-info">{{ $row->label }}</span></td>
                                <td><strong>{{ $row->title }}</strong></td>
                                <td>{{ optional($row->deleted_at)->format('d M Y, h:i A') }}</td>
                                <td>
                                    <div class="btn-group" role="group" aria-label="Trash Actions">
@if($authUser->hasAdminPermission('trash','update'))
                                        <form method="POST" action="{{ route('trash.restore', [$row->module, $row->id]) }}" class="d-inline" onsubmit="return confirm('Restore this record?')">
                                            @csrf
                                            <button type="submit" class="editBtn me-2 ml-1" data-bs-toggle="tooltip" title="Restore">
                                                <svg height="1em" viewBox="0 0 512 512" fill="currentColor">
                                                    <path d="M48.5 224H40c-13.3 0-24-10.7-24-24V72c0-9.7 5.8-18.5 14.8-22.2s19.3-1.7 26.2 5.2L98.6 96.6c87.6-86.5 228.7-86.2 315.8 1c87.5 87.5 87.5 229.3 0 316.8s-229.3 87.5-316.8 0c-12.5-12.5-12.5-32.8 0-45.3s32.8-12.5 45.3 0c62.5 62.5 163.8 62.5 226.3 0s62.5-163.8 0-226.3c-62.2-62.2-162.7-62.5-225.3-1L185 183c6.9 6.9 8.9 17.2 5.2 26.2s-12.5 14.8-22.2 14.8H48.5z"></path>
                                                </svg>
                                            </button>
                                        </form>
@endif
@if($authUser->hasAdminPermission('trash','delete'))
                                        <form method="POST" action="{{ route('trash.destroy', [$row->module, $row->id]) }}" class="d-inline" onsubmit="return confirm('Delete permanently? This cannot be undone.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="bin-button ml-1" data-bs-toggle="tooltip" title="Delete Permanently">
                                                <svg class="bin-top" viewBox="0 0 39 7" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <line y1="5" x2="39" y2="5" stroke="white" stroke-width="4"></line>
                                                    <line x1="12" y1="1.5" x2="26.0357" y2="1.5" stroke="white" stroke-width="3"></line>
                                                </svg>
                                                <svg class="bin-bottom" viewBox="0 0 33 39" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <mask id="trash-mask-{{ $loop->index }}" fill="white">
                                                        <path d="M0 0H33V35C33 37.2091 31.2091 39 29 39H4C1.79086 39 0 37.2091 0 35V0Z"></path>
                                                    </mask>
                                                    <path d="M0 0H33H0ZM37 35C37 39.4183 33.4183 43 29 43H4C-0.418278 43 -4 39.4183 -4 35H4H29H37ZM4 43C-0.418278 43 -4 39.4183 -4 35V0H4V35V43ZM37 0V35C37 39.4183 33.4183 43 29 43V35V0H37Z" fill="white" mask="url(#trash-mask-{{ $loop->index }})"></path>
                                                    <path d="M12 6L12 29" stroke="white" stroke-width="4"></path>
                                                    <path d="M21 6V29" stroke="white" stroke-width="4"></path>
                                                </svg>
                                            </button>
                                        </form>
@endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
