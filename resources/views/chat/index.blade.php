@extends('layouts.app', ['title' => 'Simple Chat LAN'])

@section('content')
<div
    class="flex h-[calc(100dvh-2rem)] min-h-[540px] w-full max-w-7xl overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200"
    x-data="chatApp({
        userId: @js(auth()->id()),
        userName: @js(auth()->user()->name),
        urls: {
            conversations: @js(route('conversations.index')),
            lookup: @js(route('users.lookup')),
            start: @js(route('conversations.start')),
            messages: @js(url('/conversations')),
        },
    })"
    x-init="init()"
>
    <aside class="flex w-full shrink-0 flex-col border-r border-slate-200 md:w-80 lg:w-96" :class="mobileConversationOpen ? 'hidden md:flex' : 'flex'">
        <header class="flex items-center justify-between bg-indigo-700 px-5 py-4 text-white">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-200">Simple Chat LAN</p>
                <h1 class="mt-1 text-lg font-semibold">Messages</h1>
            </div>
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full" :class="connectionStatus === 'connected' ? 'bg-emerald-300' : 'bg-amber-300'"></span>
                <span class="text-xs text-indigo-100" x-text="connectionLabel"></span>
                <button type="button" @click="showLookup = true; lookupPhone = ''; lookupError = ''; lookupResult = null" class="ml-2 rounded-full bg-white/15 px-3 py-2 text-sm font-semibold hover:bg-white/25" aria-label="Start new chat">+ New</button>
            </div>
        </header>

        <div class="border-b border-slate-200 p-3">
            <input type="search" x-model="searchTerm" placeholder="Search conversations" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto">
            <template x-if="loadingConversations">
                <p class="p-5 text-center text-sm text-slate-500">Loading conversations...</p>
            </template>
            <template x-if="!loadingConversations && filteredConversations.length === 0">
                <div class="px-6 py-12 text-center">
                    <p class="font-medium text-slate-700">No conversations yet</p>
                    <p class="mt-1 text-sm text-slate-500">Start a chat using a registered 16-digit phone number.</p>
                </div>
            </template>
            <template x-for="conversation in filteredConversations" :key="conversation.id">
                <button type="button" @click="openConversation(conversation)" class="flex w-full items-center gap-3 border-b border-slate-100 px-4 py-4 text-left transition hover:bg-slate-50" :class="activeConversation?.id === conversation.id ? 'bg-indigo-50' : ''">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-indigo-100 font-semibold text-indigo-700" x-text="conversation.other_user.name.slice(0, 1).toUpperCase()"></div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-sm font-semibold text-slate-900" x-text="conversation.other_user.name"></p>
                            <span class="shrink-0 text-[11px] text-slate-400" x-text="formatTime(conversation.last_message?.created_at)"></span>
                        </div>
                        <p class="mt-1 truncate text-sm text-slate-500" x-text="conversation.last_message?.body ?? 'No messages yet'"></p>
                    </div>
                    <span x-show="conversation.unread > 0" x-text="conversation.unread" class="flex h-5 min-w-5 items-center justify-center rounded-full bg-indigo-600 px-1.5 text-[11px] font-semibold text-white"></span>
                </button>
            </template>
        </div>

        <footer class="flex items-center justify-between border-t border-slate-200 px-4 py-3">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                <p class="text-xs text-slate-500">{{ auth()->user()->phone_number }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Sign out</button>
            </form>
        </footer>
    </aside>

    <section class="flex min-w-0 flex-1 flex-col bg-slate-50" :class="mobileConversationOpen ? 'flex' : 'hidden md:flex'">
        <template x-if="activeConversation">
            <div class="flex min-h-0 flex-1 flex-col">
                <header class="flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6">
                    <button type="button" @click="mobileConversationOpen = false" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 md:hidden" aria-label="Back to conversations">←</button>
                    <button x-show="activeConversation.isDraft" type="button" @click="discardDraft" class="ml-auto rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Discard</button>
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-100 font-semibold text-indigo-700" x-text="activeConversation.other_user.name.slice(0, 1).toUpperCase()"></div>
                    <div class="min-w-0">
                        <h2 class="truncate font-semibold text-slate-900" x-text="activeConversation.other_user.name"></h2>
                        <p class="text-xs text-slate-500" x-text="activeConversation.other_user.phone_number"></p>
                    </div>
                </header>

                <div class="flex-1 space-y-3 overflow-y-auto px-4 py-5 sm:px-8" x-ref="messageList">
                    <template x-if="loadingMessages">
                        <p class="py-6 text-center text-sm text-slate-500">Loading messages...</p>
                    </template>
                    <template x-for="message in messages" :key="message.id">
                        <div class="flex" :class="message.sender.id === userId ? 'justify-end' : 'justify-start'">
                            <article class="max-w-[85%] rounded-2xl px-4 py-2.5 shadow-sm sm:max-w-[70%]" :class="message.sender.id === userId ? 'rounded-br-md bg-indigo-600 text-white' : 'rounded-bl-md bg-white text-slate-800 ring-1 ring-slate-200'">
                                <p class="whitespace-pre-wrap break-words text-sm" x-text="message.body"></p>
                                <p class="mt-1 text-right text-[10px]" :class="message.sender.id === userId ? 'text-indigo-200' : 'text-slate-400'" x-text="formatTime(message.created_at)"></p>
                            </article>
                        </div>
                    </template>
                    <p x-show="!loadingMessages && messages.length === 0" class="py-10 text-center text-sm text-slate-500">Send the first message to start this conversation.</p>
                </div>

                <form @submit.prevent="sendMessage" class="border-t border-slate-200 bg-white p-3 sm:px-6 sm:py-4">
                    <div class="flex items-end gap-2">
                        <textarea x-model="messageBody" @keydown.enter.exact.prevent="sendMessage" rows="1" placeholder="Write a message..." class="max-h-32 min-h-11 flex-1 resize-y rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" :disabled="sending"></textarea>
                        <button type="submit" :disabled="sending || !messageBody.trim()" class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">Send</button>
                    </div>
                    <p x-show="chatError" x-text="chatError" class="mt-2 text-xs text-red-600"></p>
                </form>
            </div>
        </template>

        <div x-show="!activeConversation" class="flex flex-1 flex-col items-center justify-center px-6 text-center">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-100 text-3xl text-indigo-600">✉</div>
            <h2 class="mt-5 text-xl font-semibold text-slate-800">Your messages</h2>
            <p class="mt-2 max-w-sm text-sm text-slate-500">Choose a conversation or start a new chat using a registered phone number.</p>
        </div>
    </section>

    <div x-cloak x-show="showLookup" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4" @keydown.escape.window="showLookup = false">
        <section @click.outside="showLookup = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-900">Start a conversation</h2>
                <button type="button" @click="showLookup = false" class="rounded-lg px-2 py-1 text-slate-500 hover:bg-slate-100" aria-label="Close">✕</button>
            </div>
            <form @submit.prevent="lookupUser" class="mt-5 space-y-4">
                <div>
                    <label for="lookup-phone" class="mb-1 block text-sm font-medium text-slate-700">Phone number</label>
                    <input id="lookup-phone" type="text" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" minlength="16" x-model="lookupPhone" placeholder="16-digit phone number" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-500">The conversation is created only after the first message is sent.</p>
                </div>
                <p x-show="lookupError" x-text="lookupError" class="text-sm text-red-600"></p>
                <template x-if="lookupResult">
                    <div class="rounded-xl bg-indigo-50 p-4">
                        <p class="font-semibold text-slate-900" x-text="lookupResult.name"></p>
                        <p class="mt-1 text-sm text-slate-600" x-text="lookupResult.phone_number"></p>
                    </div>
                </template>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showLookup = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600">Cancel</button>
                    <button type="submit" :disabled="lookingUp || lookupPhone.length !== 16" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50" x-text="lookingUp ? 'Checking...' : (lookupResult ? 'Check again' : 'Find user')"></button>
                    <button x-show="lookupResult" type="button" @click="startConversation" :disabled="startingConversation" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50" x-text="startingConversation ? 'Starting...' : 'Continue'"></button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
