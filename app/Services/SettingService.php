<?php

namespace App\Services;

use App\Models\Setting;
use App\Helpers\ResponseHelper;
use App\Models\EmailCredential;
use App\Models\GoogleCalendarCredential;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class SettingService
{
    /**
     * Create or update settings (upsert)
     */
    public function upsertSettings(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'site_name' => 'sometimes|string|max:255',
                'logo' => 'sometimes|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            ]);

            if ($validator->fails()) {
                return ResponseHelper::error('Validation failed', 422, $validator->errors());
            }

            $settings = Setting::first();
            $isNew = !$settings;

            if (!$settings) {
                // Create new settings if none exist
                $settings = new Setting();
            }

            $data = [];

            // Handle site name
            if ($request->has('site_name')) {
                $data['site_name'] = $request->site_name;
            }

            // Handle logo upload
            if ($request->hasFile('logo')) {
                // Delete old logo if exists
                if ($settings->logo && Storage::disk('public')->exists($settings->logo)) {
                    Storage::disk('public')->delete($settings->logo);
                }

                $path = $request->file('logo')->store('settings', 'public');
                $data['logo'] = $path;
            }

            $settings->fill($data);
            $settings->save();

            $message = $isNew ? 'Settings created successfully' : 'Settings updated successfully';
            $statusCode = $isNew ? 201 : 200;

            return ResponseHelper::success($message, [
                'site_name' => $settings->site_name,
                'logo' => $settings->logo ? asset('storage/' . $settings->logo) : null,
            ], $statusCode);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to save settings: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get current settings
     */
    public function getSettings()
    {
        try {
            $settings = Setting::getSettings();

            return ResponseHelper::success('Settings retrieved successfully', [
                'site_name' => $settings->site_name,
                'logo' => $settings->logo ? asset('storage/' . $settings->logo) : null,
            ]);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to retrieve settings: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete logo
     */
    public function deleteLogo()
    {
        try {
            $settings = Setting::getSettings();

            if ($settings->logo && Storage::disk('public')->exists($settings->logo)) {
                Storage::disk('public')->delete($settings->logo);
            }

            $settings->update(['logo' => null]);

            return ResponseHelper::success('Logo deleted successfully', [
                'site_name' => $settings->site_name,
                'logo' => null,
            ]);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to delete logo: ' . $e->getMessage(), 500);
        }
    }

    // ** Calendar Settings **
    public function getGoogleCalendarCredentials()
    {
        try {
            if (!Auth::user()->hasRole('admin')) {
                return ResponseHelper::error(
                    message: "You do not have permission to access this resource",
                    status: 403,
                    error: "Forbidden"
                );
            }

            $credentials = GoogleCalendarCredential::all()->select('id', 'type', 'project_id', 'calendar_id', 'is_active');
            return ResponseHelper::success(
                message: "Google Calendar credentials retrieved successfully",
                status: 200,
                data: $credentials
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: "Failed to retrieve Google Calendar credentials",
                status: 400,
                error: $th->getMessage()
            );
        }
    }

    public function createGoogleCalendarCredential(Request $request)
    {
        // ** Validate Data **
        $validator = Validator::make($request->all(), [
            'project_id' => 'required|string',
            'private_key_id' => 'required|string',
            'private_key' => 'required|string',
            'client_email' => 'required|string',
            'client_id' => 'required|string',
            'auth_uri' => 'required|string',
            'token_uri' => 'required|string',
            'auth_provider_x509_cert_url' => 'required|string',
            'client_x509_cert_url' => 'required|string',
            'universe_domain' => 'required|string',
            'calendar_id' => 'required|string',
            'user_to_impersonate' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return ResponseHelper::error(
                message: "Validation failed",
                status: 422,
                error: $validator->errors()
            );
        }

        try {
            if (!Auth::user()->hasRole('admin')) {
                return ResponseHelper::error(
                    message: "You do not have permission to access this resource",
                    status: 403,
                    error: "Forbidden"
                );
            }

            $credentials = GoogleCalendarCredential::create([
                'type' => "service_account",
                'project_id' => $request->project_id,
                'private_key_id' => $request->private_key_id,
                'private_key' => $request->private_key,
                'client_email' => $request->client_email,
                'client_id' => $request->client_id,
                'auth_uri' => $request->auth_uri,
                'token_uri' => $request->token_uri,
                'auth_provider_x509_cert_url' => $request->auth_provider_x509_cert_url,
                'client_x509_cert_url' => $request->client_x509_cert_url,
                'universe_domain' => $request->universe_domain,
                'calendar_id' => $request->calendar_id,
            ]);

            return ResponseHelper::success(
                message: "Google Calendar credential created successfully",
                status: 201,
                data: $credentials->id
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: "Failed to create Google Calendar credential",
                status: 400,
                error: $th->getMessage()
            );
        }
    }

    public function setActiveGoogleCalendarCredentials(int $id)
    {
        try {
            $credential = GoogleCalendarCredential::findOrFail($id);
            GoogleCalendarCredential::setActive($id);
            return ResponseHelper::success(
                message: "Google Calendar credential set as active successfully",
                status: 200,
                data: $credential->id
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: "Internal Server Error",
                status: 500,
                error: $th->getMessage()
            );
        }
    }

    // ** Email Settings **
    public function getEmailCredentials()
    {
        try {
            if (!Auth::user()->hasRole('admin')) {
                return ResponseHelper::error(
                    message: "You do not have permission to access this resource",
                    status: 403,
                    error: "Forbidden"
                );
            }
            $credentials = EmailCredential::all()
                ->select(
                    'id',
                    'mailer',
                    'host',
                    'port',
                    'username',
                    'encryption',
                    'from_address',
                    'from_name',
                    'is_active'
                );
            return ResponseHelper::success(
                message: "Email credentials retrieved successfully",
                status: 200,
                data: $credentials
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: "Internal Server Error",
                status: 500,
                error: $th->getMessage()
            );
        }
    }

    public function createEmailCredential(Request $request)
    {
        // ** Validate Data
        $validator = Validator::make($request->all(), [
            'mailer' => 'required|string',
            'host' => 'required|string',
            'port' => 'required|integer',
            'username' => 'nullable|string',
            'password' => 'nullable|string',
            'encryption' => 'nullable|string',
            'from_address' => 'nullable|string',
            'from_name' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return ResponseHelper::error(
                message: "Validation failed",
                status: 422,
                error: $validator->errors()
            );
        }
        try {
            if (!Auth::user()->hasRole('admin')) {
                return ResponseHelper::error(
                    message: "You do not have permission to access this resource",
                    status: 403,
                    error: "Forbidden"
                );
            }
            $credentials = EmailCredential::create($request->all());
            return ResponseHelper::success(
                message: "Email credential created successfully",
                status: 201,
                data: $credentials->id
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: "Failed to create email credential",
                status: 400,
                error: $th->getMessage()
            );
        }
    }

    public function setActiveEmailCredential(int $id)
    {
        try {
            $credential = EmailCredential::findOrFail($id);
            EmailCredential::setActive($id);
            return ResponseHelper::success(
                message: "Email credential set as active successfully",
                status: 200,
                data: $credential->id
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: "Internal Server Error",
                status: 500,
                error: $th->getMessage()
            );
        }
    }
}
