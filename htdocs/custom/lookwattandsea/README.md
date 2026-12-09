# LookWattAndSea : apparence Watt & Sea (menu déroulant, palette LMB)

Module Dolibarr qui donne à l'interface l'allure de l'ancien ERP LMB, en plus moderne, sans toucher au cœur
(`htdocs/theme/eldy`, `core/`) :

- **menu du haut déroulant** : le menu de gauche disparaît, ses entrées deviennent les panneaux déroulants
  des entrées du haut ;
- **palette et police de LMB** : barre de menu bleu nuit, bloc société et boutons en bleu LMB, sous-menus bleu foncé
  à texte blanc, fond gris clair, police Open Sans.

Désactiver le module rend exactement l'état d'avant (menu eldy, couleurs du thème).

## Menu
Gestionnaire de menu `core/menus/standard/lookwattandsea_menu.php` (déclaré par `module_parts['menus']`),
copie d'`eldy_menu.php` modifiée aux endroits marqués « Watt & Sea ».

- Les entrées viennent toutes d'`eldy.lib.php` : `print_eldy_menu()` pour le haut, `print_left_eldy_menu()` pour
  chaque panneau (le même appel que le menu smartphone d'eldy). Droits, modules activés, entrées de `llx_menu`
  (modules custom compris) et option `MAIN_MENU_HIDE_UNAUTHORIZED` sont donc ceux d'eldy. Contrôle du 05/12/2026,
  après la répartition Ventes / Achats : les 226 liens du menu de gauche d'eldy (216 distincts) sont tous présents,
  aucun en plus.
- Le menu est rendu côté serveur et se déroule **en CSS** (`:hover`, `:focus-within` pour le clavier) : aucun
  javascript ne le modifie après le chargement, d'où l'absence de clignotement (problème du module « abbes menu »).
  Le CSS est chargé dans le `<head>`, la police est servie par le module (`font-display: block`).
- Chaque bloc du menu de gauche devient une colonne du panneau (4 au plus). Les panneaux s'ancrent à gauche,
  au centre ou à droite de la barre selon la place de l'entrée ; sous 1280 px ils prennent toute la largeur.
- Le bloc de droite (recherche, envoi, impression, aide, version, avatar) est centré verticalement dans la barre.
- Quand la place manque, la barre masque la seconde partie des libellés (« | Services », < 1700 px), place les
  icônes au-dessus des libellés (< 1280 px), masque le n° de version (< 1180 px), puis les libellés (< 900 px). Elle tient sur une ligne jusqu'à 1000 px environ, et passe sur deux
  au-dessous.
- Sans menu de gauche, la recherche passe dans le menu du haut (loupe) : `MAIN_USE_TOP_MENU_SEARCH_DROPDOWN` est
  forcé en mémoire, rien n'est écrit en base.
- **Ventes | Achats** à la place de Commerce : les blocs de gauche d'eldy de Commerce, Facturation et Produits
  sont répartis par leur clé `leftmenu` (`lookwattandsea_repartition()`) :
  Ventes = propositions, commandes (et commandes facturables), expéditions, factures clients et règlements,
  contrats, interventions ; Achats = demandes de prix, commandes fournisseurs, réceptions, factures fournisseurs
  et règlements. Un bloc de Commerce inconnu va dans Ventes. Facturation ne garde que charges, TVA, OD et marges et
  s'appelle « Charges | TVA » (page d'accueil : celle des charges). Accueil de Ventes : `comm/index.php` ;
  d'Achats : `fourn/commande/index.php` (pas d'espace achats dans Dolibarr). Chaque bloc garde son mainmenu
  d'origine dans ses liens : aucun lien ne change. Option `LOOKWATTANDSEA_SANS_VENTES_ACHATS` = 1 : Commerce d'eldy.
- **Surbrillance** de l'entrée du haut d'après la page affichée (et non plus le mainmenu en session) : l'entrée dont
  un lien mène à la page, sinon celle dont un lien est dans le même dossier (onglets d'une fiche), sinon le mainmenu
  en session. Les onglets Client / Fournisseur de la fiche tiers (`comm/card.php`, `fourn/card.php`) restent sous Tiers.
- **Entrées du haut masquées** : `LOOKWATTANDSEA_MENUS_EXCLUS` (mainmenu séparés par des virgules), vide par
  défaut. Seule l'entrée du haut disparaît, le module reste actif. (Elle masquait `kitreceptioncustom`, remplacé le
  06/12/2026 par `numerotationlmb`, sans menu.)
