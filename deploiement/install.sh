#!/usr/bin/env bash
# =============================================================================
# Toutadmin — édition Node : installation sur un serveur Linux
# =============================================================================
#
#     curl -fsSL https://repo.qu3ntin.com/toutadmin/toutadmin/-/raw/node/deploiement/install.sh | sudo bash
#     sudo ./install.sh --port 3000 --domaine intranet.exemple.fr
#     sudo ./install.sh --dev          # la branche de développement
#
# Lancé seul, sans dossier de produit autour de lui, il va chercher le code
# dans le dépôt public — la branche stable, ou celle de développement avec
# --dev —, par curl et tar : ni git, ni compte, ni clé.
#
# Ce que fait ce script, et surtout ce qu'il ne fait pas.
#
# Il met le moteur en place : Node, un utilisateur système, le code dans
# /opt, les données dans /var/lib, un service qui redémarre tout seul, et —
# si on lui donne un domaine — un reverse-proxy avec son certificat. Puis il
# s'arrête et donne une adresse.
#
# Il ne pose ni base, ni compte d'administration, ni licence. C'est
# l'assistant qui le fait, dans le navigateur, en huit étapes, et qui se
# ferme de lui-même une fois le compte créé. Un script qui poserait le
# compte à la place de l'assistant devrait aussi choisir un mot de passe,
# donc l'écrire quelque part — et ce quelque part serait le maillon faible de
# toute l'installation.
#
# Il est fait pour être relancé : chaque étape regarde d'abord si elle a déjà
# été faite. Relancer après un échec reprend où l'on en était, et relancer sur
# une instance qui tourne ne touche pas à ses données.
#
# ── Où il tourne ────────────────────────────────────────────────────────────
#
#   Debian 11, 12, 13 — Ubuntu 22.04, 24.04, 26.04, et tout ce qui a apt
#   AlmaLinux, Rocky, RHEL, CentOS Stream, Oracle Linux — 8, 9 et 10
#   Amazon Linux 2023, Fedora
#   openSUSE Leap 15 et 16, SLES 15 et 16
#   Arch
#   Alpine (sans systemd : le service est à lancer à la main)
#
# Sur x86_64 comme sur arm64, avec glibc (2.28 et plus) comme avec musl.
# Quand la distribution ne sert pas la version de Node qu'il faut, le script
# prend l'archive officielle de nodejs.org et en vérifie la somme SHA-256 :
# c'est le même chemin partout, y compris sur ce que le dépôt de Node ne sert
# pas (SUSE, Arch, Alpine).
#
# Trois choses lui valent sa place sur Enterprise Linux, et aucune n'est
# décorative :
#
#   SELinux y est contraignant. Sans « httpd_can_network_connect », nginx ne
#   peut pas joindre le service local : le visiteur reçoit 502, le journal
#   dit « Permission denied », le service tourne parfaitement, et l'on cherche
#   une heure du mauvais côté. On ne désactive jamais SELinux pour autant.
#
#   firewalld y est allumé et ferme le web. Le site est injoignable sans le
#   moindre message d'erreur, puisque rien n'a échoué.
#
#   La modularité a disparu en 10. « dnf module enable » y est une commande
#   qui n'existe pas — un script qui l'appelle sans regarder échoue sur la
#   distribution la plus récente.
#
# « --simulation » dit ce qui serait fait sur cette machine-ci, sans rien
# poser. Neuf distributions sont éprouvées à chaque modification par
# « deploiement/essais/distributions.sh », qui les joue avec de faux outils.
# -----------------------------------------------------------------------------
set -euo pipefail

VERSION_NODE=22
UTILISATEUR=toutadmin
DOSSIER=/opt/toutadmin
DONNEES=/var/lib/toutadmin
PORT=3000
ECOUTE=""
WAF=""
DOMAINE=""
SOURCE=""
COURRIEL=""
SIMULATION=0
# Le dépôt public du produit : une branche par édition et par canal. « node »
# est la version stable, « node-dev » celle qu'on développe.
DEPOT="${TOUTADMIN_DEPOT:-https://repo.qu3ntin.com/toutadmin/toutadmin}"
BRANCHE=node

# Le fichier qui décrit la distribution. Paramétrable pour que le banc
# d'essai puisse jouer AlmaLinux 10 sur une machine qui ne l'est pas : c'est
# la seule façon d'éprouver ce script sur huit distributions sans huit
# serveurs.
OS_RELEASE="${OS_RELEASE:-/etc/os-release}"

rouge() { printf '\033[31m%s\033[0m\n' "$*" >&2; }
vert()  { printf '\033[32m%s\033[0m\n' "$*"; }
gris()  { printf '\033[90m%s\033[0m\n' "$*"; }
titre() { printf '\n\033[1m%s\033[0m\n' "$*"; }

