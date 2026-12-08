@extends('dashboardLayouts.main')
@section('title', 'All Notifications')

@section('breadcrumbTitle', 'All Notifications')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Notifications</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header justify-content-between d-flex align-items-center">
                <h4 class="card-title shine">
                    All Notifications
                    @if($unreadCount > 0)
                        <span class="badge bg-danger ms-1">{{ $unreadCount }} unread</span>
                    @endif
                </h4>
                <div class="d-flex gap-2">
                    @if($unreadCount > 0)
                    <button type="button" class="btn btn-sm btn-info" id="mark-all-read-btn">
                        <i class="mdi mdi-check-all align-middle"></i> Mark all read
                    </button>
                    @endif
                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-secondary">
                        <i class="mdi mdi-arrow-left align-middle"></i> Back
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="custom-table" class="table table-striped table-bordered" data-server-paginated="true">
                        <thead>
                            <tr>
                                <th style="width:60px">#</th>
                                <th>Title</th>
                                <th>Message</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($notifications as $n)
                            <tr id="notif-row-{{ $n->id }}" @if(!$n->read_at) class="fw-semibold" @endif>
                                <td>{{ $n->id }}</td>
                                <td><i class="mdi mdi-bell text-primary me-1"></i>{{ $n->title }}</td>
                                <td>{{ $n->message }}</td>
                                <td data-order="{{ $n->created_at?->timestamp }}">
                                    {{ $n->created_at?->format('d M Y, h:i A') }}
                                    <div class="text-muted small">{{ $n->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="notif-status">
                                    @if($n->read_at)
                                        <span class="badge bg-secondary">Read</span>
                                    @else
                                        <span class="badge bg-primary">New</span>
                                    @endif
                                </td>
                                <td class="notif-action">
                                    @if(!$n->read_at)
                                    <button type="button" class="btn btn-sm btn-outline-primary mark-read-btn" data-id="{{ $n->id }}" title="Mark as read">
                                        <i class="mdi mdi-check"></i>
                                    </button>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    {{ $notifications->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    function post(url) {
        return fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' } });
    }
    document.querySelectorAll('.mark-read-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            post('/notifications/' + btn.dataset.id + '/read').then(function () {
                const row = document.getElementById('notif-row-' + btn.dataset.id);
                row.classList.remove('fw-semibold');
                row.querySelector('.notif-status').innerHTML = '<span class="badge bg-secondary">Read</span>';
                row.querySelector('.notif-action').textContent = '-';
            });
        });
    });
    const all = document.getElementById('mark-all-read-btn');
    if (all) all.addEventListener('click', function () {
        post('/notifications/read-all').then(function () { location.reload(); });
    });
})();
</script>
@endsection
