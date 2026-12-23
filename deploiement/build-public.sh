#!/usr/bin/env bash
# =============================================================================
# Toutadmin — fabrique des versions publiques
# =============================================================================
#
# Les dépôts de travail portent le code commenté ; le dépôt public ne reçoit
# que le résultat : sans commentaire, compacté, prêt à poser. Ce script fait la
# traduction, et lui seul — on ne modifie jamais une branche publique à la main.
#
#   ./build-public.sh node stable          # -> construit, sans pousser
#   ./build-public.sh node stable --push   # -> construit et pousse
#   ./build-public.sh php dev --push
#
# Éditions et canaux :
#   node  stable -> branche source « toutadmin »,    branche publique « node »
#   node  dev    -> branche source « toutadmin »,    branche publique « node-dev »
#   php   stable -> branche source « version-web »,  branche publique « php »
#   php   dev    -> branche source « version-web »,  branche publique « php-dev »
#
# Rien d'aléatoire : même source, même sortie, au bit près. La transformation
# préserve le comportement — Node par terser (compactage + renommage local,
# jamais des propriétés ni des chaînes, donc les « require » dynamiques et le
# SQL tiennent), PHP par « php_strip_whitespace » (le dépouilleur de la
# bibliothèque standard, qui connaît la grammaire du langage).
# -----------------------------------------------------------------------------
set -euo pipefail

EDITION="${1:-}"
CANAL="${2:-}"
POUSSER=0
[ "${3:-}" = "--push" ] && POUSSER=1

RACINE="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# Les dépôts publics : le principal (GitLab) et son miroir de secours (GitHub).
DEPOT_PUBLIC="${TOUTADMIN_PUBLIC:-https://repo.qu3ntin.com/toutadmin/toutadmin.git}"
DEPOT_SECOURS="${TOUTADMIN_SECOURS:-https://github.com/qu3ntin01/toutadmin.git}"
AUTEUR_NOM="quentin-creations.fr"
AUTEUR_MAIL="noreply@quentin-creations.fr"

rouge() { printf '\033[31m%s\033[0m\n' "$*" >&2; }
vert()  { printf '\033[32m%s\033[0m\n' "$*"; }
gris()  { printf '\033[90m%s\033[0m\n' "$*"; }

case "$EDITION/$CANAL" in
  node/stable) SOURCE=toutadmin;   CIBLE=node ;;
  node/dev)    SOURCE=toutadmin;   CIBLE=node-dev ;;
  php/stable)  SOURCE=version-web; CIBLE=php ;;
  php/dev)     SOURCE=version-web; CIBLE=php-dev ;;
  *) rouge "Usage : $0 <node|php> <stable|dev> [--push]"; exit 2 ;;
esac

# La source : une branche locale, ou sa copie de suivi si la locale manque.
REF=""
for essai in "refs/heads/$SOURCE" "refs/remotes/principal/$SOURCE" "refs/remotes/origin/$SOURCE"; do
  if git -C "$RACINE" rev-parse -q --verify "$essai" >/dev/null; then REF="$essai"; break; fi
done
[ -n "$REF" ] || { rouge "Branche source « $SOURCE » introuvable."; exit 1; }

TRAVAIL="$(mktemp -d)"
trap 'rm -rf "$TRAVAIL"' EXIT
SRC="$TRAVAIL/src"; mkdir -p "$SRC"

gris "Édition $EDITION, canal $CANAL"
gris "  source : $REF ($(git -C "$RACINE" rev-parse --short "$REF"))"
gris "  cible  : branche publique « $CIBLE »"

# On part de l'arbre exact de la branche source, sans son historique.
git -C "$RACINE" archive "$REF" | tar -x -C "$SRC"

# Ce qui ne part jamais au public : les tests, l'outillage d'atelier, les
# fichiers d'environnement local.
rm -rf "$SRC/tests" "$SRC/.claude" "$SRC/.github" "$SRC/deploiement/essais"
find "$SRC" -name '.env' -o -name '*.local' | xargs -r rm -f

