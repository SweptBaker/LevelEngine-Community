(() => {
  const buttons = [...document.querySelectorAll('[data-lg-game]')];
  const cards = [...document.querySelectorAll('[data-lg-server-game]')];
  const empty = document.querySelector('[data-lg-empty]');
  for (const button of buttons) button.addEventListener('click', () => {
    const game = button.dataset.lgGame;
    let visible = 0;
    for (const card of cards) { card.hidden = game !== 'all' && card.dataset.lgServerGame !== game; if (!card.hidden) visible++; }
    for (const option of buttons) { const active = option === button; option.classList.toggle('active', active); option.setAttribute('aria-pressed', String(active)); }
    if (empty) { empty.hidden = visible > 0; if (!visible) empty.textContent = 'Brak serwerów w tej kategorii.'; }
  });
})();
