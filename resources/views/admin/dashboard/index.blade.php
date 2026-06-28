<x-app-layout>
    <x-slot name="header">
        Dashboard
    </x-slot>

    <!-- Top Notification Bar -->
    <div class="-mx-4 sm:-mx-8 -mt-4 sm:-mt-8 mb-6 py-2 px-4 text-center text-sm font-bold shadow-sm" style="background-color: #334155; color: white;">
        <span style="color: #fbbf24;">{{ $stats['pending_orders'] }}</span> Pending Orders | 
        <span style="color: #fbbf24;">{{ $stats['pending_invoices'] ?? 0 }}</span> Overdue Invoices | 
        <span style="color: #fbbf24;">{{ $stats['open_tickets'] }}</span> Ticket(s) Awaiting Reply
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        
        <!-- 4 Top Status Widgets -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Pending Orders -->
            <div class="bg-emerald-500 rounded text-white p-4 flex items-center shadow">
                <div class="text-4xl mr-4 opacity-80">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
                <div>
                    <div class="text-3xl font-normal leading-none">{{ $stats['pending_orders'] }}</div>
                    <div class="text-xs uppercase tracking-wide opacity-90 mt-1 font-bold">Pending Orders</div>
                </div>
            </div>

            <!-- Tickets Waiting -->
            <div class="bg-rose-500 rounded text-white p-4 flex items-center shadow">
                <div class="text-4xl mr-4 opacity-80">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                </div>
                <div>
                    <div class="text-3xl font-normal leading-none">{{ $stats['open_tickets'] }}</div>
                    <div class="text-xs uppercase tracking-wide opacity-90 mt-1 font-bold">Tickets Waiting</div>
                </div>
            </div>

            <!-- Pending Cancellations -->
            <div class="bg-amber-500 rounded text-white p-4 flex items-center shadow">
                <div class="text-4xl mr-4 opacity-80">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                </div>
                <div>
                    <div class="text-3xl font-normal leading-none">{{ $stats['pending_cancellations'] }}</div>
                    <div class="text-xs uppercase tracking-wide opacity-90 mt-1 font-bold">Pending Cancellations</div>
                </div>
            </div>

            <!-- Pending Module Actions -->
            <div class="bg-sky-400 rounded text-white p-4 flex items-center shadow">
                <div class="text-4xl mr-4 opacity-80">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <div>
                    <div class="text-3xl font-normal leading-none">{{ $stats['pending_module_actions'] }}</div>
                    <div class="text-xs uppercase tracking-wide opacity-90 mt-1 font-bold">Pending Module Actions</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- System Overview (Chart) -->
            <div class="lg:col-span-2 bg-white border border-slate-200 shadow-sm">
                <div class="px-4 py-3 border-b border-slate-100 flex justify-between items-center text-sm font-bold text-slate-700">
                    <span class="text-sky-600">System Overview</span>
                    <div class="flex space-x-2">
                        <button class="px-2 py-1 bg-slate-100 border border-slate-200 text-xs rounded hover:bg-slate-200">Today</button>
                        <button class="px-2 py-1 bg-slate-100 border border-slate-200 text-xs rounded hover:bg-slate-200">This Month</button>
                        <button class="px-2 py-1 bg-white border border-slate-300 text-xs rounded shadow-sm">This Year</button>
                    </div>
                </div>
                <div class="p-4" style="height: 350px;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Automation Overview -->
            <div class="bg-white border border-slate-200 shadow-sm flex flex-col">
                <div class="px-4 py-3 border-b border-slate-100 text-sm font-bold text-sky-600">
                    Automation Overview
                </div>
                <div class="p-4 grid grid-cols-2 gap-4 text-center text-sm flex-1 content-start">
                    
                    <div class="mb-4">
                        <div class="text-slate-400 mb-1">
                            <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        </div>
                        <div class="text-slate-500 font-bold mb-1">Invoices Created</div>
                        <div class="text-2xl text-sky-400">0</div>
                    </div>

                    <div class="mb-4">
                        <div class="text-slate-400 mb-1">
                            <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        </div>
                        <div class="text-slate-500 font-bold mb-1">Credit Card Captures</div>
                        <div class="text-2xl text-emerald-400">0</div>
                    </div>

                    <div class="mb-4">
                        <div class="text-slate-400 mb-1">
                            <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        </div>
                        <div class="text-slate-500 font-bold mb-1">Overdue Suspensions</div>
                        <div class="text-2xl text-amber-400">0</div>
                    </div>

                    <div class="mb-4">
                        <div class="text-slate-400 mb-1">
                            <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7"></path></svg>
                        </div>
                        <div class="text-slate-500 font-bold mb-1">Inactive Tickets Closed</div>
                        <div class="text-2xl text-rose-400">0</div>
                    </div>

                    <div class="mb-4">
                        <div class="text-slate-400 mb-1">
                            <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                        </div>
                        <div class="text-slate-500 font-bold mb-1">Overdue Reminders</div>
                        <div class="text-2xl text-slate-400">0</div>
                    </div>

                    <div class="mb-4">
                        <div class="text-slate-400 mb-1">
                            <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <div class="text-slate-500 font-bold mb-1">Cancellations Processed</div>
                        <div class="text-2xl text-slate-400">0</div>
                    </div>

                </div>
                <div class="border-t border-slate-100 bg-slate-50 px-4 py-2 text-xs text-slate-500 flex justify-between items-center">
                    <span><i class="fas fa-check-circle text-emerald-500 mr-1"></i> Last Automation Run: Never <span class="bg-rose-500 text-white px-1 ml-1 rounded text-[10px] font-bold">NEEDS ATTENTION</span></span>
                </div>
            </div>
        </div>

        <!-- Lower Section -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Support Tickets -->
            <div class="bg-white border border-slate-200 shadow-sm">
                <div class="px-4 py-3 border-b border-slate-100 text-sm font-bold text-sky-600">
                    Support
                </div>
                <div class="p-0 overflow-x-auto h-[250px] overflow-y-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recent_tickets as $ticket)
                            <tr class="hover:bg-slate-50 transition-colors cursor-pointer" onclick="window.location='{{ route('admin.tickets.show', $ticket) }}'">
                                <td class="px-4 py-3 font-bold text-sky-600">
                                    {{ $ticket->subject }}
                                </td>
                                <td class="px-4 py-3 text-right text-xs text-slate-400">
                                    {{ $ticket->created_at->diffForHumans() }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" class="px-4 py-6 text-center text-slate-500">No tickets found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- To-Do List -->
            <div class="bg-white border border-slate-200 shadow-sm">
                <div class="px-4 py-3 border-b border-slate-100 text-sm font-bold text-sky-600 flex justify-between items-center">
                    <span>To-Do List</span>
                    <button class="text-xs text-sky-500 hover:text-sky-700 font-bold"><i class="fas fa-plus"></i> Add</button>
                </div>
                <div class="p-0 overflow-x-auto h-[250px] overflow-y-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <tbody class="divide-y divide-slate-100">
                            <tr class="hover:bg-slate-50 transition-colors cursor-pointer">
                                <td class="px-4 py-3">
                                    <span class="font-bold text-slate-800">Review Pending Orders</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700">In Progress</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-slate-50 transition-colors cursor-pointer">
                                <td class="px-4 py-3">
                                    <span class="font-bold text-slate-800">Update WHM Server IP</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700">Pending</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-slate-50 transition-colors cursor-pointer">
                                <td class="px-4 py-3">
                                    <span class="font-bold text-slate-800 text-slate-400 line-through">Configure Cron Jobs</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700">Completed</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white border border-slate-200 shadow-sm">
                <div class="px-4 py-3 border-b border-slate-100 text-sm font-bold text-sky-600">
                    Activity
                </div>
                <div class="p-0 overflow-x-auto h-[250px] overflow-y-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recent_activities as $activity)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3">
                                    <span class="font-bold text-slate-800">{{ $activity->user ? $activity->user->name : 'System' }}</span>
                                    {{ $activity->event }} {{ class_basename($activity->auditable_type) }} #{{ $activity->auditable_id }}
                                </td>
                                <td class="px-4 py-3 text-right text-xs text-slate-400">
                                    {{ $activity->created_at->diffForHumans() }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" class="px-4 py-6 text-center text-slate-500">No recent activity.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('revenueChart').getContext('2d');
            
            // Just placeholder data if not available
            let revenueData = @json($revenueData);
            if(!revenueData) {
                revenueData = {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    data: [2, 5, 3, 6, 4, 8, 5, 9, 7, 10, 8, 12]
                };
            }

            // Create gradient for "New Orders" style (Green like WHMCS)
            let gradientGreen = ctx.createLinearGradient(0, 0, 0, 300);
            gradientGreen.addColorStop(0, 'rgba(129, 200, 104, 0.5)'); // WHMCS green
            gradientGreen.addColorStop(1, 'rgba(129, 200, 104, 0.0)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: revenueData.labels,
                    datasets: [{
                        label: 'Revenue',
                        data: revenueData.data,
                        borderColor: '#81c868', // WHMCS Green
                        backgroundColor: gradientGreen,
                        borderWidth: 2,
                        pointBackgroundColor: '#81c868',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: '#f1f5f9',
                                drawBorder: false,
                            }
                        },
                        x: {
                            grid: {
                                display: false,
                                drawBorder: false,
                            }
                        }
                    }
                }
            });
        });
    </script>
</x-app-layout>
