# RestrictTiers — module Dolibarr (Watt & Sea)

Masque une liste de tiers, et tout ce qui leur est rattaché, aux utilisateurs **non administrateurs** qui n'ont pas la permission « Voir les tiers restreints ».
Remplace le patch du cœur de Dolibarr de la branche `devMM` (constante `RESTRICTED_THIRDPARTIES_LIST`) : à l'activation, l'ancienne constante est reprise si elle existe.

## Configuration
Accueil > Configuration > Modules > RestrictTiers > ⚙ : ids des tiers séparés par des virgules (constante `RESTRICTTIERS_IDS`).

## Ce qui est couvert
- **Fiches** (hook `restrictedArea`) : fiche tiers et tous ses onglets, contacts, factures clients et fournisseurs, commandes clients et fournisseurs, devis clients et fournisseurs, expéditions, réceptions, contrats, projets, interventions, **fiches paiement client et fournisseur** (via les factures réglées).
- **Listes** (hook `printFieldListWhere`) : tiers, contacts, factures clients et fournisseurs, commandes, commandes fournisseurs, devis, devis fournisseurs, expéditions, réceptions, contrats, projets, **paiements clients** (y compris orphelins), **paiements fournisseurs**.
- **Listes déroulantes** de tiers et de contacts.
- **Documents** (hooks `downloadDocument` et `checkSecureAccess`) : téléchargement direct par `document.php` refusé pour tout fichier rangé dans le dossier d'un objet (ou du tiers) restreint. Les URL sont devinables, d'où ce contrôle.
- **API REST** (hook `beforeApiCall`) : tout appel est refusé (403) si la clé (`DOLAPIKEY`, Bearer ou table `oauth_token`) appartient à un utilisateur restreint. L'API est donc réservée aux admins et aux utilisateurs qui ont la permission.

## Prérequis dans le fork
`fourn/paiement/list.php` n'a pas de hook `printFieldListWhere` dans le cœur de Dolibarr (y compris `develop` au 2026-12-02). Le fork `devMM25` l'ajoute (5 lignes). Ce correctif est à proposer en PR à Dolibarr. Sans lui, la liste des paiements fournisseurs n'est pas filtrée.

## Hors périmètre (choix assumé)
- **Banque** : un utilisateur qui a le droit « banque » voit toutes les écritures. Dolibarr ne gère pas de droit par tiers sur les lignes bancaires.
- `viewimage.php` pour les images (logos, photos) des tiers et des factures fournisseurs, si on devine l'URL exacte.
- Widgets du tableau de bord, recherche globale, statistiques.

## Installation
Copier ce dossier dans `htdocs/custom/restricttiers`, puis activer le module.
