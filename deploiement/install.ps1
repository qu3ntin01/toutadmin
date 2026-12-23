<#
=============================================================================
 Toutadmin — édition Node : installation sur Windows
=============================================================================

 Une ligne, dans PowerShell ouvert en administrateur :

    powershell -NoProfile -ExecutionPolicy Bypass -Command "& ([scriptblock]::Create((irm https://repo.qu3ntin.com/toutadmin/toutadmin/-/raw/node/deploiement/install.ps1))) -Port 3000"

 Ou le script téléchargé :

    .\install.ps1
    .\install.ps1 -Port 3000 -Dossier C:\Toutadmin -Donnees D:\ToutadminDonnees
    .\install.ps1 -Dev                 # la branche de développement
    .\install.ps1 -OuvrirPareFeu       # ouvre le port, et pose un jeton d'installation
    .\install.ps1 -Simulation          # dit ce qui serait fait, ne pose rien

 Où il tourne : Windows 10 (1607 et plus), Windows 11, Windows Server 2016,
 2019, 2022 et 2025 — avec ou sans interface (Server Core), sur x64 comme sur
 arm64. Il demande PowerShell 5.1, que toutes ces versions portent d'origine ;
 PowerShell 7 convient aussi. Windows 8.1 et Server 2012 R2 sont refusés
 d'emblée, avec la raison : Node 22 n'y démarre pas.

 Ce que fait ce script : il pose Node (l'archive officielle, dont il vérifie la
 somme SHA-256), va chercher le code dans le dépôt public si on ne lui en donne
 pas, installe les dépendances, et pose une tâche qui démarre le service avec
 la machine et le relance s'il tombe. Puis il s'arrête et donne une adresse.

 Il ne pose ni base, ni compte d'administration, ni licence : c'est l'assistant
 qui le fait, dans le navigateur, en huit étapes, et qui se ferme de lui-même
 une fois le compte créé.

 Il est fait pour être relancé : relancer met le code à jour et ne touche pas
 aux données, qui vivent dans leur propre dossier.

 ── Le point dur, et comment il est contourné ───────────────────────────────

 Sur dix-sept dépendances, une seule se compile : better-sqlite3. Sous Linux
 cela ne se voit pas ; sous Windows, si aucun binaire précompilé ne
 correspond, npm réclame Visual Studio Build Tools et Python — et c'est
 exactement le moment où l'on abandonne.

 D'où la majeure de Node figée : better-sqlite3 publie un binaire pour chaque
 majeure, valable pour toutes ses versions mineures. Le script prend la
 dernière 22.x, puis vérifie que la bibliothèque se charge vraiment, et le dit
 franchement si ce n'est pas le cas, au lieu de laisser découvrir la panne au
 premier écran.

 ── Un service, ou une tâche ? ──────────────────────────────────────────────

 Windows ne sait pas faire un service d'un programme ordinaire : il lui faut
 un exécutable qui parle son protocole, ce que node.exe ne fait pas. Les
 recettes habituelles passent par un outil tiers — NSSM, WinSW — qu'il
 faudrait télécharger.

 Ce script emploie donc une tâche planifiée au démarrage, qui ne demande rien
 d'autre que Windows. Elle redémarre avec la machine, tourne sous SYSTEM, et
 se relance toute seule une minute après un arrêt anormal. Qui préfère un
 vrai service le verra dans services.msc en posant NSSM ; la fin du script
 dit comment.
=============================================================================
#>
[CmdletBinding()]
param(
    [int]    $Port     = 3000,
    [string] $Dossier  = 'C:\Toutadmin',
    [string] $Donnees  = '',
    [string] $Source   = '',
    [string] $VersionNode = '',
    [string] $Depot    = 'https://repo.qu3ntin.com/toutadmin/toutadmin',
    [string] $Branche  = 'node',
    [switch] $Dev,
    [switch] $OuvrirPareFeu,
    [switch] $Simulation
)

$ErrorActionPreference = 'Stop'
# La barre de progression d'Invoke-WebRequest ralentit les téléchargements d'un
# facteur dix dans PowerShell 5.1 : on la coupe.
$ProgressPreference = 'SilentlyContinue'

if ($Dev) { $Branche = 'node-dev' }
$Depot = $Depot.TrimEnd('/')
if (-not $Donnees) { $Donnees = Join-Path $Dossier 'donnees' }
# La majeure de Node est celle dont better-sqlite3 publie un binaire.
$MajeureNode = 22