aide() {
  cat <<'FIN'
Usage : sudo ./install.sh [options]

  --port <n>          Port d'écoute du service (défaut : 3000)
  --listen <adr>      Adresse d'écoute (LISTEN_ADDR), ex. 127.0.0.1 : l'instance
                      n'est alors joignable que depuis cette machine. Hors
                      boucle locale, l'assistant exige un INSTALL_TOKEN, que le
                      script pose lui-même. Défaut : toutes les interfaces.
  --waf <adr>         Place l'instance derrière un pare-feu applicatif
                      (ToutWAF) : règle TRUST_PROXY sur son adresse ou sa
                      plage (« 10.0.0.0/8,192.0.2.10 »), pour que les limites
                      de débit et le journal d'audit voient l'adresse du
                      visiteur et non celle du pare-feu.
  --dossier <chemin>  Où poser le code (défaut : /opt/toutadmin)
  --donnees <chemin>  Où ranger la base et les fichiers (défaut : /var/lib/toutadmin)
  --source <chemin>   Le code à installer : une archive .tar.gz, un dossier, ou
                      rien — auquel cas le dossier courant sert de source s'il
                      porte un package.json, et sinon le dépôt public.
  --domaine <nom>     Pose un reverse-proxy nginx sur ce domaine, et un
                      certificat Let's Encrypt si certbot est disponible.
  --courriel <adr>    L'adresse que Let's Encrypt utilise pour les avis
                      d'expiration. Demandée seulement avec --domaine.
  --dev               Installe la branche de développement plutôt que la stable.
  --branche <nom>     Une autre branche du dépôt public (défaut : node).
  --depot <url>       Un autre dépôt (défaut : le dépôt public du produit).
  --simulation        Dit ce qui serait fait sur cette machine, et s'arrête
                      sans rien poser. Utile avant de lancer pour de vrai sur
                      un serveur qui sert déjà, et pour savoir ce que le
                      script a reconnu de la distribution.
  --aide              Ce message.
FIN
}

while [ $# -gt 0 ]; do
  case "$1" in
    --port)     PORT="$2"; shift 2 ;;
    --listen)   ECOUTE="$2"; shift 2 ;;
    --waf)      WAF="$2"; shift 2 ;;
    --dossier)  DOSSIER="$2"; shift 2 ;;
    --donnees)  DONNEES="$2"; shift 2 ;;
    --source)   SOURCE="$2"; shift 2 ;;
    --domaine)  DOMAINE="$2"; shift 2 ;;
    --courriel) COURRIEL="$2"; shift 2 ;;
    --dev)      BRANCHE=node-dev; shift ;;
    --branche)  BRANCHE="$2"; shift 2 ;;
    --depot)    DEPOT="${2%/}"; shift 2 ;;
    --simulation|--dry-run) SIMULATION=1; shift ;;
    --aide|-h)  aide; exit 0 ;;
    *) rouge "Option inconnue : $1"; aide; exit 2 ;;
  esac
done

# Les deux valeurs finissent dans un fichier de service : on n'y laisse passer
# que ce qu'une adresse, une plage ou une liste de plages peut contenir.
if [ -n "$ECOUTE" ] && ! printf '%s' "$ECOUTE" | grep -Eq '^[0-9A-Fa-f:.]+$|^localhost$'; then
  rouge "--listen : « $ECOUTE » n'est pas une adresse IP."; exit 2
fi
if [ -n "$WAF" ] && ! printf '%s' "$WAF" | grep -Eq '^[0-9A-Fa-f:./,]+$'; then
  rouge "--waf : « $WAF » doit être une adresse, une plage (10.0.0.0/8) ou une liste séparée par des virgules."; exit 2
fi
# Où nginx joint le service : l'adresse d'écoute, quand elle est posée et précise.
case "$ECOUTE" in ""|0.0.0.0|::) HOTE_LOCAL=127.0.0.1 ;; localhost) HOTE_LOCAL=127.0.0.1 ;; *) HOTE_LOCAL="$ECOUTE" ;; esac
# Qui peut dire « le visiteur est tel autre » : le pare-feu, et nginx s'il est là.
CONFIANCE=""
if [ -n "$WAF" ]; then
  CONFIANCE="$WAF"
  [ -n "$DOMAINE" ] && CONFIANCE="$CONFIANCE,127.0.0.1"
elif [ -n "$DOMAINE" ]; then
  CONFIANCE=1
fi
# Hors boucle locale, l'assistant exige un jeton : on le pose, ou on garde celui qu'on a reçu.
JETON_INSTALL="${INSTALL_TOKEN:-}"
case "$ECOUTE" in
  ""|127.*|::1|localhost) ;;
  *) [ -n "$JETON_INSTALL" ] || JETON_INSTALL="$(head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n')" ;;
esac

# En simulation, on ne touche à rien : être root n'est pas nécessaire.
[ "$SIMULATION" = 1 ] || [ "$(id -u)" -eq 0 ] \
  || { rouge "Ce script pose un service système : lancez-le avec sudo."; exit 1; }

# ── Quelle distribution ? ────────────────────────────────────────────────────
#
# Deux questions, pas une.
#
# Le gestionnaire de paquets dit la commande à écrire. Mais il ne suffit pas :
# AlmaLinux, Rocky et RHEL ont tous « dnf » et pourtant leur version change ce
# qui marche — la modularité a disparu en 10, et il faut savoir si l'on y est.
# Le nom et la version viennent donc d'os-release, qui est le seul endroit où
# toutes les distributions se décrivent de la même façon.
if   command -v apt-get >/dev/null 2>&1; then FAMILLE=apt
elif command -v dnf     >/dev/null 2>&1; then FAMILLE=dnf
elif command -v yum     >/dev/null 2>&1; then FAMILLE=dnf; DNF=yum
elif command -v zypper  >/dev/null 2>&1; then FAMILLE=zypper
elif command -v pacman  >/dev/null 2>&1; then FAMILLE=pacman
elif command -v apk     >/dev/null 2>&1; then FAMILLE=apk
else
  rouge "Aucun gestionnaire de paquets connu (apt, dnf, zypper, pacman, apk)."
  rouge "Posez Node ${VERSION_NODE} à la main, puis relancez — le reste ne dépend pas de la distribution."
  exit 1
fi
DNF="${DNF:-dnf}"

