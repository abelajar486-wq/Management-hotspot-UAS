<?php

namespace App\Livewire\Admin;

use App\Models\HotspotAccount;
use App\Services\Hotspot\Contracts\HotspotGateway;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class DashboardOverview extends Component
{
    public bool $autoRefresh = false;

    public ?string $statusNotice = null;

    public function refreshState(): void
    {
        $this->statusNotice = 'State ringkasan diperbarui pada '.now()->format('H:i:s').'.';
    }

    public function toggleAutoRefresh(): void
    {
        $this->autoRefresh = ! $this->autoRefresh;
    }

    public function render(HotspotGateway $gateway): View
    {
        $summary = $gateway->getDashboardSummary();
        $recentSessions = array_slice($gateway->getActiveSessions(), 0, 5);

        $expiringAccounts = HotspotAccount::query()
            ->where('is_active', true)
            ->orderBy('expires_at')
            ->get()
            ->filter(fn (HotspotAccount $account): bool => in_array($account->statusKey(), ['expiring', 'expired'], true))
            ->take(4)
            ->values();

        return view('livewire.admin.dashboard-overview', [
            'summary' => $summary,
            'recentSessions' => $recentSessions,
            'expiringAccounts' => $expiringAccounts,
        ]);
    }
}
