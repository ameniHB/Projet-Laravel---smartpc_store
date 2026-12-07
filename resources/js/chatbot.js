/**
 * Assistant IA SmartPC : envoi des messages en AJAX (fetch) et affichage des recommandations.
 * Sans JavaScript, le formulaire reste fonctionnel (POST classique puis redirection).
 */
const form = document.getElementById('chat-form');

if (form) {
    const input = document.getElementById('chat-input');
    const submitButton = document.getElementById('chat-submit');
    const messages = document.getElementById('chat-messages');
    const typing = document.getElementById('chat-typing');
    const emptyState = document.getElementById('chat-empty');
    const errorBox = document.getElementById('chat-error');
    const recommendations = document.getElementById('chat-recommendations');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const scrollToBottom = () => {
        messages.scrollTop = messages.scrollHeight;
    };

    const element = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    };

    const addBubble = (sender, text) => {
        const row = element('div', `d-flex ${sender === 'user' ? 'justify-content-end' : 'justify-content-start'}`);
        row.append(element('div', `chat-bubble px-3 py-2 rounded-4 ${sender === 'user' ? 'bg-primary text-white' : 'bg-body-tertiary'}`, text));
        messages.insertBefore(row, typing);
        emptyState.classList.add('d-none');
        scrollToBottom();
    };

    const setBusy = (busy) => {
        typing.classList.toggle('d-none', !busy);
        typing.classList.toggle('d-flex', busy);
        submitButton.disabled = busy;
        input.disabled = busy;
        if (busy) {
            scrollToBottom();
        }
    };

    const showError = (message) => {
        errorBox.textContent = message;
        errorBox.classList.toggle('d-none', !message);
        input.classList.toggle('is-invalid', Boolean(message));
    };

    const recommendationCard = (item) => {
        const card = element('article', 'card border-0 shadow-sm rounded-4 mb-3 recommendation-card');
        const body = element('div', 'card-body d-flex gap-3');

        if (item.image_url) {
            const image = element('img', 'rounded-3 flex-shrink-0');
            image.src = item.image_url;
            image.alt = item.name;
            image.loading = 'lazy';
            body.append(image);
        } else {
            body.append(element('div', 'recommendation-placeholder rounded-3 bg-body-tertiary d-flex align-items-center justify-content-center text-secondary small flex-shrink-0', 'Image'));
        }

        const content = element('div', 'flex-grow-1');
        const header = element('div', 'd-flex justify-content-between align-items-start gap-2');
        header.append(element('h3', 'h6 mb-1', item.name));
        const score = element('span', 'badge text-bg-info', `${Math.round(item.score)} %`);
        score.title = 'Score de compatibilité';
        header.append(score);
        content.append(header);
        content.append(element('p', 'small text-body-secondary mb-2', item.reason));
        content.append(element('div', 'fw-semibold mb-2', item.price_formatted));

        const actions = element('div', 'd-flex flex-wrap gap-2');
        const link = element('a', 'btn btn-sm btn-outline-primary rounded-pill', 'Voir le produit');
        link.href = item.url;
        actions.append(link);

        if (item.add_to_cart_url) {
            const cartForm = element('form');
            cartForm.method = 'POST';
            cartForm.action = item.add_to_cart_url;
            const token = element('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = csrfToken;
            cartForm.append(token, element('button', 'btn btn-sm btn-primary rounded-pill', 'Ajouter au panier'));
            actions.append(cartForm);
        }

        content.append(actions);
        body.append(content);
        card.append(body);
        return card;
    };

    const renderRecommendations = (items) => {
        recommendations.replaceChildren();
        if (items.length === 0) {
            recommendations.append(element('p', 'text-body-secondary', 'Aucun produit correspondant pour cette demande.'));
            return;
        }
        items.forEach((item) => recommendations.append(recommendationCard(item)));
    };

    const errorMessageFor = async (response) => {
        if (response.status === 422) {
            const data = await response.json().catch(() => ({}));
            return data.errors?.message?.[0] ?? data.message ?? 'Votre message est invalide.';
        }
        if (response.status === 419) {
            return 'Votre session a expiré. Rechargez la page puis réessayez.';
        }
        if (response.status === 429) {
            return 'Trop de messages envoyés. Patientez une minute avant de réessayer.';
        }
        return 'L\'assistant est momentanément indisponible. Réessayez dans quelques instants.';
    };

    const send = async (message) => {
        const text = message.trim();
        if (text.length < 2) {
            showError('Votre message doit contenir au moins 2 caractères.');
            return;
        }

        showError('');
        addBubble('user', text);
        input.value = '';
        setBusy(true);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message: text }),
            });

            if (!response.ok) {
                showError(await errorMessageFor(response));
                input.value = text;
                return;
            }

            const data = await response.json();
            addBubble('assistant', data.reply);
            renderRecommendations(data.recommendations ?? []);
        } catch {
            showError('Connexion impossible. Vérifiez votre réseau puis réessayez.');
            input.value = text;
        } finally {
            setBusy(false);
            input.focus();
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        send(input.value);
    });

    document.querySelectorAll('[data-suggestion]').forEach((button) => {
        button.addEventListener('click', () => send(button.dataset.suggestion));
    });

    scrollToBottom();
}
