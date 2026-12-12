<?php

namespace App\Http\Controllers;

use App\Support\PixKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('settings.edit', [
            'user' => $user,
            'webhookUrl' => route('webhooks.pix', $user->webhook_token),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'merchant_name' => ['required', 'string', 'max:25'],
            'merchant_city' => ['required', 'string', 'max:15'],
            'pix_key' => ['nullable', 'string', 'max:77'],
            'merchant_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:512'],
        ]);

        $rawKey = trim((string) ($data['pix_key'] ?? ''));
        $normalizedKey = null;
        if ($rawKey !== '') {
            $normalizedKey = PixKey::normalize($rawKey);
            if ($normalizedKey === null) {
                throw ValidationException::withMessages([
                    'pix_key' => 'Chave Pix inválida. Use CPF, CNPJ, e-mail, telefone (+55...) ou chave aleatória.',
                ]);
            }
        }

        $updates = [
            'merchant_name' => trim($data['merchant_name']),
            'merchant_city' => trim($data['merchant_city']),
            'pix_key' => $normalizedKey,
        ];
        if ($request->hasFile('merchant_logo')) {
            $file = $request->file('merchant_logo');
            $updates['merchant_logo'] = 'data:'.$file->getMimeType().';base64,'.base64_encode((string) file_get_contents($file->getRealPath()));
        }
        $request->user()->update($updates);

        return back()->with('toast', 'Dados do recebedor salvos. Valem para as próximas fichas.');
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
        ], [], ['name' => 'nome']);
        $user->update(['name' => trim($data['name']), 'email' => strtolower(trim($data['email']))]);

        return back()->with('toast', 'Dados da conta salvos.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers(), 'different:current_password'],
        ], [
            'current_password.current_password' => 'A senha atual não confere.',
            'password.different' => 'A nova senha precisa ser diferente da atual.',
        ]);
        $request->user()->forceFill(['password' => $request->input('password'), 'remember_token' => Str::random(60)])->save();
        Auth::logoutOtherDevices($request->input('password'));

        return back()->with('toast', 'Senha alterada. Os outros aparelhos foram desconectados.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']], ['current_password.current_password' => 'A senha não confere.']);
        $user = $request->user();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $user->delete();

        return redirect()->route('landing')->with('toast', 'Conta apagada. Seus dados foram removidos.');
    }

    public function rotateWebhook(Request $request): RedirectResponse
    {
        $request->user()->update([
            'webhook_token' => Str::random(32),
            'webhook_secret' => Str::random(48),
        ]);

        return back()->with('toast', 'Endereço e segredo do webhook renovados. Atualize o emissor dos avisos.');
    }
}