DISTRO_ID=""; DISTRO_NOM=""; DISTRO_VERSION=""; DISTRO_LIKE=""
if [ -r "$OS_RELEASE" ]; then
  # Lu dans un sous-shell : ce fichier pose une dizaine de variables, et
  # certaines — « VERSION », « NAME » — écraseraient les nôtres.
  DISTRO_ID="$(. "$OS_RELEASE" 2>/dev/null; printf '%s' "${ID:-}")"
  DISTRO_NOM="$(. "$OS_RELEASE" 2>/dev/null; printf '%s' "${PRETTY_NAME:-${NAME:-}}")"
  DISTRO_VERSION="$(. "$OS_RELEASE" 2>/dev/null; printf '%s' "${VERSION_ID:-}")"
  DISTRO_LIKE="$(. "$OS_RELEASE" 2>/dev/null; printf '%s' "${ID_LIKE:-}")"
fi

# « Enterprise Linux » : RHEL et tout ce qui se reconstruit dessus — AlmaLinux,
# Rocky, CentOS Stream, Oracle. Ils partagent SELinux en mode contraignant,
# firewalld allumé, et une AppStream où les versions changent d'une version
# majeure à l'autre. C'est la famille qui demande le plus de soin.
EL=0
case " $DISTRO_ID $DISTRO_LIKE " in
  *\ rhel\ *|*\ centos\ *|*\ fedora\ *|*almalinux*|*rocky*) EL=1 ;;
esac
EL_MAJEUR="${DISTRO_VERSION%%.*}"

titre "Toutadmin — installation"
gris  "  distribution  ${DISTRO_NOM:-$FAMILLE} (paquets : $FAMILLE)"
gris  "  code          $DOSSIER"
gris  "  données       $DONNEES"
gris  "  port          $PORT"
[ -n "$DOMAINE" ] && gris "  domaine       $DOMAINE"

# ── Node ─────────────────────────────────────────────────────────────────────

# Faut-il demander un module à dnf ?
#
# Une seule fonction, et c'est le point : le code réel et la simulation en
# dépendent tous les deux. Ils avaient chacun leur test, et le banc d'essai
# vérifiait celui de la simulation — il aurait donc laissé passer un « dnf
# module » appelé sans regarder la version, c'est-à-dire précisément la panne
# qu'on veut éviter sur Enterprise Linux 10.
#
# En 9, le module est nécessaire : la version par défaut y est trop ancienne.
# En 10, la modularité a disparu — « dnf module » n'y est plus une commande, et
# l'appeler fait échouer l'installation.
module_a_demander() {
  [ "$EL" = 1 ] || return 1
  [ "${EL_MAJEUR:-0}" -le 9 ] || return 1
  "$DNF" module --help >/dev/null 2>&1
}

# La version en place convient-elle ?
node_assez_recent() {
  command -v node >/dev/null 2>&1 || return 1
  local majeure
  majeure="$(node -p 'process.versions.node.split(".")[0]' 2>/dev/null)" || return 1
  [ -n "$majeure" ] && [ "$majeure" -ge "$VERSION_NODE" ] 2>/dev/null
}

# Curl et les autorités de certification, que tout le reste suppose.
#
# « dnf install curl » échoue sur les images minimales d'Enterprise Linux 9 et
# 10 : elles portent « curl-minimal », qui entre en conflit avec « curl », et
# dnf s'arrête plutôt que de choisir. On ne l'installe donc que s'il manque
# vraiment, et « --allowerasing » tranche le conflit quand il faut y aller.
paquets_de_base() {
  case "$FAMILLE" in
    apt)
      command -v curl >/dev/null 2>&1 || apt-get install -y -qq curl >/dev/null
      apt-get install -y -qq ca-certificates gnupg >/dev/null 2>&1 || true
      ;;
    dnf)
      "$DNF" install -y -q ca-certificates >/dev/null 2>&1 || true
      command -v curl >/dev/null 2>&1 \
        || "$DNF" install -y -q --allowerasing curl >/dev/null 2>&1 \
        || "$DNF" install -y -q curl-minimal >/dev/null 2>&1 || true
      ;;
    zypper)
      zypper --non-interactive --quiet install curl ca-certificates >/dev/null 2>&1 || true
      ;;
    pacman)
      pacman -Sy --noconfirm --needed curl ca-certificates >/dev/null 2>&1 || true
      ;;
    apk)
      apk add --no-cache curl ca-certificates >/dev/null 2>&1 || true
      ;;
  esac
  command -v curl >/dev/null 2>&1 || { rouge "curl est absent et je n'ai pas pu le poser."; exit 1; }
}

