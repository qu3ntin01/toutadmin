# Feuille de route — le catalogue ERP, et où nous en sommes

Ce fichier confronte le catalogue « ERP/CMS tout-en-un » à ce que le produit
sait faire aujourd'hui, ligne par ligne, et dit dans quel ordre combler l'écart.

Il n'est pas une liste de vœux. Chaque ligne porte un verdict vérifié dans le
code au moment où elle a été écrite — pas une impression, pas un souvenir. Trois
états, et un seul sens :

- **fait** — la fonction existe, elle a des tests, elle est documentée ;
- **partiel** — une part existe et sert ; ce qui manque est nommé ;
- **à faire** — rien n'existe.

## Ce que pèse le catalogue

Onze blocs, plus de quatre cents fonctions. Certaines sont des produits
entiers : la DSN et les conventions collectives, un MRP, un WMS avec ses
transporteurs, une caisse certifiée NF525, l'agrégation bancaire DSP2, douze
modules verticaux, une suite marketing.

Le catalogue le dit lui-même, en dernière ligne : *« Chaque étape doit être
vendable seule : mieux vaut 4 modules solides utilisés par de vrais clients que
40 modules à moitié finis. »* Cette feuille de route applique cette phrase. Elle
n'est pas une réserve sur l'ambition — c'est la condition pour que « chaque
fonction marche » veuille dire quelque chose.

Deux fonctions que le catalogue cite demandent autre chose que du code, et il
faut le dire tôt :

- **la paie française** (DSN, conventions collectives, prélèvement à la source)
  se maintient chaque année contre la réglementation. Le catalogue propose
  lui-même l'alternative : des connecteurs vers Silae, PayFit, Sage, Cegid.
  C'est la voie retenue ici, et le module de paie existant garde son rôle —
  préparer les éléments, pas produire le bulletin légal ;
- **la caisse NF525** et **la facture électronique via une plateforme agréée**
  supposent une certification et un agrément. Le code peut être prêt ; la
  conformité se demande, elle ne se code pas.

## L'état des lieux

Mesuré sur la branche de travail : 102 modules, 44 services, 149 tables,
624 routes Node et 610 PHP, 2 142 tests.

### 1. Socle technique et plateforme

