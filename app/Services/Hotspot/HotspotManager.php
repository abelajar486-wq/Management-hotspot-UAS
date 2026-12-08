<?php

namespace App\Services\Hotspot;

use App\Services\Hotspot\Contracts\HotspotGateway;

class HotspotManager
{
    public function gateway(): HotspotGateway
    {
        return match (config('hotspot.driver', 'mock')) {
            'mikrotik' => app(MikrotikHotspotGateway::class),
            default => app(MockHotspotGateway::class),
        };
    }
}
