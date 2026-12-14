<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()->can('users.view'), 403);

        $settings = Setting::allAsMap();

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('users.edit'), 403);

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'company_address' => ['required', 'string', 'max:255'],
            'company_gstin' => ['nullable', 'string', 'max:30'],
            'company_pan' => ['nullable', 'string', 'max:20'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'do_prefix' => ['required', 'string', 'alpha_num', 'max:10'],
            'pay_prefix' => ['required', 'string', 'alpha_num', 'max:10'],
            'exp_prefix' => ['required', 'string', 'alpha_num', 'max:10'],
            'vehicle_prefix' => ['required', 'string', 'alpha_num', 'max:10'],
            'default_loading_place' => ['nullable', 'string', 'max:150'],
            'default_material' => ['nullable', 'string', 'max:100'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
            'future_do_days_limit' => ['required', 'integer', 'min:0', 'max:30'],
            'do_rotation_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'default_locale' => ['required', 'in:hi,en'],
        ]);

        foreach ($validated as $key => $val) {
            Setting::setValue($key, $val);
        }

        activity('settings')
            ->causedBy($request->user())
            ->withProperties($validated)
            ->event('updated')
            ->log('Updated company & receipt settings');

        return back()->with('success', 'Settings updated successfully.');
    }
}
