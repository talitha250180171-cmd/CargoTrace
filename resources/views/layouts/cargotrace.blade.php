<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CargoTrace')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 text-slate-800 min-h-screen">

    <nav class="bg-slate-900 text-white">
        <div class="max-w-7xl mx-auto px-6 py-4 flex flex-wrap justify-between items-center gap-4">
            <a href="{{ route('dashboard') }}" class="text-xl font-bold">CargoTrace</a>

            <div class="flex flex-wrap items-center gap-4 text-sm">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-300">Dashboard</a>
                <a href="{{ route('shipments.index') }}" class="hover:text-blue-300">Shipments</a>
                <a href="{{ route('notifications.index') }}" class="hover:text-blue-300">Notifications</a>

                @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                    <a href="{{ route('carriers.index') }}" class="hover:text-blue-300">Carriers</a>
                    <a href="{{ route('locations.index') }}" class="hover:text-blue-300">Locations</a>
                @endif

                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.users.index') }}" class="hover:text-blue-300">Users</a>
                    <a href="{{ route('admin.audit-logs.index') }}" class="hover:text-blue-300">Audit Logs</a>
                @endif
            </div>

            <div class="flex items-center gap-3 text-sm">
                <span>{{ auth()->user()->name }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-red-600 hover:bg-red-700 px-3 py-2 rounded">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-6 py-8">

        @if(session('success'))
            <div class="bg-green-100 text-green-800 p-3 rounded mb-5">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="bg-red-100 text-red-800 p-4 rounded mb-5">
                <strong>Periksa kembali data yang dimasukkan:</strong>
                <ul class="list-disc ml-5 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')

    </main>

    <footer class="text-center text-sm text-slate-500 py-6">
        CargoTrace &copy; {{ date('Y') }}
    </footer>

</body>
</html>
