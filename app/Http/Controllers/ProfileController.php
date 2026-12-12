<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use App\Services\ProfileCompletionService;
use App\Services\TenantMailSender;
use App\Services\TenantService;

class ProfileController extends Controller
{
    /**
     * Admins must hold the 'profile' permission to access account/profile settings.
     * SuperAdmins and non-admin roles are unaffected.
     */
    private function authorizeProfileAccess(): void
    {
        $user = auth()->user();
        if ($user && $user->role === 'Admin' && ! $user->hasAdminPermission('profile', 'list')) {
            abort(403);
        }
    }

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request, ProfileCompletionService $profileCompletion): View
    {
        $this->authorizeProfileAccess();

        $timezones = \DateTimeZone::listIdentifiers();
        $currentTimezone = \App\Models\Setting::get('timezone', config('app.timezone'));

        $companyLogoPath = \App\Models\Setting::get('company_logo_path', '');

        // Pull company name, email, and phone from the master tenant record (read-only fields)
        $tenant = TenantService::getTenant();
        $companyName  = \App\Models\Setting::get('company_name') ?: ($tenant ? $tenant->name : '');
        $companyEmail = $tenant ? $tenant->admin_email  : \App\Models\Setting::get('company_email', '');
        $companyPhone = $tenant ? ($tenant->phone ?? '') : \App\Models\Setting::get('company_phone', '');
        $smtpPasswordStored = (bool) \App\Models\Setting::get('smtp_password_encrypted', '');

        return view('profile.edit', [
            'user'             => $request->user(),
            'profileCompletion'=> $profileCompletion->calculate($request->user()),
            'timezones'        => $timezones,
            'currentTimezone'  => $currentTimezone,
            'companyName'      => $companyName,
            'companyEmail'     => $companyEmail,
            'companyPhone'     => $companyPhone,
            'companyAddress'   => \App\Models\Setting::get('company_address', ''),
            'companyWebsite'   => \App\Models\Setting::get('company_website', ''),
            'companyLogoPath'  => $companyLogoPath,
            'companyLogoUrl'   => $companyLogoPath
                ? \Illuminate\Support\Facades\Storage::url($companyLogoPath)
                : null,
            'smtpSettings'     => [
                'host' => \App\Models\Setting::get('smtp_host', ''),
                'port' => \App\Models\Setting::get('smtp_port', '587'),
                'encryption' => \App\Models\Setting::get('smtp_encryption', 'tls'),
                'username' => \App\Models\Setting::get('smtp_username', ''),
                'from_address' => \App\Models\Setting::get('smtp_from_address', ''),
                'from_name' => \App\Models\Setting::get('smtp_from_name', ''),
                'password_configured' => $smtpPasswordStored,
                'auth_type' => \App\Models\Setting::get('smtp_auth_type', 'password'),
                'tenant_id' => \App\Models\Setting::get('smtp_oauth_tenant_id', ''),
                'client_id' => \App\Models\Setting::get('smtp_oauth_client_id', ''),
                'secret_configured' => (bool) \App\Models\Setting::get('smtp_oauth_client_secret_encrypted', ''),
            ],
        ]);
    }

    /**
     * Update system timezone setting.
     */
    public function updateTimezone(Request $request): RedirectResponse
    {
        $this->authorizeProfileAccess();

        $timezones = \DateTimeZone::listIdentifiers();
        $request->validate([
            'timezone' => ['required', 'string', 'in:' . implode(',', $timezones)],
        ]);

        \App\Models\Setting::set('timezone', $request->timezone);

        return Redirect::route('profile.edit')->with('status', 'timezone-updated');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $this->authorizeProfileAccess();

        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->authorizeProfileAccess();

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Update company settings (name, logo, address, website).
     * NOTE: company_email and company_phone are managed by Master Admin and cannot be changed here.
     */
    public function updateCompanySettings(Request $request): RedirectResponse
    {
        $this->authorizeProfileAccess();

        $request->validate([
            'company_name'    => ['nullable', 'string', 'max:255'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_website' => ['nullable', 'url', 'max:255'],
            'company_logo'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,svg,webp', 'max:2048'],
        ]);

        // Only update name, address, website — email and phone are read-only (from tenant record)
        $keys = ['company_name', 'company_address', 'company_website'];
        foreach ($keys as $key) {
            \App\Models\Setting::set($key, $request->input($key, ''));
        }

        if ($request->hasFile('company_logo')) {
            // Delete old logo file if stored on disk
            $oldLogoPath = \App\Models\Setting::get('company_logo_path');
            if ($oldLogoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldLogoPath)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($oldLogoPath);
            }

            $file = $request->file('company_logo');
            $filename = 'company_logo_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('logos', $filename, 'public');

            \App\Models\Setting::set('company_logo_path', $path);
        }

        return Redirect::route('profile.edit')->with('status', 'company-settings-updated');
    }

    public function updateSmtpSettings(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'SuperAdmin', 403);

        $oauth = $request->input('smtp_auth_type') === 'oauth';
        $secretStored = (bool) \App\Models\Setting::get('smtp_oauth_client_secret_encrypted', '');

        $validator = Validator::make($request->all(), [
            'smtp_auth_type' => ['required', 'in:password,oauth'],
            // With OAuth the access token must only ever be sent to Microsoft, over TLS
            'smtp_host' => ['required', 'string', 'max:255', ...($oauth ? ['in:smtp.office365.com'] : [])],
            'smtp_port' => ['required', 'integer', 'between:1,65535'],
            'smtp_encryption' => ['required', $oauth ? 'in:tls' : 'in:tls,ssl,none'],
            'smtp_username' => [$oauth ? 'required' : 'nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:1000'],
            'smtp_from_address' => ['required', 'email', 'max:255'],
            'smtp_from_name' => ['required', 'string', 'max:255'],
            'smtp_clear_password' => ['nullable', 'boolean'],
            'smtp_oauth_tenant_id' => [$oauth ? 'required' : 'nullable', 'uuid'],
            'smtp_oauth_client_id' => [$oauth ? 'required' : 'nullable', 'uuid'],
            'smtp_oauth_client_secret' => [$oauth && ! $secretStored ? 'required' : 'nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            // Never keep secrets in the session
            return Redirect::route('profile.edit', ['tab' => 'smtp'])
                ->withErrors($validator)
                ->withInput($request->except(['smtp_password', 'smtp_oauth_client_secret']));
        }

        $validated = $validator->validated();

        foreach (['smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_from_address', 'smtp_from_name'] as $key) {
            \App\Models\Setting::set($key, $validated[$key] ?? '');
        }

        if ($request->boolean('smtp_clear_password')) {
            \App\Models\Setting::set('smtp_password_encrypted', '');
        } elseif ($request->filled('smtp_password')) {
            \App\Models\Setting::set(
                'smtp_password_encrypted',
                \Illuminate\Support\Facades\Crypt::encryptString($validated['smtp_password'])
            );
        }

        foreach (['smtp_auth_type', 'smtp_oauth_tenant_id', 'smtp_oauth_client_id'] as $key) {
            \App\Models\Setting::set($key, $validated[$key] ?? '');
        }

        if ($request->filled('smtp_oauth_client_secret')) {
            \App\Models\Setting::set(
                'smtp_oauth_client_secret_encrypted',
                \Illuminate\Support\Facades\Crypt::encryptString($validated['smtp_oauth_client_secret'])
            );
        }

        return Redirect::route('profile.edit', ['tab' => 'smtp'])->with('status', 'smtp-settings-updated');
    }

    /**
     * Send a test email using the SAVED SMTP settings.
     */
    public function sendSmtpTest(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'SuperAdmin', 403);

        $back = Redirect::route('profile.edit', ['tab' => 'smtp']);

        $validator = Validator::make($request->all(), [
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $back->withErrors($validator)->withInput($request->only('test_email'));
        }

        $to = $validator->validated()['test_email'];

        try {
            TenantMailSender::sendHtml(
                $to,
                null,
                'SMTP test email',
                '<p>This is a test email. Your SMTP settings are working.</p>'
            );
        } catch (\Throwable $e) {
            report($e);

            return $back->with('smtp_test_error', Str::limit($e->getMessage(), 600))->withInput(['test_email' => $to]);
        }

        return $back->with('smtp_test_success', "Test email sent to {$to}.");
    }
}