- **Densité** des panneaux (`LOOKWATTANDSEA_DENSITE`) : « compact » par défaut, interlignes et marges réduits,
  titres de section en 11 px, sous-entrées (Brouillon, Impayée…) regroupées sur une ligne en petits liens séparés
  par « · » ; « normal » : une ligne par entrée. Panneau Ventes : 218 px de haut à 1440 px de large (322 avant),
  307 px à 1000 px (515 avant).
- **Largeur des panneaux** : les colonnes sont calculées côté serveur (`lookwattandsea_panneau`). Une colonne prend
  la largeur de son contenu, au plus 220 px ; le panneau prend la largeur de ses colonnes. Hauteur visée d'une colonne :
  le plus haut bloc, au moins le tiers du total ; une petite section (≤ 4 lignes : Commandes facturables,
  Expéditions…) s'empile sous la précédente, un bloc long se répartit sur plusieurs colonnes.
- **Position** : le panneau s'ouvre collé sous son entrée (`li` en `position: relative`, panneau en
  `position: absolute; top: 100%`), sans JavaScript ni anchor positioning. Aligné à gauche, sauf pour le dernier tiers
  des entrées (classe `lwsdroite` posée côté serveur selon le rang), aligné à droite. Repli pour qu'un panneau ne
  sorte jamais de l'écran : un panneau de la droite de 3 colonnes ou plus (`lwslarge`) sous 1200 px, de 2 colonnes
  (`lwsmoyen`) sous 960 px, s'aligne sur le bord droit de la barre (toujours sous son entrée, qu'il couvre).
- **Cache** : l'url de la feuille du module porte `revision=MAIN_IHM_PARAMS_REV`. L'activation du module et
  l'enregistrement de sa configuration l'incrémentent ; après une mise à jour du code, ouvrir une page avec
  `?dol_resetcache=1` (mécanisme de Dolibarr) pour que les navigateurs rechargent la feuille.
- **Icônes** des entrées du haut : Font Awesome 5 fourni avec Dolibarr, style plein, monochromes (couleur du texte).
  Défauts : Accueil `fa-home`, Tiers `fa-building`, Produits `fa-boxes`, GPAO `fa-industry`, Ventes `fa-handshake`,
  Achats `fa-truck-loading`, Charges `fa-receipt`, Banques `fa-university`, Comptabilité `fa-calculator`,
  Outils `fa-tools` (`lookwattandsea_icones_defaut()`). Réglables par `LOOKWATTANDSEA_ICONE_<MAINMENU>` dans la
  configuration (aperçu). Icône à côté du libellé au-dessus de 1280 px, au-dessus du libellé de 900 à 1280 px,
  seule en dessous (libellé en infobulle). Les icônes des titres de section sont celles d'eldy (objets Dolibarr),
  ramenées à la couleur du texte.
- Smartphone, popups (`dol_hide_topmenu`), mode texte (`MAIN_OPTIMIZEFORTEXTBROWSER`), menu inversé : comportement
  d'eldy inchangé. Option `LOOKWATTANDSEA_MENU_GAUCHE` = 1 : garder le menu de gauche d'eldy partout.

À l'activation, `MAIN_MENU_STANDARD` (entité courante) passe à `lookwattandsea_menu.php` ; l'ancienne valeur est
gardée dans `LOOKWATTANDSEA_MENU_PRECEDENT` et rétablie à la désactivation (vide = constante supprimée,
l'entité 0 `eldy_menu.php` reprend la main).

## Palette
**Palette iOS (par défaut depuis le 06/12)** : `LOOKWATTANDSEA_PALETTE` = `ios` (défaut) ou `lmb` (palette d'origine
ci-dessous). Couleurs système d'Apple, mode clair : bleu `#007AFF`, vert `#34C759`, orange `#FF9500`, rouge `#FF3B30`,
jaune `#FFCC00`, sarcelle `#30B0C7`, indigo `#5856D6`, violet `#AF52DE`, rose `#FF2D55`, brun `#A2845E`, gris
`#8E8E93`, fonds `#F2F2F7`, texte `#1C1C1E`. Teinte vive pour les pictos, les graphiques et les fonds à texte foncé ;
variante « contraste accru » d'Apple pour les fonds à texte blanc et les textes colorés (contraste ≥ 4,5 : vert
`#1F8336`, rouge `#D70015`, orange `#C93400`, sarcelle `#008299`…) ; or `#946200` (badges ambre) et `#FFA800`
(banque) inventés. Les constantes ci-dessous (`LOOKWATTANDSEA_PRIMAIRE`…) gardent la main : la base a
`LOOKWATTANDSEA_PRIMAIRE` = `#3782d2`, d'où des onglets et boutons d'un bleu plus doux que le bleu iOS.
- tuiles de l'accueil : devis sarcelle, commandes bleu, factures orange (texte foncé), banque indigo, notes de frais
  brun, fabrication gris, météo vert / orange / rouge ;
