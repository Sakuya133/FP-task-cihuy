{{-- link menu, dipakai di navbar desktop dan mobile --}}
@php
    $baseClasses = "block rounded-md px-3 py-2 text-sm font-medium";
    $activeClasses = "bg-green-600 text-white";
    $defaultClasses = "text-gray-50 hover:bg-green-500 hover:text-white";
@endphp

<a href="{{ route('dashboard') }}" class="{{ $baseClasses }} {{ Request::routeIs('dashboard') ? $activeClasses : $defaultClasses }}">Dashboard</a>
<a href="{{ route('tasks.index') }}" class="{{ $baseClasses }} {{ Request::routeIs('tasks.*') ? $activeClasses : $defaultClasses }}">Task</a>

{{-- menu khusus admin --}}
@if(auth()->user()->role == 'admin')
    <a href="{{ route('categories.index') }}" class="{{ $baseClasses }} {{ Request::routeIs('categories.*') ? $activeClasses : $defaultClasses }}">Categories</a>
    <a href="{{ route('users.index') }}" class="{{ $baseClasses }} {{ Request::routeIs('users.*') ? $activeClasses : $defaultClasses }}">Users</a>
@endif