function Titre($t) { Write-Host ''; Write-Host $t -ForegroundColor White }
function Bien($t)  { Write-Host "OK  $t" -ForegroundColor Green }
function Gris($t)  { Write-Host "    $t" -ForegroundColor DarkGray }
function Mal($t)   { Write-Host "ERREUR  $t" -ForegroundColor Red }

# ── Où l'on est ─────────────────────────────────────────────────────────────
#
# Trois contrôles, faits avant de toucher à quoi que ce soit : mieux vaut un
# refus clair qu'un échec à la moitié du travail.

# TLS 1.2 explicitement : les PowerShell 5.1 d'origine, sur Server 2016 en
# particulier, ne le proposent pas toujours, et ni nodejs.org ni le dépôt ne
# répondent plus en deçà. TLS 1.3 s'y ajoute là où .NET le connaît.
try {
    $proto = [Net.SecurityProtocolType]::Tls12
    try { $proto = $proto -bor [Net.SecurityProtocolType]::Tls13 } catch { }
    [Net.ServicePointManager]::SecurityProtocol = $proto
} catch { }

if ($PSVersionTable.PSVersion.Major -lt 5) {
    Mal "PowerShell $($PSVersionTable.PSVersion) est trop ancien : il faut la 5.1, livrée avec Windows 10 et Server 2016."
    exit 1
}

# La version de Windows, lue au système et non à .NET : certains hôtes
# annoncent une version de compatibilité plutôt que la vraie.
$nomSysteme = 'Windows'
$build = 0
try {
    $os = Get-CimInstance -ClassName Win32_OperatingSystem
    $nomSysteme = $os.Caption.Trim()
    $build = [int]($os.BuildNumber)
} catch {
    $build = [Environment]::OSVersion.Version.Build
}
# 14393 : Windows 10 1607 et Windows Server 2016, la plus ancienne que Node 22
# prenne en charge. En deçà — Windows 7, 8.1, Server 2008 R2, 2012 R2 — le
# binaire ne démarre pas, et le message de Windows n'explique rien.
if ($build -gt 0 -and $build -lt 14393) {
    Mal "$nomSysteme (build $build) n'est pas pris en charge."
    Mal "Node $MajeureNode demande Windows 10 (1607 ou plus), Windows 11 ou Windows Server 2016 et suivants."
    exit 1
}

$archProc = if ($env:PROCESSOR_ARCHITEW6432) { $env:PROCESSOR_ARCHITEW6432 } else { $env:PROCESSOR_ARCHITECTURE }
switch ($archProc) {
    'AMD64' { $arch = 'x64' }
    'ARM64' { $arch = 'arm64' }
    'x86'   { $arch = 'x86' }
    default { Mal "Architecture $archProc : pas d'archive de Node prête pour elle."; exit 1 }
}

