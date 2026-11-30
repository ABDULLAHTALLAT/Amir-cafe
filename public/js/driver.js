// Sends the delivery person's position while this page is open.
(() => {
  const script = document.currentScript;
  const button = document.getElementById('share');
  const state = document.getElementById('share-state');
  let position = null;
  let sentAt = 0;
  let watch = null;
  let lock = null;

  const say = (text) => { state.textContent = text; };

  function stop(message) {
    if (watch !== null) navigator.geolocation.clearWatch(watch);
    watch = null;
    position = null;
    button.disabled = false;
    say(message);
  }

  async function send() {
    if (!position || Date.now() - sentAt < 4000) return;
    sentAt = Date.now();
    try {
      const response = await fetch(script.dataset.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': script.dataset.csrf },
        body: JSON.stringify({ lat: position.latitude, lng: position.longitude }),
      });
      if (response.status === 410) return stop(script.dataset.ended);
      say(response.ok ? `🟢 ${script.dataset.on}` : script.dataset.failed);
    } catch (e) {
      say(script.dataset.failed);
    }
  }

  // Ask the phone to keep the screen on, where the browser can.
  async function keepAwake() {
    try { if (navigator.wakeLock) lock = await navigator.wakeLock.request('screen'); } catch (e) {}
  }

  button.addEventListener('click', () => {
    if (!window.isSecureContext || !navigator.geolocation) return say(script.dataset.insecure);
    button.disabled = true;
    keepAwake();
    watch = navigator.geolocation.watchPosition(
      (found) => { position = found.coords; send(); },
      (error) => { if (error.code === 1) stop(script.dataset.denied); else say(script.dataset.failed); },
      { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 },
    );
  });
  document.addEventListener('visibilitychange', () => { if (!document.hidden && watch !== null) keepAwake(); });
  // Repeats the last position, so the customer knows it is still current when the delivery person stands still.
  setInterval(() => { if (watch !== null) send(); }, 15000);
})();
