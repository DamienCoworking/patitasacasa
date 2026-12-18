(() => {
  const d = document.querySelector('[data-qr]');
  const q = qrcode(0, 'M'); q.addData(d.dataset.qr); q.make();
  d.innerHTML = q.createSvgTag({ scalable: true, margin: 0 });
  document.querySelector('[data-imprimir]').addEventListener('click', () => window.print());
})();
