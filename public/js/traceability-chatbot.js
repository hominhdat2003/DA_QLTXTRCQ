document.addEventListener('DOMContentLoaded', () => {
    const widget = document.querySelector('[data-trace-chat]');
    if (!widget) return;

    const toggle = widget.querySelector('[data-chat-toggle]');
    const panel = widget.querySelector('[data-chat-panel]');
    const close = widget.querySelector('[data-chat-close]');
    const form = widget.querySelector('[data-chat-form]');
    const input = form.querySelector('input[name="question"]');
    const messages = widget.querySelector('[data-chat-messages]');
    const send = form.querySelector('button[type="submit"]');

    const appendMessage = (text, type) => {
        const message = document.createElement('p');
        message.className = `trace-chat-message trace-chat-${type}`;
        message.textContent = text;
        messages.append(message);
        messages.scrollTop = messages.scrollHeight;
    };

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) input.focus();
    };

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    close.addEventListener('click', () => setOpen(false));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const question = input.value.trim();
        if (!question) return;

        appendMessage(question, 'question');
        input.value = '';
        input.disabled = true;
        send.disabled = true;

        try {
            const response = await fetch('/tro-ly-truy-xuat', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ question }),
            });
            const result = await response.json();

            if (!response.ok) {
                const message = response.status === 429
                    ? 'Bạn gửi câu hỏi quá nhanh. Vui lòng thử lại sau ít phút.'
                    : result.message || 'Không thể xử lý câu hỏi. Vui lòng thử lại.';
                appendMessage(message, 'answer');
                return;
            }

            appendMessage(result.answer, 'answer');
        } catch {
            appendMessage('Không thể kết nối để tra cứu lúc này. Vui lòng thử lại.', 'answer');
        } finally {
            input.disabled = false;
            send.disabled = false;
            input.focus();
        }
    });
});
