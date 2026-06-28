                    @if(request()->is('admin*'))
                        <div class="px-4 text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">Admin Panel</div>
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-50 text-indigo-700 border border-indigo-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                            Overview
                        </a>
                        <a href="{{ route('admin.clients.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.clients.*') ? 'bg-blue-50 text-blue-700 border border-blue-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.clients.*') ? '' : 'group-hover:text-blue-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                            Clients
                        </a>
                        <a href="{{ route('admin.servers.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.servers.*') ? 'bg-purple-50 text-purple-700 border border-purple-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.servers.*') ? '' : 'group-hover:text-purple-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" /></svg>
                            Servers
                        </a>
                        <a href="{{ route('admin.domains.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.domains.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.domains.*') ? '' : 'group-hover:text-indigo-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>
                            Domains
                        </a>
                        <a href="{{ route('admin.tld-pricing.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.tld-pricing.*') ? 'bg-cyan-50 text-cyan-700 border border-cyan-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.tld-pricing.*') ? '' : 'group-hover:text-cyan-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            TLD Pricing
                        </a>
                        <a href="{{ route('admin.invoices.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.invoices.*') ? 'bg-emerald-50 text-emerald-700 border border-emerald-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.invoices.*') ? '' : 'group-hover:text-emerald-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                            Invoices
                        </a>
                        <a href="{{ route('admin.tickets.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.tickets.*') ? 'bg-rose-50 text-rose-700 border border-rose-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.tickets.*') ? '' : 'group-hover:text-rose-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                            Tickets
                        </a>
                        <a href="{{ route('admin.products.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.products.*') ? 'bg-amber-50 text-amber-700 border border-amber-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.products.*') ? '' : 'group-hover:text-amber-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                            Products
                        </a>
                        <a href="{{ route('admin.knowledgebase.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.knowledgebase.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.knowledgebase.*') ? '' : 'group-hover:text-indigo-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                            Knowledgebase
                        </a>
                        <a href="{{ route('admin.settings') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.settings') ? 'bg-slate-800 text-white border border-slate-700 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.settings') ? '' : 'group-hover:text-slate-800' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            Settings
                        </a>
                        <a href="{{ route('admin.email_templates.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.email_templates.*') ? 'bg-orange-50 text-orange-700 border border-orange-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.email_templates.*') ? '' : 'group-hover:text-orange-600' }} transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            Email Templates
                        </a>
                        <a href="{{ route('admin.ip_access.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.ip_access.*') ? 'bg-rose-50 text-rose-700 border border-rose-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.ip_access.*') ? '' : 'group-hover:text-rose-600' }} transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            IP Access Control
                        </a>
                        <a href="{{ route('admin.servers.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.servers.cphulk') ? 'bg-violet-50 text-violet-700 border border-violet-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}" title="Go to Servers, then click cPHulk on any cPanel server">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.servers.cphulk') ? '' : 'group-hover:text-violet-600' }} transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            cPHulk (Servers)
                        </a>
                        <a href="{{ route('admin.clients.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.clients.cphulk') ? 'bg-violet-50 text-violet-700 border border-violet-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}" title="Go to Clients, then click cPHulk IP Security on any client">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.clients.cphulk') ? '' : 'group-hover:text-violet-600' }} transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            cPHulk (Clients)
                        </a>
                        <a href="{{ route('admin.audits.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.audits.*') ? 'bg-cyan-50 text-cyan-700 border border-cyan-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.audits.*') ? '' : 'group-hover:text-cyan-600' }} transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            Activity Logs
                        </a>
                        <a href="{{ route('admin.reports.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('admin.reports.*') ? 'bg-lime-50 text-lime-700 border border-lime-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('admin.reports.*') ? '' : 'group-hover:text-lime-600' }} transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                            Reports
                        </a>
                    @else
                        <a href="{{ route('dashboard') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-700 border border-indigo-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                            Overview
                        </a>

                        <a href="{{ route('client.services.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('client.services.index') || request()->routeIs('client.services.show') ? 'bg-purple-50 text-purple-700 border border-purple-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('client.services.index') || request()->routeIs('client.services.show') ? '' : 'group-hover:text-purple-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" /></svg>
                            Services
                        </a>
                        <a href="{{ route('client.cphulk.overview') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('client.services.cphulk*') || request()->routeIs('client.cphulk.*') ? 'bg-violet-50 text-violet-700 border border-violet-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('client.services.cphulk*') || request()->routeIs('client.cphulk.*') ? '' : 'group-hover:text-violet-600' }} transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            IP Security
                        </a>
                        <a href="{{ route('client.domains.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('client.domains.*') ? 'bg-purple-50 text-purple-700 border border-purple-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('client.domains.*') ? '' : 'group-hover:text-purple-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>
                            Domains
                        </a>

                        <a href="{{ route('client.services.create') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('client.services.create') ? 'bg-sky-50 text-sky-700 border border-sky-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('client.services.create') ? '' : 'group-hover:text-sky-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            Store / Order
                        </a>

                        <a href="{{ route('client.invoices.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('client.invoices.*') ? 'bg-emerald-50 text-emerald-700 border border-emerald-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('client.invoices.*') ? '' : 'group-hover:text-emerald-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                            Billing
                        </a>

                        <a href="{{ route('client.tickets.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('client.tickets.*') ? 'bg-rose-50 text-rose-700 border border-rose-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('client.tickets.*') ? '' : 'group-hover:text-rose-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                            Support
                        </a>

                        <a href="{{ route('client.funds.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('client.funds.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('client.funds.*') ? '' : 'group-hover:text-indigo-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Add Funds
                        </a>

                        @if(!auth()->user()->isSubAccount())
                        <a href="{{ route('client.sub-accounts.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('client.sub-accounts.*') ? 'bg-sky-50 text-sky-700 border border-sky-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('client.sub-accounts.*') ? '' : 'group-hover:text-sky-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                            Team Management
                        </a>
                        
                        <a href="{{ route('client.affiliates.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('client.affiliates.*') ? 'bg-emerald-50 text-emerald-700 border border-emerald-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('client.affiliates.*') ? '' : 'group-hover:text-emerald-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Affiliates
                        </a>
                        @endif

                        <a href="{{ route('client.knowledgebase.index') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('client.knowledgebase.*') ? 'bg-purple-50 text-purple-700 border border-purple-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('client.knowledgebase.*') ? '' : 'group-hover:text-purple-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                            Knowledgebase
                        </a>

                        <a href="{{ route('profile.edit') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group {{ request()->routeIs('profile.*') ? 'bg-amber-50 text-amber-700 border border-amber-100 font-semibold shadow-sm' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 {{ request()->routeIs('profile.*') ? '' : 'group-hover:text-amber-600' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                            Account Security
                        </a>
                        @if(auth()->check() && auth()->user()->hasRole(['super-admin', 'admin']))
                        <div class="px-4 text-xs font-bold text-slate-400 uppercase tracking-wider mb-4 mt-8">Admin Access</div>
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group text-slate-500 font-medium hover:text-slate-900 hover:bg-slate-50">
                            <svg class="w-5 h-5 mr-3 group-hover:text-slate-900 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            Admin Panel
                        </a>
                        @endif
                    @endif
