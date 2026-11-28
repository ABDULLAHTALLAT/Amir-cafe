// The customer's own list. It stays on their phone; nothing is sent to the café system.
(() => {
  const KEY = 'aurora-menu-v1';
  const $ = (id) => document.getElementById(id);
  const items = {};
  document.querySelectorAll('[data-add]').forEach((b) => {
    items[b.dataset.add] = { name: b.dataset.name, price: Number(b.dataset.price) };
  });
  let picked = {};
  try { picked = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) {}
  Object.keys(picked).forEach((id) => { if (!items[id]) delete picked[id]; });

  const change = (id, delta) => {
    const quantity = Math.min(50, (picked[id] || 0) + delta);
    if (quantity > 0) picked[id] = quantity; else delete picked[id];
    render();
  };

  const button = (label, onClick) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.textContent = label;
    b.onclick = onClick;
    return b;
  };

  function render() {
    let count = 0;
    let total = 0;
    $('picked').replaceChildren(...Object.entries(picked).map(([id, quantity]) => {
      count += quantity;
      total += items[id].price * quantity;
      const row = document.createElement('li');
      const name = document.createElement('span');
      name.textContent = items[id].name;
      const amount = document.createElement('b');
      amount.textContent = quantity;
      row.append(name, button('−', () => change(id, -1)), amount, button('+', () => change(id, 1)));
      return row;
    }));
    $('count').textContent = count;
    $('total').textContent = $('bar-total').textContent = (total / 100).toFixed(2);
    $('bar').hidden = count === 0;
    if (!count && $('sheet').open) $('sheet').close();
    try { localStorage.setItem(KEY, JSON.stringify(picked)); } catch (e) {}
  }

  document.querySelectorAll('[data-add]').forEach((b) => b.addEventListener('click', () => change(b.dataset.add, 1)));
  $('bar').addEventListener('click', () => $('sheet').showModal());
  $('close').addEventListener('click', () => $('sheet').close());
  $('clear').addEventListener('click', () => { picked = {}; render(); });

  // Highlight the section being read.
  const chips = [...document.querySelectorAll('.chips a')];
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      chips.forEach((chip) => {
        const on = chip.hash === `#${entry.target.id}`;
        chip.classList.toggle('on', on);
        if (on) chip.parentElement.scrollBy({ left: chip.getBoundingClientRect().left - 16 - (document.dir === 'rtl' ? window.innerWidth - chip.offsetWidth - 32 : 0) });
      });
    }), { rootMargin: '-25% 0px -70% 0px' });
    document.querySelectorAll('main section').forEach((s) => observer.observe(s));
  }
  render();
})();
