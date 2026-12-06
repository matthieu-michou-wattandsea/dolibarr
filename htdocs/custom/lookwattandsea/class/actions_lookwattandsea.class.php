<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * Hooks du module Look Watt & Sea.
 *
 * LibStatut : le statut « Impayée » des factures (clients et fournisseurs) ne tient pas compte de l'échéance. Comme
 * dans LMB, une facture sans aucun règlement devient « À régler » (orange) tant que son échéance, plus la tolérance
 * réglée dans la configuration des factures, n'est pas dépassée, et « En retard » (rouge) ensuite. Les autres statuts
 * (brouillon, règlement commencé, payée, abandonnée…) et les avoirs ne changent pas ; sans échéance connue non plus.
 *
 * addOpenElementsDashboardGroup : sur l'accueil, les vignettes « Propositions commerciales », « Commandes » et « Factures »
 * deviennent « Devis clients », « Commandes clients » et « Factures clients », et les propositions fournisseurs « Devis
 * fournisseurs », comme dans LMB (les libellés globaux ne changent pas).
 */
class ActionsLookwattandsea
{
	/** @var DoliDB */
	public $db;
	/** @var string */
	public $resprints = '';
	/** @var array<string,mixed> Résultat des hooks, fusionné dans resArray */
	public $results = array();
	/** @var string[] */
	public $errors = array();

	/**
	 * @param DoliDB $db Base
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Statut des factures : « À régler » ou « En retard » au lieu de « Impayée ».
	 *
	 * @param array<string,mixed> $parameters Paramètres du cœur (status, mode, paye, alreadypaid, type, paramsBadge)
	 * @param CommonObject        $object     Facture ou facture fournisseur
	 * @param string              $action     Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int 1 = statut remplacé (resPrint), 0 = statut du cœur
	 */
	public function LibStatut($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		if (!is_object($object) || !in_array($object->element, array('facture', 'invoice_supplier'))) {
			return 0;
		}
		// Même cas que « Impayée » dans CommonInvoice::LibStatut : validée, non payée, aucun règlement
		if (!empty($parameters['paye']) || (int) $parameters['status'] !== 1 || !is_numeric($parameters['alreadypaid']) || (float) $parameters['alreadypaid'] != 0) {
			return 0;
		}
		if ((int) $parameters['type'] === 2) {	// avoir : « Impayée » veut dire non remboursé, pas d'échéance
			return 0;
		}
		if ($object->element == 'facture') {
			$echeance = $object->date_lim_reglement;
			$tolerance = getWarningDelay('invoice', 'client');
		} else {
			$echeance = $object->date_echeance;
			$tolerance = getWarningDelay('invoice', 'fournisseur');
		}
		if (empty($echeance)) {
			return 0;
		}

		$langs->load('lookwattandsea@lookwattandsea');
		$paramsBadge = is_array($parameters['paramsBadge']) ? $parameters['paramsBadge'] : array();
		if ($echeance < dol_now() - (int) $tolerance) {
			$libelle = $langs->transnoentitiesnoconv('LookWattAndSeaEnRetard');
		} else {
			$libelle = $langs->transnoentitiesnoconv('LookWattAndSeaARegler');
			$paramsBadge['badgeParams']['css'] = 'lwsaregler';
		}
		$this->resprints = dolGetStatus($libelle, $libelle, '', 'status1', (int) $parameters['mode'], '', $paramsBadge);
		$hookmanager->resPrint = $this->resprints;
		return 1;
	}

	/**
	 * Accueil : titre des vignettes des commandes et factures clients.
	 *
	 * @param array<string,mixed> $parameters  'dashboardgroup' : groupes du tableau de bord (index.php)
	 * @param object              $object      Inutilisé
	 * @param string              $action      Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks (results fusionné dans les groupes)
	 * @return int 0 = groupes du cœur complétés par resArray
	 */
	public function addOpenElementsDashboardGroup($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		$langs->load('lookwattandsea@lookwattandsea');
		$titres = array('propal' => 'LookWattAndSeaDevisClients', 'commande' => 'LookWattAndSeaCommandesClients', 'facture' => 'LookWattAndSeaFacturesClients',
			'supplier_proposal' => 'LookWattAndSeaDevisFournisseurs');
		$res = array();
		foreach ($titres as $cle => $titre) {
			if (!empty($parameters['dashboardgroup'][$cle])) {
				$res[$cle] = $parameters['dashboardgroup'][$cle];
				$res[$cle]['groupName'] = $titre;	// traduit par index.php
			}
		}
		$this->results = $res;
		return 0;
	}