# Poser une tâche au démarrage et écrire dans C:\ demandent l'élévation. Le
# dire tout de suite vaut mieux que d'échouer à la moitié du travail.
$estAdmin = ([Security.Principal.WindowsPrincipal] `
    [Security.Principal.WindowsIdentity]::GetCurrent()
    ).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $estAdmin -and -not $Simulation) {
    Mal "Ce script pose une tâche système : ouvrez PowerShell en tant qu'administrateur."
    exit 1
}

Titre 'Toutadmin — installation'
Gris "système  $nomSysteme (build $build, $arch)"
Gris "code     $Dossier"
Gris "données  $Donnees"
Gris "port     $Port"

$nodeDir = Join-Path $Dossier 'node'
$nodeExe = Join-Path $nodeDir 'node.exe'
$npmCmd  = Join-Path $nodeDir 'npm.cmd'
$cible   = Join-Path $Dossier 'app'
$nomTache = 'Toutadmin'

# Télécharger, avec trois essais : un réseau d'entreprise ou un proxy lâche une
# connexion de temps en temps, et rater là un téléchargement de trente
# mégaoctets pour si peu serait dommage.
function Telecharger($url, $dest) {
    for ($i = 1; $i -le 3; $i++) {
        try {
            Invoke-WebRequest -Uri $url -OutFile $dest -UseBasicParsing
            return
        } catch {
            if ($i -eq 3) { throw }
            Start-Sleep -Seconds (2 * $i)
        }
    }
}

function Extraire($zip, $dest) {
    # La classe .NET est dix fois plus rapide qu'Expand-Archive sur PowerShell 5.1,
    # et le recours existe pour les rares machines où l'assembly manque.
    try {
        Add-Type -AssemblyName System.IO.Compression.FileSystem
        [IO.Compression.ZipFile]::ExtractToDirectory($zip, $dest)
    } catch {
        Expand-Archive -Path $zip -DestinationPath $dest -Force
    }
}

# ── Simulation ──────────────────────────────────────────────────────────────
if ($Simulation) {
    Titre 'Simulation — rien ne sera posé'
    $versionDite = if ($VersionNode) { $VersionNode } else { "dernière $MajeureNode.x" }
    Gris "Node       archive officielle $versionDite pour win-$arch, somme SHA-256 vérifiée"
    if ($Source) { Gris "code       depuis $Source" }
    elseif (Test-Path (Join-Path (Get-Location).Path 'package.json')) { Gris "code       depuis le dossier courant ($((Get-Location).Path))" }
    else { Gris "code       téléchargé depuis $Depot, branche $Branche" }
    Gris "tâche      « $nomTache », au démarrage, sous SYSTEM, relancée après un arrêt anormal"
    if ($OuvrirPareFeu) { Gris "pare-feu   port $Port ouvert en entrée, et jeton d'installation posé" }
    else { Gris 'pare-feu   inchangé : -OuvrirPareFeu pour ouvrir le port' }
    Write-Host ''
    Bien "Rien n'a été posé. Relancez sans -Simulation pour installer."
    exit 0
}

# ── Node ────────────────────────────────────────────────────────────────────
#
# L'archive .zip officielle, et non l'installeur .msi : elle se pose dans un
# dossier, ne touche à rien d'autre, et laisse choisir la version — ce qui
# est justement ce dont dépend le binaire précompilé de better-sqlite3. Sa
# somme SHA-256 est lue dans SHASUMS256.txt, publié à côté, et comparée avant
# d'extraire quoi que ce soit.
function PoserNode {
    if (Test-Path $nodeExe) {
        $v = (& $nodeExe -v).Trim()
        if ([int]($v.TrimStart('v').Split('.')[0]) -ge $MajeureNode) {
            Bien "Node $v est déjà en place."
            return
        }
        Gris "Node $v est trop ancien : il faut au moins la $MajeureNode."
        Remove-Item $nodeDir -Recurse -Force
    }
    Titre "Pose de Node $MajeureNode"

    $racine = if ($VersionNode) { "https://nodejs.org/dist/v$VersionNode" } else { "https://nodejs.org/dist/latest-v$MajeureNode.x" }
    $liste = (Invoke-WebRequest -Uri "$racine/SHASUMS256.txt" -UseBasicParsing).Content
    if ($liste -is [byte[]]) { $liste = [Text.Encoding]::UTF8.GetString($liste) }

    $fichier = $null; $somme = $null
    foreach ($ligne in ($liste -split "`n")) {
        $p = $ligne.Trim() -split '\s+'
        if ($p.Length -ge 2 -and $p[1] -like "node-v*-win-$arch.zip") { $somme = $p[0]; $fichier = $p[1]; break }
    }
    if (-not $fichier) { Mal "Pas d'archive de Node $MajeureNode pour win-$arch."; exit 1 }

    $url = "$racine/$fichier"
    $zip = Join-Path $env:TEMP $fichier
    Gris $url
    Telecharger $url $zip

    $obtenue = (Get-FileHash -Path $zip -Algorithm SHA256).Hash.ToLower()
    if ($obtenue -ne $somme.ToLower()) {
        Remove-Item $zip -Force -ErrorAction SilentlyContinue
        Mal 'La somme SHA-256 de l''archive de Node ne correspond pas : rien n''est posé.'
        exit 1
    }

    $temp = Join-Path $env:TEMP "node-extrait-$([guid]::NewGuid())"
    Extraire $zip $temp
    $extrait = Get-ChildItem $temp -Directory | Select-Object -First 1
    New-Item -ItemType Directory -Force -Path $Dossier | Out-Null
    Move-Item -Path $extrait.FullName -Destination $nodeDir -Force
    Remove-Item $zip, $temp -Recurse -Force -ErrorAction SilentlyContinue

    if (-not (Test-Path $nodeExe)) { Mal "Node n'est pas là après extraction."; exit 1 }
    Bien "Node $((& $nodeExe -v).Trim())"
}