# L'archive officielle de Node, quand rien d'autre ne sert la bonne version.
#
# Elle est prise en .tar.gz et non en .tar.xz : les images minimales n'ont pas
# toujours xz. Sa somme SHA-256 est lue dans SHASUMS256.txt, publié à côté, et
# comparée avant d'extraire quoi que ce soit — un téléchargement tronqué ou
# remplacé ne se pose pas. Sur musl (Alpine), les archives officielles ne
# tournent pas : on prend les compilations non officielles du même projet.
node_archive_officielle() {
  local arch base suffixe="" liste fichier somme dossier_node
  case "$(uname -m)" in
    x86_64|amd64)  arch=x64 ;;
    aarch64|arm64) arch=arm64 ;;
    ppc64le)       arch=ppc64le ;;
    s390x)         arch=s390x ;;
    *) rouge "Architecture $(uname -m) : pas d'archive de Node prête pour elle."; return 1 ;;
  esac

  if ls /lib/ld-musl-* >/dev/null 2>&1; then
    base="https://unofficial-builds.nodejs.org/download/release"; suffixe="-musl"
  else
    base="https://nodejs.org/dist"
    # Node 22 demande glibc 2.28 : en deçà, le binaire ne démarre pas, et le
    # message du chargeur dynamique ne dit rien d'utile.
    local glibc; glibc="$(getconf GNU_LIBC_VERSION 2>/dev/null | awk '{print $2}')"
    if [ -n "$glibc" ]; then
      local gm="${glibc%%.*}" gn="${glibc#*.}"; gn="${gn%%.*}"
      if [ "$gm" -lt 2 ] || { [ "$gm" -eq 2 ] && [ "$gn" -lt 28 ]; }; then
        rouge "glibc $glibc : Node ${VERSION_NODE} demande la 2.28 au moins. Cette distribution est trop ancienne."
        return 1
      fi
    fi
  fi

  liste="$(curl -fsSL --retry 3 "$base/latest-v${VERSION_NODE}.x/SHASUMS256.txt")" || return 1
  fichier="$(printf '%s\n' "$liste" | awk -v a="linux-${arch}${suffixe}.tar.gz" '$2 ~ a"$" {print $2; exit}')"
  somme="$(printf '%s\n' "$liste" | awk -v f="$fichier" '$2 == f {print $1; exit}')"
  [ -n "$fichier" ] && [ -n "$somme" ] || { rouge "Pas d'archive de Node ${VERSION_NODE} pour ${arch}${suffixe}."; return 1; }

  local archive; archive="$(mktemp -t node.XXXXXX.tar.gz)"
  gris "  $base/latest-v${VERSION_NODE}.x/$fichier"
  curl -fsSL --retry 3 -o "$archive" "$base/latest-v${VERSION_NODE}.x/$fichier" || { rm -f "$archive"; return 1; }
  if [ "$(sha256sum "$archive" | awk '{print $1}')" != "$somme" ]; then
    rouge "La somme SHA-256 de l'archive de Node ne correspond pas : rien n'est posé."
    rm -f "$archive"; return 1
  fi

  dossier_node="/usr/local/lib/nodejs/${fichier%.tar.gz}"
  mkdir -p "$dossier_node"
  tar -xzf "$archive" -C "$dossier_node" --strip-components=1
  rm -f "$archive"
  # Le binaire est copié dans /usr/local/bin plutôt que lié : sous SELinux, un
  # fichier créé là reçoit l'étiquette d'un exécutable, et systemd peut le
  # lancer. Lié vers /usr/local/lib, il aurait celle d'une bibliothèque.
  install -m 0755 "$dossier_node/bin/node" /usr/local/bin/node
  ln -sf "$dossier_node/lib/node_modules/npm/bin/npm-cli.js" /usr/local/bin/npm
  ln -sf "$dossier_node/lib/node_modules/npm/bin/npx-cli.js" /usr/local/bin/npx
  # Le PATH de sudo n'a pas toujours /usr/local/bin (c'est le cas sur
  # Enterprise Linux) : le reste du script doit trouver ce qui vient d'arriver.
  export PATH="/usr/local/bin:$PATH"
  hash -r 2>/dev/null || true
}

installer_node() {
  if node_assez_recent; then
    vert "✓ Node $(node -v) est déjà là."
    return
  fi
  if command -v node >/dev/null 2>&1; then
    gris "  Node $(node -v) est trop ancien : il faut au moins la ${VERSION_NODE}."
  fi

  titre "Pose de Node ${VERSION_NODE}"

  # Le dépôt de la distribution d'abord, NodeSource ensuite.
  #
  # L'inverse était fait, et c'était défendable il y a trois ans : les
  # distributions traînaient derrière. Elles ne traînent plus — Debian 13,
  # Ubuntu 24.04, AlmaLinux 10 et Rocky 10 servent tous une version qui
  # convient. Et le paquet de la distribution est celui que les mises à jour
  # de sécurité de la distribution suivront, ce qu'un dépôt tiers ne fait pas
  # à la même cadence.
  #
  # NodeSource reste le recours quand la version servie est trop vieille —
  # EL 9 sans son module, Debian 12, Ubuntu 22.04.
  case "$FAMILLE" in
    apt)
      apt-get update -qq
      paquets_de_base
      apt-get install -y -qq nodejs npm >/dev/null 2>&1 || true
      ;;
    dnf)
      paquets_de_base
      # EL 9 range Node dans un module, et il faut dire lequel. EL 10 a
      # supprimé la modularité : « dnf module » n'y existe plus, et l'appeler
      # ferait échouer l'installation sur la distribution la plus récente.
      if module_a_demander; then
        "$DNF" module reset -y nodejs >/dev/null 2>&1 || true
        "$DNF" module enable -y "nodejs:${VERSION_NODE}" >/dev/null 2>&1 || true
      fi
      "$DNF" install -y -q nodejs npm >/dev/null 2>&1 || true
      ;;
    zypper)
      paquets_de_base
      zypper --non-interactive --quiet install "nodejs${VERSION_NODE}" "npm${VERSION_NODE}" >/dev/null 2>&1 \
        || zypper --non-interactive --quiet install nodejs npm >/dev/null 2>&1 || true
      ;;
    pacman)
      paquets_de_base
      pacman -Sy --noconfirm --needed nodejs npm >/dev/null 2>&1 || true
      ;;
    apk)
      paquets_de_base
      apk add --no-cache nodejs npm >/dev/null 2>&1 || true
      ;;
  esac

  # Ce que la distribution a servi suffit-il ? Sinon, le dépôt de Node, puis —
  # s'il n'y en a pas pour cette distribution, ou s'il échoue — l'archive
  # officielle, qui ne dépend de personne.
  if ! node_assez_recent; then
    if command -v node >/dev/null 2>&1; then
      gris "  La distribution sert Node $(node -v) : trop ancien, on prend le dépôt de Node."
    else
      gris "  La distribution ne sert pas Node : on prend son dépôt à lui."
    fi
    case "$FAMILLE" in
      apt)
        { curl -fsSL "https://deb.nodesource.com/setup_${VERSION_NODE}.x" | bash - >/dev/null 2>&1 \
          && apt-get install -y -qq nodejs >/dev/null 2>&1; } || true
        ;;
      dnf)
        { curl -fsSL "https://rpm.nodesource.com/setup_${VERSION_NODE}.x" | bash - >/dev/null 2>&1 \
          && "$DNF" install -y -q nodejs >/dev/null 2>&1; } || true
        ;;
    esac
    if ! node_assez_recent; then
      gris "  On prend l'archive officielle de Node."
      node_archive_officielle || {
        rouge "Node ${VERSION_NODE} n'a pas pu être posé."
        rouge "Posez-le à la main — par nvm, par fnm, ou par l'archive officielle — puis relancez."
        exit 1
      }
    fi
  fi

  command -v node >/dev/null 2>&1 || { rouge "Node n'est pas là après installation."; exit 1; }
  node_assez_recent || { rouge "Node $(node -v) reste trop ancien : il faut au moins la ${VERSION_NODE}."; exit 1; }
  vert "✓ Node $(node -v)"
}

