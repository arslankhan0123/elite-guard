@php
    $selectedPermissions = old('permissions', $selectedPermissions ?? []);
    $permActions         = config('admin_permissions.actions');
    $notificationTypes   = config('admin_permissions.notification_types', []);
@endphp
<div id="adminPermissionsSection" class="col-12 mt-2" style="display:none;">
    <div class="perm-wrap border rounded-3 p-3 p-md-4 bg-light">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="mb-1 fw-bold">Permission Matrix</h5>
                <small class="text-muted">Select exactly what this admin can access and manage.</small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="perm-selected-badge" id="permSelectedCount">0 selected</span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllPermissions">Select All</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllPermissions">Clear All</button>
            </div>
        </div>

        <div class="perm-grid">
            @foreach(config('admin_permissions.modules') as $module => $moduleLabel)
                @php
                    $onlyActions = config("admin_permissions.module_actions.$module");
                    $moduleActions = collect($permActions)->filter(fn ($label, $action) => ! $onlyActions || in_array($action, $onlyActions, true));
                    $isNotification = in_array($module, $notificationTypes, true);

                    // "Title (hint)" or "Title: hint" -> big title + small hint line
                    $title = $moduleLabel;
                    $hint  = null;
                    if (preg_match('/^(.*?)\s*\((.*)\)\s*$/', $title, $m)) {
                        $title = $m[1];
                        $hint  = $m[2];
                    } elseif (str_starts_with($module, 'employee-') && str_contains($title, ': ')) {
                        [$title, $hint] = explode(': ', $title, 2);
                    }
                @endphp

                @if($subheading = config("admin_permissions.subheadings.$module"))
                    <div class="perm-section">{{ $subheading }}</div>
                @endif

                <div class="perm-card" data-module="{{ $module }}">
                    <div class="perm-card-head">
                        <div class="perm-card-title">
                            <span>{{ $title }}</span>
                            @if($hint)
                                <small>{{ $hint }}</small>
                            @endif
                        </div>
                        <div class="perm-card-meta">
                            <span class="perm-count">0/{{ $moduleActions->count() }}</span>
                            <button type="button" class="perm-all" title="Select / clear all of this card">All</button>
                        </div>
                    </div>
                    <div class="perm-pills">
                        @foreach($moduleActions as $action => $actionLabel)
                            <label class="perm-pill">
                                <input class="admin-permission-checkbox" type="checkbox"
                                    name="permissions[{{ $module }}][{{ $action }}]" value="1"
                                    data-module="{{ $module }}" data-action="{{ $action }}"
                                    @checked(data_get($selectedPermissions, "$module.$action"))>
                                <span>{{ $isNotification && $action === 'list' ? 'Receive' : $actionLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@once
    <style>
        .perm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 14px; }
        .perm-section {
            grid-column: 1 / -1; margin-top: 8px; padding: 8px 12px; border-radius: 8px;
            background: #e9ecef; color: #4f46e5; font-weight: 700; font-size: .78rem;
            text-transform: uppercase; letter-spacing: .3px;
        }
        .perm-card {
            background: #fff; border: 1px solid #dee2e6; border-radius: 14px; padding: 14px;
            display: flex; flex-direction: column; gap: 12px; transition: border-color .15s, background-color .15s, box-shadow .15s;
        }
        .perm-card.has-selection { border-color: #4f46e5; background: #f5f4ff; box-shadow: 0 0 0 1px rgba(79, 70, 229, .15); }
        .perm-card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
        .perm-card-title { display: flex; flex-direction: column; min-width: 0; font-weight: 700; color: #212529; line-height: 1.25; }
        .perm-card-title small { font-weight: 400; color: #6c757d; font-size: .75rem; margin-top: 3px; line-height: 1.3; }
        .perm-card-meta { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .perm-count { font-size: .82rem; color: #6c757d; font-weight: 600; }
        .perm-all {
            border: 0; border-radius: 999px; padding: 3px 12px; font-size: .78rem; font-weight: 600;
            background: #e9ecef; color: #495057; cursor: pointer;
        }
        .perm-card.has-selection .perm-all { background: #e0deff; color: #4f46e5; }
        .perm-all:hover { filter: brightness(.95); }
        .perm-pills { display: flex; flex-wrap: wrap; gap: 8px; }
        .perm-pill { margin: 0; cursor: pointer; user-select: none; position: relative; }
        .perm-pill input { position: absolute; opacity: 0; pointer-events: none; }
        .perm-pill span {
            display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 10px;
            border: 1px solid #ced4da; background: #fff; font-size: .85rem; color: #343a40; transition: all .12s;
        }
        .perm-pill span::before {
            content: ''; width: 15px; height: 15px; border: 1.5px solid #adb5bd; border-radius: 4px; background: #fff;
            display: inline-block; flex-shrink: 0;
        }
        .perm-pill:hover span { border-color: #4f46e5; }
        .perm-pill input:focus-visible + span { outline: 2px solid #4f46e5; outline-offset: 2px; }
        .perm-pill input:checked + span { border-color: #4f46e5; background: #eeedff; color: #4338ca; font-weight: 600; }
        .perm-pill input:checked + span::before {
            background: #4f46e5 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%23fff' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round' d='M3.5 8.5l3 3 6-7'/%3E%3C/svg%3E") center/11px no-repeat;
            border-color: #4f46e5;
        }
        .perm-selected-badge { background: #d1f2eb; color: #0f766e; font-weight: 600; font-size: .8rem; padding: 4px 12px; border-radius: 999px; }
        @media (max-width: 576px) {
            .perm-grid { grid-template-columns: 1fr; }
        }
    </style>
    <script>
            document.addEventListener('DOMContentLoaded', function () {
                const role = document.querySelector('select[name="role"]');
                const section = document.getElementById('adminPermissionsSection');
                const tabButton = document.getElementById('permissions-tab');
                const boxes = document.querySelectorAll('.admin-permission-checkbox');
                const cards = document.querySelectorAll('.perm-card');
                const totalBadge = document.getElementById('permSelectedCount');

                // counts per card + total badge + highlight
                const refresh = () => {
                    let total = 0;
                    cards.forEach(card => {
                        const all = card.querySelectorAll('.admin-permission-checkbox');
                        const on  = card.querySelectorAll('.admin-permission-checkbox:checked').length;
                        total += on;
                        card.classList.toggle('has-selection', on > 0);
                        const count = card.querySelector('.perm-count');
                        if (count) count.textContent = on + '/' + all.length;
                    });
                    if (totalBadge) totalBadge.textContent = total + ' selected';
                };

                const toggle = () => {
                    const isAdmin = role && role.value === 'Admin';
                    section.style.display = isAdmin ? '' : 'none';
                    if (tabButton) tabButton.style.display = isAdmin ? '' : 'none';
                    if (!isAdmin && tabButton?.classList.contains('active')) {
                        bootstrap.Tab.getOrCreateInstance(document.getElementById('part1-tab')).show();
                    }
                };

                role?.addEventListener('change', toggle);
                boxes.forEach(box => box.addEventListener('change', refresh));
                document.getElementById('selectAllPermissions')?.addEventListener('click', () => { boxes.forEach(box => box.checked = true); refresh(); });
                document.getElementById('clearAllPermissions')?.addEventListener('click', () => { boxes.forEach(box => box.checked = false); refresh(); });

                // "All" button on a card: tick everything, or clear when everything is already ticked
                cards.forEach(card => {
                    card.querySelector('.perm-all')?.addEventListener('click', () => {
                        const list = card.querySelectorAll('.admin-permission-checkbox');
                        const everyOn = Array.from(list).every(b => b.checked);
                        list.forEach(b => b.checked = !everyOn);
                        refresh();
                    });
                });

                refresh();
                toggle();
            });
    </script>
@endonce
