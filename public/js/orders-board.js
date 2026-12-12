// Order line: pick an order to see its items and details, and filter the line by type.
(() => {
  const board = document.getElementById('orders-board');
  if (!board) return;
  let selected = null;
  let filter = 'all';

  function apply() {
    const orders = [...board.querySelectorAll('.mini')];
    const visible = orders.filter((o) => filter === 'all' || o.dataset.type === filter);
    // Keep the chosen order if it is still in the line; otherwise move to the first (new orders come first).
    if (!visible.some((o) => o.dataset.order === selected)) selected = visible[0] ? visible[0].dataset.order : null;
    orders.forEach((o) => { o.hidden = !visible.includes(o); o.classList.toggle('on', o.dataset.order === selected); });
    board.querySelectorAll('[data-filter]').forEach((b) => b.classList.toggle('on', b.dataset.filter === filter));
    board.querySelectorAll('[data-items]').forEach((el) => { el.hidden = el.dataset.items !== selected; });
    board.querySelectorAll('[data-detail]').forEach((el) => { el.hidden = el.dataset.detail !== selected; });
    board.querySelectorAll('.empty-pick').forEach((el) => { el.hidden = selected !== null; });
  }

  board.addEventListener('click', (event) => {
    const mini = event.target.closest('.mini');
    const tab = event.target.closest('[data-filter]');
    if (mini) selected = mini.dataset.order;
    if (tab) filter = tab.dataset.filter;
    if (mini || tab) {
      apply();
      // On a narrow screen the details sit below the line, so bring them into view.
      if (mini && window.innerWidth < 1100) board.querySelector('.resto-side').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
  // The board is replaced when a new order arrives; the same order stays chosen.
  document.addEventListener('board:updated', apply);
  apply();
})();
