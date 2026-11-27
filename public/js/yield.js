// Calculator: how many cups a given weight of beans makes.
(() => {
  const input = document.getElementById('kilos');
  const update = () => {
    const grams = Math.max(0, parseFloat(input.value) || 0) * 1000;
    document.querySelectorAll('[data-grams]').forEach((cell) => {
      cell.textContent = Math.floor(grams / Number(cell.dataset.grams) + 1e-9);
    });
  };
  input.addEventListener('input', update);
  update();
})();
