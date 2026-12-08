<?php

namespace App\Livewire\Admin;

use App\Services\Hotspot\Contracts\HotspotGateway;
use App\Services\Hotspot\MockHotspotGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pemantauan Sesi Aktif')]
class ActiveSessions extends Component
{
    public string $search = '';

    public string $statusFilter = 'all';

    public string $profileFilter = 'all';

    public bool $autoRefresh = false;

    public ?string $confirmingSessionId = null;

    public ?string $confirmingUsername = null;

    public ?string $confirmingIp = null;

    public ?string $flashMessage = null;

    public string $flashVariant = 'success';

    public function promptKick(string $sessionId, string $username, string $ipAddress): void
    {
        abort_unless(Auth::user()?->can('hotspot.sessions.kick'), 403);

        $this->confirmingSessionId = $sessionId;
        $this->confirmingUsername = $username;
        $this->confirmingIp = $ipAddress;
    }

    public function cancelKick(): void
    {
        $this->confirmingSessionId = null;
        $this->confirmingUsername = null;
        $this->confirmingIp = null;
    }

    public function confirmKick(HotspotGateway $gateway): void
    {
        abort_unless(Auth::user()?->can('hotspot.sessions.kick'), 403);

        if ($this->confirmingSessionId === null) {
            return;
        }

        $result = $gateway->kickSession($this->confirmingSessionId, $this->confirmingUsername);

        $this->flashVariant = $result['success'] ? 'success' : 'error';
        $this->flashMessage = $result['message'];
        $this->cancelKick();
    }

    public function resetMockSimulation(HotspotGateway $gateway): void
    {
        abort_unless(Auth::user()?->can('hotspot.sessions.kick'), 403);

        if ($gateway instanceof MockHotspotGateway) {
            $gateway->resetMockSessions();
            $this->flashVariant = 'info';
            $this->flashMessage = 'Sesi simulasi mode pratinjau telah dimuat ulang.';
        }
    }

    public function toggleAutoRefresh(): void
    {
        $this->autoRefresh = ! $this->autoRefresh;
    }

    public function render(HotspotGateway $gateway): View
    {
        $summary = $gateway->getDashboardSummary();
        $allSessions = $gateway->getActiveSessions();

        $profiles = collect($allSessions)
            ->pluck('profile')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $needle = mb_strtolower(trim($this->search));

        $sessions = array_values(array_filter($allSessions, function (array $session) use ($needle): bool {
            if ($this->statusFilter !== 'all' && ($session['status'] ?? '') !== $this->statusFilter) {
                return false;
            }

            if ($this->profileFilter !== 'all' && ($session['profile'] ?? '') !== $this->profileFilter) {
                return false;
            }

            if ($needle !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $session['username'] ?? '',
                    $session['ip_address'] ?? '',
                    $session['mac_address'] ?? '',
                    $session['profile'] ?? '',
                ]));

                return str_contains($haystack, $needle);
            }

            return true;
        }));

        return view('livewire.admin.active-sessions', [
            'summary' => $summary,
            'sessions' => $sessions,
            'totalSessionsCount' => count($allSessions),
            'profiles' => $profiles,
        ]);
    }
}
