// Small helpers around Leaflet. Map pictures come from OpenStreetMap, so maps need internet.
window.CafeMap = {
  create(element, center, zoom = 15) {
    const map = L.map(element).setView(center, zoom);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);
    return map;
  },

  pin(map, position, emoji, extra = '') {
    return L.marker(position, {
      icon: L.divIcon({ className: `map-pin ${extra}`, html: `<span>${emoji}</span>`, iconSize: [44, 44], iconAnchor: [22, 22] }),
      keyboard: false,
    }).addTo(map);
  },

  // A map where a tap chooses a place and fills two inputs.
  picker(element, latInput, lngInput, fallback) {
    const saved = latInput.value && lngInput.value ? [Number(latInput.value), Number(lngInput.value)] : null;
    const map = this.create(element, saved || fallback, saved ? 16 : 13);
    let marker = saved ? this.pin(map, saved, '📍') : null;
    const choose = (lat, lng, move) => {
      latInput.value = lat.toFixed(7);
      lngInput.value = lng.toFixed(7);
      if (marker) marker.setLatLng([lat, lng]);
      else marker = this.pin(map, [lat, lng], '📍');
      if (move) map.setView([lat, lng], 17);
      latInput.dispatchEvent(new Event('change', { bubbles: true }));
    };
    map.on('click', (event) => {
      const place = event.latlng.wrap();
      choose(place.lat, place.lng);
    });
    return { map, choose };
  },
};
