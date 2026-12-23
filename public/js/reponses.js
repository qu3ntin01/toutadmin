(() => {
  const liste = document.querySelector('[data-reponse]');
  const zone = document.querySelector('textarea[name="body"]');
  if (!liste || !zone) return;
  liste.addEventListener('change', () => {
    const texte = liste.options[liste.selectedIndex].dataset.texte;
    if (texte) zone.value = zone.value.trim() ? `${zone.value.trimEnd()}\n\n${texte}` : texte;
    liste.selectedIndex = 0;
    zone.focus();
  });
})();
