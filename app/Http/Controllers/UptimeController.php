<?php

namespace App\Http\Controllers;

use App\Models\ClientWebsite;
use App\Models\WebsiteIncident;
use App\Services\Renewal\UptimeMonitor;

/**
 * Dashboard uptime & SSL (REN-07).
 */
class UptimeController extends Controller
{
    public function index()
    {
        $websites = ClientWebsite::where('status', 'active')
            ->with('client:id,company_name')
            ->orderByRaw("case last_check_status when 'down' then 0 when 'error' then 1 when 'slow' then 2 else 3 end")
            ->orderBy('domain')
            ->get();

        $incidents = WebsiteIncident::with('website:id,domain')->latest('started_at')->limit(30)->get();

        return view('renewal.uptime', compact('websites', 'incidents'));
    }

    public function check(ClientWebsite $website, UptimeMonitor $monitor)
    {
        $status = $monitor->record($website, $monitor->probe($website->url));

        return back()->with($status === 'up' || $status === 'slow' ? 'success' : 'error',
            "{$website->domain}: " . $website->fresh()->uptimeBadge()['label'] . ($website->fresh()->last_check_error ? ' — ' . $website->fresh()->last_check_error : '') . '.');
    }
}
