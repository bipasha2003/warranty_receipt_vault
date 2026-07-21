{{-- Top navigation bar --}}
<nav class="bg-white border-b border-surface-200" x-data="{ mobileOpen: false }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            {{-- Brand --}}
            <div class="flex items-center gap-8">
                <a href="{{ url('/dashboard') }}" class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-accent-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15a2.25 2.25 0 0 1 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
                    </svg>
                    <span class="text-base font-semibold text-surface-900">Receipt Vault</span>
                </a>

                {{-- Desktop nav links --}}
                <div class="hidden md:flex items-center gap-1">
                    <a href="{{ url('/dashboard') }}"
                       class="px-3 py-2 rounded-md text-sm font-medium {{ request()->is('dashboard') ? 'text-accent-700 bg-accent-50' : 'text-surface-600 hover:text-surface-900 hover:bg-surface-50' }} transition-colors">
                        Dashboard
                    </a>
                    <a href="{{ url('/receipts') }}"
                       class="px-3 py-2 rounded-md text-sm font-medium {{ request()->is('receipts*') ? 'text-accent-700 bg-accent-50' : 'text-surface-600 hover:text-surface-900 hover:bg-surface-50' }} transition-colors">
                        Receipts
                    </a>
                    <a href="{{ url('/warranties') }}"
                       class="px-3 py-2 rounded-md text-sm font-medium {{ request()->is('warranties*') ? 'text-accent-700 bg-accent-50' : 'text-surface-600 hover:text-surface-900 hover:bg-surface-50' }} transition-colors">
                        Warranties
                    </a>
                </div>
            </div>

            {{-- Right side --}}
            <div class="hidden md:flex items-center gap-4">
                <span class="text-sm text-surface-500">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-surface-500 hover:text-surface-700 transition-colors">
                        Sign out
                    </button>
                </form>
            </div>

            {{-- Mobile hamburger --}}
            <button
                type="button"
                class="md:hidden p-2 rounded-md text-surface-500 hover:text-surface-700 hover:bg-surface-100"
                x-on:click="mobileOpen = !mobileOpen"
                aria-label="Toggle navigation"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path x-show="!mobileOpen" stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    <path x-show="mobileOpen" stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" x-cloak />
                </svg>
            </button>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div x-show="mobileOpen" x-cloak class="md:hidden border-t border-surface-200">
        <div class="px-4 py-3 space-y-1">
            <a href="{{ url('/dashboard') }}" class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->is('dashboard') ? 'text-accent-700 bg-accent-50' : 'text-surface-600' }}">Dashboard</a>
            <a href="{{ url('/receipts') }}" class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->is('receipts*') ? 'text-accent-700 bg-accent-50' : 'text-surface-600' }}">Receipts</a>
            <a href="{{ url('/warranties') }}" class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->is('warranties*') ? 'text-accent-700 bg-accent-50' : 'text-surface-600' }}">Warranties</a>
        </div>
        <div class="border-t border-surface-200 px-4 py-3 flex items-center justify-between">
            <span class="text-sm text-surface-500">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm text-surface-500 hover:text-surface-700">Sign out</button>
            </form>
        </div>
    </div>
</nav>
