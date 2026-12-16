<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Task Manager')</title> 
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100">

    {{-- navbar --}}
    <nav class="bg-green-400 shadow-md">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between">
                <div class="flex items-center">
                    {{-- tombol hamburger, cuma muncul di mobile --}}
                    <button type="button" id="menuButton" aria-label="Open menu" aria-expanded="false" class="mr-3 text-white text-2xl sm:hidden">&#9776;</button>

                    <img src="https://tailwindcss.com/plus-assets/img/logos/mark.svg?color=white&shade=500" alt="Logo" class="h-8 w-auto" />

                    <div class="hidden sm:ml-6 sm:flex sm:space-x-4">
                        @include('partials.menu')
                    </div>
                </div>

                <div class="flex items-center">
                    <span class="hidden md:inline text-white text-sm mr-2">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-white bg-green-400 hover:bg-green-700 font-medium rounded-lg text-sm px-4 py-2">Logout</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- menu mobile --}}
        <div id="mobileMenu" class="hidden sm:hidden px-4 pb-3 space-y-1">
            @include('partials.menu')
        </div>
    </nav>

    <main class="max-w-7xl mx-auto p-4 sm:p-6">
        {{-- pesan sukses / error --}}
        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="alert">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>
    
</body>
</html>