| Fonction | État | Ce qui manque |
|---|---|---|
| Utilisateurs, groupes, équipes, services, organigramme | fait | — |
| Rôles et permissions, droits par module | partiel | droits par champ et par enregistrement (ABAC) |
| SSO : SAML 2.0, OIDC, OAuth2, LDAP / Entra ID | partiel | OpenID Connect et SAML 2.0 faits (Entra ID, ADFS, Google Workspace, Okta, Keycloak), sans création de compte ; LDAP et SCIM non |
| MFA : TOTP | fait | — |
| MFA : WebAuthn / passkeys / FIDO2 | fait | — |
| Politique de mots de passe, sessions, appareils de confiance | fait | — |
| « Se connecter en tant que », audité | fait | — |
| Comptes invités, portails externes | fait | portails client, projet et fournisseur |
| Provisioning SCIM | à faire | tout |
| Multi-sociétés, multi-établissements, holding | partiel | cloisonnement complet : les 83 tables cloisonnées sont sous garde, dans les deux éditions ; les établissements et la hiérarchie d'une holding non |
| Multi-devises avec taux automatiques | partiel | les devises et le taux figé existent ; la relève automatique non |
| Multi-langues (16), RTL | fait | — |
| Multi-fuseaux, formats locaux | partiel | formats faits ; fuseau par utilisateur non |
| Multi-tenant SaaS | à faire | une instance par client aujourd'hui, par choix |
| Marque blanche | partiel | thèmes et palettes ; domaine et logo par client non |
| Journal d'audit immuable (chaînage d'empreintes) | fait | — |
| Chiffrement au repos, par champ (coffre) | fait | — |
| Rotation des clés API | partiel | révocation faite ; rotation programmée non |
| Restrictions IP, géoblocage, connexions anormales | à faire | tout |
| Rate limiting, CSRF, en-têtes de sécurité | fait | — |
| Sauvegardes, restauration, externalisation | fait | — |
| Corbeille et restauration d'enregistrements | fait | — |
| Export SIEM (syslog, Wazuh) | fait | — |
| Champs personnalisés sur tous les objets | fait | — |
| Objets personnalisés (low-code) | à faire | tout |
| Vues liste, kanban, calendrier, Gantt, carte, galerie | partiel | listes, calendriers et kanban — le tableau des tâches d'un projet, et la vue générique qui porte la liste des tickets ; Gantt, carte, galerie et croisé non |
| Filtres avancés, recherche globale, vues enregistrées | fait | recherche cloisonnée, filtres par écran, vues enregistrées personnelles ou partagées |
| Numérotation configurable | partiel | numérotation inaltérable côté factures ; pas réglable ailleurs |
| Workflows de statuts, circuits de validation | fait | — |
| Historique et versionnage par enregistrement | partiel | audit global ; pas de version par enregistrement |
| Import/export CSV, Excel, JSON, XML | partiel | CSV et export intégral ; Excel, XML, dédoublonnage non |
| Actions de masse | partiel | le mécanisme est fait et porte deux listes — tickets (statut, priorité, affectation) et demandes internes (approuver, refuser) ; les autres listes n'en ont pas encore |
| Modèles de documents PDF avec variables | fait | modèles libres avec variables, logo par société |
| Planificateur, traitements asynchrones | fait | — |
| API REST documentée (OpenAPI) | fait | — |
| GraphQL | à faire | tout |
| Webhooks entrants et sortants | partiel | sortants signés faits ; entrants non |
| Clés API par application, scopes | fait | — |
| Plugins / marketplace de modules | partiel | App Store des options ; pas de plugins tiers |
| Sandbox, migrations de données | partiel | migrations faites ; pas d'environnement d'essai |
| Tableau de bord personnel configurable | partiel | tableaux par section ; widgets non déplaçables |
| Notifications in-app, email | fait | — |
| Notifications push, SMS, Slack/Teams | partiel | Slack, Teams et Discord par webhook sortant faits ; push mobile et SMS non |
| Application mobile / PWA, hors ligne | partiel | installable sur l'écran d'accueil (manifeste, icône à la marque de l'instance) ; pas de hors-ligne, par choix : une page de gestion périmée qui a l'air à jour tromperait |
| Palette de commandes (Ctrl+K) | fait | — |
| Mode sombre | fait | — |
| Accessibilité RGAA / WCAG 2.2 | partiel | jamais audité — à mesurer avant de l'affirmer |
| Onboarding guidé, aide contextuelle | partiel | assistant de première ouverture ; pas d'aide contextuelle |
| Supervision : services, files, disque | partiel | journaux et diagnostic ; pas de supervision |
| Gestion des mises à jour et des modules | fait | — |

### 2. CRM et relation client

| Fonction | État | Ce qui manque |
|---|---|---|
| Fiches sociétés et contacts, hiérarchie | partiel | fiche tiers faite ; hiérarchie groupe/filiales non |
| Enrichissement SIRENE, Pappers, VIES | partiel | SIRENE et VIES faits, dédoublonnage et fusion compris ; Pappers non |
| Dédoublonnage et fusion | fait | tiers et tickets |
| Segmentation, tags, listes | partiel | listes faites ; segments dynamiques non |
| Vue 360° | partiel | la fiche tiers agrège contrats, factures, évaluations |
| Consentements RGPD par canal | partiel | registre RGPD fait ; consentement par canal non |
| Leads : capture, qualification, attribution | fait | formulaires publics, qualification, attribution, conversion |
| Lead scoring | partiel | règles simples ; pas de score appris |
| Opportunités, pipelines, prévisions | fait | — |
| Raisons de perte, concurrents | partiel | raison de perte exigée et comptée ; fiche concurrent non |
| Territoires, objectifs, quotas | à faire | tout |
| Séquences de prospection | partiel | campagnes d'emailing ; séquences automatiques non |
| Tâches, rappels, rendez-vous, notes | fait | — |
| Synchronisation email et agenda | partiel | relève IMAP faite ; CalDAV et envoi non |
| Suivi des ouvertures et clics | à faire | tout |
| Téléphonie CTI | à faire | tout |
| Prise de rendez-vous en ligne | à faire | tout |
| Fidélité, parrainage | à faire | tout |
| NPS / CSAT, avis | partiel | sondages faits ; NPS structuré non |
| Contrats et renouvellements, alertes | fait | — |
| Churn, health score | à faire | tout |
| Partenaires et revendeurs (PRM) | partiel | fiche partenaire faite ; commissions non |

### 3. Ventes, devis et facturation

| Fonction | État | Ce qui manque |
|---|---|---|
| Produits, services, abonnements, variantes | partiel | catalogue des produits et services (prix, TVA, unité, lien à un article du stock) fait ; variantes non |
| Unités, codes-barres | partiel | unités de vente faites ; codes-barres non |
| Listes de prix multiples, remises | à faire | tout |
| TVA multi-taux, autoliquidation | fait | — |
| DEB / DES, OSS | à faire | tout |
| Configurateur de produit (CPQ) | à faire | tout |
| Devis, options, acomptes | partiel | devis faits (statuts, validité, transformation en facture) ; options et acomptes non |
| Signature électronique (parapheur interne) | fait | — |
| Signature eIDAS externe (Yousign, Docusign) | à faire | tout |
| Devis → commande → livraison → facture | fait | — |
| Factures, avoirs, acomptes | partiel | factures et avoirs ; situations BTP non |
| Mentions légales, numérotation inaltérable | fait | — |
| Factur-X, UBL, CII | partiel | Factur-X PDF/A-3 fait ; UBL et CII non |
| Plateforme agréée (PA), e-reporting | à faire | **demande un agrément, pas seulement du code** |
| Chorus Pro | à faire | tout |
| Pénalités et indemnité de 40 € | fait | — |
| Facturation au temps passé | fait | — |
| Facturation aux jalons, à l'usage | à faire | tout |
| Abonnements : plans, cycles, prorata | fait | — |
| Prélèvement SEPA, CB tokenisée | partiel | virements et prélèvements SEPA faits ; CB tokenisée non |
| Relance de paiements échoués (dunning) | fait | — |
| Métriques SaaS (MRR, ARR, churn, LTV) | partiel | MRR, ARR, revenu moyen par client et attrition sur douze mois faits ; LTV non |
| Paiement en ligne (Stripe, PayPal, Mollie…) | partiel | Stripe Checkout fait : lien de paiement par facture client, avis signé (HMAC, heure, session créée ici, montant vérifié) qui la marque payée ; PayPal et Mollie non |
| Caisse / POS NF525 | à faire | **demande une certification** |
| Rapprochement paiement ↔ facture | fait | — |
| Commissions commerciales | fait | — |
| Retours clients (RMA), garanties | fait | — |

### 4. Comptabilité, finance et trésorerie

| Fonction | État | Ce qui manque |
|---|---|---|
| Plan comptable, journaux, exercices | partiel | plan, journaux et exercices sur l'année civile faits ; exercice décalé non |
| Écritures automatiques depuis les autres modules | partiel | ventes et achats ; paie et stocks non |
| Lettrage, rapprochement bancaire | fait | — |
| Clôture, à-nouveaux, verrouillage | fait | — |
| FEC conforme | fait | — |
| Grand livre, balance, bilan, compte de résultat | partiel | grand livre et balance ; liasse fiscale non |
| Balance âgée | fait | — |
| Analytique multi-axes | partiel | un axe ; multi-axes non |
| Consolidation multi-sociétés | à faire | dépend du multi-sociétés |
| Déclarations de TVA (CA3, CA12) | partiel | calcul fait ; formulaire pré-rempli non |
| Immobilisations, amortissements | fait | — |
| Connexion bancaire DSP2 | à faire | tout |
| Imports CAMT.053 / OFX / CFONB | fait | — |
| Prévisionnel de trésorerie | fait | — |
| Virements SEPA (pain.001) | fait | — |
| Prélèvements (pain.008), mandats | fait | — |
| Emprunts, crédit-bail | à faire | tout |
| Relances par paliers, mise en demeure | fait | — |
| Échéanciers, litiges | partiel | échéanciers faits ; litiges non |
| Notes de frais, OCR du ticket, barème km | partiel | notes de frais et indemnités kilométriques au barème fiscal (à la marge du cumul annuel) faites ; OCR du ticket non |
| Budgets, suivi budget vs réel | fait | — |
| Marges par produit, client, projet | partiel | par projet ; par produit non |
| Portail expert-comptable | à faire | tout |

### 5. Achats, stocks, logistique et production

| Fonction | État | Ce qui manque |
|---|---|---|
| Référentiel fournisseurs, agréments, documents | fait | — |
| Demandes d'achat, approbation | fait | — |
| Appels d'offres (RFQ) | fait | offres comparées, bon de commande créé |
| Bons de commande, réceptions | fait | — |
| Rapprochement 3 voies | fait | — |
| Factures fournisseurs : réception, OCR, bon à payer | partiel | lecture par règles faite ; OCR d'image non |
| Portail fournisseurs | à faire | tout |
| Multi-entrepôts, emplacements | fait | transferts, comptage physique, non affecté |
| Mouvements, valorisation CMUP/FIFO | partiel | mouvements faits ; valorisation non |
| Lots, séries, péremption, traçabilité | fait | premier périmé premier sorti, échéances, histoire d'un lot ou d'un numéro |
| Inventaires tournants, scan mobile | fait | campagnes de comptage et scan |
| Seuils, réapprovisionnement, MRP | partiel | seuils faits ; MRP non |
| Logistique WMS / TMS, transporteurs | à faire | tout |
| Douane, Incoterms | à faire | tout |
| Flotte de véhicules | fait | — |
| Production (nomenclatures, OF, MES) | partiel | nomenclatures à un niveau et ordres de fabrication ; MES non |
| Qualité, non-conformités, CAPA | fait | — |
| Maintenance (GMAO) | partiel | parc matériel fait ; préventif et interventions non |

### 6. Ressources humaines, paie et temps

| Fonction | État | Ce qui manque |
|---|---|---|
| Dossier salarié, coffre-fort numérique | fait | — |
| Organigramme, fiches de poste | fait | — |
| Contrats, avenants, signature | fait | — |
| Registre unique du personnel, DPAE | partiel | registre fait ; DPAE non |
| Visites médicales, habilitations, équipements | fait | — |
| Onboarding / offboarding, accès IT | fait | — |
| Pointage, feuilles de temps | fait | — |
| Planning, rotations, astreintes | fait | — |
| Congés et absences | fait | — |
| Temps par projet, alimentant la facturation | fait | — |
| Bulletins de paie, variables, primes | partiel | éléments préparés ; pas de bulletin légal |
| Conventions collectives, PAS, DSN | à faire | **connecteur plutôt que développement** |
| Soldes de tout compte, attestations | partiel | attestations faites ; STC non |
| Export comptable de la paie | à faire | tout |
| Connecteurs Silae, PayFit, Sage, Cegid | à faire | **la voie retenue pour la paie légale** |
| Recrutement (ATS) | fait | — |
| Entretiens, OKR, 360° | partiel | entretiens et objectifs ; 360° non |
| Compétences, plans de succession | partiel | compétences faites ; succession non |
| Formation, catalogue, inscriptions | fait | — |
| LMS intégré, CPF | à faire | tout |
| Grilles de rémunération, index égalité | à faire | tout |
| Avantages (titres-restaurant, mutuelle) | à faire | tout |
| Annuaire, trombinoscope, anniversaires | fait | — |
| Baromètres et sondages | fait | — |
| Boîte à idées, reconnaissance | à faire | tout |
| BDESE, gestion du CSE | fait | — |

### 7. Projets, services, support et interventions

| Fonction | État | Ce qui manque |
|---|---|---|
| Projets, phases, jalons, livrables | fait | — |
| Tâches, dépendances, checklists | partiel | tâches faites ; dépendances non |
| Vues kanban, Gantt, charge | à faire | tout |
| Méthodes agiles (sprints, backlog) | à faire | tout |
| Ressources, capacité, affectation | partiel | affectation faite ; capacité non |
| Budget projet, rentabilité | fait | — |
| Facturation au forfait, en régie | partiel | régie faite ; jalons non |
| Portail client projet | fait | lecture seule |
| Modèles de projets, portefeuille | à faire | tout |
| Tickets multicanal | partiel | formulaire et courriel ; chat, téléphone, réseaux non |
| Files, routage, priorités, escalades | fait | — |
| SLA avec chronomètres | fait | — |
| Macros, réponses types, fusion | fait | réponses types, fusion de tickets, enquête de satisfaction |
| Base de connaissances | fait | — |
| Portail client de suivi | fait | — |
| Enquêtes après résolution | à faire | tout |
| Chat en direct, chatbot | à faire | tout |
| ITSM : incidents, problèmes, changements | partiel | incidents faits ; ITIL complet non |
| CMDB, découverte réseau, agents | à faire | tout |
| Gestion des parcs | fait | — |
| Supervision serveurs | à faire | tout |
| Interventions terrain (FSM) | à faire | tout |
| Réservation de salles, matériel | fait | — |
| Prise de rendez-vous en ligne | à faire | tout |
| Événements, inscriptions, émargement | fait | — |

### 8. CMS, site web, e-commerce et marketing

C'est le bloc le plus loin du produit actuel. Le « CMS » du nom désigne
aujourd'hui une console d'administration, pas un site public.

| Fonction | État | Ce qui manque |
|---|---|---|
| Constructeur de pages visuel | à faire | tout |
| Mode headless, API de contenu | partiel | l'API v1 est en lecture seule et n'expose pas de contenu |
| Types de contenus, taxonomies | à faire | tout |
| Blog, actualités, commentaires | partiel | actualités internes ; pas de blog public |
| Médiathèque / DAM | à faire | tout |
| Versions, brouillons, workflow éditorial | à faire | tout |
| Multi-sites, traduction assistée | à faire | tout |
| Menus, redirections, 404 | à faire | tout |
| Formulaires publics reliés au CRM | fait | jeton, anti-spam, consentement |
| Espaces membres, adhésions payantes | à faire | tout |
| SEO, sitemap, données structurées | à faire | tout |
| Cache, CDN, Core Web Vitals | à faire | tout |
| Analytics RGPD, bannière cookies | à faire | tout |
| Boutique en ligne, panier, tunnel | à faire | tout |
| Marketplaces, flux produits | à faire | tout |
| Campagnes emailing, SMS, WhatsApp | partiel | emailing avec désinscription ; SMS et WhatsApp non |
| Scénarios automatisés | à faire | tout |
| Landing pages, pop-ups | à faire | tout |
| Réseaux sociaux | à faire | tout |

### 9. Collaboration, communication et documents

| Fonction | État | Ce qui manque |
|---|---|---|
| Stockage, arborescence, droits par dossier | partiel | coffre-fort par salarié ; pas de GED générale |
| Partage externe par lien | fait | expiration, mot de passe, révocation, journal |
| Versionnage, verrouillage, rétention | partiel | rétention 50 ans au coffre ; versionnage non |
| Prévisualisation et édition en ligne | à faire | tout |
| OCR et recherche dans les PDF | à faire | tout |
| Classement et extraction automatiques | partiel | extraction de facture faite |
| Archivage probant, horodatage | partiel | scellement par empreinte ; pas d'horodatage qualifié |
| Signature avec circuits | fait | — |
| Synchronisation desktop (WebDAV) | à faire | tout |
| Bibliothèque de contrats, clauses | partiel | contrats faits ; clauses types non |
| Échéances, tacites reconductions | fait | — |
| Registres légaux, assemblées | fait | — |
| Marques, domaines, certificats SSL | partiel | licences logicielles ; domaines et SSL non |
| Messagerie interne | fait | — |
| Visioconférence | à faire | tout |
| Webmail, boîtes partagées | partiel | relève en lecture seule ; pas d'envoi |
| Téléphonie d'entreprise | à faire | tout |
| Intranet, actualités, annonces | fait | — |
| Agenda partagé, disponibilités | fait | — |
| Wiki, pages collaboratives temps réel | à faire | tout |
| Tâches personnelles, notes | fait | — |
| Tableaux blancs, cartes mentales | à faire | tout |
| Sondages internes | fait | — |
| Commentaires sur n'importe quel objet | fait | mentions et notifications ; branché sur les tickets, extensible aux autres objets |

### 10. Reporting, IA et automatisation

| Fonction | État | Ce qui manque |
|---|---|---|
| Tableaux de bord par rôle | fait | — |
| Constructeur de rapports glisser-déposer | partiel | sources, filtres, regroupement, export ; pas de glisser-déposer |
| KPI temps réel, alertes de seuil | partiel | indicateurs faits ; alertes de seuil non |
| Rapports planifiés par email | fait | hebdomadaires ou mensuels, envoi SMTP |
| Export vers Metabase, Power BI | partiel | export intégral et API ; pas d'entrepôt |
| SQL en lecture seule | à faire | tout |
| Moteur de règles « quand… si… alors » | à faire | tout |
| Constructeur visuel de workflows | à faire | tout |
| Tâches planifiées | fait | — |
| Approbations multi-niveaux conditionnelles | fait | — |
| Journal d'exécution, rejeu | partiel | journal des webhooks ; pas de rejeu général |
| Assistant conversationnel sur les données | à faire | tout |
| Rédaction assistée | partiel | résumé de fil et brouillon de réponse |
| OCR intelligent des pièces | partiel | lecture de facture par règles + modèle |
| Catégorisation automatique | à faire | tout |
| Prévisions (ventes, trésorerie, churn) | à faire | tout |
| Détection d'anomalies | à faire | tout |
| Recherche sémantique (RAG) | à faire | tout |
| Agents IA avec validation humaine | partiel | le modèle propose, un humain valide — le principe est posé |
| Choix du fournisseur, modèle local | fait | — |

### 11. Modules verticaux et conformité

Les douze modules verticaux sont **tous à faire**. Chacun est un produit :
BTP, restauration, immobilier, santé (HDS), formation (Qualiopi), associations,
location, hôtellerie, transport, agriculture, commerce de détail, et le vertical
agence web qui est notre propre cas d'usage.

| Conformité | État |
|---|---|
| RGPD : registre, droits, violations | fait |
| Lanceurs d'alerte | fait |
| FEC, archivage légal | partiel — FEC fait ; archivage à valeur probante non |
| NF525 | à faire (certification) |
| NIS2 / ISO 27001 | à faire |
| RSE / CSRD, bilan carbone | à faire |
| KYC / LCB-FT | à faire |

## L'ordre de travail

Celui du catalogue, corrigé de ce qui existe déjà. Chaque étape est vendable
seule, et aucune ne commence avant que la précédente ait ses tests.

**Étape 1 — finir le socle.** Deux manques, et ce sont les plus structurants :

1. ~~**Champs personnalisés sur tous les objets.**~~ **Livré, les huit fiches
   comprises.** Huit objets décorables, huit types de champ validés et rangés,
   un écran d'administration, et le ménage quand l'enregistrement s'en va.
   Trois façons de porter les champs selon ce que l'écran offre : dans le
   formulaire d'édition quand il en a un (salarié, projet, événement), dans un
   formulaire à eux quand il n'en a pas (ticket, tiers), sous un dépli de la
   ligne pour ce qui vit en liste (facture, équipement) ; et en lecture seule
   pour ce qui ne se modifie pas — une demande interne se décide ou se retire.
   65 tests dans l'édition Node, 33 dans l'édition PHP.
2. **Multi-sociétés — cloisonnement complet, livré.** Le chantier le plus
   lourd du document. Il a avancé par lots parce qu'il ne pouvait pas se livrer
   d'un bloc : reprendre les requêtes des cent cinquante-deux tables avant de
   pouvoir lancer un seul test n'aurait laissé aucune étape vérifiable.

   **Lot 1, livré :** le socle et la porte. Les sociétés et l'appartenance, le
   périmètre courant, le sélecteur dans l'en-tête, l'écran d'administration — et
   surtout le garde, posé sur `db.prepare`, qui refuse toute requête touchant
   une table cloisonnée sans nommer le périmètre. Les 152 tables sont classées
   une par une en cloisonnée, rattachée ou partagée, et un test échoue si une
   table ajoutée demain ne l'est pas. Une table n'entre sous garde que lorsque
   ses requêtes sont reprises et que son test d'étanchéité passe : la première
   est `announcements`.

   **Lot 2, livré :** l'organisation — services, équipes, encadrement. Trois
   tables de plus sous garde, et la première dette réglée au passage : l'unicité
   du nom d'un service ou d'une équipe est devenue une unicité par société, car
   deux entités d'un groupe ont chacune le droit d'avoir un service
   « Production ». SQLite ne sachant pas retirer l'index implicite d'un `UNIQUE`
   de colonne, la table est reconstruite à la mise à jour, avec la définition
   reprise du schéma plutôt que recopiée dans la migration ; la reconstruction
   est éprouvée par un test sur une base refaite telle qu'elle était avant.
   Le périmètre, lui, a quitté les arguments pour un contexte de requête :
   `org.js` est appelé à cent sept endroits, et un argument passé cent sept fois
   serait passé de travers une fois — ce que le garde ne saurait pas voir.

   **Lot 3, livré :** la gestion — tiers, factures, plan comptable, journaux et
   écritures. Cinq tables de plus sous garde, et soixante-et-une requêtes
   reprises dans dix-huit fichiers. Le plan comptable et les journaux ont été
   reconstruits comme l'organisation : chaque entité tient son propre 411 et son
   propre journal « VE », ce qu'une unicité globale sur le code lui interdisait.
   La corbeille, qui est un moteur générique sur sept tables, demande désormais à
   chaque table si elle porte un périmètre plutôt que de tenir une seconde liste
   qui vieillirait : on ne jette et on ne remet en place que dans sa société. Les
   tests vérifient en plus qu'une déclaration de TVA ne compte jamais les
   factures d'une autre entité — un compte faux se lit mal, mais se corrige
   encore plus mal.

   **Lot 4, livré :** les projets et le support — projets, demandes et files.
   Trois tables de plus, quarante-cinq requêtes reprises. Deux décisions s'y
   sont écrites. Les files de support portent chacune leur société : deux
   entités d'un groupe ont chacune son groupe « Informatique », et un ticket ne
   se transfère pas dans la file d'à côté. Et l'export des données personnelles,
   lui, ignore le périmètre : le droit d'accès porte sur les données de la
   personne, pas sur celles de la société qu'elle regarde en ce moment — un
   dossier rendu société par société serait un dossier incomplet. Au passage,
   cet export avalait toutes les erreurs de lecture ; il ne tait plus qu'une
   table absente.

   **Lot 5, livré :** les ressources humaines — absences et soldes, paie et
   barèmes, pointages, visites médicales, formations, entretiens, postes
   ouverts, parcours d'arrivée et notes de frais. Treize tables de plus, une
   centaine de requêtes reprises dans vingt-cinq fichiers. C'est le lot le plus
   sensible : une absence, un bulletin ou un entretien qui traverserait la
   cloison ne serait pas une gêne d'affichage, ce serait une donnée de santé, de
   rémunération ou de carrière lue par une entité qui n'a aucune raison d'y
   accéder. Chaque société tient aussi son propre barème de cotisations, parce
   que les taux ne sont pas les mêmes d'une entité à l'autre.

   Et le droit de la personne, lui, ne s'arrête pas à la société : l'export
   comme l'effacement des données personnelles ignorent le périmètre. Effacer
   dans la seule société courante laisserait derrière, dans une autre entité du
   groupe, exactement ce qu'on vient de dire avoir effacé — un test le vérifie.

   **Lot 6, livré :** le stock, les achats et la trésorerie — articles,
   équipements, outils et leurs affectations, commandes et demandes d'achat,
   comptes bancaires, prévisionnel, immobilisations, abonnements, devis,
   affaires, budgets, déclarations de TVA et taux de change. Quinze tables de
   plus, une centaine de requêtes reprises. Deux points méritent d'être nommés.
   Les taux de change sont devenus par société, et leur clé primaire a été
   reconstruite pour cela : une filiale à l'étranger ne tient pas ses comptes
   dans la devise de la maison mère, et n'a donc pas les mêmes taux à figer. Et
   la tâche qui émet les factures d'abonnement travaille dans la société qui
   mène : sur une instance à plusieurs sociétés, elle devra passer dans chacune
   — c'est le dernier endroit où le périmètre vient du contexte plutôt que de la
   ligne traitée.

   **Lot 7, livré :** le comité social et la vie sociale — mandats au comité,
   élections, réunions et avantages du CSE, capital et mandats sociaux,
   assemblées générales, déclarations d'intérêts, registre des cadeaux,
   délégations de pouvoir, réunions de direction avec leurs décisions et leurs
   actions, et le dispositif de recueil des alertes. Quatorze tables de plus,
   cent dix requêtes reprises. Trois choix s'y sont écrits.

   Deux tables ont changé de famille : une décision et une action de réunion
   étaient rattachées à leur réunion, mais cette réunion est facultative — une
   décision prise hors séance n'aurait alors eu aucun périmètre du tout. Elles
   portent désormais le leur.

   Le mandat au comité est unique par société, et non plus par personne : un
   salarié d'un groupe peut siéger au comité de deux entités, et la table a été
   reconstruite pour le permettre. Les assemblées générales, elles, se
   numérotent société par société : deux entités ont chacune le droit d'appeler
   « AG-2026-0001 » leur première assemblée de l'année.

   La référence d'une alerte, en revanche, reste unique dans toute l'instance, et
   le suivi par l'auteur ignore le périmètre. La raison est la même dans les deux
   cas : l'auteur d'un signalement anonyme n'a qu'une référence et un code
   recopiés à la main, et aucun moyen de désigner une société. Ce qui autorise
   là, c'est le code. Un référent, lui, ne lit que les alertes de la sienne.

   **Lot 8, livré :** la qualité, la sécurité au travail et le registre des
   traitements — non-conformités, actions correctives et leur vérification
   d'efficacité, audits internes, document unique, registre des accidents,
   protections individuelles, registre des risques de l'entreprise et registre
   des traitements. Huit tables de plus, quarante-cinq requêtes reprises.

   Une table a encore changé de famille, pour la raison du lot précédent : une
   action qualité était rattachée à sa non-conformité, mais elle peut aussi
   n'être rattachée qu'à un audit, et une action portée par un audit seul
   n'aurait eu aucun périmètre.

   Deux points se mesurent plutôt qu'ils ne s'affichent. Les taux de fréquence et
   de gravité des accidents du travail se déclarent : une entité qui compterait
   les accidents d'une autre publierait un chiffre faux, et un test le vérifie.
   Et le registre des traitements appartient à l'entité responsable — c'est elle
   qui est responsable du traitement au sens du règlement, pas le groupe —, donc
   chaque société installe son propre registre de départ, sans que le registre
   déjà rempli d'une autre l'en empêche.

   L'export des données personnelles, lui, continue d'ignorer le périmètre : un
   accident du travail déclaré dans une filiale doit figurer dans le dossier de
   la personne, quelle que soit la société que la session regarde.

   **Lot 9, livré :** l'informatique et le parapheur — parc logiciel et les accès
   qu'il ouvre, services applicatifs et leurs livraisons, incidents du système
   d'information, base de connaissances, webhooks sortants et documents à signer.
   Six tables de plus, cinquante requêtes reprises. Une table a encore changé de
   famille pour la même raison que les deux lots précédents : un incident
   informatique pouvait ne désigner aucun service, et n'aurait alors eu aucun
   périmètre.

   Le point intéressant est ailleurs, et il nomme la dette qui restait. La file
   de livraison des webhooks, elle, **ne se cloisonne pas** : le balayage qui la
   vide tourne sans session, donc sans société, et une file filtrée par périmètre
   n'enverrait jamais les événements de toutes les autres — un webhook qui ne
   part pas est pire qu'un webhook absent, puisque l'écran le montre actif. Ce
   qui est cloisonné, c'est qui déclare un webhook, qui le voit et qui l'éteint ;
   l'émission ne prévient que les relais de la société où l'événement a eu lieu.
   C'est la forme qu'il faudra donner à la facturation récurrente.

   **Lot 10, livré :** les moyens généraux — salles et réservations, flotte,
   accueil et registre du courrier, documents et événements d'entreprise, pièces
   reçues et analysées. Sept tables de plus, soixante-deux requêtes reprises.

   Trois unicités ont été tranchées une par une, et c'est tout l'intérêt du lot.
   Le nom d'une salle devient unique par société : deux entités d'un groupe ont
   chacune le droit d'avoir une « Salle du conseil », et la table a été
   reconstruite pour cela. L'empreinte d'une pièce reçue aussi : la même facture
   peut arriver chez deux entités, et refuser la seconde laisserait la pièce
   nulle part — l'index global a été remplacé par un index par société.
   L'immatriculation d'un véhicule, elle, **reste unique dans toute l'instance**,
   et ce n'est pas un oubli : une plaque désigne un véhicule physique, que deux
   sociétés ne peuvent pas détenir en même temps. La vérification qui la refuse
   ignore donc le périmètre, pour que le message soit juste quelle que soit la
   société qui l'a enregistrée.

   **Lot 11, livré — et le cloisonnement est complet :** objectifs et résultats
   clés, enquêtes et baromètres, plannings et roulements, types de demande,
   corbeille et champs personnalisés. Sept tables de plus, quarante-neuf requêtes
   reprises. **Les quatre-vingt-deux tables cloisonnées sont désormais toutes sous
   garde**, chacune avec son test d'étanchéité.

   Deux choses méritent d'être nommées. La clé technique d'un champ personnalisé
   devient unique par société : sans cela, la deuxième entité à définir un champ
   « Référence interne » hériterait d'une clé suffixée parce qu'une autre a pris
   le nom, et cela se verrait dans ses exports. Et la purge de la corbeille
   **ignore le périmètre**, pour la raison qui est son objet même : le balayage
   qui l'appelle n'a pas de session, et purger la seule société qui mène
   garderait indéfiniment, dans les autres, des données qu'on a voulu supprimer —
   ce qui est exactement ce qu'un droit à l'effacement interdit. Lire la
   corbeille, en revanche, est strictement par société.

   **Les deux dettes nommées sont réglées**, et c'est ce qui clôt le chantier.

   Un jeton d'API porte sa société. Il est créé depuis l'écran d'une société,
   l'écran ne montre que les siens, et l'intergiciel de l'API entre dans cette
   société pour tout l'appel : un jeton créé depuis une filiale ne lit plus la
   maison mère. Sa résolution reste la seule exception, et elle est nommée — on
   reconnaît un jeton par son empreinte, avant qu'aucun périmètre ne soit connu,
   puisque c'est le jeton qui va le donner.

   La facturation récurrente parcourt les sociétés. Le balayage n'a pas de
   session, donc pas de société ; facturer la seule société qui mène laissait les
   abonnements des autres s'accumuler sans rien émettre, et personne ne s'en
   serait aperçu avant le premier impayé. Chaque société est traitée à part, et un
   taux de change manquant dans l'une n'empêche pas les autres de partir.

   Il ne reste donc, hors session, que les tâches de fond qui n'ont rien à
   parcourir : elles retombent sur la première société de l'instance, et c'est
   écrit à l'endroit où ce repli est décidé.

Puis, dans l'ordre : ~~corbeille et restauration~~ **(livré)**,
~~« se connecter en tant que »~~ **(livré)**, ~~actions de masse~~ **(livré, deux
listes)**, ~~vues kanban~~ **(livré, la liste des tickets)**.

**La corbeille, livrée.** Sept objets, et le dessin compte plus que le code :
elle met de côté ce qu'une suppression va emporter — enfants en cascade, liens
mis à nul, champs personnalisés — puis laisse la suppression se faire, au lieu
de poser un « supprimé le » que les cent quarante-quatre lectures du produit
auraient dû apprendre à écarter. Deux gardes tiennent ce dessin : un test
confronte la déclaration au schéma de la base en service, et un autre vérifie
que chaque objet déclaré est bien jeté par une route. La fiche salarié en est
exclue, et la raison est écrite dans le module.

**« Se connecter en tant que », livré.** Pris avant les actions de masse parce
que c'est la fonction d'assistance qui manquait le plus : sans elle,
l'administration demande des captures d'écran ou se fait communiquer un mot de
passe. Écrite comme la fonction la plus dangereuse du produit : cinq refus
(administration seule, jamais un autre administrateur, jamais en cascade,
jamais un compte fermé, durée courte et non repoussable), les secrets de la
personne fermés par un verrou posé en amont des routeurs, et un journal qui
nomme l'administrateur comme auteur avec mention de la personne au nom de qui
il agissait — jusque sur la trace automatique de chaque requête.

**Les actions de masse, livrées sur deux listes.** Le choix de dessin est tout :
une action de masse appelle la fonction à l'unité, une fois par ligne, au lieu
d'écrire « UPDATE … WHERE id IN (…) ». La requête unique aurait été plus rapide
et fausse — clore un ticket pose une date de clôture, approuver une absence
décrémente un solde de congés et prévient les outils de planification. Un
« UPDATE … IN » ne fait rien de cela, et le défaut ne se verrait pas tout de
suite : il se verrait sur le solde de congés d'un salarié, trois mois plus tard.

Trois conséquences, et ce sont les trois invariants que les tests tiennent. Le
droit se vérifie **ligne par ligne** : un agent de support n'a la charge que de
certaines catégories, et cocher cinquante tickets ne lui en donne pas une de
plus. Une ligne **d'une autre société** ne se lit pas, donc ne se traite pas, et
elle est refusée comme une ligne effacée — sans dire laquelle des deux raisons
l'a emportée. Et une ligne qui échoue **n'emporte pas les autres** : pas de
transaction englobante, parce que tout annuler pour une demande qui n'était plus
en attente serait le pire des deux mondes sur cinquante lignes qu'on n'a pas
relues une à une. Le compte rendu dit ce qui est passé, et compte les refus par
motif plutôt que de réciter des identifiants.

La barre marche **sans script** : un contrôle par action, et non un champ
partagé qu'il aurait fallu réécrire au changement d'action. Le script n'ajoute
que « tout cocher » et le compte de la sélection — une action de masse qui
demande du script est une action de masse qu'on ne peut pas éprouver sans
navigateur. La sélection est plafonnée à deux cents lignes, et ce n'est pas une
question de performance : au-delà, ce n'est plus une action de masse mais une
migration, et une migration se prépare et se sauvegarde.

Deux listes seulement, et c'est délibéré : les tickets et les demandes internes,
là où la liste est longue et le geste répétitif. Le mécanisme attend les autres
dans une déclaration qu'un test relit.

**La vue kanban, livrée sur la liste des tickets.** Ce n'est pas un écran de
plus, et c'est tout le propos : la vue reprend la liste que l'écran affiche
déjà, avec le même filtrage, et la range en colonnes. Une vue kanban qui aurait
ses propres requêtes, ses propres droits et sa propre façon de changer un statut
serait un second produit à maintenir, qui divergerait du premier au premier
correctif. Déplacer une carte appelle la fonction de la fiche — celle qui pose
la date de clôture — et le droit se vérifie sur cette ligne-là.

Trois décisions assumées. Les colonnes **ne sont pas réglables** : l'ordre d'un
statut est une règle du métier, pas une préférence d'affichage, et une colonne
« en attente » placée après « clos » mentirait sur le cycle. Il n'y a **pas de
glisser-déposer** : un champ de choix et un bouton, parce qu'un glisser-déposer
demanderait du script pour fonctionner *du tout*, et une vue qui ne marche pas
sans script n'est pas une vue mais une option. Et une ligne dont le statut n'est
plus une colonne déclarée — ce qui arrive sur une base plus ancienne — est
montrée **hors colonnes** plutôt que de disparaître sans un mot : c'est le genre
de défaut qu'on ne remarque qu'en comptant.

Le tableau des tâches d'un projet est antérieur à ce mécanisme et garde sa
carte, plus riche (affectation, jalon, suppression). Il n'a pas été réécrit : un
écran qui marche ne se refait pas pour l'uniformité, et la mise en forme est
déjà commune aux deux.

**Étape 2 — le cycle commercial.** Fait : catalogue des produits et services,
devis, commande à lignes, livraisons partielles qui sortent le stock, bon de
livraison, facturation du livré — une facture par taux de TVA —, et une facture
annulée qui rend sa quantité. Restent les variantes, les listes de prix et les
remises.

**Étape 3 — la conformité comptable.** Le **FEC** est fait (art. A47 A-1 du
LPF : dix-huit colonnes, écritures validées seulement, nom de fichier SIREN +
date de clôture), avec la validation des écritures, leur verrou et la
contrepassation. Les imports bancaires CFONB 120, CAMT.053 et OFX sont faits,
de même que les virements (pain.001) et les prélèvements SEPA (pain.008, mandats,
FRST puis RCUR), le lettrage des comptes de tiers, que le FEC restitue, et les
à-nouveaux (soldes de bilan reportés, résultat en 12, celui d'avant en report à
nouveau). Restent l'exercice décalé, puis la liasse.

**Étape 4 — paiements en ligne.** Stripe en premier, l'encaissement étant ce
qui transforme une facture en trésorerie.

**Étape 5 — SSO et sécurité d'entreprise.** OIDC, puis SAML, puis SCIM. C'est
le ticket d'entrée chez les clients de plus de deux cents salariés.

**Étape 6 — le site public.** Le bloc 8, qui est un produit à lui seul et qui
change ce que le mot « CMS » désigne ici.

**Étape 7 et au-delà.** Stocks avancés, production, marketing, BI, verticaux.

## Ce que cette feuille de route engage

Elle est tenue à jour à chaque fonction livrée : une ligne qui passe de « à
faire » à « fait » le fait dans le même commit que le code, et jamais avant les
tests. Une ligne qui reste « partiel » nomme ce qui manque — sans quoi
« partiel » voudrait dire « on verra ».