# ── L'utilisateur, les dossiers ──────────────────────────────────────────────
poser_utilisateur() {
  if id "$UTILISATEUR" >/dev/null 2>&1; then
    vert "✓ L'utilisateur « $UTILISATEUR » existe déjà."
  else
    titre "Création de l'utilisateur « $UTILISATEUR »"
    # Sans interpréteur et sans mot de passe : ce compte fait tourner un
    # service, il ne sert à personne pour se connecter.
    if [ "$FAMILLE" = apk ]; then
      adduser -S -D -H -s /sbin/nologin "$UTILISATEUR"
    else
      useradd --system --no-create-home --shell /usr/sbin/nologin "$UTILISATEUR"
    fi
    vert "✓ Utilisateur créé."
  fi

  mkdir -p "$DOSSIER" "$DONNEES"
  # Le code appartient à root et l'utilisateur le lit seulement : un service
  # qui ne peut pas réécrire son propre code est une porte de moins.
  chown -R root:root "$DOSSIER"
  chown -R "$UTILISATEUR:$UTILISATEUR" "$DONNEES"
  chmod 750 "$DONNEES"
}

# ── Le code ──────────────────────────────────────────────────────────────────
telecharger_code() {
  local archive; archive="$(mktemp -t toutadmin.XXXXXX.tar.gz)"
  gris "  depuis $DEPOT, branche $BRANCHE"
  curl -fsSL --retry 3 -o "$archive" "$DEPOT/-/archive/$BRANCHE/toutadmin-$BRANCHE.tar.gz" \
    || { rm -f "$archive"; rouge "Le téléchargement a échoué : $DEPOT (branche $BRANCHE)."; \
         rouge "Donnez --source avec une archive ou un dossier, ou vérifiez l'accès au dépôt."; exit 1; }
  tar -tzf "$archive" >/dev/null 2>&1 \
    || { rm -f "$archive"; rouge "Ce qui a été téléchargé n'est pas une archive."; exit 1; }
  SOURCE="$archive"
  ARCHIVE_TEMPORAIRE="$archive"
}

poser_code() {
  titre "Pose du code"
  # Ni --source, ni dossier de produit autour du script : le dépôt public.
  if [ -z "$SOURCE" ] && [ ! -f "$PWD/package.json" ]; then
    telecharger_code
  fi
  local depuis="${SOURCE:-$PWD}"

  if [ -f "$depuis" ]; then
    gris "  depuis l'archive $depuis"
    tar -xzf "$depuis" -C "$DOSSIER" --strip-components=1
  elif [ -d "$depuis" ] && [ -f "$depuis/package.json" ]; then
    gris "  depuis le dossier $depuis"
    # Les dossiers d'exécution et de travail ne suivent jamais : ils
    # appartiennent à l'instance d'où l'on copie, pas à celle qu'on installe.
    # Ce qui ne part pas : les dépendances (réinstallées pour cette machine),
    # l'historique, les données et les secrets de l'instance d'où l'on copie,
    # la suite de tests et les fichiers de conteneur — un serveur n'en a que
    # faire, et chaque fichier inutile est un fichier de plus à auditer.
    tar -c -C "$depuis" \
        --exclude=node_modules --exclude=.git --exclude=data --exclude=.env \
        --exclude=tests --exclude=.claude --exclude=Dockerfile \
        --exclude=.dockerignore --exclude=docker-compose.yml --exclude='*.log' \
        . | tar -x -C "$DOSSIER"
  else
    rouge "Pas de code à installer : ni archive, ni dossier avec un package.json."
    rouge "Donnez --source, ou lancez le script depuis le dossier du produit."
    exit 1
  fi

  [ -n "${ARCHIVE_TEMPORAIRE:-}" ] && rm -f "$ARCHIVE_TEMPORAIRE"
  [ -f "$DOSSIER/package.json" ] || { rouge "Le code posé n'a pas de package.json : l'archive n'est pas celle du produit."; exit 1; }

  titre "Installation des dépendances"
  installer_dependances
  chown -R root:root "$DOSSIER"
  vert "✓ Code et dépendances en place."
}

