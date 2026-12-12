// Staff screens ask the server every few seconds and ring when a new online order arrives.
(() => {
  const script = document.currentScript;
  const $ = (id) => document.getElementById(id);
  const baseTitle = document.title;
  const board = $('orders-board');
  let audio = null;
  let lastRing = 0;

  const read = (key) => { try { return Number(localStorage.getItem(key) || 0); } catch (e) { return 0; } };
  const write = (key, value) => { try { localStorage.setItem(key, String(value)); } catch (e) {} };

  // Browsers allow sound only after the user has clicked on the page.
  function unlock() {
    const Context = window.AudioContext || window.webkitAudioContext;
    if (!audio && Context) audio = new Context();
    if (audio && audio.state === 'suspended') audio.resume();
  }
  document.addEventListener('pointerdown', unlock);
  try { unlock(); } catch (e) {}

  function ring() {
    lastRing = Date.now();
    if (!audio || audio.state !== 'running') return;
    [0, 0.22, 0.44].forEach((delay, i) => {
      const tone = audio.createOscillator();
      const volume = audio.createGain();
      tone.frequency.value = [880, 1175, 1568][i];
      volume.gain.setValueAtTime(0.35, audio.currentTime + delay);
      volume.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + delay + 0.2);
      tone.connect(volume).connect(audio.destination);
      tone.start(audio.currentTime + delay);
      tone.stop(audio.currentTime + delay + 0.2);
    });
  }

  $('alerts-on').addEventListener('click', () => {
    unlock();
    // System notifications work on localhost and https only. Sound and the banner work everywhere.
    if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
    setTimeout(ring, 100);
    $('alerts-on').textContent = `🔔 ${script.dataset.on}`;
  });

  function announce(latest) {
    ring();
    const toast = $('toast');
    toast.textContent = `🛎️ ${script.dataset.title}: ${latest.text}`;
    toast.hidden = false;
    if ('Notification' in window && Notification.permission === 'granted') {
      try { new Notification(script.dataset.title, { body: latest.text, tag: `order-${latest.id}` }); } catch (e) {}
    }
  }

  // Replace the board in place: reloading the page would make the browser block sound again.
  async function refreshBoard() {
    const response = await fetch(window.location.href, { headers: { Accept: 'text/html' } });
    if (!response.ok) return;
    const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById('orders-board');
    if (!fresh) return;
    board.innerHTML = fresh.innerHTML;
    board.dataset.signature = fresh.dataset.signature;
    document.dispatchEvent(new Event('board:updated'));
  }

  // These controls live on the orders board, which is replaced in place, so listen on the document.
  document.addEventListener('click', async (event) => {
    const copy = event.target.closest('[data-copy]');
    if (!copy) return;
    try {
      await navigator.clipboard.writeText(copy.dataset.copy);
    } catch (e) { // plain http: select the text and copy it the old way
      const input = copy.parentElement.querySelector('input');
      input.select();
      document.execCommand('copy');
    }
    copy.textContent = '✅';
  });
  document.addEventListener('input', (event) => {
    if (event.target.name !== 'driver_name') return;
    const known = [...document.querySelectorAll('#drivers option')].find((o) => o.value === event.target.value);
    if (known) event.target.form.elements.driver_phone.value = known.dataset.phone;
  });

  async function poll() {
    try {
      const response = await fetch(script.dataset.feed, { headers: { Accept: 'application/json' } });
      if (response.ok) {
        const data = await response.json();
        const badge = $('online-count');
        if (badge) { badge.textContent = data.pending; badge.hidden = !data.pending; }
        document.title = data.pending ? `(${data.pending}) ${baseTitle}` : baseTitle;
        if (data.latest && data.latest.id > read('aurora-last-order')) {
          write('aurora-last-order', data.latest.id);
          announce(data.latest);
        } else if (data.pending && Date.now() - lastRing > 30000) {
          ring(); // keep reminding while an order is waiting
        }
        if (!data.pending) $('toast').hidden = true;
        // Refresh the orders board when something changed, unless someone is typing on it.
        const typing = document.activeElement && ['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement.tagName);
        const filled = board && [...board.querySelectorAll('input:not([type=hidden])')].some((i) => i.value !== i.defaultValue);
        if (board && data.signature !== board.dataset.signature && !typing && !filled) await refreshBoard();
      }
    } catch (e) {}
    setTimeout(poll, 6000);
  }
  poll();
})();