- badges, pastilles et textes d'état d'eldy, encadrés info / alerte / erreur, montants restant dus
  (`css/palette_ios.inc.php`, inclus seulement avec la palette iOS) ;
- pictos d'objets (classes `infobox-*`) et couleurs écrites en ligne par `img_picto`
  (`$arrayconvpictotocolor` de `core/lib/html.lib.php`, attrapées par `[style*="color: #6c6aa8;"]`) : tiers indigo,
  produits et stock orange, pays brun, coches vertes… ;
- CSS personnalisé de la configuration (`MAIN_IHM_CUSTOM_CSS`) : ses couleurs gardent leur sens (rose = clients,
  violet = fournisseurs, or = banque) et passent à l'homologue iOS. Ses variables (`--hotpink1`, `--purple1`, `--vert0`,
  `--bleu0`…) sont redéfinies sur `html:root`, ses couleurs en dur surchargées hors de la barre du haut, des onglets et
  des tuiles (pictos blancs) ;
- graphiques du cœur (DolGraph) : leurs couleurs viennent de `theme/eldy/theme_vars.inc.php`, qu'un module ne peut pas
  remplacer ; un script (`lib/lookwattandsea.lib.php`) remplace après le chargement chaque couleur d'eldy par son
  homologue iOS dans `Chart.instances` (même opacité). Les couleurs choisies par un autre module ne changent pas.