# ── Arrêter ce qui tourne ───────────────────────────────────────────────────
#
# Relancer le script sur une instance qui sert : tant que node.exe tourne,
# Windows verrouille ses fichiers — dont le binaire de better-sqlite3 — et la
# copie du code échoue. Arrêter la tâche d'abord, puis tout node.exe qui vit
# dans notre dossier et nulle part ailleurs.
function ArreterInstance {
    # Les commandes de la tâche, et non schtasks : sous « $ErrorActionPreference =
    # Stop », une commande native qui écrit sur sa sortie d'erreur — schtasks, quand
    # la tâche n'existe pas encore — fait lever une exception dans certains hôtes.
    if (Get-ScheduledTask -TaskName $nomTache -ErrorAction SilentlyContinue) {
        Stop-ScheduledTask -TaskName $nomTache -ErrorAction SilentlyContinue
    }
    Get-Process -Name node -ErrorAction SilentlyContinue |
        Where-Object { $_.Path -and $_.Path.StartsWith($Dossier, [StringComparison]::OrdinalIgnoreCase) } |
        ForEach-Object { $_ | Stop-Process -Force -ErrorAction SilentlyContinue }
    Start-Sleep -Seconds 1
}

# ── Le code ─────────────────────────────────────────────────────────────────
function TelechargerCode {
    $url = "$Depot/-/archive/$Branche/toutadmin-$Branche.zip"
    $zip = Join-Path $env:TEMP "toutadmin-$Branche.zip"
    Gris "depuis $Depot, branche $Branche"
    try { Telecharger $url $zip } catch {
        Mal "Le téléchargement a échoué : $url"
        Mal "Donnez -Source avec un dossier du produit, ou vérifiez l'accès au dépôt."
        exit 1
    }
    $temp = Join-Path $env:TEMP "toutadmin-extrait-$([guid]::NewGuid())"
    Extraire $zip $temp
    Remove-Item $zip -Force -ErrorAction SilentlyContinue
    $racine = Get-ChildItem $temp -Directory | Select-Object -First 1
    if (-not $racine -or -not (Test-Path (Join-Path $racine.FullName 'package.json'))) {
        Mal "Ce qui a été téléchargé n'est pas le produit : pas de package.json."
        exit 1
    }
    return $racine.FullName
}

function PoserCode {
    Titre 'Pose du code'
    $depuis = $null
    $aNettoyer = $null
    if ($Source) {
        $depuis = $Source
    } elseif (Test-Path (Join-Path (Get-Location).Path 'package.json')) {
        $depuis = (Get-Location).Path
    } else {
        $depuis = TelechargerCode
        $aNettoyer = Split-Path $depuis -Parent
    }

    if (-not (Test-Path (Join-Path $depuis 'package.json'))) {
        Mal "Pas de package.json dans « $depuis »."
        Mal "Donnez -Source, ou lancez le script depuis le dossier du produit."
        exit 1
    }

    ArreterInstance
    New-Item -ItemType Directory -Force -Path $cible, $Donnees | Out-Null
    # Ni node_modules, ni data, ni .env : ils appartiennent à l'instance d'où
    # l'on copie, pas à celle qu'on installe. Ni la suite de tests ni les
    # fichiers de conteneur : un serveur n'en a que faire. /MIR est évité :
    # il effacerait ce que l'instance a pu poser à côté.
    robocopy $depuis $cible /E /NFL /NDL /NJH /NJS /NP `
        /XD node_modules .git data .claude tests `
        /XF .env *.log Dockerfile .dockerignore docker-compose.yml | Out-Null
    if ($LASTEXITCODE -ge 8) { Mal "La copie du code a échoué (robocopy $LASTEXITCODE)."; exit 1 }
    if ($aNettoyer) { Remove-Item $aNettoyer -Recurse -Force -ErrorAction SilentlyContinue }

    Titre 'Installation des dépendances'
    Gris 'better-sqlite3 va chercher un binaire précompilé — cela prend une minute.'
    Push-Location $cible
    # npm écrit ses avertissements sur la sortie d'erreur (« npm warn deprecated »)
    # : sous « Stop », certains hôtes y voient une erreur fatale. Seul le code de
    # retour compte ici, donc on le dit.
    $arret = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        # Node doit être dans le PATH de ce processus : npm.cmd lance « node »
        # et le cherche là, pas dans le dossier où il se trouve.
        $env:Path = "$nodeDir;$env:Path"
        & $npmCmd ci --omit=dev --no-audit --no-fund
        if ($LASTEXITCODE -ne 0) { throw "npm ci a rendu $LASTEXITCODE" }
    } catch {
        Mal "Les dépendances ne se sont pas installées : $_"
        Mal "Si l'erreur parle de node-gyp, de Python ou de Visual Studio, c'est"
        Mal "que la version de Node ne correspond à aucun binaire précompilé de"
        Mal "better-sqlite3. Relancez avec une autre : -VersionNode 22.11.0"
        exit 1
    } finally { $ErrorActionPreference = $arret; Pop-Location }

    # La vraie question n'est pas « npm a-t-il fini » mais « la bibliothèque
    # se charge-t-elle ». Un binaire pour la mauvaise version d'ABI s'installe
    # sans bruit et ne se charge qu'au premier écran.
    Push-Location $cible
    & $nodeExe -e "require('better-sqlite3'); console.log('ok')" | Out-Null
    $chargee = ($LASTEXITCODE -eq 0)
    Pop-Location
    if (-not $chargee) {
        Mal "better-sqlite3 s'est installé mais ne se charge pas sur ce Node."
        Mal "Relancez avec une autre version : -VersionNode 22.11.0"
        exit 1
    }
    Bien 'Code et dépendances en place, better-sqlite3 se charge.'
}