	/**
	 * Configuration > Widgets (admin/boxes.php) : rangement des widgets par glisser-déposer. Pour chaque page d'accueil,
	 * deux colonnes (gauche = box_order « A », droite = « B ») triables et reliées ; chaque dépôt enregistre l'ordre par
	 * défaut (fk_user = 0) par ajax/boxes_order.php. Les utilisateurs qui ont réarrangé leur propre accueil gardent leur ordre.
	 *
	 * @param array<string,mixed> $parameters  Paramètres (zone)
	 * @param CommonObject|null   $object      Objet
	 * @param string              $action      Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int
	 */
	public function printCommonFooter($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $langs, $user;

		if (($parameters['zone'] ?? '') !== 'private' || empty($user->admin) || empty($conf->use_javascript_ajax)
			|| !preg_match('/\/admin\/boxes\.php$/', $_SERVER['PHP_SELF'] ?? '')) {
			return 0;
		}
		require_once DOL_DOCUMENT_ROOT.'/core/class/infobox.class.php';
		$langs->loadLangs(array('boxes', 'admin', 'lookwattandsea@lookwattandsea'));
		$pages = InfoBox::getListOfPagesForBoxes();
		$colonnes = array();
		foreach (InfoBox::listBoxes($this->db, 'activated', -1, null) as $box) {
			// widget d'un module externe : charger son fichier de traductions (« module@module »), sinon le libellé reste un code
			if (preg_match('/^\/([^\/]+)\/core\/boxes\//', (string) $box->sourcefile, $m)) {
				$langs->load($m[1].'@'.$m[1]);
			}
			$c = (strtoupper(substr((string) $box->box_order, 0, 1)) === 'B') ? 'B' : 'A';
			$colonnes[(int) $box->position][$c][] = array((int) $box->rowid, $langs->transnoentitiesnoconv($box->boxlabel), (string) $box->box_order);
		}
		if (!$colonnes) {
			return 0;
		}
		ksort($colonnes);
		$html = '<div id="lwsboxes" class="lwsboxes"><h3>'.dol_escape_htmltag($langs->trans('LookWattAndSeaBoxesTitre')).'</h3>';
		$html .= '<div class="opacitymedium">'.dol_escape_htmltag($langs->trans('LookWattAndSeaBoxesAide')).'</div>';
		foreach ($colonnes as $pos => $cols) {
			$html .= '<div class="lwsboxes-page" data-position="'.$pos.'"><div class="lwsboxes-titre">'
				.dol_escape_htmltag($langs->trans($pages[$pos] ?? ('Position '.$pos))).' <span class="lwsboxes-etat"></span></div>';
			foreach (array('A' => 'LookWattAndSeaBoxesGauche', 'B' => 'LookWattAndSeaBoxesDroite') as $c => $lib) {
				$items = $cols[$c] ?? array();
				usort($items, function ($a, $b) {
					return strcmp($a[2], $b[2]);
				});
				$html .= '<div class="lwsboxes-col"><div class="opacitymedium small">'.dol_escape_htmltag($langs->trans($lib)).'</div><ul class="lwsboxes-liste" data-col="'.$c.'">';
				foreach ($items as $it) {
					$html .= '<li data-rowid="'.$it[0].'"><span class="fas fa-grip-vertical opacitymedium"></span> '.dol_escape_htmltag($it[1]).'</li>';
				}
				$html .= '</ul></div>';
			}
			$html .= '</div>';
		}
		$html .= '</div>';

		print '<style>
.lwsboxes { margin: 1em 0 2em; } .lwsboxes h3 { margin: 0 0 .3em; }
.lwsboxes-page { margin-top: 1em; padding: .6em; border: 1px solid #ddd; border-radius: 8px; overflow: hidden; }
.lwsboxes-titre { font-weight: bold; margin-bottom: .4em; } .lwsboxes-etat { font-weight: normal; margin-left: 1em; }
.lwsboxes-col { float: left; width: 48%; margin-right: 2%; }
.lwsboxes-liste { list-style: none; margin: .3em 0 0; padding: 4px; min-height: 2.6em; background: #f6f6f6; border-radius: 6px; }
.lwsboxes-liste li { padding: .45em .6em; margin: 3px 0; background: #fff; border: 1px solid #ddd; border-radius: 5px; cursor: move; }
.lwsboxes-liste li.ui-sortable-helper { box-shadow: 0 3px 8px rgba(0,0,0,.25); }
.lwsboxes-place { height: 2.2em; margin: 3px 0; border: 2px dashed #aaa; border-radius: 5px; background: #fffbe6; }
</style>'."\n";
		print '<script nonce="'.getNonce().'">
jQuery(function ($) {
	var panneau = $('.json_encode($html).');
	var cible = $("table.tagtable.liste").first().closest(".div-table-responsive-no-min, .div-table-responsive");
	if (cible.length) { cible.before(panneau); } else { $("#id-right .fiche, .fiche").first().prepend(panneau); }
	panneau.find(".lwsboxes-page").each(function () {
		var page = $(this);
		page.find(".lwsboxes-liste").sortable({
			connectWith: page.find(".lwsboxes-liste"), placeholder: "lwsboxes-place", tolerance: "pointer",
			stop: function () {
				var data = {token: '.json_encode(newToken()).', position: page.data("position")};
				page.find(".lwsboxes-liste").each(function () {
					data[$(this).data("col")] = $(this).children("li").map(function () { return $(this).data("rowid"); }).get().join(",");
				});
				var etat = page.find(".lwsboxes-etat").text('.json_encode($langs->transnoentitiesnoconv('LookWattAndSeaBoxesEnCours')).');
				$.post('.json_encode(dol_buildpath('/lookwattandsea/ajax/boxes_order.php', 1)).', data).done(function (r) {
					etat.text(r && r.ok ? '.json_encode($langs->transnoentitiesnoconv('LookWattAndSeaBoxesEnregistre')).' : '.json_encode($langs->transnoentitiesnoconv('Error')).' + " " + (r && r.erreur ? r.erreur : ""));
				}).fail(function () { etat.text('.json_encode($langs->transnoentitiesnoconv('Error')).'); });
			}
		}).disableSelection();
	});
});
</script>'."\n";
		return 0;
	}

	/**
	 * Liste des produits et services : articles hors vente ET hors achat (obsolètes, fin de dispo LMB) masqués par défaut.
	 * Le filtre standard ne combine « En vente » et « En achat » qu'avec un ET (masquer les hors vente masquerait aussi un
	 * article en achat seulement). Dès qu'un des deux filtres est choisi (« Hors vente », « En vente »…), la liste suit ce
	 * filtre sans masquage : « En vente : Hors vente » montre les obsolètes. Constante LOOKWATTANDSEA_MASQUER_OBSOLETES (1 par
	 * défaut, 0 pour désactiver).
	 *
	 * @param array<string,mixed> $parameters  Paramètres
	 * @param CommonObject|null   $object      Objet
	 * @param string              $action      Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int
	 */
	public function printFieldListWhere($parameters, &$object, &$action, $hookmanager)
	{
		$this->resprints = '';
		// Le même hook sert aussi aux statistiques de Product (type_element, sans alias p) : la requête de la liste seule
		if (!in_array('productservicelist', explode(':', $parameters['context'] ?? ''))
			|| !empty($parameters['type_element'])
			|| substr($_SERVER['PHP_SELF'] ?? '', -strlen('/product/list.php')) !== '/product/list.php'
			|| !getDolGlobalString('LOOKWATTANDSEA_MASQUER_OBSOLETES', '1')) {
			return 0;
		}
		foreach (array('search_tosell', 'search_tobuy') as $f) {
			$v = GETPOST($f, 'alpha');
			if ($v !== '' && $v !== '-1') {
				return 0;
			}
		}
		$this->resprints = ' AND (p.tosell = 1 OR p.tobuy = 1)';
		return 0;
	}
}