Palette LMB, tirée du CSS de LMB (page « Annuaire - Recherche d'une fiche de contact », dossier `exemples look LMB/` du projet) :

| Rôle | LMB | Constante | Défaut |
|------|-----|-----------|--------|
| Bleu principal (société, boutons, titres) | `rgb(76,121,188)` | `LOOKWATTANDSEA_PRIMAIRE` | `#4c79bc` |
| Barre de menu | même bleu sous une ombre noire à 50 % | `LOOKWATTANDSEA_BANDEAU` | `#263d5e` (calculé) |
| Sous-menus | même bleu sous une ombre à 40 % | (calculé) | `#2e4971` |
| Onglet et entrée actifs | vert des onglets `rgb(133,182,85)` | `LOOKWATTANDSEA_ACCENT` | `#85b655` |
| Liens | | `LOOKWATTANDSEA_LIEN` | `#2f64a8` |
| En-têtes de tableaux | gris `#f2f2f2` | `LOOKWATTANDSEA_TITRE` | `#f0f2f5` |
| Fond des pages | `#f5f5f5` | `LOOKWATTANDSEA_FOND` | `#f5f5f5` |
| Rayon des cadres | 0 (LMB) | `LOOKWATTANDSEA_ARRONDI` | 6 px |
| Police | Open Sans | `LOOKWATTANDSEA_POLICE` | `opensans` (`systeme`, `eldy`) |

Tout se règle dans la page de configuration du module (aucune constante n'est créée à l'activation).
Le CSS surcharge les variables du thème eldy (`--colorbackhmenu1`, `--colorbacktitle1`, `--butactionbg`…)
sans modifier les constantes `THEME_ELDY_*`.

**CSS personnalisé** : le CSS saisi dans Accueil > Configuration > Affichage (`THEME_CUSTOM_CSS`) est chargé après
celui du module et redéfinit des variables avec `!important`. Le module les déclare sur `html:root` avec `!important`
pour l'emporter, redéfinit sa variable `--font-main` et neutralise l'animation du bandeau. Le reste de ce CSS
(boutons arrondis, couleurs des icônes…) s'applique toujours.

## Bandeau de titre (`LOOKWATTANDSEA_BANDEAU_TITRE`)
Le bandeau bleu de LMB, d'un bord à l'autre, sous le menu :
- **titre des listes et des pages d'accueil** : le premier titre à pictogramme d'une page sans onglets, en tête de
  `div.fiche` ou de son premier formulaire (les titres de section, « Fichiers joints »…, n'ont pas de pictogramme).
  Rubrique en petit au-dessus (libellé de l'entrée active du menu, variable CSS `--lwsrubrique` posée par le
  menu), titre en 26 px blanc, pictogramme masqué ; pagination en blanc, boutons (liste, vignettes, graphique,
  nouveau) en cadres clairs ;
- **en-tête des fiches** (`dol_banner_tab`, `div.object-banner-tab-container`), comme la fiche contact de LMB :
  **au-dessus des onglets**, 156 px de haut au moins. Pictogramme de l'objet en bleu dans un carré blanc de
  100 px (ou la vraie photo), réf. en 40 px blanc (graisse 500), détails en 15 px, statut en cadre blanc
  majuscule comme « DEVIS PRÊT », avec une pastille de couleur discrète (à traiter, réglé, annulé).
  Le cœur écrit l'en-tête dans `div.tabBar`, sous `div.tabs` : un petit script imprimé par le menu du module (en
  tête de page, avec le nonce) le déplace avant les onglets dès que le parseur le crée (`MutationObserver`), donc
  avant le premier affichage et sans saut visible ; ses enfants, lus ensuite, s'y ajoutent normalement. Sans
  javascript, il reste sous les onglets avec la même apparence.

Valeurs : `mer` (défaut), `piscine`, `sable`, `uni`, `non` (titres de Dolibarr). Pour `mer`, les reflets de la surface sur le sable sont
calculés dans un `<canvas>` WebGL par `js/mer.js`, sans image : de vraies caustiques. La surface est une somme de 8
houles ; un maillage de la surface est projeté sur le fond selon la pente de l'eau (réfraction) et chaque triangle
brille en proportion inverse de sa surface projetée (1 / déterminant de la jacobienne, exact à partir des dérivées
secondes des houles), en mélange additif ; un second passage retranche le niveau moyen. D'où les lignes fines et
les nœuds lumineux des fonds de piscine. Réglages en tête du script (`TAILLE` des cellules, `VITESSE`, `FOCALE`, `GAIN`, `SEUIL`). Rendu à demi-résolution, 30 images/s au plus, blanc à
24 % en `screen` sur le bleu. Image fixe si le système demande moins d'animations ; arrêt hors de l'écran ou onglet
caché ; sans WebGL, dégradé seul. Le script est chargé par le menu du module (avec le nonce de Dolibarr), pas par
`module_parts['js']` : aucune réactivation nécessaire. Il ne traite que les éléments auxquels le CSS donne
`--lwsmer` : 1 pour `mer`, 2 pour `piscine`, 3 pour `sable`. En `piscine`, le canvas peint tout le fond, à pleine résolution :
mosaïque turquoise (carreaux de 22 px, teintes inégales, joints clairs ondulés par la réfraction), multipliée par
la lumière des caustiques (mélange `ONE, SRC_COLOR`) ; sans WebGL, dégradé turquoise (blanc sur `#0e7c96` : 4,8). `sable` : même principe sur un sable
blanc vu sous une eau de lagon, ridé par le courant (crêtes sinueuses d'amplitude inégale tous les `RIDES` = 56 px,
profil dissymétrique, éclairage de biais, grain). Couleurs d'après une photo sous-marine : sable beige au
premier plan (bas du bandeau), vert d'eau puis turquoise au loin (haut), où le relief s'efface et les reflets
faiblissent (`lointain`) ; reflets d'un blanc légèrement doré, ajoutés au fond (mélange `ONE, CONSTANT_COLOR`) au lieu
d'être teintés par lui. Rides larges (`RIDES` = 64 px), relief doux.

Pour aller d'un bord à l'autre, le module fixe les marges de `div.fiche` (`--lwsmg` / `--lwsmd` : 44 et 38 px,
12 px sous 1180 px). Le CSS personnalisé met `.valignmiddle` à `padding-top: 0 !important` et `.refidpadding > span` à
`font-weight: 300 !important` : la marge haute et la graisse de l'en-tête sont donc en `!important`.

## Onglets, tuiles de l'accueil, montants (05/12)
- **Onglets** (`div.tabs`, toutes les pages) : barre au bleu foncé du module (`--lwsprimairefonce`, texte blanc à
  5,7 de contraste), coins du module, onglet actif plus foncé (primaire assombri de 30 %, `#436aa4` dans LMB) et en
  gras, sans soulignement ; icônes et compteurs en blanc.
- **Tuiles de l'accueil** (`.info-box`) aux couleurs de LMB : propositions turquoise `#03b19a`, commandes (et
  expéditions, réceptions) bleu `#3f8acd`, factures orange `#f2ae43`, banque bleu du module, fabrication gris
  bleu, « Vue globale » verte, orange ou rouge `#db524a` selon le niveau de retard. Le bloc de l'icône est dans la
  couleur vive, le texte sur la même teinte assombrie (blanc ≥ 4,5) ; l'orange ne porte pas le blanc (1,9) : texte
  foncé. Compteurs translucides, pastille « en retard » blanche à chiffre rouge. Le CSS personnalisé (icônes sur
  gris foncé, coins à 20 px, banque en jaune) est neutralisé par des règles plus précises.
