// AJAX 1: live fare estimate
const form = document.getElementById('ride-form');
if (form) {
    const box = document.getElementById('estimate');
    const update = async () => {
        if (!form.from.value || !form.to.value) return;
        box.textContent = 'Calculating...';
        try {
            const res = await fetch(form.dataset.estimate, { method: 'POST', body: new FormData(form) });
            const json = await res.json();
            const d = json.data;
            box.textContent = json.success
                ? `${d.total.toFixed(2)} ${d.currency}, about ${d.km} km and ${d.minutes} min`
                : json.message;
        } catch {
            box.textContent = 'Could not get the fare. Try again.';
        }
    };
    form.from.addEventListener('change', update);
    form.to.addEventListener('change', update);
    update();
}

// AJAX 2: refresh the page when the ride status changes
const ride = document.getElementById('ride');
if (ride && !['completed', 'cancelled'].includes(ride.dataset.status)) {
    setInterval(async () => {
        const json = await (await fetch(ride.dataset.url)).json();
        if (json.success && json.data.status !== ride.dataset.status) {
            const html = await (await fetch(location.href)).text();
            const fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('ride');
            if (fresh) { ride.innerHTML = fresh.innerHTML; ride.dataset.status = fresh.dataset.status; }
        }
    }, 10000);
}

// Ajax: delete a complaint without reloading the page
document.querySelectorAll('form[data-delete]').forEach((f) => f.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!confirm('Delete this complaint?')) return;
    const res = await fetch(f.action, { method: 'POST', body: new FormData(f) });
    if (res.ok) f.closest('.border-bottom').remove();
}));
