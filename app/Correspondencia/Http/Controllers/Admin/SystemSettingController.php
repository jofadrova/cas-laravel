<?php

namespace App\Correspondencia\Http\Controllers\Admin;

use App\Correspondencia\Http\Controllers\Controller;
use App\Correspondencia\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    public function edit(): View
    {
        return view('correspondencia.admin.settings.edit', [
            'warningDays' => SystemSetting::integer('deadline_warning_days', 3),
            'environment' => ['mailer' => config('mail.default'), 'from' => config('mail.from.address'), 'app_url' => config('app.url'), 'environment' => app()->environment()],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate(['deadline_warning_days' => ['required', 'integer', 'min:1', 'max:30']]);
        $before = SystemSetting::integer('deadline_warning_days', 3);
        SystemSetting::query()->updateOrCreate(['key' => 'deadline_warning_days'], ['value' => (string) $validated['deadline_warning_days'], 'type' => 'integer', 'group' => 'alerts']);
        DB::connection('correspondencia')->table('audit_logs')->insert(['actor_id' => $request->user()->id, 'action' => 'system_settings_updated', 'changes' => json_encode(['before' => ['deadline_warning_days' => $before], 'after' => $validated], JSON_UNESCAPED_UNICODE), 'ip_address' => $request->ip(), 'created_at' => now()]);
        return back()->with('success', 'Configuración operativa actualizada.');
    }
}
