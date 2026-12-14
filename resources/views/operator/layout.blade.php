<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Operator Portal' }} · Digital Cafe Online</title>
    <link rel="icon" type="image/png" href="{{ asset('images/service_hub_logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js" defer></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="min-h-screen bg-saas-bg text-saas-navy antialiased">

    <nav class="bg-saas-surface border-b border-saas-border sticky top-0 z-40 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="{{ route('operator.dashboard') }}" class="flex items-center gap-2 text-saas-navy font-bold text-lg">
                        <i data-lucide="hands" class="w-5 h-5 text-saas-orange-text"></i>
                        <span>Operator Portal</span>
                    </a>
                </div>
                <div class="flex items-center gap-4">
                    <a href="{{ route('operator.dashboard') }}" class="px-3 py-2 text-sm font-medium text-saas-navy-muted hover:bg-saas-bg rounded-lg">Dashboard</a>
                    <a href="{{ route('operator.tasks') }}" class="px-3 py-2 text-sm font-medium text-saas-navy-muted hover:bg-saas-bg rounded-lg">Available Tasks</a>
                    <form method="POST" action="{{ route('operator.logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="px-3 py-2 text-sm font-medium text-saas-danger hover:bg-saas-danger/10 rounded-lg">Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if(session('success'))
            <div class="mb-4 bg-saas-success/10 border border-saas-success/30 text-saas-success px-4 py-3 rounded-lg relative" role="alert">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-saas-danger/10 border border-saas-danger/30 text-saas-danger px-4 py-3 rounded-lg relative" role="alert">
                {{ session('error') }}
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="bg-saas-surface border-t border-saas-border mt-12 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-saas-slate text-sm">
            Digital Cafe Online Operator Portal &copy; 2026
        </div>
    </footer>

</body>
</html>