# Une seule dépendance se compile : better-sqlite3. Elle publie des binaires
# pour Linux x64 et arm64, glibc comme musl — et le plus souvent npm n'a rien à
# construire. Sur une architecture ou une version de Node qu'elle ne couvre pas,
# il faut un compilateur : on le pose alors, et seulement alors, puis on
# réessaie une fois.
installer_dependances() {
  # « ci » et non « install » : on veut exactement ce que dit le verrou, pas
  # la dernière version compatible de chacune.
  if ( cd "$DOSSIER" && npm ci --omit=dev --no-audit --no-fund ); then
    :
  else
    gris "  npm n'a pas trouvé de binaire précompilé : pose des outils de compilation, puis nouvel essai."
    case "$FAMILLE" in
      apt)    apt-get install -y -qq build-essential python3 >/dev/null ;;
      dnf)    "$DNF" install -y -q gcc-c++ make python3 >/dev/null ;;
      zypper) zypper --non-interactive --quiet install gcc-c++ make python3 >/dev/null ;;
      pacman) pacman -Sy --noconfirm --needed base-devel python >/dev/null ;;
      apk)    apk add --no-cache build-base python3 >/dev/null ;;
    esac
    ( cd "$DOSSIER" && npm ci --omit=dev --no-audit --no-fund ) \
      || { rouge "Les dépendances ne se sont pas installées."; exit 1; }
  fi
  # La vraie question n'est pas « npm a-t-il fini » mais « la bibliothèque se
  # charge-t-elle » : un binaire pour une autre version d'ABI s'installe sans
  # bruit et ne se charge qu'au premier écran.
  ( cd "$DOSSIER" && node -e "require('better-sqlite3')" ) >/dev/null 2>&1 \
    || { rouge "better-sqlite3 est installé mais ne se charge pas sur ce Node."; exit 1; }
}

# ── Le service ───────────────────────────────────────────────────────────────

# systemd est-il là ET en marche ? « systemctl » existe aussi dans un conteneur
# ou sous WSL, où systemd n'est pas le processus 1 et où chaque commande
# répond « Failed to connect to bus » : le script s'arrêterait en plein milieu
# alors que tout le reste est posé. Le dossier /run/systemd/system n'existe que
# sur une machine démarrée par systemd.
systemd_actif() {
  command -v systemctl >/dev/null 2>&1 && [ -d "${RUN_SYSTEMD:-/run/systemd/system}" ]
}

poser_service() {
  if ! systemd_actif; then
    gris "  systemd est absent : le service n'est pas posé."
    gris "  Lancez à la main : DB_PATH=$DONNEES/app.sqlite PORT=$PORT node $DOSSIER/src/server.js"
    return
  fi

  titre "Pose du service"
  cat > /etc/systemd/system/toutadmin.service <<FIN
[Unit]
Description=Toutadmin — CMS d'entreprise
After=network-online.target
Wants=network-online.target

[Service]
Type=simple
User=$UTILISATEUR
Group=$UTILISATEUR
WorkingDirectory=$DOSSIER
ExecStart=$(command -v node) $DOSSIER/src/server.js
Restart=always
RestartSec=5

Environment=NODE_ENV=production
Environment=PORT=$PORT
# Tout ce que le produit range sur le disque suit ce chemin : la base, la clé
# de session, les photos de profil, le coffre-fort, les CV, le parapheur, les
# pièces reçues, les sauvegardes.
Environment=DB_PATH=$DONNEES/app.sqlite
$([ -n "$ECOUTE" ] && echo "# Adresse d'écoute : voir --listen." && echo "Environment=LISTEN_ADDR=$ECOUTE")
$([ -n "$CONFIANCE" ] && echo "# Derrière un proxy ou un pare-feu : sans cela, l'adresse vue est la sienne." && echo "Environment=TRUST_PROXY=$CONFIANCE")
$([ -n "$JETON_INSTALL" ] && [ -n "$ECOUTE" ] && echo "# Joignable depuis le réseau : l'assistant réclame ce jeton." && echo "Environment=INSTALL_TOKEN=$JETON_INSTALL")
# Le code est posé par ce script et remplacé par lui : l'écran « Mises à jour »
# signale les versions mais n'écrit rien. Relancez ce script pour changer de
# version — c'est le même geste que la première fois.
Environment=CODE_IMMUABLE=1

# Le service ne touche à rien d'autre qu'à ses données.
NoNewPrivileges=yes
PrivateTmp=yes
ProtectSystem=strict
ProtectHome=yes
ReadWritePaths=$DONNEES

[Install]
WantedBy=multi-user.target
FIN

  systemctl daemon-reload
  systemctl enable --now toutadmin >/dev/null 2>&1 || systemctl restart toutadmin
  vert "✓ Service posé et démarré."
}

