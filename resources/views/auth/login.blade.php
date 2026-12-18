@extends('layouts.app', ['title' => 'Sign in'])
@section('content')
<section class="w-full max-w-md rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
<div class="mb-8"><p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Simple Chat LAN</p><h1 class="mt-2 text-2xl font-semibold">Sign in</h1><p class="mt-1 text-sm text-slate-600">Use your account to continue.</p></div>
<form method="POST" action="{{ route('login.store') }}" class="space-y-5">
@csrf
<div><label for="email" class="mb-1 block text-sm font-medium">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full rounded-lg border border-slate-300 px-3 py-2">@error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
<div><label for="password" class="mb-1 block text-sm font-medium">Password</label><input id="password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3 py-2">@error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
<label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-indigo-600">Remember me</label>
<button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white hover:bg-indigo-700">Sign in</button>
</form><p class="mt-6 text-center text-sm text-slate-600">No account yet? <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:underline">Create one</a></p>
</section>
@endsection
