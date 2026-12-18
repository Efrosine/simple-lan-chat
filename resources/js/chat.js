export function createChatApp(config) {
    return {
        userId: Number(config.userId),
        userName: config.userName,
        urls: config.urls,
        conversations: [],
        activeConversation: null,
        messages: [],
        searchTerm: '',
        messageBody: '',
        lookupPhone: '',
        lookupResult: null,
        lookupError: '',
        chatError: '',
        loadingConversations: true,
        loadingMessages: false,
        lookingUp: false,
        startingConversation: false,
        sending: false,
        showLookup: false,
        mobileConversationOpen: false,
        connectionStatus: 'connecting',
        channels: {},
        get connectionLabel() {
            return this.connectionStatus === 'connected' ? 'Online' : 'Reconnecting';
        },
        get filteredConversations() {
            const term = this.searchTerm.trim().toLowerCase();

            if (!term) {
                return this.conversations;
            }

            return this.conversations.filter((conversation) => (
                conversation.other_user.name.toLowerCase().includes(term)
                || conversation.other_user.phone_number.includes(term)
            ));
        },
        async init() {
            this.bindRealtime();
            await this.refreshConversations();
        },
        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        },
        async request(url, options = {}) {
            const response = await fetch(url, {
                credentials: 'same-origin',
                ...options,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': this.csrfToken(),
                    ...(options.headers ?? {}),
                },
            });

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                const validationMessage = Object.values(payload.errors ?? {}).flat()[0];

                throw new Error(validationMessage ?? payload.message ?? 'Request failed. Please try again.');
            }

            return payload;
        },
        async refreshConversations() {
            this.loadingConversations = true;

            try {
                const payload = await this.request(this.urls.conversations);
                const previousConversations = this.conversations;
                const fetchedConversations = (payload.data ?? []).map((conversation) => {
                    const previous = previousConversations.find((item) => Number(item.id) === Number(conversation.id));

                    if (previous?.last_message?.created_at && new Date(previous.last_message.created_at) > new Date(conversation.last_message?.created_at ?? 0)) {
                        conversation.last_message = previous.last_message;
                    }

                    return {
                        ...conversation,
                        unread: previous?.unread ?? 0,
                    };
                });
                const fetchedIds = new Set(fetchedConversations.map((conversation) => Number(conversation.id)));
                this.conversations = [
                    ...fetchedConversations,
                    ...previousConversations.filter((conversation) => !fetchedIds.has(Number(conversation.id))),
                ];
                this.sortConversations();

                if (this.activeConversation) {
                    const refreshed = this.findConversation(this.activeConversation.id);

                    if (refreshed) {
                        this.activeConversation = refreshed;
                        await this.refreshMessages();
                    } else {
                        this.activeConversation = null;
                        this.messages = [];
                    }
                }
            } catch (error) {
                this.chatError = error.message;
            } finally {
                this.loadingConversations = false;
            }
        },
        findConversation(id) {
            return this.conversations.find((conversation) => Number(conversation.id) === Number(id));
        },
        async openConversation(conversation) {
            const changedConversation = Number(this.activeConversation?.id) !== Number(conversation.id);

            this.activeConversation = conversation;
            this.activeConversation.unread = 0;
            this.mobileConversationOpen = true;
            this.chatError = '';

            if (changedConversation) {
                this.messages = [];
            }

            this.subscribeConversation(conversation.id);
            await this.refreshMessages();
            this.$nextTick(() => this.scrollToBottom());
        },
        async refreshMessages() {
            if (!this.activeConversation) {
                return;
            }

            this.loadingMessages = true;

            try {
                const payload = await this.request(this.urls.messages + '/' + this.activeConversation.id + '/messages');
                const merged = new Map();

                for (const message of [...(payload.data ?? []), ...this.messages]) {
                    merged.set(Number(message.id), message);
                }

                this.messages = [...merged.values()].sort((a, b) => (
                    new Date(a.created_at) - new Date(b.created_at) || Number(a.id) - Number(b.id)
                ));
                this.$nextTick(() => this.scrollToBottom());
            } catch (error) {
                this.chatError = error.message;
            } finally {
                this.loadingMessages = false;
            }
        },
        bindRealtime() {
            const echo = window.Echo;

            if (!echo) {
                this.connectionStatus = 'disconnected';
                return;
            }

            echo.private('users.' + this.userId)
                .listen('.conversation.created', (event) => this.handleConversationCreated(event));

            const connection = echo.connector?.pusher?.connection;

            if (connection) {
                connection.bind('state_change', (states) => {
                    this.connectionStatus = states.current;

                    if (states.current === 'connected') {
                        this.refreshConversations();
                    }
                });

                this.connectionStatus = connection.state ?? 'connecting';
            }
        },
        subscribeConversation(conversationId) {
            const key = Number(conversationId);

            if (this.channels[key]) {
                return;
            }

            this.channels[key] = true;

            window.Echo.private('conversations.' + key)
                .listen('.message.sent', (event) => this.handleMessageSent(event));
        },
        handleConversationCreated(event) {
            let conversation = this.findConversation(event.conversation_id);

            if (!conversation) {
                conversation = {
                    id: event.conversation_id,
                    other_user: event.other_user,
                    last_message: event.last_message,
                    unread: Number(event.last_message.sender_id) === this.userId ? 0 : 1,
                };
                this.conversations.unshift(conversation);
            } else if (Number(conversation.last_message?.id) !== Number(event.last_message.id)) {
                conversation.other_user = event.other_user;
                conversation.last_message = event.last_message;
                if (Number(event.last_message.sender_id) !== this.userId && this.activeConversation?.id !== conversation.id) {
                    conversation.unread = (conversation.unread ?? 0) + 1;
                }
            }

            this.sortConversations();
        },
        handleMessageSent(event) {
            const conversation = this.findConversation(event.conversation_id);

            if (!conversation) {
                this.refreshConversations();
                return;
            }

            if (Number(conversation.last_message?.id) === Number(event.id)) {
                return;
            }

            conversation.last_message = {
                id: event.id,
                body: event.body,
                created_at: event.created_at,
            };

            if (this.activeConversation?.id === conversation.id) {
                this.mergeMessage({
                    id: event.id,
                    conversation_id: event.conversation_id,
                    sender: {
                        id: event.sender_id,
                        name: event.sender_name,
                    },
                    body: event.body,
                    created_at: event.created_at,
                });
            } else if (Number(event.sender_id) !== this.userId) {
                conversation.unread = (conversation.unread ?? 0) + 1;
            }

            this.sortConversations();
        },
        mergeMessage(message) {
            if (this.messages.some((existing) => Number(existing.id) === Number(message.id))) {
                return;
            }

            this.messages.push(message);
            this.$nextTick(() => this.scrollToBottom());
        },
        sortConversations() {
            this.conversations.sort((a, b) => {
                const timeA = new Date(a.last_message?.created_at ?? 0).getTime();
                const timeB = new Date(b.last_message?.created_at ?? 0).getTime();

                return timeB - timeA || Number(b.id) - Number(a.id);
            });
        },
        async lookupUser() {
            this.lookingUp = true;
            this.lookupError = '';
            this.lookupResult = null;

            try {
                const query = new URLSearchParams({ phone_number: this.lookupPhone });
                const payload = await this.request(this.urls.lookup + '?' + query.toString());
                this.lookupResult = payload.user;
            } catch (error) {
                this.lookupError = error.message;
            } finally {
                this.lookingUp = false;
            }
        },
        async startConversation() {
            if (!this.lookupResult || this.startingConversation) {
                return;
            }

            this.startingConversation = true;
            this.lookupError = '';

            try {
                this.activeConversation = {
                    id: null,
                    draft_phone_number: this.lookupPhone,
                    other_user: this.lookupResult,
                    last_message: null,
                    unread: 0,
                    isDraft: true,
                };
                this.messages = [];
                this.mobileConversationOpen = true;
                this.showLookup = false;
                this.messageBody = '';
                this.$nextTick(() => this.$refs.messageList && this.scrollToBottom());
            } catch (error) {
                this.lookupError = error.message;
            } finally {
                this.startingConversation = false;
            }
        },
        discardDraft() {
            if (!this.activeConversation?.isDraft) {
                return;
            }

            this.activeConversation = null;
            this.messages = [];
            this.messageBody = '';
            this.mobileConversationOpen = false;
        },
        async sendMessage() {
            const body = this.messageBody.trim();

            if (!body || this.sending || !this.activeConversation) {
                return;
            }

            this.sending = true;
            this.chatError = '';

            try {
                let message;
                let conversationId;

                if (this.activeConversation.isDraft) {
                    const payload = await this.request(this.urls.start, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            phone_number: this.activeConversation.draft_phone_number,
                            body,
                        }),
                    });

                    conversationId = payload.conversation.id;
                    message = payload.message;
                    this.activeConversation = null;
                    await this.refreshConversations();
                    this.activeConversation = this.findConversation(conversationId);
                    this.subscribeConversation(conversationId);
                    this.mobileConversationOpen = true;
                    if (this.activeConversation) {
                        this.activeConversation.unread = 0;
                        await this.refreshMessages();
                    }
                } else {
                    conversationId = this.activeConversation.id;
                    message = await this.request(
                        this.urls.messages + '/' + conversationId + '/messages',
                        {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ body }),
                        },
                    );
                }

                this.messageBody = '';
                this.mergeMessage({
                    id: message.id,
                    conversation_id: message.conversation_id,
                    sender: { id: this.userId, name: this.userName },
                    body: message.body,
                    created_at: message.created_at,
                });

                const conversation = this.findConversation(conversationId);

                if (conversation) {
                    conversation.last_message = {
                        id: message.id,
                        body: message.body,
                        created_at: message.created_at,
                    };
                    this.sortConversations();
                }
            } catch (error) {
                this.chatError = error.message;
            } finally {
                this.sending = false;
            }
        },
        formatTime(value) {
            if (!value) {
                return '';
            }

            return new Intl.DateTimeFormat(undefined, {
                hour: '2-digit',
                minute: '2-digit',
            }).format(new Date(value));
        },
        scrollToBottom() {
            if (this.$refs.messageList) {
                this.$refs.messageList.scrollTop = this.$refs.messageList.scrollHeight;
            }
        },
    };
}