# ── SELinux ──────────────────────────────────────────────────────────────────
#
# Le piège numéro un d'AlmaLinux, de Rocky et de RHEL, et celui qui fait
# perdre le plus de temps parce qu'il ne ressemble pas à ce qu'il est.
#
# SELinux y est contraignant par défaut. Un nginx qui essaie de joindre
# 127.0.0.1:3000 se fait refuser la connexion — pas par le pare-feu, pas par
# le service, par la politique. Le visiteur reçoit « 502 Bad Gateway », le
# journal de nginx dit « Permission denied », le service tourne parfaitement,
# et l'on cherche pendant une heure du côté du service.
#
# Un seul interrupteur le règle, et il se pose une fois pour toutes.
#
# On ne désactive jamais SELinux. Le mettre en « permissive » pour que ça
# marche, c'est éteindre la protection de toute la machine pour un service —
# et c'est ce que raconte la moitié de l'Internet.
poser_selinux() {
  command -v getenforce >/dev/null 2>&1 || return 0
  [ "$(getenforce 2>/dev/null)" = "Enforcing" ] || return 0

  titre "SELinux"

  # Le proxy. Sans cela, nginx ne peut joindre aucun service local, et c'est
  # 502 sans rien qui l'explique.
  if command -v setsebool >/dev/null 2>&1; then
    if setsebool -P httpd_can_network_connect on 2>/dev/null; then
      vert "✓ nginx a le droit de joindre le service local."
    else
      rouge "Je n'ai pas pu poser « httpd_can_network_connect »."
      rouge "Sans lui, nginx répondra 502. À poser à la main :"
      rouge "    setsebool -P httpd_can_network_connect on"
    fi
  fi

  # Les données. Le service y écrit sous son propre compte, ce qui ne demande
  # rien de particulier à SELinux — mais un dossier créé sous /var/lib hérite
  # d'un type que la politique ne connaît pas toujours, et une restauration
  # depuis une sauvegarde arrive souvent sans étiquette du tout.
  if command -v restorecon >/dev/null 2>&1; then
    restorecon -R "$DONNEES" >/dev/null 2>&1 || true
  fi
}

# ── Le pare-feu ──────────────────────────────────────────────────────────────
#
# firewalld tourne par défaut sur Enterprise Linux, et il ne laisse pas passer
# le web. Le service démarre, nginx écoute, et le site est injoignable depuis
# l'extérieur — sans le moindre message, puisque rien n'a échoué.
#
# On n'ouvre que ce qu'on a posé : 80 toujours, 443 seulement si l'on a donné
# un domaine, c'est-à-dire s'il y aura un certificat.
poser_parefeu() {
  [ -n "$DOMAINE" ] || return 0
  command -v firewall-cmd >/dev/null 2>&1 || return 0
  firewall-cmd --state >/dev/null 2>&1 || return 0

  titre "Pare-feu"
  local ouvert=0
  for service in http https; do
    if firewall-cmd --permanent --add-service="$service" >/dev/null 2>&1; then
      ouvert=1
    fi
  done
  if [ "$ouvert" = 1 ]; then
    firewall-cmd --reload >/dev/null 2>&1 || true
    vert "✓ Les ports 80 et 443 sont ouverts."
  else
    rouge "Je n'ai pas pu ouvrir le pare-feu. À poser à la main :"
    rouge "    firewall-cmd --permanent --add-service=http --add-service=https && firewall-cmd --reload"
  fi

  # Ubuntu et Debian ont ufw, éteint par défaut — mais allumé sur les images
  # de certains hébergeurs. S'il tourne, il ferme la porte comme firewalld.
  if command -v ufw >/dev/null 2>&1 && ufw status 2>/dev/null | grep -qi '^Status: active'; then
    ufw allow 80/tcp >/dev/null 2>&1 || true
    ufw allow 443/tcp >/dev/null 2>&1 || true
    vert "✓ ufw : 80 et 443 ouverts."
  fi
}

# ── Le reverse-proxy, si on a donné un domaine ───────────────────────────────
poser_nginx() {
  [ -n "$DOMAINE" ] || return 0

  titre "Pose de nginx pour $DOMAINE"
  command -v nginx >/dev/null 2>&1 || case "$FAMILLE" in
    apt)    apt-get install -y -qq nginx >/dev/null ;;
    dnf)    "$DNF" install -y -q nginx >/dev/null ;;
    zypper) zypper --non-interactive --quiet install nginx >/dev/null ;;
    pacman) pacman -Sy --noconfirm --needed nginx >/dev/null ;;
    apk)    apk add --no-cache nginx >/dev/null ;;
  esac
  command -v nginx >/dev/null 2>&1 || { rouge "nginx n'est pas là après installation."; return 1; }

  # Sur Enterprise Linux, nginx n'est ni activé ni démarré par le paquet.
  systemctl enable nginx >/dev/null 2>&1 || true

  local conf=/etc/nginx/conf.d/toutadmin.conf
  [ -d /etc/nginx/sites-available ] && conf=/etc/nginx/sites-available/toutadmin
  cat > "$conf" <<FIN
server {
    listen 80;
    server_name $DOMAINE;

    # Les pièces reçues sont des factures scannées : deux mégaoctets ne
    # suffisent pas, et le refus arriverait sans explication utile.
    client_max_body_size 24m;

    location / {
        proxy_pass http://$HOTE_LOCAL:$PORT;
        proxy_http_version 1.1;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        # Celui-ci décide si le cookie de session est marqué Secure : sans
        # lui, une instance en HTTPS poserait des cookies en clair.
        proxy_set_header X-Forwarded-Proto \$scheme;
    }
}
FIN
  [ -d /etc/nginx/sites-enabled ] && ln -sf "$conf" /etc/nginx/sites-enabled/toutadmin
  nginx -t >/dev/null 2>&1 || { rouge "La configuration nginx est refusée — rien n'est rechargé."; nginx -t; return 1; }
  systemctl reload nginx 2>/dev/null || systemctl restart nginx 2>/dev/null || true
  vert "✓ nginx en place."

  if command -v certbot >/dev/null 2>&1; then
    titre "Certificat pour $DOMAINE"
    if [ -n "$COURRIEL" ]; then
      certbot --nginx -d "$DOMAINE" --non-interactive --agree-tos -m "$COURRIEL" --redirect \
        && vert "✓ Certificat posé, et le trafic en clair redirigé." \
        || rouge "Certbot n'a pas abouti : l'instance reste accessible en HTTP."
    else
      gris "  certbot est là, mais il lui faut une adresse : relancez avec --courriel."
    fi
  else
    gris "  certbot n'est pas installé : l'instance est servie en HTTP."
    gris "  Posez-le, puis : certbot --nginx -d $DOMAINE"
  fi
}

