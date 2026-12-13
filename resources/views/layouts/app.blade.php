<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CAT CPNS & SKB PLP — Politeknik Negeri Samarinda')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @unless(View::hasSection('hide_navbar'))
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold tracking-wider text-white shadow-sm">
                        CAT
                    </div>
                    <div>
                        <div class="text-sm font-bold text-slate-900 sm:text-base">
                            Simulasi CAT CPNS &amp; SKB PLP
                        </div>
                        <div class="text-xs text-slate-500">
                            Formasi PLP Ahli Pertama · Kemendiktisaintek (Politeknik Negeri Samarinda)
                        </div>
                    </div>
                </a>

                <nav class="flex items-center gap-2 sm:gap-3">
                    <a href="{{ route('dashboard') }}"
                       class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Beranda Ujian
                    </a>
                    <a href="{{ route('questions.import.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('questions.import.*') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Bank Soal &amp; Impor JSON
                    </a>
                </nav>
            </div>
        </header>
    @endunless

    <main>
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
