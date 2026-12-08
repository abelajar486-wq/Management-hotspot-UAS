<?php

namespace App\Livewire\Portal;

use App\Services\Hotspot\Contracts\HotspotGateway;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Status Koneksi Hotspot')]
class HotspotStatus extends Component
{
    public ?array $sessionData = null;

    public ?string $linkOrig = null;

    public function mount(HotspotGateway $gateway): void
    {
        $this->loadSession($gateway);
    }

    public function refreshStatus(HotspotGateway $gateway): void
    {
        $this->loadSession($gateway);
    }

    public function disconnect(HotspotGateway $gateway): void
    {
        $portalSession = session('nadi_portal_session');

        if (is_array($portalSession) && isset($portalSession['session_id'])) {
            $gateway->disconnectPortalSession((string) $portalSession['session_id']);
        }

        session()->forget('nadi_portal_session');
        session()->flash('portal_notice', 'Koneksi hotspot Anda telah diputus dengan aman.');

        $this->redirectRoute('portal.login');
    }

    public function render(HotspotGateway $gateway): View
    {
        return view('livewire.portal.hotspot-status', [
            'isMock' => $gateway->isMock(),
            'driver' => $gateway->driverName(),
        ]);
    }

    private function loadSession(HotspotGateway $gateway): void
    {
        $portalSession = session('nadi_portal_session');

        if (! is_array($portalSession) || ! isset($portalSession['session_id'], $portalSession['username'])) {
            $this->redirectRoute('portal.login');

            return;
        }

        $status = $gateway->getPortalSessionStatus(
            (string) $portalSession['session_id'],
            (string) $portalSession['username']
        );

        if ($status === null) {
            session()->forget('nadi_portal_session');
            session()->flash('portal_notice', 'Sesi hotspot Anda telah berakhir atau diputus oleh administrator.');
            $this->redirectRoute('portal.login');

            return;
        }

        $this->sessionData = $status;
        $this->linkOrig = $portalSession['link_orig'] ?? null;
    }
}
