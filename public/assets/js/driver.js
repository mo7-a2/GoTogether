// Ajax: replace only the changed part of the page (no full reload)
const area = document.getElementById('area');
async function refresh() {
    const html = await (await fetch(location.href)).text();
    const fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('area');
    if (fresh) area.innerHTML = fresh.innerHTML;
}

// Go available / offline
area.addEventListener('submit', async (event) => {
    if (event.target.id !== 'availability') return;
    event.preventDefault();
    const json = await (await fetch(event.target.action, { method: 'POST', body: new FormData(event.target) })).json();
    if (json.success) refresh();
    else alert(json.message);
});

// New rides appear by themselves
setInterval(async () => {
    const trips = document.getElementById('trips');
    if (!trips || !trips.querySelector('input[value="offline"]')) return;
    const json = await (await fetch(trips.dataset.waiting)).json();
    if (json.success && json.data.count !== Number(trips.dataset.count)) refresh();
}, 10000);
