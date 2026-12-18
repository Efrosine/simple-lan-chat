@extends('layouts.app', ['title' => 'Create account'])
@section('content')
<section class="w-full max-w-md rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
<div class="mb-8"><p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Simple Chat LAN</p><h1 class="mt-2 text-2xl font-semibold">Create your account</h1><p class="mt-1 text-sm text-slate-600">Register to start using the chat.</p></div>
<form method="POST" action="{{ route('register.store') }}" class="space-y-5">
@csrf
<div><label for="name" class="mb-1 block text-sm font-medium">Name</label><input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" class="w-full rounded-lg border border-slate-300 px-3 py-2">@error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
<div><label for="email" class="mb-1 block text-sm font-medium">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="w-full rounded-lg border border-slate-300 px-3 py-2">@error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
<div><label for="phone_number" class="mb-1 block text-sm font-medium">Phone number (16 digits)</label><input id="phone_number" name="phone_number" type="text" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" value="{{ old('phone_number') }}" required autocomplete="tel" class="w-full rounded-lg border border-slate-300 px-3 py-2">@error('phone_number')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
<div><label for="password" class="mb-1 block text-sm font-medium">Password</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2">@error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
<div><label for="password_confirmation" class="mb-1 block text-sm font-medium">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2"></div>
<button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white hover:bg-indigo-700">Create account</button>
</form><p class="mt-6 text-center text-sm text-slate-600">Already registered? <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:underline">Sign in</a></p>
</section>
@endsection
