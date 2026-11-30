// Follows one order: moving progress bar, the delivery person on the map, and an alert at every change.
(() => {
  const data = JSON.parse(document.getElementById('track-data').textContent);
  const T = data.text;
  const $ = (id) => document.getElementById(id);
  const ACTIVE = ['pending', 'preparing', 'ready', 'on_the_way'];
  const ICONS = { pending: '📨', preparing: '👨‍🍳', ready: '🛍️', on_the_way: data.type === 'delivery' ? '🛵' : '🚶', completed: '✅', rejected: '❌', cancelled: '❌' };
  let order = data.order;
  let receivedAt = Date.now();
  let audio = null;
  let timer = null;

  /* Sound and notifications */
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

  function alertCustomer() {
    chime();
    $('notice').textContent = `🔔 ${order.label}`;
    $('notice').hidden = false;
    setTimeout(() => { $('notice').hidden = true; }, 12000);
    // System notifications are available only when the menu is served over https.
    if ('Notification' in window && Notification.permission === 'granted') {
      try { new Notification(order.label); } catch (e) {}
    }
  }

  /* The progress bar follows the time the staff estimated. The last step is filled only by the staff. */
  function tick() {
    const index = data.steps.indexOf(order.status);
    const passed = (Date.now() - receivedAt) / 1000;
    const part = order.timing ? (order.timing.elapsed + passed) / order.timing.total : null;
    [...$('progress').children].forEach((segment, i) => {
      const here = i === index && order.status !== 'completed';
      segment.classList.toggle('waiting', here && part === null);
      let width = i < index || order.status === 'completed' ? 100 : 0;
      if (here) width = part === null ? 45 : Math.min(95, Math.max(6, part * 100));
      segment.firstElementChild.style.width = `${width}%`;
    });
  }

  /* Delivery person on the map */
  let map = null;
  let rider = null;
  let followed = false;

  function showRider() {
    const box = $('rider');
    if (!box) return;
    const driver = order.driver;
    box.hidden = !driver;
    if (!driver) return;
    $('driver-name').textContent = driver.name || '';
    $('driver-phone').textContent = driver.phone || '';
    $('call').href = `tel:${driver.phone}`;
    const digits = String(driver.phone || '');
    $('whatsapp').href = `https://wa.me/${digits.startsWith('+') ? digits.slice(1) : digits.replace(/^0/, '20')}`;

    const position = driver.lat === null ? null : [driver.lat, driver.lng];
    let note = T.noPosition;
    if (position) {
      note = driver.seen_seconds > 90 ? T.old.replace(':minutes', Math.max(1, Math.round(driver.seen_seconds / 60))) : T.updated;
    }

    if (window.L && (position || data.home || data.cafe)) {
      $('map').hidden = false;
      if (!map) {
        map = window.CafeMap.create($('map'), position || data.home || data.cafe, 15);
        map.on('zoomstart', () => $('map').classList.add('zooming'));
        map.on('zoomend', () => setTimeout(() => $('map').classList.remove('zooming'), 50));
        if (data.home) window.CafeMap.pin(map, data.home, '🏠');
        if (data.cafe) window.CafeMap.pin(map, data.cafe, '☕');
        const known = [data.home, data.cafe].filter(Boolean);
        if (known.length > 1) map.fitBounds(known, { padding: [40, 40] });
      }
      if (position) {
        if (!rider) rider = window.CafeMap.pin(map, position, '🛵', 'rider');
        else rider.setLatLng(position);
        if (data.home) note += ` · ${T.away.replace(':distance', (map.distance(position, data.home) / 1000).toFixed(1))}`;
        if (!followed) {
          followed = true;
          if (data.home) map.fitBounds([position, data.home], { padding: [45, 45], maxZoom: 16 });
          else map.setView(position, 16);
        } else if (!map.getBounds().pad(-0.1).contains(position)) {
          map.panTo(position);
        }
      }
    } else {
      $('map').hidden = true;
    }
    $('position-note').textContent = note;
  }

  function show() {
    $('label').textContent = order.label;
    $('icon').textContent = ICONS[order.status] || '';
    $('state').dataset.state = order.status;
    $('reason').textContent = order.reason || '';
    $('reason').hidden = !order.reason;
    $('eta-box').hidden = order.eta === null;
    if (order.eta !== null) {
      $('eta-label').textContent = data.type === 'delivery' ? T.expected : T.readyIn;
      $('eta-label').hidden = order.eta === 0;
      $('eta').textContent = order.eta === 0 ? T.late : `${order.eta} ${T.minutes}`;
      $('eta').style.fontSize = order.eta === 0 ? '18px' : '';
    }
    const index = data.steps.indexOf(order.status);
    $('timeline-box').hidden = index === -1;
    $('progress').hidden = index === -1;
    document.querySelectorAll('[data-step]').forEach((step, i) => {
      step.classList.toggle('done', i <= index);
      step.classList.toggle('now', i === index);
    });
    tick();
    showRider();
  }

  async function refresh() {
    clearTimeout(timer);
    try {
      const response = await fetch(data.statusUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (response.ok) {
        const next = await response.json();
        const changed = next.status !== order.status;
        order = next;
        receivedAt = Date.now();
        show();
        if (changed) alertCustomer();
      }
    } catch (e) {}
    // The map needs fresher news while the order is on the road.
    if (ACTIVE.includes(order.status)) timer = setTimeout(refresh, order.driver ? 4000 : 5000);
  }

  $('enable').addEventListener('click', () => {
    unlock();
    if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
    setTimeout(chime, 100);
    $('enable').textContent = `✅ ${T.sound}`;
  });
  document.addEventListener('pointerdown', unlock);
  // Check at once when the customer comes back to the page.
  document.addEventListener('visibilitychange', () => { if (!document.hidden && ACTIVE.includes(order.status)) refresh(); });

  show();
  setInterval(tick, 1000);
  if (ACTIVE.includes(order.status)) timer = setTimeout(refresh, 4000);
})();
