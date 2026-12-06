# ModelesPdfLmb — modèles PDF clients au style LMB (Watt & Sea)

Modèles PDF Dolibarr qui reprennent la présentation des documents de l'ancien ERP LMB,
avec la mécanique et les blocs standard de Dolibarr.

| Modèle   | Document          | Base Dolibarr |
|----------|-------------------|---------------|
| `lmbfac` | Facture, avoir, acompte | `sponge`      |
| `lmbdev` | Devis (proposition commerciale) | `cyan` |
| `lmbcdc` | Commande client   | `eratosthene` |
| `lmbblc` | Bon de livraison (expédition) | `espadon` |

Chaque modèle hérite du modèle standard : lignes, sauts de page, multidevise, sous-totaux, extrafields
et hooks restent ceux de Dolibarr. Le style commun est dans `lib/modelespdflmb.lib.php` (trait `ModelesPdfLmbTrait`).

## Repris de LMB
- En-tête : logo à gauche, titre en capitales espacées, « Notre référence / Date / Votre référence »,
  cadre d'adresse gris à coins arrondis, n° de TVA du client en bas du cadre.
  Le titre est en Raleway Light (voir « Police des titres »).
- « Contact : … » au-dessus du tableau (première page), « Page n/N » à droite.
- Colonnes Réf | Désignation | Qté | PU HT | Rem. | Montant HT | TVA, libellé en gras puis description.
- Récapitulatif : mentions en italique au-dessus, puis des cadres arrondis côte à côte :
  « Coordonnées bancaires » (titulaire, IBAN, BIC, sans légende), « Conditions de règlement » (échéance, règlements)
  et « Montant total » à la Dolibarr (Total HT, une ligne de TVA par taux, Total TTC,
  contre-valeur en euros pour un document en devise).
  Le cadre bancaire n'apparaît que s'il y a un compte et quelque chose à payer : pas sur une facture acquittée
  ou abandonnée, ni sur un avoir ou un bon de livraison. Sans lui, les deux autres cadres s'élargissent.
  Sur les factures, la place réservée sous le tableau est calculée (mentions, nombre de taux et de règlements)
  au lieu des 50 mm fixes de sponge ; devis et commandes gardent les 40 mm fixes de cyan / eratosthene.
- Langue : français pour les pays francophones, anglais (en_GB) pour les autres.

## Repris de Dolibarr
- Coordonnées bancaires : celles de `pdf_bank()` (compte du document, sinon le compte par défaut
  `FACTURE_RIB_NUMBER`), affichées dans le récapitulatif et non plus en pied de page.
- Mentions légales de la société (capital, téléphone, SIRET, TVA) tirées de la configuration.
- Note publique du document, dans un cadre au-dessus du tableau (comme les modèles standard).
- Logo de la société (Configuration > Société), texte libre (`INVOICE_FREE_TEXT`…), mentions de TVA,
  catégorie d'opérations, filigrane des brouillons.

## Surlignage du reste dû (facture)
Repris des gabarits LMB `FAC_pied.html` :
- l'échéance (date, mode, montant) est en **orange** (#F9CC62) tant que la facture n'est pas acquittée ;
- chaque règlement reçu (et avoir ou acompte imputé) est en **vert** (#80C76C) ;
- en bas de la colonne : « **Restant dû : montant** » sur fond orange, ou « **Facture acquittée** » sur fond vert
  (« Avoir soldé » / « Reste à rembourser » pour un avoir, « Facture abandonnée » en gris).
- la référence client est surlignée en orange dans l'en-tête.

Le reste dû est `Facture::getRemainToPay()` (règlements, avoirs et acomptes imputés), dans la devise de la facture.
Une facture classée payée (y compris « payée partiellement ») est « acquittée ».

## Police des titres
Raleway Light (Matt McInerney, Pablo Impallari, Rodrigo Fuenzalida), sous licence SIL Open Font License 1.1 :
`fonts/ralewaylight.ttf` (fichier d'origine, non modifié) et `fonts/OFL.txt`.
Les fichiers TCPDF de la police sont générés à la première génération de PDF dans
`DOL_DATA_ROOT/modelespdflmb/fonts/` ; si la conversion échoue, le titre est en gras dans la police du PDF.

## Options (constantes facultatives, rien n'est créé à l'activation)
- `MODELESPDFLMB_LANGUE_AUTO` : 1 par défaut (langue selon le pays) ; 0 = langue choisie à la génération.
- `MODELESPDFLMB_PRODUIT_INFO` : réf du produit générique des lignes de commentaire, `A-00002` par défaut.
  Une ligne de ce produit (ou sans produit) sans prix ni montant n'affiche que son texte.
- `MODELESPDFLMB_REF_REGEX` : motif retiré des réfs produit dans la colonne Réf, `/^A-\d+__/` par défaut
  (préfixe ajouté par l'import LMB).
- `MODELESPDFLMB_MENTIONS` : 1 par défaut ; mentions de pénalités LMB si `INVOICE_FREE_TEXT` est vide.
- `MODELESPDFLMB_SERIES_FACTURE` : 1 par défaut ; la facture affiche sous chaque ligne les n° de série / lots
  des expéditions liées (même produit, dans l'ordre, au plus la quantité de la ligne), comme le bon de livraison.
  Expéditions liées directement à la facture, sinon par ses commandes. Un avoir reprend les n° retournés.
  0 = rien.
- N° de série (facture et bon de livraison) : un n° par ligne sous la désignation, en police fixe (courier),
  « N° Série : … » / « Serial Number : … » selon la langue, à la place du « Lot/Série: … - Qté: 1 » standard.
  La quantité n'est ajoutée que si elle diffère de 1 (lot), l'entrepôt si `PRODUCTBATCH_SHOW_WAREHOUSE_ON_SHIPMENT`.

## Installation
Copier ce dossier dans `htdocs/custom/modelespdflmb`, activer le module « Modèles PDF LMB » :
les modèles sont enregistrés (sans devenir le modèle par défaut).
Le modèle par défaut se choisit dans la configuration de chaque module (Factures, Propositions…).
