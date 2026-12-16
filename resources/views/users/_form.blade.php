{{-- isi form user, dipakai di create dan edit --}}
<div class="mb-4">
    <label class="block font-medium">Name</label>
    <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" class="border rounded w-full p-2" required>
</div>

<div class="mb-4">
    <label class="block font-medium">Email</label>
    <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" class="border rounded w-full p-2" required>
</div>

<div class="mb-4">
    <label class="block font-medium">Password</label>
    <input type="password" name="password" class="border rounded w-full p-2">
    @isset($user)
        <p class="text-sm text-gray-500">Leave blank to keep the current password.</p>
    @endisset
</div>

<div class="mb-4">
    <label class="block font-medium">Confirm Password</label>
    <input type="password" name="password_confirmation" class="border rounded w-full p-2">
</div>

<div class="mb-4">
    <label class="block font-medium">Role</label>
    <select name="role" class="border rounded w-full p-2">
        @foreach(['user', 'admin'] as $role)
            <option value="{{ $role }}" {{ old('role', $user->role ?? 'user') == $role ? 'selected' : '' }}>{{ ucfirst($role) }}</option>
        @endforeach
    </select>
</div>
