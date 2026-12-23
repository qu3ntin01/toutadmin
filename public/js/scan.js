/*
 * Saisie par code-barres. Une douchette se comporte comme un clavier : elle
 * remplit le champ et valide seule, sans ce script. La caméra n'est proposée
 * que si le navigateur sait lire les codes (BarcodeDetector).
 */
(function () {
  'use strict';

  var bouton = document.getElementById('scan-camera');
  var video = document.getElementById('scan-video');
  var champ = document.getElementById('scan-code');
  if (!bouton || !video || !champ) return;
  if (!('BarcodeDetector' in window) || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) return;

  var flux = null;

  function arreter() {
    if (flux) flux.getTracks().forEach(function (piste) { piste.stop(); });
    flux = null;
    video.hidden = true;
  }

  function lire(detecteur) {
    if (!flux) return;
    detecteur.detect(video).catch(function () { return []; }).then(function (codes) {
      if (!flux) return;
      if (codes.length && codes[0].rawValue) {
        champ.value = codes[0].rawValue;
        arreter();
        champ.form.submit();
        return;
      }
      setTimeout(function () { lire(detecteur); }, 200);
    });
  }

  bouton.hidden = false;
  bouton.addEventListener('click', function () {
    if (flux) { arreter(); return; }
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (s) {
      flux = s;
      video.srcObject = s;
      video.hidden = false;
      return video.play().then(function () { lire(new window.BarcodeDetector()); });
    }).catch(function () {
      arreter();
      document.getElementById('scan-refus').hidden = false;
    });
  });
  window.addEventListener('pagehide', arreter);
})();
