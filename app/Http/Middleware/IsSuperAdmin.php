<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (! $user || ! in_array($user->role, ['SuperAdmin', 'Admin'], true)) {
            return redirect('/')->with('error', 'Unauthorized access! Admin privileges required.');
        }

        if ($user->role === 'SuperAdmin') {
            return $next($request);
        }

        [$module, $action] = $this->permissionForRoute((string) optional($request->route())->getName());
        abort_unless($module && $user->hasAdminPermission($module, $action), 403, 'You do not have permission to access this feature.');

        return $next($request);
    }

    private function permissionForRoute(string $routeName): array
    {
        // Employees list: action buttons have their own permissions
        $employeeAction = match (true) {
            $routeName === 'employees.assignSites'     => ['employee-assign-sites', 'update'],
            $routeName === 'employees.updateOfferLetter' => ['employee-offer-letter', 'update'],
            $routeName === 'employees.updatePaySlip'   => ['employee-pay-slip', 'update'],
            $routeName === 'employees.checkPaySlip'    => ['employee-pay-slip', 'list'],
            // the shifts popup of the Employees page reuses the schedule routes
            $routeName === 'schedules.update' && request()->boolean('from_employees') => ['employee-shifts', 'update'],
            $routeName === 'schedules.ajax' && request()->boolean('from_employees')   => ['employee-shifts', 'list'],
            default => null,
        };

        if ($employeeAction) {
            return $employeeAction;
        }

        // Notifications (bell / dashboard list / View all): allowed when the admin may see at least one
        // notification type; the routes themselves only return the types he is allowed to see
        if (str_starts_with($routeName, 'notifications.')) {
            $types = config('admin_permissions.notification_types', []);
            $user  = auth()->user();

            foreach ($types as $type) {
                if ($user && $user->hasAdminPermission($type, 'list')) {
                    return [$type, 'list'];
                }
            }

            return [$types[0] ?? null, 'list'];
        }

        $module = match (true) {
            $routeName === 'dashboard' => 'dashboard',
            str_starts_with($routeName, 'sites.tours.') => 'site-tours',
            str_starts_with($routeName, 'daily-tours.') => 'daily-tours',
            str_starts_with($routeName, 'chronological-reports.') => 'system-reports',
            str_starts_with($routeName, 'companies.') => 'companies',
            str_starts_with($routeName, 'sites.') => 'sites',
            str_starts_with($routeName, 'weekly-run-sheets.') => 'sites',
            str_starts_with($routeName, 'nfc.') => 'nfc',
            str_starts_with($routeName, 'schedules.'), str_starts_with($routeName, 'run-sheets.') => 'schedules',
            str_starts_with($routeName, 'open-shifts.') => 'open-shifts',
            str_starts_with($routeName, 'availabilities.') => 'availabilities',
            str_starts_with($routeName, 'time-clocks.') => 'time-clocks',
            str_starts_with($routeName, 'attendance.') => 'attendance',
            $routeName === 'reports.index' => request()->get('type') === 'shifts' ? 'shifts-reports' : 'management-reports',
            str_starts_with($routeName, 'forms.'), str_starts_with($routeName, 'security-reports.'), str_starts_with($routeName, 'reports.') => 'reports-forms',
            str_starts_with($routeName, 'employees.') => 'employees',
            str_starts_with($routeName, 'policies.') => 'policies',
            str_starts_with($routeName, 'orientations.') => 'orientations',
            str_starts_with($routeName, 'pay-slips.') => 'pay-slips',
            str_starts_with($routeName, 'tax-docs.') => 'tax-docs',
            str_starts_with($routeName, 'numbers.') => 'numbers',
            str_starts_with($routeName, 'notice-board.') => 'notice-board',
            str_starts_with($routeName, 'post-esc.') => 'post-esc',
            str_starts_with($routeName, 'dispatches.') => 'dispatches',
            str_starts_with($routeName, 'invoices.') => 'invoices',
            str_starts_with($routeName, 'quotations.') => 'quotations',
            str_starts_with($routeName, 'products.') => 'products',
            str_starts_with($routeName, 'taxes.') => 'taxes',
            str_starts_with($routeName, 'customers.') => 'customers',
            str_starts_with($routeName, 'cities.') => 'cities',
            str_starts_with($routeName, 'uniforms.') => 'uniforms',
            str_starts_with($routeName, 'uniform-assignments.') => 'uniform-assignments',
            str_starts_with($routeName, 'trash.') => 'trash',
            str_starts_with($routeName, 'panic-test.') => 'panic-test',
            default => null,
        };

        $action = match (true) {
            str_contains($routeName, 'delete'), str_contains($routeName, 'destroy') => 'delete',
            str_contains($routeName, 'create'), str_contains($routeName, 'store'), $routeName === 'quotations.nextNumber' => 'create',
            str_contains($routeName, 'edit'), str_contains($routeName, 'update'), str_contains($routeName, 'restore'), str_contains($routeName, 'approve'), str_contains($routeName, 'reject'), str_contains($routeName, 'assign') => 'update',
            $routeName === 'dashboard', str_ends_with($routeName, '.index'), str_contains($routeName, '.export'),
                in_array($routeName, ['reports.all', 'sites.tours.all', 'sites.tours', 'weekly-run-sheets.show', 'schedules.ajax', 'open-shifts.claims', 'products.getAjax', 'invoices.sitesByCompany', 'quotations.sitesByCompany'], true),
                str_starts_with($routeName, 'forms.'), str_starts_with($routeName, 'security-reports.'), str_starts_with($routeName, 'panic-test.') => 'list',
            default => 'view',
        };

        return [$module, $action];
    }
}
