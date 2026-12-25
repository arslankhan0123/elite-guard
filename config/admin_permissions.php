<?php

return [
    'actions' => ['list' => 'Listing', 'view' => 'View Details', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete'],
    // Single-switch modules: only the listed actions are shown / saved (checkbox sits under "Listing").
    'module_actions' => [
        'schedule-previous' => ['list'],
        'schedule-next'     => ['list'],
        'schedule-filters'  => ['list'],
        'inventory'         => ['list'],
        // Trash: Listing = see deleted records, Update = restore, Delete = delete permanently
        'trash'             => ['list', 'update', 'delete'],
        // Test Panic button (header): Listing = can see the button and send the test alert
        'panic-test'        => ['list'],
        // Employees list: action buttons (Listing = see the button / open the popup)
        'employee-assign-sites'    => ['list', 'update'],                    // Update = "Update Assignments"
        'employee-shifts'          => ['list', 'create', 'update', 'delete'], // Create = Add Shift, Update = Save Schedule, Delete = remove shift (x)
        'employee-shifts-previous' => ['list'],
        'employee-shifts-next'     => ['list'],
        'employee-offer-letter'    => ['list', 'update'],                    // Update = Save Offer Details
        'employee-pay-slip'        => ['list', 'update'],                    // Update = Upload Pay Slip
        // Notifications: Listing = sees this type of notification (bell, dashboard list, View all)
        'missed_clock_in'          => ['list'],
        'missed_clock_out'         => ['list'],
        'left_site'                => ['list'],
    ],
    // Notification types (admin_notifications.type). Same keys as the permission modules below,
    // so an Admin only sees the types he is allowed to.
    'notification_types' => ['missed_clock_in', 'missed_clock_out', 'left_site'],
    // Heading row shown in the permission matrix just above the given module
    'subheadings' => [
        'employee-assign-sites' => 'Employees > Action Buttons: Direct Assign Sites (map-pin button)',
        'employee-shifts'       => 'Employees > Action Buttons: Assign Shifts / Schedules (map button & popup)',
        'employee-offer-letter' => 'Employees > Action Buttons: Offer Letter (mail button)',
        'employee-pay-slip'     => 'Employees > Action Buttons: Pay Slip (file button)',
        'missed_clock_in'       => 'Notifications (bell, dashboard & View all): which notifications this admin can see',
    ],
    'modules' => [
        'dashboard' => 'Dashboard',
        'companies' => 'Company',
        'sites' => 'Sites',
        'site-tours' => 'Site Tours',
        'daily-tours' => 'Daily Tours',
        'nfc' => 'NFC Tags',
        'schedules' => 'Schedules',
        'schedule-previous' => 'Schedules: Previous Weeks (past data / Previous button)',
        'schedule-next' => 'Schedules: Next Weeks (Next button)',
        'schedule-filters' => 'Schedules: Filters (Employee / Type / Selection)',
        'open-shifts' => 'Open Shifts',
        'availabilities' => 'Availability',
        'time-clocks' => 'Time Clock',
        'attendance' => 'Attendance',
        'reports-forms' => 'Reports & Forms',
        'management-reports' => 'Management Reports',
        'shifts-reports' => 'Shifts Reports',
        'system-reports' => 'System Reports',
        'profile' => 'Profile',
        'employees' => 'Employees (Listing / View / Add / Edit / Delete)',
        'employee-assign-sites'    => 'Direct Assign Sites: Listing = button & popup, Update = Update Assignments',
        'employee-shifts'          => 'Assign Shifts: Listing = button & popup, Create = Add Shift, Update = Save Schedule, Delete = remove shift (x)',
        'employee-shifts-previous' => 'Assign Shifts: Previous Week button (past weeks)',
        'employee-shifts-next'     => 'Assign Shifts: Next Week button (future weeks)',
        'employee-offer-letter'    => 'Offer Letter: Listing = button & popup, Update = Save Offer Details',
        'employee-pay-slip'        => 'Pay Slip: Listing = button & popup, Update = Upload Pay Slip',
        'policies' => 'Policies',
        'orientations' => 'Orientations',
        'pay-slips' => 'Pay Slips',
        'tax-docs' => 'Tax Documents',
        'numbers' => 'Numbers',
        'notice-board' => 'Notice Board',
        'post-esc' => 'Post & ESC',
        'dispatches' => 'Dispatch Tasks',
        'invoices'   => 'Invoices',
        'quotations' => 'Quotations',
        'products'   => 'Products & Services',
        'taxes'      => 'Taxes',
        'customers'  => 'Customers',
        'inventory'  => 'Inventory (Menu Dropdown - show/hide whole Inventory menu)',
        'cities'     => 'Inventory: City',
        'uniforms'   => 'Inventory: Uniform',
        'uniform-assignments' => 'Inventory: Uniform Assignments',
        'trash'      => 'Trash (Deleted Records: view / restore / delete permanently)',
        'panic-test' => 'Test Panic Button (Header: send test panic alert to all guards/users)',
        // notification types: key = admin_notifications.type, label = text shown
        'missed_clock_in'  => 'Missed Clock In',
        'missed_clock_out' => 'Missed Clock Out',
        'left_site'        => 'Left Site',
    ],
];
