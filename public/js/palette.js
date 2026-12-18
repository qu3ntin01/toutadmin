/* La palette de commandes. Ctrl+K (⌘+K sur Mac) ouvre une barre par-dessus
   n'importe quel écran : on tape, la liste des écrans et des enregistrements
   se met à jour, Entrée ouvre la ligne choisie.

   Ce script ne décide d'aucun droit : il affiche ce que /palette répond, et ce
   point ne répond que ce que la personne peut déjà ouvrir. Les libellés
   viennent de la page (bloc JSON « palette-labels ») — pas de dictionnaire ici.

   Sans JavaScript, rien n'est cassé : la recherche globale reste à /recherche. */
(function () {
  'use strict';

  var etiquettes = {};
  try {
    var bloc = document.getElementById('palette-labels');
    if (bloc) etiquettes = JSON.parse(bloc.textContent);
  } catch (e) { etiquettes = {}; }
  if (!etiquettes.placeholder) return;

  var fond = null;
  var champ = null;
  var liste = null;
  var lignes = [];
  var actif = -1;
  var minuteur = 0;
  var requete = 0;
  var avant = null;

  function el(nom, classe, texte) {
    var n = document.createElement(nom);
    if (classe) n.className = classe;
    if (texte !== undefined) n.textContent = texte;
    return n;
  }

  function construire() {
    fond = el('div', 'palette-fond');
    fond.setAttribute('hidden', '');
    var boite = el('div', 'palette');
    boite.setAttribute('role', 'dialog');
    boite.setAttribute('aria-modal', 'true');
    boite.setAttribute('aria-label', etiquettes.ouvrir || '');

    champ = el('input', 'palette-champ');
    champ.type = 'search';
    champ.autocomplete = 'off';
    champ.spellcheck = false;
    champ.placeholder = etiquettes.placeholder;
    champ.setAttribute('aria-label', etiquettes.placeholder);
    champ.setAttribute('role', 'combobox');
    champ.setAttribute('aria-expanded', 'true');
    champ.setAttribute('aria-controls', 'palette-liste');

    liste = el('ul', 'palette-liste');
    liste.id = 'palette-liste';
    liste.setAttribute('role', 'listbox');

    var pied = el('div', 'palette-pied', etiquettes.astuce || '');

    boite.appendChild(champ);
    boite.appendChild(liste);
    boite.appendChild(pied);
    fond.appendChild(boite);
    document.body.appendChild(fond);

    fond.addEventListener('mousedown', function (e) { if (e.target === fond) fermer(); });
    champ.addEventListener('input', function () {
      clearTimeout(minuteur);
      minuteur = setTimeout(chercher, 120);
    });
    champ.addEventListener('keydown', touche);
  }

  function dessiner(donnees) {
    liste.textContent = '';
    lignes = [];
    actif = -1;

    function section(titre, items, fabrique) {
      if (!items.length) return;
      var t = el('li', 'palette-section', titre);
      t.setAttribute('role', 'presentation');
      liste.appendChild(t);
      items.forEach(function (item) {
        var li = fabrique(item);
        li.setAttribute('role', 'option');
        li.id = 'palette-opt-' + lignes.length;
        li.addEventListener('mousedown', function (e) { e.preventDefault(); aller(item.href); });
        liste.appendChild(li);
        lignes.push({ li: li, href: item.href });
      });
    }

    section(etiquettes.ecrans || '', donnees.ecrans || [], function (e) {
      var li = el('li', 'palette-ligne');
      li.appendChild(el('span', 'palette-titre', e.titre));
      if (e.quoi) li.appendChild(el('span', 'palette-detail', e.quoi));
      return li;
    });
    section(etiquettes.resultats || '', donnees.resultats || [], function (r) {
      var li = el('li', 'palette-ligne');
      li.appendChild(el('span', 'palette-titre', r.libelle));
      var d = [r.source, r.detail].filter(Boolean).join(' · ');
      if (d) li.appendChild(el('span', 'palette-detail', d));
      return li;
    });

    if (!lignes.length) {
      var vide = el('li', 'palette-vide', etiquettes.aucun || '');
      vide.setAttribute('role', 'presentation');
      liste.appendChild(vide);
    } else {
      choisir(0);
    }
  }

  function choisir(i) {
    if (!lignes.length) return;
    if (actif >= 0 && lignes[actif]) {
      lignes[actif].li.classList.remove('is-active');
      lignes[actif].li.setAttribute('aria-selected', 'false');
    }
    actif = (i + lignes.length) % lignes.length;
    var l = lignes[actif];
    l.li.classList.add('is-active');
    l.li.setAttribute('aria-selected', 'true');
    champ.setAttribute('aria-activedescendant', l.li.id);
    if (l.li.scrollIntoView) l.li.scrollIntoView({ block: 'nearest' });
  }

  function chercher() {
    var moi = ++requete;
    var q = champ.value.trim();
    fetch('/palette?q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : { ecrans: [], resultats: [] }; })
      .then(function (d) { if (moi === requete) dessiner(d); })
      .catch(function () { if (moi === requete) dessiner({ ecrans: [], resultats: [] }); });
  }

  function aller(href) {
    if (href && href.charAt(0) === '/' && href.charAt(1) !== '/') window.location.href = href;
  }

  function touche(e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); choisir(actif + 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); choisir(actif - 1); }
    else if (e.key === 'Enter') {
      e.preventDefault();
      if (actif >= 0 && lignes[actif]) aller(lignes[actif].href);
    } else if (e.key === 'Escape') { e.preventDefault(); fermer(); }
    else if (e.key === 'Tab') { e.preventDefault(); }
  }

  function ouvrir() {
    if (!fond) construire();
    avant = document.activeElement;
    fond.removeAttribute('hidden');
    document.documentElement.classList.add('palette-ouverte');
    champ.value = '';
    chercher();
    champ.focus();
  }

  function fermer() {
    if (!fond) return;
    fond.setAttribute('hidden', '');
    document.documentElement.classList.remove('palette-ouverte');
    clearTimeout(minuteur);
    requete += 1;
    if (avant && avant.focus) avant.focus();
  }

  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && (e.key === 'k' || e.key === 'K')) {
      e.preventDefault();
      if (fond && !fond.hasAttribute('hidden')) fermer(); else ouvrir();
    }
  });

  document.addEventListener('click', function (e) {
    var declencheur = e.target.closest && e.target.closest('[data-palette-ouvrir]');
    if (declencheur) { e.preventDefault(); ouvrir(); }
  });
}());
