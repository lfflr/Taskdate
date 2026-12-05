async function saveTaskDateEventCalendar(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const status = document.getElementById('taskdate-event-calendar-status');
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    status.textContent = '';
    try {
        const response = await fetch(OC.generateUrl('/apps/taskdate/settings/event-calendar'), {
            method: 'POST',
            headers: { requesttoken: OC.requestToken },
            body: new URLSearchParams(new FormData(form)),
        });
        status.textContent = response.ok ? 'Gespeichert.' : 'Die Einstellung konnte nicht gespeichert werden.';
    } catch {
        status.textContent = 'Die Einstellung konnte nicht gespeichert werden.';
    } finally {
        button.disabled = false;
    }
}

function bindTaskDateEventCalendar() {
    document.getElementById('taskdate-event-calendar-form')?.addEventListener('submit', saveTaskDateEventCalendar);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindTaskDateEventCalendar, { once: true });
} else {
    bindTaskDateEventCalendar();
}
