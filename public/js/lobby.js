// Оновлює список кімнат без перезавантаження сторінки.
(() => {
    const REFRESH_MS = 4000;
    const container = document.getElementById('rooms-container');
    const template = document.getElementById('room-template');
    const emptyMessage = document.getElementById('no-rooms-msg');
    // Ті самі фільтри, що й у адресі сторінки
    const url = container.dataset.url + window.location.search;

    // Дані потрапляють на сторінку лише через textContent, тому HTML у них не виконується
    function setText(card, selector, text) {
        const node = card.querySelector(selector);
        node.textContent = text ?? '';
        node.classList.toggle('hidden', !text);
    }

    function fillCard(card, room) {
        setText(card, '.r-genre', room.gameGenre);
        setText(card, '.r-title', room.gameTitle);
        setText(card, '.r-owner', room.ownerName);
        setText(card, '.r-skill', room.skillLevel);
        setText(card, '.r-description', room.description);
        setText(card, '.p-count', `${room.currentPlayers} / ${room.maxPlayers}`);
        card.querySelector('.full-badge').classList.toggle('hidden', !room.isFull);

        const button = card.querySelector('.j-btn');
        button.disabled = room.isFull && !room.isMember;
        button.textContent = room.isMember ? 'Відкрити чат' : (room.isFull ? 'Місць немає' : 'Приєднатися');
    }

    function createCard(room) {
        const card = template.content.firstElementChild.cloneNode(true);
        card.dataset.id = room.id;
        card.querySelector('form').action = `/rooms/${Number(room.id)}/join`;
        card.classList.add('opacity-0', 'scale-95');
        setTimeout(() => card.classList.remove('opacity-0', 'scale-95'), 50);
        return card;
    }

    async function update() {
        try {
            const response = await fetch(url);
            if (response.redirected) {
                window.location.reload();
                return;
            }
            const rooms = await response.json();
            const activeIds = rooms.map(room => String(room.id));

            container.querySelectorAll('.room-card').forEach(card => {
                if (!activeIds.includes(card.dataset.id)) {
                    card.classList.add('opacity-0', 'scale-95');
                    setTimeout(() => card.remove(), 300);
                }
            });

            // Сервер віддає нові кімнати першими, а prepend() перевертає порядок
            rooms.reverse().forEach(room => {
                let card = container.querySelector(`.room-card[data-id="${Number(room.id)}"]`);
                if (!card) {
                    card = createCard(room);
                    container.prepend(card);
                }
                fillCard(card, room);
            });
            emptyMessage.classList.toggle('hidden', rooms.length > 0);
        } catch (error) {
            console.error('Помилка лобі:', error);
        }
    }

    setInterval(update, REFRESH_MS);
})();