compter() { find "$SRC" -type f -name "$1" | wc -l | tr -d ' '; }

if [ "$EDITION" = node ]; then
  NB=$(compter '*.js')
  gris "  minification de $NB fichiers JavaScript…"
  # terser, par fichier : on garde le découpage en modules. Compactage et
  # renommage des seules variables locales ; les propriétés et les chaînes
  # restent intactes, donc « require('./' + nom) » et le SQL ne bougent pas.
  while IFS= read -r f; do
    npx --yes terser@5.51.4 "$f" --compress --mangle -o "$f.min"
    mv "$f.min" "$f"
  done < <(find "$SRC/src" "$SRC/public" -name '*.js' 2>/dev/null)

  # Les gabarits : on retire les commentaires serveur « <%# … %> », qui ne
  # partent jamais au navigateur de toute façon, et les commentaires HTML.
  while IFS= read -r f; do
    perl -0777 -pe 's/<%#.*?%>//gs; s/<!--(?!\[if).*?-->//gs' -i "$f"
  done < <(find "$SRC/views" -name '*.ejs' 2>/dev/null)
else
  NB=$(compter '*.php')
  gris "  dépouillement de $NB fichiers PHP…"
  # php_strip_whitespace : retire commentaires et blancs en respectant la
  # grammaire (chaînes, heredocs, HTML en ligne préservés).
  while IFS= read -r f; do
    php -r 'echo php_strip_whitespace($argv[1]);' "$f" > "$f.min" && mv "$f.min" "$f"
  done < <(find "$SRC" -name '*.php')
fi

# Les feuilles de style, des deux côtés : on ôte les commentaires « /* … */ ».
while IFS= read -r f; do
  perl -0777 -pe 's{/\*.*?\*/}{}gs' -i "$f"
done < <(find "$SRC" -name '*.css' 2>/dev/null)

# Le dépôt public se lit tout seul : un seul README de pose, pas d'historique
# d'atelier. On fabrique une branche orpheline d'un seul commit.
cd "$SRC"
git init -q
git checkout -q --orphan "$CIBLE"
git add -A
VERSION="$(git -C "$RACINE" show "$REF:package.json" 2>/dev/null | sed -n 's/.*"version": *"\([^"]*\)".*/\1/p' | head -1 || true)"
[ -n "$VERSION" ] || VERSION="$(git -C "$RACINE" show "$REF:VERSION" 2>/dev/null | head -1 | tr -d ' \n' || true)"
GIT_AUTHOR_NAME="$AUTEUR_NOM" GIT_AUTHOR_EMAIL="$AUTEUR_MAIL" \
GIT_COMMITTER_NAME="$AUTEUR_NOM" GIT_COMMITTER_EMAIL="$AUTEUR_MAIL" \
  git commit -q -m "Toutadmin ${EDITION} ${VERSION:-} (${CANAL})"

vert "  build prêt : $(find . -path ./.git -prune -o -type f -print | wc -l | tr -d ' ') fichiers, $(du -sh --exclude=.git . | cut -f1)"

# Pour inspection ou vérification : BUILD_KEEP=<dossier> garde une copie du
# résultat (hors .git) sans rien changer au reste.
if [ -n "${BUILD_KEEP:-}" ]; then
  rm -rf "$BUILD_KEEP"; mkdir -p "$BUILD_KEEP"
  tar --exclude=.git -cf - . | tar -xf - -C "$BUILD_KEEP"
  gris "  copie gardée : $BUILD_KEEP"
fi

if [ "$POUSSER" = 1 ]; then
  for depot in "$DEPOT_PUBLIC" "$DEPOT_SECOURS"; do
    gris "  push -> $depot ($CIBLE)"
    if git push -q --force "$depot" "$CIBLE:refs/heads/$CIBLE" 2>/tmp/push.$$; then
      vert "    poussé."
    else
      rouge "    refusé : $(tail -1 /tmp/push.$$ 2>/dev/null)"
    fi
    rm -f /tmp/push.$$
  done
else
  gris "  (pas de --push : rien n'a été envoyé)"
fi
