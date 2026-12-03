// Ventana flotante de mensajes privados.

(() => {
    const launcher = document.querySelector('[data-chat-toggle]');
    const chat = document.querySelector('[data-chat-window]');
    if (!(launcher instanceof HTMLElement) || !(chat instanceof HTMLElement)) return;

    const api = chat.dataset.chatApi || 'chat_api.php';
    const closeButton = chat.querySelector('[data-chat-close]');
    const backButton = chat.querySelector('[data-chat-back]');
    const title = chat.querySelector('[data-chat-title]');
    const listView = chat.querySelector('[data-chat-view="list"]');
    const threadView = chat.querySelector('[data-chat-view="thread"]');
    const list = chat.querySelector('[data-chat-list]');
    const listStatus = chat.querySelector('[data-chat-list-status]');
    const messages = chat.querySelector('[data-chat-messages]');
    const status = chat.querySelector('[data-chat-status]');
    const form = chat.querySelector('[data-chat-form]');
    const input = chat.querySelector('[data-chat-input]');
    const sendButton = chat.querySelector('[data-chat-send]');
    const counter = chat.querySelector('[data-chat-counter]');
    const name = chat.querySelector('[data-chat-name]');
    const avatar = chat.querySelector('[data-chat-avatar]');

    let isOpen = false;
    let currentFriend = 0;
    let currentFriendName = '';
    let lastId = 0;
    let pollTimer = null;
    let polling = false;
    let returnFocus = launcher;

    const showStatus = (message, isError = false) => {
        if (!status) return;
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    };

    const setBadge = (count) => {
        const value = Number(count) || 0;
        document.querySelectorAll('[data-chat-badge], [data-chat-menu-badge]').forEach((badge) => {
            if (!(badge instanceof HTMLElement)) return;
            badge.textContent = value > 99 ? '99+' : String(value);
            badge.hidden = value <= 0;
        });
    };

    const request = async (url, options = {}) => {
        const response = await fetch(url, { credentials: 'same-origin', ...options });
        let data = {};
        try {
            data = await response.json();
        } catch {
            throw new Error('Respuesta no válida del servidor.');
        }
        if (!response.ok) {
            throw new Error(data.error || 'No se pudo completar la acción.');
        }
        return data;
    };

    const scrollToBottom = (force = false) => {
        if (!messages) return;
        const nearBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 80;
        if (force || nearBottom) messages.scrollTop = messages.scrollHeight;
    };

    const setView = (view) => {
        if (listView) listView.hidden = view !== 'list';
        if (threadView) threadView.hidden = view !== 'thread';
        if (title) title.textContent = view === 'thread' && currentFriendName
            ? 'Mensajes con ' + currentFriendName
            : 'Mensajes privados';
    };

    const createMessage = (message) => {
        const item = document.createElement('li');
        item.className = 'chat-message' + (message.mine ? ' chat-message--mine' : '');
        item.dataset.messageId = String(message.id);

        const body = document.createElement('div');
        body.className = 'chat-message__body';
        body.textContent = message.body;

        const time = document.createElement('time');
        time.className = 'chat-message__time';
        time.dateTime = message.created_at;
        time.title = message.date + ' ' + message.time;
        time.textContent = message.time;

        item.append(body, time);
        return item;
    };

    const appendMessages = (items, forceScroll = false) => {
        if (!messages || !Array.isArray(items)) return;
        items.forEach((message) => {
            if (!message || typeof message.id !== 'number') return;
            if (message.id <= lastId) return;
            messages.append(createMessage(message));
            lastId = message.id;
        });
        scrollToBottom(forceScroll);
    };

    const stopPolling = () => {
        if (pollTimer !== null) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
    };

    const poll = async () => {
        if (!isOpen || currentFriend <= 0 || document.hidden || polling) return;
        polling = true;
        try {
            const data = await request(api + '?action=thread&friend=' + encodeURIComponent(currentFriend) + '&after=' + lastId);
            if (Array.isArray(data.messages) && data.messages.length > 0) {
                appendMessages(data.messages);
            }
            if (typeof data.last_id === 'number' && data.last_id > lastId) {
                lastId = data.last_id;
            }
            if (typeof data.unread === 'number') setBadge(data.unread);
        } catch {
            // Un fallo puntual de red no interrumpe la conversación.
        } finally {
            polling = false;
        }
    };

    const startPolling = () => {
        stopPolling();
        pollTimer = window.setInterval(poll, 4500);
    };

    const openThread = async (friendId, friendName = '', friendAvatar = '') => {
        currentFriend = Number(friendId) || 0;
        currentFriendName = friendName;
        if (!currentFriend) return;

        setView('thread');
        if (name) name.textContent = friendName || 'Conversación';
        if (avatar instanceof HTMLImageElement && friendAvatar) avatar.src = friendAvatar;
        if (messages) messages.replaceChildren();
        showStatus('Cargando mensajes…');
        lastId = 0;

        try {
            const data = await request(api + '?action=thread&friend=' + encodeURIComponent(currentFriend) + '&after=0');
            if (data.friend) {
                currentFriendName = data.friend.username || friendName;
                if (name) name.textContent = currentFriendName;
                if (avatar instanceof HTMLImageElement && data.friend.avatar_url) avatar.src = data.friend.avatar_url;
            }
            appendMessages(data.messages || [], true);
            if (typeof data.last_id === 'number') lastId = data.last_id;
            if (typeof data.unread === 'number') setBadge(data.unread);
            setView('thread');
            showStatus('');
            startPolling();
            requestAnimationFrame(() => backButton?.focus());
        } catch (error) {
            showStatus(error.message || 'No se pudo abrir la conversación.', true);
        }
    };

    const renderConversations = (data) => {
        if (!list) return;
        list.replaceChildren();
        const conversations = Array.isArray(data.conversations) ? data.conversations : [];

        if (typeof data.unread === 'number') setBadge(data.unread);

        if (conversations.length === 0) {
            if (listStatus) {
                listStatus.hidden = false;
                listStatus.textContent = 'Todavía no tienes amigos. Agrégalos desde el blog para empezar a chatear.';
            }
            return;
        }

        if (listStatus) listStatus.hidden = true;

        conversations.forEach((friend) => {
            const item = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'chat-friend' + (Number(friend.unread) > 0 ? ' has-unread' : '');
            button.dataset.friendId = String(friend.id);

            const image = document.createElement('img');
            image.className = 'avatar avatar--sm';
            image.src = friend.avatar_url || 'media/img/icon.webp';
            image.alt = '';
            image.width = 44;
            image.height = 44;

            const copy = document.createElement('span');
            copy.className = 'chat-friend__copy';

            const strong = document.createElement('strong');
            strong.textContent = friend.username || 'Usuario';

            const preview = document.createElement('span');
            preview.className = 'chat-friend__preview';
            preview.textContent = friend.last_body || 'Sin mensajes todavía';

            copy.append(strong, preview);

            button.append(image, copy);

            if (Number(friend.unread) > 0) {
                const badge = document.createElement('span');
                badge.className = 'unread-badge';
                badge.textContent = Number(friend.unread) > 99 ? '99+' : String(friend.unread);
                button.append(badge);
            }

            button.addEventListener('click', () => openThread(friend.id, friend.username || '', friend.avatar_url || ''));
            item.append(button);
            list.append(item);
        });
    };

    const loadConversations = async () => {
        if (listStatus) {
            listStatus.hidden = false;
            listStatus.textContent = 'Cargando conversaciones…';
        }
        try {
            const data = await request(api + '?action=conversations');
            renderConversations(data);
        } catch (error) {
            if (listStatus) {
                listStatus.hidden = false;
                listStatus.textContent = error.message || 'No se pudieron cargar las conversaciones.';
            }
        }
    };

    const openChat = (friendId = 0) => {
        returnFocus = document.activeElement instanceof HTMLElement ? document.activeElement : launcher;
        isOpen = true;
        chat.hidden = false;
        launcher.setAttribute('aria-expanded', 'true');
        document.body.classList.add('chat-open');
        setView('list');
        currentFriend = 0;
        lastId = 0;
        stopPolling();
        loadConversations();

        if (friendId > 0) {
            openThread(friendId);
        } else {
            requestAnimationFrame(() => closeButton?.focus());
        }
    };

    const closeChat = () => {
        if (!isOpen) return;
        isOpen = false;
        chat.hidden = true;
        launcher.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('chat-open');
        stopPolling();
        currentFriend = 0;
        currentFriendName = '';
        lastId = 0;
        if (returnFocus instanceof HTMLElement) returnFocus.focus();
        else launcher.focus();
    };

    launcher.addEventListener('click', (event) => {
        event.preventDefault();
        if (isOpen) closeChat();
        else openChat();
    });

    closeButton?.addEventListener('click', closeChat);

    backButton?.addEventListener('click', () => {
        stopPolling();
        currentFriend = 0;
        currentFriendName = '';
        lastId = 0;
        setView('list');
        loadConversations();
        requestAnimationFrame(() => list?.querySelector('.chat-friend')?.focus());
    });

    document.querySelectorAll('[data-chat-open]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const friendId = Number(link.getAttribute('data-chat-friend')) || 0;
            openChat(friendId);
        });
    });

    input?.addEventListener('input', () => {
        if (counter && input instanceof HTMLTextAreaElement) {
            counter.textContent = input.value.length + '/2000';
        }
    });

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!(input instanceof HTMLTextAreaElement) || !(form instanceof HTMLFormElement)) return;

        const text = input.value.trim();
        if (text === '' || currentFriend <= 0) return;

        if (sendButton instanceof HTMLButtonElement) sendButton.disabled = true;
        showStatus('Enviando…');

        const data = new FormData(form);
        data.set('action', 'send');
        data.set('friend', String(currentFriend));
        data.set('body', text);

        try {
            const response = await request(api + '?action=send', { method: 'POST', body: data });
            if (response.message) {
                appendMessages([response.message], true);
            }
            input.value = '';
            if (counter) counter.textContent = '0/2000';
            showStatus('');
            input.focus();
        } catch (error) {
            showStatus(error.message || 'No se pudo enviar el mensaje.', true);
        } finally {
            if (sendButton instanceof HTMLButtonElement) sendButton.disabled = false;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen) {
            event.preventDefault();
            closeChat();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && isOpen && currentFriend > 0) poll();
    });

    // Mantiene el contador de no leídos al día sin abrir la ventana.
    const refreshUnread = async () => {
        if (document.hidden) return;
        try {
            const data = await request(api + '?action=unread');
            if (typeof data.unread === 'number') setBadge(data.unread);
        } catch {
            // Silencioso: es un contador auxiliar.
        }
    };

    refreshUnread();
    window.setInterval(refreshUnread, 30000);
})();