# ── Le jeton d'installation ─────────────────────────────────────────────────
#
# Sur une machine ouverte au réseau, quiconque trouve l'assistant avant son
# propriétaire le prend. Le jeton est exigé avant toute étape ; il est tiré au
# hasard ici, écrit dans le lanceur, et dit une fois à la fin. Il n'est posé
# que si le port est ouvert : sur une machine fermée, il n'apporterait rien.
function NouveauJeton {
    $octets = New-Object byte[] 24
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($octets)
    $rng.Dispose()
    return (($octets | ForEach-Object { $_.ToString('x2') }) -join '')
}

# ── La tâche de démarrage ───────────────────────────────────────────────────
function PoserTache($jeton) {
    Titre 'Pose de la tâche de démarrage'

    # Un fichier de lancement plutôt qu'une ligne de commande interminable :
    # il se lit, il se corrige, et il porte les variables au même endroit. La
    # sortie du serveur va dans un journal, puisque SYSTEM n'a pas de fenêtre.
    $lanceur = Join-Path $Dossier 'demarrer.cmd'
    $journal = Join-Path $Dossier 'toutadmin.log'
    $ligneJeton = if ($jeton) { "set INSTALL_TOKEN=$jeton" } else { "rem set INSTALL_TOKEN=... (voir la fin de l'installation)" }
    @"
@echo off
rem Lancé par la tâche planifiée « $nomTache », et utilisable à la main pour voir
rem ce que le serveur écrit.
set NODE_ENV=production
set PORT=$Port
rem Tout ce que le produit range sur le disque suit ce chemin : la base, la
rem clé de session, les photos de profil, le coffre-fort, les CV, le
rem parapheur, les pièces reçues, les sauvegardes.
set DB_PATH=$Donnees\app.sqlite
rem Le code est posé par le script d'installation et remplacé par lui :
rem l'écran « Mises à jour » signale les versions mais n'écrit rien.
set CODE_IMMUABLE=1
$ligneJeton
cd /d "$cible"
"$nodeExe" src\server.js >> "$journal" 2>&1
"@ | Set-Content -Path $lanceur -Encoding ASCII

    # La tâche se relance toute seule après un arrêt anormal : sans cela, un
    # plantage laisse l'instance éteinte jusqu'au prochain redémarrage de la
    # machine, et personne ne s'en aperçoit avant d'ouvrir la page.
    $action    = New-ScheduledTaskAction -Execute $lanceur
    $declencheur = New-ScheduledTaskTrigger -AtStartup
    $principal = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount -RunLevel Highest
    $reglages  = New-ScheduledTaskSettingsSet -RestartCount 999 -RestartInterval (New-TimeSpan -Minutes 1) `
        -ExecutionTimeLimit ([TimeSpan]::Zero) -StartWhenAvailable `
        -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -MultipleInstances IgnoreNew

    if (Get-ScheduledTask -TaskName $nomTache -ErrorAction SilentlyContinue) {
        Gris 'La tâche existe déjà : elle est remplacée.'
        Unregister-ScheduledTask -TaskName $nomTache -Confirm:$false
    }
    Register-ScheduledTask -TaskName $nomTache -Action $action -Trigger $declencheur `
        -Principal $principal -Settings $reglages -Force | Out-Null
    Start-ScheduledTask -TaskName $nomTache
    Bien 'Tâche posée et démarrée.'
}

# ── Le pare-feu ─────────────────────────────────────────────────────────────
#
# Windows ferme les ports en entrée : l'instance répond sur la machine et reste
# injoignable des autres, sans le moindre message d'erreur puisque rien n'a
# échoué. C'est vrai surtout sur Windows Server, où l'on installe précisément
# pour que d'autres s'y connectent. Ce n'est pas ouvert d'office : exposer une
# instance au réseau est une décision, et elle va avec le jeton ci-dessus.
function OuvrirLePort {
    $nomRegle = "Toutadmin ($Port)"
    if (Get-NetFirewallRule -DisplayName $nomRegle -ErrorAction SilentlyContinue) {
        Remove-NetFirewallRule -DisplayName $nomRegle
    }
    New-NetFirewallRule -DisplayName $nomRegle -Direction Inbound -Protocol TCP `
        -LocalPort $Port -Action Allow -Profile Domain, Private | Out-Null
    Bien "Pare-feu : port $Port ouvert en entrée (réseaux de domaine et privés)."
}