- **Montants** : le CSS personnalisé les met en Menlo ; le module les remet dans la police de l'interface en
  chiffres tabulaires (`td.amount`, `span.amount`…, colonnes de prix des lignes), ce qui garde l'alignement.
  Seulement avec Open Sans ou la police système (`LOOKWATTANDSEA_POLICE`).

## Police
Open Sans (The Open Sans Project Authors), sous licence SIL Open Font License 1.1 : `fonts/OpenSans.ttf`
(police variable d'origine, non modifiée, github.com/googlefonts/opensans) et `fonts/OFL.txt`.

## Après une mise à jour d'upstream
`lookwattandsea_menu.php` est une copie d'`eldy_menu.php` : comparer les deux après chaque merge
(`diff htdocs/core/menus/standard/eldy_menu.php htdocs/custom/lookwattandsea/core/menus/standard/lookwattandsea_menu.php`)
et reporter les changements. Le module appelle `print_eldy_menu()` et `print_left_eldy_menu()` d'`eldy.lib.php` :
vérifier leur signature. Les sélecteurs CSS d'eldy surchargés (`#id-top`, `div#tmenu_tooltip`, `div.login_block`,
`.tabactive`) sont aussi à revoir.

## Installation
Dossier `htdocs/custom/lookwattandsea`, dépôt git propre (non poussé). Activer le module « Apparence Watt & Sea »
(famille Interface). Après un `reset_database` : `outils/nettoie_abbes.php commit` si le dump contient encore le
module abbes, puis `outils/modules.php commit`.

## Audit du 05/12 (contrastes, boutons, tableaux)

- Variable `--lwsprimairefonce` (primaire assombri de 15 %) : titres de section, boutons d'action et bloc société,
  pour un contraste AA (≥ 4,5) du texte.
- Boutons d'action aux coins du module (le CSS personnalisé les arrondissait à 15 px).
- Badges de statut lisibles : vert LMB assombri `#4a8429` au lieu du vert fluo `#20F105` du CSS personnalisé,
  rouge `#c81a1a`, gris foncé sur les badges gris clairs, compteurs gris `#6b7280` et ambre `#8a6d1c`.
- Textes atténués (`opacitymedium`) à 0,65 et placeholders en `#767676`.
- `div.div-table-responsive` défile de nouveau horizontalement (le CSS personnalisé y met `overflow: hidden`,
  ce qui coupait les dernières colonnes des listes larges).
- Captures avant/après et contrôle des contrastes : `controles/look/audit/` (dossier du projet de migration).

### Bandeau des documents, badges en verre, tiers des listes (06/12)

