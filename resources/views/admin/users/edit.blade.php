@extends('layouts.lms')

@section('title', 'Edit User — ' . $managedUser->name)

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="inline-flex rounded-full bg-brand-100 px-3 py-0.5 text-[11px] font-bold tracking-wide text-brand-700 uppercase">
                User Account Settings
            </span>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Edit {{ $managedUser->name }}</h1>
        </div>
        <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 transition hover:border-brand-300 hover:text-brand-700">
            &larr; Back to User Management
        </a>
    </div>

    @if (session('user_error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-900">
            {{ session('user_error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            <p class="font-bold">Please fix the following:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
        <form action="{{ route('admin.users.update', $managedUser) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit-user-name" class="block text-xs font-bold text-slate-700">Full Name</label>
                <input
                    id="edit-user-name"
                    name="name"
                    type="text"
                    value="{{ old('name', $managedUser->name) }}"
                    required
                    class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                />
            </div>

            <div>
                <label for="edit-user-email" class="block text-xs font-bold text-slate-700">Email Address</label>
                <input
                    id="edit-user-email"
                    name="email"
                    type="email"
                    value="{{ old('email', $managedUser->email) }}"
                    required
                    class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                />
            </div>

            <div>
                <label for="edit-user-role" class="block text-xs font-bold text-slate-700">Role</label>
                <select
                    id="edit-user-role"
                    name="role"
                    class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-800 focus:border-brand-500 focus:outline-none"
                >
                    <option value="student" {{ old('role', $managedUser->role) === 'student' ? 'selected' : '' }}>Student (View Videos Only)</option>
                    <option value="admin" {{ old('role', $managedUser->role) === 'admin' ? 'selected' : '' }}>Admin (Upload Videos &amp; Manage Users)</option>
                </select>
            </div>

            <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
                <div>
                    <label for="edit-user-password" class="block text-xs font-bold text-slate-700">New Password (optional)</label>
                    <input
                        id="edit-user-password"
                        name="password"
                        type="password"
                        minlength="8"
                        placeholder="Leave blank to keep current"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                    />
                </div>
                <div>
                    <label for="edit-user-password-confirm" class="block text-xs font-bold text-slate-700">Confirm New Password</label>
                    <input
                        id="edit-user-password-confirm"
                        name="password_confirmation"
                        type="password"
                        minlength="8"
                        placeholder="Repeat new password"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                    />
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit" class="rounded-xl bg-brand-700 px-5 py-2 text-xs font-extrabold text-white transition hover:bg-brand-800">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
