# StatsExercice : statistiques par exercice (widgets de l'accueil)

Module Dolibarr (n° 500050) qui ajoute à l'accueil des widgets calés sur l'exercice de Watt & Sea, du 1er septembre
au 31 août (`SOCIETE_FISCAL_MONTH_START` = 9), sans toucher au cœur. Un exercice s'affiche « 2025-2026 ».

## Widgets

| Widget | Contenu |
|---|---|
| Packs vendus | Quantités des produits des catégories suivies (« Packs Cruising », « Packs Racing ») sur 5 exercices, puis tableau de l'exercice choisi |
| CA HT par pays | Pays du client : les premiers, le reste en « Autres » |
| CA HT par tarif client | Niveau de prix du client (T6, T3, T2, T1…, libellés `PRODUIT_MULTIPRICES_LABELn`) |
| CA HT par tag produit | Tag le plus fin de chaque produit : « Packs Cruising », « Accessoires Cruising », « Packs Racing », « Projets Cargo à voiles »… |

Chaque tableau compare l'exercice choisi au précédent, dans l'ordre chronologique comme les graphiques (exercice
précédent, exercice choisi, évolution). Pour l'exercice en cours, la comparaison est **à même date** : du 1er
septembre à aujourd'hui, contre la même période un an plus tôt. Le filtre du titre (icône entonnoir) choisit
l'exercice ; il est mémorisé par utilisateur (cookie, comme les widgets du cœur). Les montants sont en k€ (une
décimale sous 10 k€), dans les tableaux comme sur les graphiques. Les lignes détaillées sont choisies automatiquement
: par ordre décroissant, jusqu'à ce que « Autres » pèse au plus 10 % du total, pour les deux exercices comparés (au
moins 5 lignes, ou le réglage « nombre d'éléments des widgets » s'il est plus grand, et au plus 15). Elles s'affichent
par montant de l'exercice choisi.

## Règles de calcul

- **Chiffre d'affaires** : factures clients validées, payées ou non (`fk_statut` 1 ou 2, abandonnées exclues), datées
  dans l'exercice, en HT dans la devise de la société. Les avoirs viennent en déduction, les acomptes sont comptés (la
  facture finale déduit l'acompte).
- **Packs** : somme des quantités des lignes de **produits** (pas les services) des catégories de
  `STATSEXERCICE_CATS_PACKS`, avoirs déduits. Un « Pack 2 hydrogénérateurs » compte pour un pack. Tout produit rangé
  dans la catégorie est compté : les « Hydrogénérateur seul » et le « Géné Racing Titane Nano » aussi (les services
  Se-… de « Packs Racing » sont exclus).
- **Tarif** : c'est le niveau **actuel** de la fiche client, pas celui du jour de la facture.
- **Tag produit** : un produit rangé dans plusieurs tags compte une seule fois, dans le plus profond de
  l'arborescence (à profondeur égale, le premier créé) : un pack de « Gamme Cruising » et de « Packs Cruising » compte
  dans « Packs Cruising ». Les tags de même libellé (« Accessoires Cruising » et son sous-tag homonyme) font une seule
  ligne. Les lignes sans produit ou d'un produit sans tag vont dans « Sans tag ». Le tag « Système » porte l'escompte
  et la remise globale (montants négatifs).
- **Contrôle** (06/12) : le CA par exercice est égal, à l'euro près, à celui des factures clients de LMB (2024-2025 :
  1 315 460 € ; 2025-2026 : 1 143 384 €) et au journal des ventes V1 du FEC 2025 (1 315 521 €). Le CA comptable
  (comptes 70) en diffère des écritures d'inventaire du cabinet : 1 267 643 € en 2024-2025, après une OD de
  −47 878 € (produits constatés d'avance…).

## Présentation

- Ordre chronologique partout : exercice précédent, puis exercice choisi, puis évolution.
- Couleurs : palette système d'Apple (iOS : bleu, orange, vert, violet, sarcelle, rose…). Barres horizontales : une
  teinte par ligne, pleine pour l'exercice choisi, pâle (60 % de blanc) pour le précédent, gris pour « Autres » ; la
  légende, en gris pâle et plein, est en HTML. DolGraph ne donnant qu'une couleur par série, les couleurs par barre sont
  injectées dans le code chart.js généré (`grapheComparaison`). Packs : Cruising en bleu, Racing en orange.
- Montants en k€ ; pour l'exercice en cours, une ligne précise les périodes comparées (les totaux n'en couvrent que le
  début).
- Les widgets demandent le droit de lecture des factures clients et sont masqués aux utilisateurs externes. Les totaux
  comprennent tous les tiers, restreints compris (module `restricttiers`).

## Réglages (constantes)

- `STATSEXERCICE_CATS_PACKS` : ids des catégories de produits du widget des packs, séparés par des virgules. À
  l'activation, si elle est vide, le module y met « Packs Cruising » et « Packs Racing » (12,26 dans la base actuelle).
- `STATSEXERCICE_NB_EXERCICES` : nombre d'exercices du graphique des packs (5).
- `STATSEXERCICE_PART_AUTRES` : part maximale de « Autres », en % du total (10).
- `STATSEXERCICE_MAX_LIGNES` : nombre maximal de lignes détaillées (15).

## Installation

Activer le module (Configuration > Modules, « Statistiques par exercice ») : les quatre widgets sont ajoutés à
l'accueil par défaut. Un utilisateur qui a déjà organisé son accueil les ajoute par la liste « Ajouter un widget ».
Le widget du cœur « Répartition des produits/services », qui compte par année civile, peut être retiré
(Configuration > Widgets).

Après un `reset_database` : `outils/modules.php commit` (projet migration-lmb) réactive le module.

## Notes techniques

- `class/statsexbox.class.php` : base commune (filtre d'exercice, périodes comparées, CA par clé, graphique chart.js
  par `DolGraph`, tableau). Elle redéfinit `showBox()` : sans cela, `ModeleBoxes::showBox()` ne reçoit ni en-tête ni
  contenu et le widget reste vide.
- `lib/statsexercice.lib.php` : bornes et libellés d'exercice, formulaire du filtre.
