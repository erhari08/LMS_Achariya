@extends('layouts.lms')

@section('title', 'User Management — Students & Admins')

@section('content')
<div class="space-y-8">
    {{-- Header & Summary KPIs --}}
    <section class="rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-indigo-900 p-6 text-white shadow-xl sm:p-8">
        <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <span class="inline-flex rounded-full bg-amber-400/20 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                    Admin Control Center
                </span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                    Student &amp; Admin User Management
                </h1>
                <p class="mt-2 max-w-2xl text-sm text-indigo-100/90">
                    Manage student learners and administrators. Only <strong>Admin</strong> accounts can upload or transcode videos and manage users; <strong>Students</strong> have view-only access to lesson streams.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('home') }}#video-library" class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-4 py-2 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300">
                        Go to Video Uploader &rarr;
                    </a>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/20">
                        &larr; Back to Dashboard
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3 lg:col-span-5">
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                    <p class="text-[11px] font-semibold text-indigo-200 uppercase">Total Users</p>
                    <p class="mt-1 text-2xl font-extrabold text-white">{{ $counts['total'] }}</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                    <p class="text-[11px] font-semibold text-indigo-200 uppercase">Admins</p>
                    <p class="mt-1 text-2xl font-extrabold text-amber-300">{{ $counts['admins'] }}</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                    <p class="text-[11px] font-semibold text-indigo-200 uppercase">Students</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-300">{{ $counts['students'] }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Alerts --}}
    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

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

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Users Directory Table --}}
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900">Registered Accounts</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Promote, demote, edit, or remove student and admin users.</p>
                </div>

                <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2">
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search name or email..."
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-900 focus:border-brand-500 focus:bg-white focus:outline-none"
                    />
                    <select name="role" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 focus:border-brand-500 focus:outline-none">
                        <option value="all" {{ $roleFilter === 'all' ? 'selected' : '' }}>All Roles</option>
                        <option value="admin" {{ $roleFilter === 'admin' ? 'selected' : '' }}>Admins Only</option>
                        <option value="student" {{ $roleFilter === 'student' ? 'selected' : '' }}>Students Only</option>
                    </select>
                    <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white transition hover:bg-slate-800">
                        Filter
                    </button>
                </form>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                            <th class="py-2.5 pr-3">User</th>
                            <th class="py-2.5 px-3">Role</th>
                            <th class="py-2.5 px-3">Permissions</th>
                            <th class="py-2.5 px-3">Joined</th>
                            <th class="py-2.5 pl-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $managedUser)
                            @php
                                $isSelf = $managedUser->is(Auth::user());
                            @endphp
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[11px] font-extrabold {{ $managedUser->isAdmin() ? 'bg-amber-100 text-amber-900' : 'bg-brand-100 text-brand-800' }}">
                                            {{ strtoupper(mb_substr($managedUser->name, 0, 1)) }}
                                        </span>
                                        <div>
                                            <p class="font-bold text-slate-900">
                                                {{ $managedUser->name }}
                                                @if ($isSelf)
                                                    <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-600">You</span>
                                                @endif
                                            </p>
                                            <p class="text-[11px] text-slate-500">{{ $managedUser->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    @if ($managedUser->isAdmin())
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">
                                            Admin
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                                            Student
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-[11px] text-slate-600">
                                    {{ $managedUser->isAdmin() ? 'Upload, Transcode & Manage Users' : 'View Videos Only' }}
                                </td>
                                <td class="py-3 px-3 text-[11px] text-slate-500">
                                    {{ $managedUser->created_at?->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="py-3 pl-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @if (! $isSelf)
                                            <form action="{{ route('admin.users.role', $managedUser) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="role" value="{{ $managedUser->isAdmin() ? 'student' : 'admin' }}">
                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800"
                                                >
                                                    {{ $managedUser->isAdmin() ? 'Make Student' : 'Make Admin' }}
                                                </button>
                                            </form>
                                        @endif

                                        <a
                                            href="{{ route('admin.users.edit', $managedUser) }}"
                                            class="rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1 text-[11px] font-bold text-brand-700 transition hover:bg-brand-700 hover:text-white"
                                        >
                                            Edit
                                        </a>

                                        @if (! $isSelf)
                                            <form
                                                action="{{ route('admin.users.destroy', $managedUser) }}"
                                                method="POST"
                                                class="inline"
                                                onsubmit="return confirm('Delete account for {{ addslashes($managedUser->name) }}?');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 transition hover:bg-rose-600 hover:text-white"
                                                >
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-xs text-slate-500">
                                    No users matched your filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="mt-4 border-t border-slate-100 pt-4">
                    {{ $users->links() }}
                </div>
            @endif
        </section>

        {{-- Create Student / Admin Card --}}
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-4">
            <span class="rounded-full bg-brand-100 px-2.5 py-0.5 text-[11px] font-bold text-brand-800 uppercase">Create Account</span>
            <h2 class="mt-2 text-lg font-extrabold text-slate-900">Add Student or Admin</h2>
            <p class="mt-1 text-xs text-slate-500">Create a new learner account or grant administrator upload rights.</p>

            <form action="{{ route('admin.users.store') }}" method="POST" class="mt-4 flex flex-col gap-3">
                @csrf
                <div>
                    <label for="create-user-name" class="block text-xs font-bold text-slate-700">Full Name</label>
                    <input
                        id="create-user-name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        placeholder="e.g. Priya Sharma"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                    />
                </div>

                <div>
                    <label for="create-user-email" class="block text-xs font-bold text-slate-700">Email Address</label>
                    <input
                        id="create-user-email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        placeholder="priya@example.com"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                    />
                </div>

                <div>
                    <label for="create-user-role" class="block text-xs font-bold text-slate-700">Account Role</label>
                    <select
                        id="create-user-role"
                        name="role"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-800 focus:border-brand-500 focus:outline-none"
                    >
                        <option value="student" {{ old('role', 'student') === 'student' ? 'selected' : '' }}>Student (View Videos Only)</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin (Upload Videos &amp; Manage Users)</option>
                    </select>
                </div>

                <div>
                    <label for="create-user-password" class="block text-xs font-bold text-slate-700">Password</label>
                    <input
                        id="create-user-password"
                        name="password"
                        type="password"
                        required
                        minlength="8"
                        placeholder="Minimum 8 characters"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                    />
                </div>

                <div>
                    <label for="create-user-password-confirm" class="block text-xs font-bold text-slate-700">Confirm Password</label>
                    <input
                        id="create-user-password-confirm"
                        name="password_confirmation"
                        type="password"
                        required
                        minlength="8"
                        placeholder="Repeat password"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                    />
                </div>

                <button type="submit" class="mt-2 rounded-xl bg-brand-700 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-brand-800">
                    Create User Account
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
