<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingController extends Controller
{
    protected SettingService $settingService;

    public function __construct(SettingService $settingService)
    {
        $this->settingService = $settingService;
    }

    /**
     * Get current settings (public)
     */
    public function index()
    {
        return $this->settingService->getSettings();
    }

    /**
     * Create or update settings (admin only)
     */
    public function upsert(Request $request)
    {
        if (!Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return $this->settingService->upsertSettings($request);
    }

    /**
     * Delete logo (admin only)
     */
    public function deleteLogo()
    {
        if (!Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return $this->settingService->deleteLogo();
    }

    public function get_all_google_calendar_credentials()
    {
        return $this->settingService->getGoogleCalendarCredentials();
    }

    public function create_google_calendar_credential(Request $request)
    {
        return $this->settingService->createGoogleCalendarCredential($request);
    }

    public function set_active_google_calendar_credential(int $id)
    {
        return $this->settingService->setActiveGoogleCalendarCredentials($id);
    }

    // Email Controller
    public function get_all_email_credentials()
    {
        return $this->settingService->getEmailCredentials();
    }

    public function create_email_credential(Request $request)
    {
        return $this->settingService->createEmailCredential($request);
    }

    public function set_active_email_credential(int $id)
    {
        return $this->settingService->setActiveEmailCredential($id);
    }
}
