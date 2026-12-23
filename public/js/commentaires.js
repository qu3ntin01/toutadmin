/* Fil de commentaires — l'autocomplétion des mentions, par-dessus un formulaire
   qui marche déjà sans elle. On tape « @ », une liste des personnes apparaît ;
   en choisir une insère son nom et retient son identifiant. Le serveur ne se
   fie jamais au texte : il ne prévient que les identifiants envoyés à part. */
(function () {
  'use strict';

  function poser(form) {
    var zone = form.querySelector('.comment-input');
    var champMentions = form.querySelector('[data-comment-mentions]');
    if (!zone || !champMentions) return;

    var gens = [];
    try { gens = JSON.parse(decodeURIComponent(zone.getAttribute('data-mentionnables') || '%5B%5D')); } catch (e) { gens = []; }
    if (!gens.length) return;

    var retenus = {};
    var menu = null;
    var surligne = -1;

    function fermer() { if (menu) { menu.remove(); menu = null; surligne = -1; } }

    function motCourant() {
      var pos = zone.selectionStart;
      var avant = zone.value.slice(0, pos);
      var m = avant.match(/@([\p{L}\p{N}\-' ]{0,40})$/u);
      return m ? { terme: m[1], debut: pos - m[0].length, fin: pos } : null;
    }

    function choisir(personne, ctx) {
      var avant = zone.value.slice(0, ctx.debut);
      var apres = zone.value.slice(ctx.fin);
      var insert = '@' + personne.nom + ' ';
      zone.value = avant + insert + apres;
      var p = (avant + insert).length;
      zone.setSelectionRange(p, p);
      retenus[personne.id] = true;
      syncMentions();
      fermer();
      zone.focus();
    }

    function syncMentions() {
      // On ne garde un identifiant que si son nom figure encore dans le texte.
      var ids = Object.keys(retenus).filter(function (id) {
        var p = gens.find(function (g) { return String(g.id) === String(id); });
        return p && zone.value.indexOf('@' + p.nom) !== -1;
      });
      champMentions.value = ids.join(',');
    }

    function afficher(ctx) {
      fermer();
      var terme = (ctx.terme || '').toLowerCase();
      var choix = gens.filter(function (g) { return g.nom.toLowerCase().indexOf(terme) !== -1; }).slice(0, 6);
      if (!choix.length) return;
      menu = document.createElement('ul');
      menu.className = 'mention-menu';
      choix.forEach(function (personne, i) {
        var li = document.createElement('li');
        li.className = 'mention-option' + (i === 0 ? ' is-active' : '');
        li.textContent = personne.nom;
        li.addEventListener('mousedown', function (e) { e.preventDefault(); choisir(personne, ctx); });
        menu.appendChild(li);
      });
      surligne = 0;
      zone.parentNode.insertBefore(menu, zone.nextSibling);
    }

    function bouger(delta) {
      if (!menu) return;
      var options = menu.querySelectorAll('.mention-option');
      if (!options.length) return;
      options[surligne] && options[surligne].classList.remove('is-active');
      surligne = (surligne + delta + options.length) % options.length;
      options[surligne].classList.add('is-active');
    }

    zone.addEventListener('input', function () {
      var ctx = motCourant();
      syncMentions();
      if (ctx) afficher(ctx); else fermer();
    });

    zone.addEventListener('keydown', function (e) {
      if (!menu) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); bouger(1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); bouger(-1); }
      else if (e.key === 'Enter' || e.key === 'Tab') {
        var ctx = motCourant();
        var options = menu.querySelectorAll('.mention-option');
        if (ctx && options[surligne]) {
          e.preventDefault();
          var nom = options[surligne].textContent;
          var personne = gens.find(function (g) { return g.nom === nom; });
          if (personne) choisir(personne, ctx);
        }
      } else if (e.key === 'Escape') { fermer(); }
    });

    zone.addEventListener('blur', function () { setTimeout(fermer, 120); });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var formulaires = document.querySelectorAll('[data-comment-form]');
    for (var i = 0; i < formulaires.length; i += 1) poser(formulaires[i]);
  });
}());
