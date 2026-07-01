<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\UptimeMonitor;
use Illuminate\Support\Facades\Http;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

class CheckUptimeMonitors extends Command
{
    protected $signature = 'uptime:check';
    protected $description = 'Pings all active uptime monitors and alerts users if sites go offline.';

    public function handle(NotificationService $notificationService)
    {
        $this->info('Starting uptime checks...');
        $monitors = UptimeMonitor::with('service.user')->where('status', '!=', 'paused')->lazyById(100);

        foreach ($monitors as $monitor) {
            try {
                $response = Http::timeout(5)->get($monitor->url);
                $status = $response->status();

                // If it was down but is now up
                if ($status >= 200 && $status < 400) {
                    if ($monitor->status === 'down') {
                        $monitor->update(['status' => 'up', 'last_status_code' => $status, 'last_checked_at' => now()]);
                        
                        // Send Recovery Alert
                        if ($monitor->service->user->phone) {
                            $notificationService->sendWhatsApp(
                                $monitor->service->user->phone, 
                                "✅ Recovery Alert: Your website {$monitor->url} is back online!"
                            );
                        }
                        Log::info("Uptime Recovery: {$monitor->url} is back UP.");
                    } else {
                        $monitor->update(['last_status_code' => $status, 'last_checked_at' => now()]);
                    }
                } else {
                    // It's down
                    if ($monitor->status === 'up') {
                        $monitor->update(['status' => 'down', 'last_status_code' => $status, 'last_checked_at' => now()]);
                        
                        // Send Down Alert
                        if ($monitor->service->user->phone) {
                            $notificationService->sendWhatsApp(
                                $monitor->service->user->phone, 
                                "❌ DOWNTIME ALERT: Your website {$monitor->url} is offline (Status: {$status})."
                            );
                        }
                        Log::warning("Uptime Alert: {$monitor->url} is DOWN (Status: {$status}).");
                    } else {
                        $monitor->update(['last_status_code' => $status, 'last_checked_at' => now()]);
                    }
                }

            } catch (\Exception $e) {
                if ($monitor->status === 'up') {
                    $monitor->update(['status' => 'down', 'last_status_code' => 0, 'last_checked_at' => now()]);
                    
                    // Send Down Alert
                    if ($monitor->service->user->phone) {
                        $notificationService->sendWhatsApp(
                            $monitor->service->user->phone, 
                            "❌ DOWNTIME ALERT: Your website {$monitor->url} is unreachable!"
                        );
                    }
                    Log::error("Uptime Alert: {$monitor->url} is Unreachable.");
                } else {
                    $monitor->update(['last_status_code' => 0, 'last_checked_at' => now()]);
                }
            }
        }

        $this->info('Uptime checks completed.');
    }
}