- Documents (devis, commandes, factures, expéditions, réceptions…) : le cœur écrit sous la réf. « Réf. client : … »
  puis le tiers. Le script en tête de page du menu (`lib/lookwattandsea.lib.php`) réordonne ce bloc dès que le parseur
  l'a dépassé, donc avant le premier affichage, comme dans LMB : réf. du document en léger (300), **nom du tiers**
  juste dessous en 22 px (`div.lwstiers`, sans pictogramme, « (Autres factures) » en petit à côté), réf. client
  ensuite (`div.lwsrefdoc`), le reste (projet…) dessous. Rien ne change si le bloc n'a pas de tiers.
- Statut et cadres de téléphone du bandeau en verre dépoli (`backdrop-filter: blur(10px) saturate(1.4)`, fond blanc
  à 14 %, liseré clair).
- Listes : lien du tiers (`a.refurl` d'objet `societe`) en gras et quasi noir (`#1f2933`).


### Statut des factures : « À régler » ou « En retard » (06/12)

Dans Dolibarr, une facture validée sans aucun règlement est « Impayée », quelle que soit son échéance. Le hook
`LibStatut` (`class/actions_lookwattandsea.class.php`, contexte `all`) la renomme, pour les factures clients et
fournisseurs (pas les avoirs) :
- **À régler**, en orange (`#b45309`, classe `lwsaregler`), tant que l'échéance plus la tolérance de retard de la
  configuration des factures n'est pas dépassée ;
- **En retard**, en rouge (status1), ensuite : mêmes factures que le triangle d'alerte de Dolibarr.
Sans échéance connue, et pour les autres statuts (règlement commencé, payée, abandonnée…), rien ne change.
Le hook n'existe que si le module a été activé avec cette version (06/12) : sinon le désactiver puis le réactiver.

### Largeur des colonnes des listes (06/12)

Les filtres de date « Du » et « au » sont superposés (`div.nowrapfordate` en bloc) : les colonnes de dates passent
d'environ 250 à 145 px. La cellule du tiers (`tdoverflowmax150`, `tdoverflowmax125`) peut aller jusqu'à 320 px au lieu
d'être coupée à 125-150 px.

### Infobulles (06/12)

eldy demande `font-stretch: condensed` dans les infobulles (`div.ui-tooltip.mytooltip`). Sans effet avec les polices
système, il condensait vraiment l'Open Sans du module, qui a un axe de largeur (75 à 100 %) : remis à `normal`.
eldy leur impose aussi `min-width: 550px` (09/12) : une infobulle de texte simple (« Cloner », « Fusionner tiers »)
se limite maintenant à son texte, avec moins de marge ; celles des objets (picto, image, tableau, `<u>`, `<div>`)
gardent la largeur d'eldy.

### Vignettes de l'accueil (06/12)

Hook `addOpenElementsDashboardGroup` (`class/actions_lookwattandsea.class.php`) : les vignettes du tableau de bord
s'appellent « Devis clients », « Commandes clients », « Factures clients » et « Devis fournisseurs » (au lieu de
« Propositions commerciales », « Commandes », « Factures »…), comme dans LMB. Les libellés globaux
(`Proposals`, `Orders`, `Invoices`) ne changent pas ailleurs. Le hook renvoie ses groupes par `$this->results`,
fusionné par le cœur dans les groupes du tableau de bord.

### Bandeau sous les tuiles de l'accueil (06/12)
Les tuiles de l'accueil (`div.opened-dash-board-wrap`) sont posées sur le bandeau bleu, d'un bord à l'autre, avec les
mêmes reflets que les titres (`$tuiles` dans le CSS, ajouté aux éléments animés par `js/mer.js`). Le `<br>` qu'index.php
met avant les tuiles est masqué, pour que le bandeau touche le menu.

### Configuration > Modules (08/12)
Dans la vue en tuiles, un module désactivé (sans `info-box-module-enabled`) est en gris (`gris` / `grisfonce` de la
palette, comme la tuile Fabrication de l'accueil), un module activé dans la couleur principale. L'interrupteur « éteint »
passe en blanc à 80 % pour rester visible sur le gris.

### Boutons Fusionner / Supprimer (09/12)
Le texte d'un bouton (`span.textbutton`) prend le fond et la couleur du bouton : il n'apparaît plus en bloc bleu sur
les boutons gris. Les boutons destructifs (`butActionDanger`, `butActionDelete`) passent du gris du CSS personnalisé,
qui faisait bouton désactivé, au style « destructif » iOS : `rougefonce` sur fond `rouge` à 13 % (contraste 4,5).
