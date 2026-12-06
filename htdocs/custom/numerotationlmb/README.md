# NumerotationLmb

Modèles de numérotation des documents au format de LMB, l'ERP dont Watt & Sea a repris l'historique :
préfixe du type (`FAC-`, `FAF-`, `CDC-`, `CDF-`, `DEV-`, `BLC-`, `BLF-`…) suivi du compteur de LMB à 5 caractères,
chiffres et lettres (`FAC-00a15`, `CDC-02876`). L'import exige que l'id Dolibarr d'un
document soit égal à son n° LMB.

| Document | Dossier | Modèle | Constante |
|---|---|---|---|
| Devis | `core/modules/propale` | `mod_propale_lmb` | `PROPALE_ADDON` |
| Commande client | `core/modules/commande` | `mod_commande_lmb` | `COMMANDE_ADDON` |
| Facture client | `core/modules/facture` | `mod_facture_lmb` | `FACTURE_ADDON` |
| Expédition | `core/modules/expedition` | `mod_expedition_lmb` | `EXPEDITION_ADDON_NUMBER` |
| Demande de prix | `core/modules/supplier_proposal` | `mod_supplier_proposal_lmb` | `SUPPLIER_PROPOSAL_ADDON` |
| Commande fournisseur | `core/modules/supplier_order` | `mod_commande_fournisseur_lmb` | `COMMANDE_SUPPLIER_ADDON_NUMBER` |
| Réception | `core/modules/reception` | `mod_reception_lmb` | `RECEPTION_ADDON_NUMBER` |
| Facture fournisseur | `core/modules/supplier_invoice` | `mod_facture_fournisseur_lmb` | `INVOICE_SUPPLIER_ADDON_NUMBER` |

Historique : ces modèles vivaient dans `kitreceptioncustom`, un squelette modulebuilder (menus, droits et dictionnaire
d'exemple, essai de réception de kits par sous-lignes jamais utilisé). Renommé le 06/12/2026 ; à cette occasion, le
modèle des commandes clients, rangé dans `commandes/` au lieu de `commande/`, est enfin trouvé par Dolibarr (« Failed
to include file mod_commande_lmb.php » à la validation d'une commande). L'ancien module complet est sauvegardé dans
`~/dolibarr_sauvegardes/modules_git_261206/kitreceptioncustom/`.
