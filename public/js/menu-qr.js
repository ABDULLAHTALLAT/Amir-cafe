// Draws the table card: a QR code in the shop colours with the logo in the middle.
(() => {
  const canvas = document.getElementById('qr');
  const W = 1000;
  const H = 1360;
  canvas.width = W;
  canvas.height = H;
  const g = canvas.getContext('2d');

  // Error correction "H" keeps the code readable with the logo covering the centre.
  const code = qrcode(0, 'H');
  code.addData(unescape(encodeURIComponent(canvas.dataset.url)));
  code.make();
  const count = code.getModuleCount();
  const size = 680;
  const cell = size / count;
  const left = (W - size) / 2;
  // The white plate starts below the caption; its quiet zone is four modules wide.
  const plateTop = 322;
  const top = plateTop + cell * 4;

  const box = (x, y, w, h, r, fill) => { g.beginPath(); g.roundRect(x, y, w, h, r); g.fillStyle = fill; g.fill(); };

  function draw(logo) {
    g.fillStyle = '#0a0c11';
    g.fillRect(0, 0, W, H);
    g.textAlign = 'center';
    g.fillStyle = '#ffffff';
    g.font = "800 104px Cairo, sans-serif";
    g.fillText(canvas.dataset.name, W / 2, 148);
    const aurora = g.createLinearGradient(220, 0, 780, 0);
    ['#33e6a0', '#25cdf7', '#9d6bff'].forEach((c, i) => aurora.addColorStop(i / 2, c));
    box(250, 186, 500, 10, 5, aurora);
    g.font = "700 48px Cairo, sans-serif";
    g.fillStyle = '#c9d2e3';
    g.fillText('امسح الكود وشوف المنيو', W / 2, 272);

    // A white plate with a quiet zone of four modules around the code.
    const quiet = cell * 4;
    box(left - quiet, plateTop, size + quiet * 2, size + quiet * 2, 44, '#ffffff');
    const y0 = top;
    // Dark colours only, so cameras keep a strong contrast.
    const ink = g.createLinearGradient(left, y0, left + size, y0 + size);
    ['#04553b', '#074a70', '#3b1a80'].forEach((c, i) => ink.addColorStop(i / 2, c));

    const inFinder = (r, c) => (r < 7 && c < 7) || (r < 7 && c >= count - 7) || (r >= count - 7 && c < 7);
    for (let r = 0; r < count; r += 1) {
      for (let c = 0; c < count; c += 1) {
        if (code.isDark(r, c) && !inFinder(r, c)) box(left + c * cell + cell * 0.04, y0 + r * cell + cell * 0.04, cell * 0.92, cell * 0.92, cell * 0.38, ink);
      }
    }
    [[0, 0], [0, count - 7], [count - 7, 0]].forEach(([r, c]) => {
      const x = left + c * cell;
      const y = y0 + r * cell;
      box(x, y, cell * 7, cell * 7, cell * 1.8, '#0a0c11');
      box(x + cell, y + cell, cell * 5, cell * 5, cell * 1.1, '#ffffff');
      box(x + cell * 2, y + cell * 2, cell * 3, cell * 3, cell * 0.8, ink);
    });

    if (logo) {
      const badge = size * 0.2;
      const x = W / 2 - badge / 2;
      const y = y0 + size / 2 - badge / 2;
      box(x - 8, y - 8, badge + 16, badge + 16, 30, '#ffffff');
      g.save();
      g.beginPath();
      g.roundRect(x, y, badge, badge, 24);
      g.clip();
      g.drawImage(logo, x, y, badge, badge);
      g.restore();
    }

    g.fillStyle = '#ffffff';
    g.font = "800 54px Cairo, sans-serif";
    g.fillText(canvas.dataset.table ? `TABLE ${canvas.dataset.table} — SCAN TO ORDER` : 'SCAN FOR OUR MENU', W / 2, 1258);
    box(400, 1292, 200, 8, 4, aurora);
  }

  const image = new Image();
  const render = () => {
    const ready = document.fonts ? Promise.all([document.fonts.load('800 104px Cairo', 'A'), document.fonts.load('700 48px Cairo', 'م')]) : Promise.resolve();
    ready.catch(() => {}).then(() => draw(image.naturalWidth ? image : null));
  };
  image.onload = render;
  image.onerror = render;
  image.src = canvas.dataset.logo;

  document.getElementById('download').addEventListener('click', () => {
    const link = document.createElement('a');
    link.download = 'menu-qr.png';
    link.href = canvas.toDataURL('image/png');
    link.click();
  });
  document.getElementById('print').addEventListener('click', () => {
    const win = window.open('', '_blank');
    if (!win) return;
    const picture = win.document.createElement('img');
    picture.style.cssText = 'width:100%;max-width:120mm;display:block;margin:auto;-webkit-print-color-adjust:exact;print-color-adjust:exact';
    picture.onload = () => win.print();
    picture.src = canvas.toDataURL('image/png');
    win.document.body.append(picture);
  });
})();
