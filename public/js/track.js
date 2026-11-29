// Follows one order and alerts the customer whenever its status changes.
(() => {
  const script = document.currentScript;
  const $ = (id) => document.getElementById(id);
  const ACTIVE = ['pending', 'preparing', 'ready', 'on_the_way'];
  const ICONS = { pending: '📨', preparing: '👨‍🍳', ready: '🛍️', on_the_way: script.dataset.type === 'delivery' ? '🛵' : '🚶', completed: '✅', rejected: '❌', cancelled: '❌' };
  let status = script.dataset.status;
  let audio = null;

  function unlock() {
    const Context = window.AudioContext || window.webkitAudioContext;
    if (!audio && Context) audio = new Context();
    if (audio && audio.state === 'suspended') audio.resume();
  }

  function chime() {
    if (navigator.vibrate) navigator.vibrate([250, 100, 250]);
    if (!audio || audio.state !== 'running') return;
    [0, 0.25].forEach((delay, i) => {
      const tone = audio.createOscillator();
      const volume = audio.createGain();
      tone.frequency.value = [988, 1319][i];
      volume.gain.setValueAtTime(0.35, audio.currentTime + delay);
      volume.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + delay + 0.3);
      tone.connect(volume).connect(audio.destination);
      tone.start(audio.currentTime + delay);
      tone.stop(audio.currentTime + delay + 0.3);
    });
  }

  function show(order) {
    $('label').textContent = order.label;
    $('icon').textContent = ICONS[order.status] || '';
    $('reason').textContent = order.reason || '';
    $('reason').hidden = !order.reason;
    const steps = [...document.querySelectorAll('[data-step]')];
    const index = steps.findIndex((step) => step.dataset.step === order.status);
    $('timeline-box').hidden = index === -1;
    steps.forEach((step, i) => {
      step.classList.toggle('done', i <= index);
      step.classList.toggle('now', i === index);
    });
  }

  function alertCustomer(order) {
    chime();
    $('notice').textContent = `🔔 ${order.label}`;
    $('notice').hidden = false;
    setTimeout(() => { $('notice').hidden = true; }, 12000);
    // System notifications are available only when the menu is served over https.
    if ('Notification' in window && Notification.permission === 'granted') {
      try { new Notification(order.label); } catch (e) {}
    }
  }

  async function poll() {
    if (!ACTIVE.includes(status)) return;
    try {
      const response = await fetch(script.dataset.url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (response.ok) {
        const order = await response.json();
        if (order.status !== status) {
          status = order.status;
          show(order);
          alertCustomer(order);
        }
      }
    } catch (e) {}
    setTimeout(poll, 5000);
  }

  $('enable').addEventListener('click', () => {
    unlock();
    if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
    setTimeout(chime, 100);
    $('enable').textContent = `✅ ${script.dataset.enabled}`;
  });
  document.addEventListener('pointerdown', unlock);
  // Check at once when the customer comes back to the page.
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && ACTIVE.includes(status)) {
      fetch(script.dataset.url, { headers: { Accept: 'application/json' }, cache: 'no-store' })
        .then((r) => (r.ok ? r.json() : null))
        .then((order) => { if (order && order.status !== status) { status = order.status; show(order); alertCustomer(order); } })
        .catch(() => {});
    }
  });
  $('icon').textContent = ICONS[status] || '';
  setTimeout(poll, 4000);
})();
