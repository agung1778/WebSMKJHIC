<?php

namespace App\Http\Controllers;

use App\AI\LLM\GeminiClient;
use App\Models\AiSetting;
use Illuminate\Http\Request;

class AiSettingController extends Controller
{
    public function index()
    {
        $setting = AiSetting::current();
        $providers = AiSetting::availableProviders();

        return view('admin.ai.settings.index', compact('setting', 'providers'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'provider'           => 'required|in:gemini,groq,local',
            'api_key'            => 'nullable|string|max:255',
            'model'              => 'required|string|max:64',
            'is_enabled'         => 'nullable|boolean',
            'auto_learn_enabled' => 'nullable|boolean',
            'temperature'        => 'required|numeric|min:0.0|max:1.0',
            'max_tokens'         => 'required|integer|min:100|max:4000',
            'system_prompt'      => 'nullable|string',
            'disclaimer'         => 'nullable|string',
        ]);

        $setting = AiSetting::current();
        $setting->update([
            'provider'           => $validated['provider'],
            'api_key'            => isset($validated['api_key']) ? trim($validated['api_key']) : $setting->api_key,
            'model'              => $validated['model'],
            'is_enabled'         => $request->has('is_enabled'),
            'auto_learn_enabled' => $request->has('auto_learn_enabled'),
            'temperature'        => (float) $validated['temperature'],
            'max_tokens'         => (int) $validated['max_tokens'],
            'system_prompt'      => ! empty($validated['system_prompt']) ? trim($validated['system_prompt']) : null,
            'disclaimer'         => ! empty($validated['disclaimer']) ? trim($validated['disclaimer']) : null,
        ]);

        return redirect()->route('admin.ai.settings.index')
            ->with('success', 'Pengaturan AI berhasil diperbarui!');
    }

    /**
     * Endpoint AJAX untuk menguji koneksi API Key secara live.
     */
    public function testConnection(Request $request)
    {
        $provider = $request->input('provider', 'gemini');
        $apiKey = $request->input('api_key');
        $model = $request->input('model', 'gemini-1.5-flash');

        if (empty($apiKey) && $provider !== 'local') {
            $setting = AiSetting::current();
            $apiKey = $setting->api_key;
        }

        $client = new GeminiClient(
            apiKey: $apiKey,
            model: $model,
            provider: $provider
        );

        $result = $client->testConnection();

        return response()->json($result);
    }
}
