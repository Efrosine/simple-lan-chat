@extends('layouts.app', ['title' => 'Chat'])
@section('content')
<section class="w-full max-w-2xl rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
<div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between"><div><p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Simple Chat LAN</p><h1 class="mt-2 text-2xl font-semibold">Welcome, {{ auth()->user()->name }}</h1><p class="mt-1 text-sm text-slate-600">Signed in as {{ auth()->user()->email }}</p><p class="mt-1 text-sm text-slate-600">Phone number: {{ auth()->user()->phone_number }}</p></div>
<form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-50">Sign out</button></form></div>
<div class="mt-8 rounded-xl bg-slate-50 p-5 text-sm text-slate-600">Authentication is ready. Conversation features will be added in the next tasks.</div>
</section>
@endsection
