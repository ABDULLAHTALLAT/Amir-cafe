// Adds and removes repeated form rows (recipe lines, purchase lines).
(() => {
  document.querySelectorAll('[data-add-row]').forEach((button) => {
    const box = document.getElementById(button.dataset.addRow);
    let next = box.children.length;
    button.addEventListener('click', () => {
      const row = box.firstElementChild.cloneNode(true);
      row.querySelectorAll('input,select').forEach((field) => {
        field.name = field.name.replace(/\[\d+\]/, `[${next}]`);
        field.value = '';
      });
      next += 1;
      box.append(row);
    });
    box.addEventListener('click', (event) => {
      const remove = event.target.closest('[data-remove]');
      if (!remove) return;
      if (box.children.length > 1) remove.parentElement.remove();
      else remove.parentElement.querySelectorAll('input,select').forEach((field) => { field.value = ''; });
    });
  });
})();
