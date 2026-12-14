<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\SaasSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminSettingsController extends Controller
{
	public function index(): Response
	{
		return Inertia::render('Admin/Settings/Index', [
			'settings' => array_map(fn (?string $value): string => $value ?? '', SaasSetting::contacts()),
			'system' => [
				'application' => 'GarageOS',
				'environment' => app()->environment(),
				'timezone' => config('app.timezone'),
				'planSource' => 'PlanCatalog (server-side)',
				'billing' => 'Manual bank transfer review',
				'automaticCharges' => false,
				'csrfProtection' => true,
				'secrets' => 'Не отображаются в панели',
			],
		]);
	}

	public function updateGeneral(Request $request): RedirectResponse
	{
		$data = $request->validate([
			'support_email' => ['nullable', 'email', 'max:255'],
			'support_phone' => ['nullable', 'string', 'max:50'],
			'support_whatsapp' => ['nullable', 'string', 'max:50', 'regex:/^(?:\D*\d){10,15}\D*$/'],
			'support_url' => ['nullable', 'url:http,https', 'max:255'],
		], [
			'support_whatsapp.regex' => 'Укажите номер WhatsApp полностью, например +7 700 123 45 67.',
		]);

		DB::transaction(function () use ($request, $data): void {
			$before = SaasSetting::query()->whereIn('key', SaasSetting::CONTACT_KEYS)->pluck('value', 'key')->all();
			foreach (SaasSetting::CONTACT_KEYS as $key) {
				SaasSetting::updateOrCreate(['key' => $key], ['value' => $data[$key] ?? null, 'updated_by' => $request->user()->id]);
			}
			ActivityLog::create([
				'user_id' => $request->user()->id,
				'action' => 'platform.settings.updated',
				'subject_type' => SaasSetting::class,
				'metadata' => ['group' => 'support_contacts', 'before' => $before, 'after' => $data],
				'ip_address' => $request->ip(),
				'user_agent' => $request->userAgent(),
				'created_at' => now(),
			]);
		});

		return back()->with('success', 'Контакты GarageOS обновлены.');
	}
}