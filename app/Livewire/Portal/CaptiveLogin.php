<?php

namespace App\Livewire\Portal;

use App\Services\Hotspot\Contracts\HotspotGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Login Captive Portal')]
class CaptiveLogin extends Component
{
    public string $username = '';

    public string $password = '';

    public ?string $clientIp = null;

    public ?string $clientMac = null;

    public ?string $redirectAfter = null;

    public ?string $errorMessage = null;

    public function mount(Request $request, HotspotGateway $gateway): void
    {
        $this->clientIp = $request->query('ip') ?: $request->ip();
        $this->clientMac = $request->query('mac');
        $this->redirectAfter = $request->query('link-orig');

        $existing = session('nadi_portal_session');
        if (is_array($existing) && isset($existing['session_id'], $existing['username'])) {
            $status = $gateway->getPortalSessionStatus((string) $existing['session_id'], (string) $existing['username']);
            if ($status !== null) {
                $this->redirectRoute('portal.status', navigate: false);
            } else {
                session()->forget('nadi_portal_session');
            }
        }
    }

    public function authenticate(HotspotGateway $gateway): void
    {
        $this->errorMessage = null;

        $validated = $this->validate([
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'max:64'],
        ]);

        $result = $gateway->authenticatePortalUser(
            $validated['username'],
            $validated['password'],
            $this->clientIp,
            $this->clientMac,
        );

        if (! $result['success'] || $result['session'] === null) {
            $this->errorMessage = $result['message'];

            return;
        }

        session([
            'nadi_portal_session' => [
                'session_id' => $result['session']['session_id'],
                'username' => $result['session']['username'],
                'link_orig' => $this->redirectAfter,
            ],
        ]);

        $this->redirectRoute('portal.status');
    }

    public function fillDemo(string $username, string $password): void
    {
        $this->username = $username;
        $this->password = $password;
        $this->errorMessage = null;
    }

    public function render(HotspotGateway $gateway): View
    {
        return view('livewire.portal.captive-login', [
            'isMock' => $gateway->isMock(),
            'driver' => $gateway->driverName(),
            'isConfigured' => $gateway->isConfigured(),
        ]);
    }
}