# ── La simulation ────────────────────────────────────────────────────────────
#
# Ce que le script a reconnu, et ce qu'il ferait. Rien n'est posé.
if [ "$SIMULATION" = 1 ]; then
  titre "Simulation — rien ne sera posé"

  gris  "  Node"
  if node_assez_recent; then
    vert "    ✓ $(node -v) est déjà là, rien à faire."
  elif command -v node >/dev/null 2>&1; then
    echo "    $(node -v) est trop ancien : pose de la ${VERSION_NODE}."
  else
    echo "    absent : pose de la ${VERSION_NODE} par $FAMILLE."
  fi
  if [ "$EL" = 1 ]; then
    # La même fonction que le code réel : ce que la simulation annonce est ce
    # qui sera fait, et non une seconde opinion qui pourrait diverger.
    if module_a_demander; then
      echo "    Enterprise Linux ${EL_MAJEUR} : le module « nodejs:${VERSION_NODE} » sera demandé."
    else
      echo "    Enterprise Linux ${EL_MAJEUR} : pas de modularité, le paquet est pris tel quel."
    fi
  fi

  gris  "  Réseau"
  echo "    écoute          ${ECOUTE:-toutes les interfaces (défaut)}"
  echo "    TRUST_PROXY     ${CONFIANCE:-non posé}"
  [ -z "$JETON_INSTALL" ] || [ -z "$ECOUTE" ] || echo "    INSTALL_TOKEN   posé (écoute hors boucle locale)"

  gris  "  Code"
  if [ -n "$SOURCE" ]; then
    echo "    depuis $SOURCE"
  elif [ -f "$PWD/package.json" ]; then
    echo "    depuis le dossier courant ($PWD)"
  else
    echo "    téléchargé depuis $DEPOT, branche $BRANCHE"
  fi
  if ! node_assez_recent; then
    echo "    si le dépôt de la distribution ne suffit pas : archive officielle de Node ${VERSION_NODE} (SHA-256 vérifiée)"
  fi

  gris  "  Système"
  echo "    utilisateur   $UTILISATEUR"
  echo "    code          $DOSSIER"
  echo "    données       $DONNEES"
  if systemd_actif; then
    echo "    service       systemd, « toutadmin »"
  else
    echo "    service       systemd est absent : à lancer à la main."
  fi

  if [ "$(getenforce 2>/dev/null || true)" = "Enforcing" ]; then
    gris "  SELinux (contraignant)"
    echo "    setsebool -P httpd_can_network_connect on"
    echo "    restorecon -R $DONNEES"
  fi

  if [ -n "$DOMAINE" ]; then
    gris "  Reverse-proxy"
    echo "    nginx pour $DOMAINE, vers $HOTE_LOCAL:$PORT"
    if command -v firewall-cmd >/dev/null 2>&1; then
      echo "    firewalld : ouverture de http et https"
    elif command -v ufw >/dev/null 2>&1; then
      echo "    ufw : ouverture de 80 et 443, s'il est actif"
    fi
    if command -v certbot >/dev/null 2>&1; then
      echo "    certbot : certificat pour $DOMAINE"
    else
      echo "    certbot est absent : pas de certificat, l'instance restera en HTTP."
    fi
  else
    gris "  Pas de --domaine : ni nginx, ni certificat, ni ouverture de pare-feu."
  fi

  printf '\n'
  vert "Rien n'a été posé. Relancez sans --simulation pour installer."
  exit 0
fi

installer_node
poser_utilisateur
poser_code
poser_service
# Avant nginx : le droit de joindre le service local doit exister au moment
# où nginx démarre, sinon la première requête tombe en 502 et l'on croit que
# l'installation a échoué.
poser_selinux
poser_nginx
poser_parefeu

titre "Installé."
if [ -n "$DOMAINE" ]; then
  echo "  Ouvrez https://$DOMAINE — l'assistant d'installation vous attend."
else
  echo "  Ouvrez http://${ECOUTE:-$(hostname -I 2>/dev/null | awk '{print $1}')}:$PORT — l'assistant d'installation vous attend."
fi
if [ -n "$JETON_INSTALL" ] && [ -n "$ECOUTE" ]; then
  echo "  Jeton d'installation (demandé par l'assistant) : $JETON_INSTALL"
fi
cat <<FIN

  Il se déroule en huit étapes et pose lui-même la base, le premier compte et
  la licence. Il se ferme de lui-même ensuite : il n'y a aucun fichier à
  penser à supprimer.

  Sur un serveur exposé, posez d'abord un jeton pour que personne ne prenne
  l'instance entre maintenant et votre première visite :

      systemctl edit toutadmin
      # puis, dans le fichier qui s'ouvre :
      [Service]
      Environment=INSTALL_TOKEN=$(head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n')
      # puis :
      systemctl restart toutadmin

  Le service      : systemctl status toutadmin
  Ses journaux    : journalctl -u toutadmin -f
  Ses données     : $DONNEES
FIN

if [ "$(getenforce 2>/dev/null || true)" = "Enforcing" ]; then
  cat <<'FIN'

  SELinux est contraignant sur cette machine, et c'est bien ainsi. Deux
  choses ont été posées pour lui : le droit pour nginx de joindre le service
  local, et l'étiquetage du dossier de données. Si un jour une page répond
  502 alors que le service tourne, c'est par là qu'il faut regarder :

      ausearch -m avc -ts recent
FIN
fi
