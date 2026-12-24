// Чат кімнати: отримує лише нові повідомлення та надсилає свої.
(() => {
    const REFRESH_MS = 3000;
    const { messagesUrl, sendUrl, lobbyUrl, userId, token } = document.getElementById('chat').dataset;
    const box = document.getElementById('messages');
    const participantsList = document.getElementById('participants-list');
    const participantsCount = document.getElementById('p-count');
    const form = document.getElementById('chat-form');
    const input = document.getElementById('msg-input');
    const errorBox = document.getElementById('chat-error');
    let lastId = 0;
    let busy = false;
    let updateAgain = false;

    // Дані користувачів потрапляють на сторінку лише через textContent, тому HTML у них не виконується
    function el(tag, className, ...children) {
        const node = document.createElement(tag);
        node.className = className;
        node.append(...children);
        return node;
    }

    function profileLink(id, className, ...children) {
        const link = el('a', className, ...children);
        link.href = `/profile/${Number(id)}`;
        return link;
    }

    function participantRow(p) {
        return profileLink(p.id, 'flex items-center gap-3 p-3 rounded-xl bg-slate-800/40 hover:bg-slate-800 border border-transparent hover:border-slate-700 transition-all group',
            el('div', 'w-8 h-8 bg-indigo-600/20 rounded-lg flex items-center justify-center text-[10px] font-bold text-indigo-400 group-hover:bg-indigo-600 group-hover:text-white transition-all', p.name.charAt(0).toUpperCase()),
            el('span', 'text-sm font-bold text-slate-300 group-hover:text-white transition-colors', p.name));
    }

    function messageRow(m) {
        const isMe = m.authorId === Number(userId);
        return el('div', `flex ${isMe ? 'justify-end' : 'justify-start'} animate-fade-in`,
            el('div', `max-w-[85%] flex flex-col ${isMe ? 'items-end' : 'items-start'}`,
                el('div', 'flex items-center gap-2 mb-1 px-1',
                    profileLink(m.authorId, 'text-xs font-bold text-slate-400 hover:text-indigo-400 transition-colors', m.author),
                    el('span', 'text-xs text-slate-500 font-mono', m.createdAt)),
                el('div', `p-3.5 rounded-2xl text-sm break-words max-w-full ${isMe ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/10' : 'bg-slate-800 border border-slate-700 text-slate-200'}`, m.text)));
    }

    async function update() {
        // Паралельні запити додали б ті самі повідомлення двічі
        if (busy) {
            updateAgain = true;
            return;
        }
        busy = true;
        try {
            const response = await fetch(`${messagesUrl}?after=${lastId}`);
            // Доступ втрачено: вихід із кімнати, блокування або завершена сесія
            if (response.redirected || response.status === 403) {
                window.location.href = lobbyUrl;
                return;
            }
            const data = await response.json();
            if (data.status === 'closed') {
                window.location.href = lobbyUrl;
                return;
            }

            participantsCount.textContent = data.participantsCount;
            participantsList.replaceChildren(...data.participants.map(participantRow));

            if (data.messages.length > 0) {
                const isAtBottom = box.scrollHeight - box.scrollTop <= box.clientHeight + 100;
                box.append(...data.messages.map(messageRow));
                lastId = data.messages.at(-1).id;
                if (isAtBottom) box.scrollTop = box.scrollHeight;
            }
        } catch (error) {
            console.error('Помилка чату:', error);
        } finally {
            busy = false;
            if (updateAgain) {
                updateAgain = false;
                update();
            }
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const text = input.value.trim();
        if (!text) return;

        let error = 'Не вдалося надіслати повідомлення. Спробуйте ще раз.';
        try {
            const response = await fetch(sendUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new URLSearchParams({ text, _token: token }),
            });
            if (response.ok) {
                error = '';
                input.value = '';
            } else if (response.status === 400) {
                error = (await response.json()).error;
            }
        } catch (e) {
            console.error('Помилка чату:', e);
        }
        errorBox.textContent = error;
        update();
    });

    setInterval(update, REFRESH_MS);
    update();
})();