$jeton = $null
if ($OuvrirPareFeu) { $jeton = NouveauJeton }

PoserNode
PoserCode
PoserTache $jeton
if ($OuvrirPareFeu) { OuvrirLePort }

# La tâche part tout de suite, mais le serveur met un instant à écouter : on
# attend sa réponse plutôt que d'envoyer le visiteur sur une page blanche.
Titre 'Vérification'
$vivant = $false
for ($i = 0; $i -lt 20; $i++) {
    try {
        $r = Invoke-WebRequest -Uri "http://127.0.0.1:$Port/" -UseBasicParsing -TimeoutSec 3 -MaximumRedirection 0
        $vivant = $true; break
    } catch {
        # Une redirection vers l'assistant est une réponse : le serveur est là.
        if ($_.Exception.Response) { $vivant = $true; break }
        Start-Sleep -Seconds 1
    }
}
if ($vivant) { Bien "Le serveur répond sur le port $Port." }
else { Gris "Pas de réponse pour l'instant : voyez $Dossier\toutadmin.log." }

Titre 'Installé.'
Write-Host "  Ouvrez http://localhost:$Port — l'assistant d'installation vous attend."
if ($OuvrirPareFeu) {
    Write-Host "  Depuis une autre machine : http://$($env:COMPUTERNAME):$Port"
    Write-Host ''
    Write-Host "  Jeton d'installation (à saisir à la première étape, montré une seule fois) :" -ForegroundColor Yellow
    Write-Host "      $jeton" -ForegroundColor Yellow
}
Write-Host @"

  Il se déroule en huit étapes et pose lui-même la base, le premier compte et
  la licence. Il se ferme de lui-même ensuite : il n'y a aucun fichier à
  penser à supprimer.

  La tâche       : Get-ScheduledTask -TaskName Toutadmin
  La relancer    : Stop-ScheduledTask -TaskName Toutadmin ; Start-ScheduledTask -TaskName Toutadmin
  Ses journaux   : $Dossier\toutadmin.log
  À la main      : $Dossier\demarrer.cmd   (pour voir ce que le serveur écrit)
  Ses données    : $Donnees
  Mettre à jour  : relancer ce même script — le code est remplacé, les données non.

  Pour ouvrir le port plus tard :
      .\install.ps1 -OuvrirPareFeu
  Sur une machine accessible depuis le réseau sans cela, posez d'abord un jeton
  pour que personne ne prenne l'instance entre maintenant et votre première
  visite : ajoutez « set INSTALL_TOKEN=... » dans $Dossier\demarrer.cmd, puis
  relancez la tâche.

  Pour un vrai service visible dans services.msc, posez NSSM puis :
      nssm install Toutadmin "$Dossier\demarrer.cmd"
  La tâche planifiée peut alors être supprimée : Unregister-ScheduledTask -TaskName Toutadmin -Confirm:$false
"@
