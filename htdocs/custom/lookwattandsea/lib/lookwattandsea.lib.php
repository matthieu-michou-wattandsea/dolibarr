<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 *	\file       lookwattandsea/lib/lookwattandsea.lib.php
 *	\brief      Menu du haut avec sous-menus déroulants, rendu côté serveur.
 *
 *	Les entrées du haut viennent de print_eldy_menu(), les sous-menus de print_left_eldy_menu() (un appel par
 *	entrée du haut, comme le menu smartphone d'eldy « jmobile »). Droits, modules activés et entrées de llx_menu
 *	(modules custom compris) sont donc ceux d'eldy. Le déroulement se fait en CSS pur (:hover, :focus-within) :
 *	aucun javascript ne touche au menu, il est complet dès l'arrivée du HTML.
 */

require_once DOL_DOCUMENT_ROOT.'/core/menus/standard/eldy.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/menu.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/menubase.class.php';


/**
 * Blocs Ventes / Achats : clé leftmenu du bloc de niveau 0 d'eldy → nouvelle entrée du haut.
 * Ordre du tableau = ordre d'affichage dans le panneau. Un bloc de Commerce qui n'est pas listé ici va dans Ventes.
 */
function lookwattandsea_repartition()
{
	return array(
		'ventes' => array('propals', 'orders', 'sendings', 'customers_bills', 'contracts', 'ficheinter'),
		'achats' => array('propals_supplier', 'orders_suppliers', 'receptions', 'suppliers_bills'),
	);
}


/**
 * Affiche le menu du haut et ses sous-menus déroulants.
 *
 * @param	DoliDB		$db					Base
 * @param	string		$atarget			Cible des liens
 * @param	int			$type_user			0 = interne, 1 = externe
 * @param	array		$tabMenu			Entrées de llx_menu chargées par loadMenu()
 * @param	array|null	$menu_array_before	Entrées ajoutées avant (left_menu, obsolète)
 * @param	array|null	$menu_array_after	Entrées ajoutées après
 * @return	void
 */
function lookwattandsea_print_menu($db, $atarget, $type_user, &$tabMenu, $menu_array_before, $menu_array_after)
{
	global $conf, $langs;

	$langs->load('lookwattandsea@lookwattandsea');

	// Entrées du haut, sans sortie ('topnb' : pas d'icône « hamburger », inutile sans menu de gauche)
	$menu = new Menu();
	print_eldy_menu($db, $atarget, $type_user, $tabMenu, $menu, 1, 'topnb');

	// Entrées du haut masquées (LOOKWATTANDSEA_MENUS_EXCLUS, mainmenu séparés par des virgules) : seulement l'entrée
	// du haut et son panneau ; les pages et les droits ne changent pas.
	$exclus = array_filter(array_map('trim', explode(',', getDolGlobalString('LOOKWATTANDSEA_MENUS_EXCLUS'))));

	$entrees = array();
	foreach ($menu->liste as $val) {
		if (empty($val['enabled']) || in_array($val['mainmenu'], $exclus)) {
			continue;
		}
		$val['blocs'] = ($val['enabled'] == 1 ? lookwattandsea_blocs($db, $val['mainmenu'], $type_user, $tabMenu, $menu_array_before, $menu_array_after) : array());
		$entrees[] = $val;
	}

	if (!getDolGlobalString('LOOKWATTANDSEA_SANS_VENTES_ACHATS')) {
		$entrees = lookwattandsea_ventes_achats($entrees);
	}
	$nb = count($entrees);
	$active = lookwattandsea_entree_active($entrees);

	// Rubrique de la page (libellé de l'entrée active), affichée en petit au-dessus du titre du bandeau,
	// comme « Ventes » au-dessus de « Suivi des devis » dans LMB : variable CSS --lwsrubrique.
	if ($active !== null && isset($entrees[$active])) {
		$rubrique = explode(' | ', dol_string_nohtmltag($entrees[$active]['titre']), 2)[0];
		$rubrique = str_replace(array('\\', '"', '<', '>', "\n", "\r"), array('\\\\', '\\"', '', '', ' ', ' '), $rubrique);
		print '<style>html:root { --lwsrubrique: "'.$rubrique.'"; }</style>'."\n";
	}
	// En-tête des fiches (dol_banner_tab) au-dessus des onglets, comme dans LMB. Le cœur l'écrit dans div.tabBar, sous
	// div.tabs : on le déplace dès que le parseur le crée (MutationObserver, avant le premier affichage, donc sans
	// saut visible). Ses enfants, lus ensuite, s'y ajoutent normalement.
	// Documents (devis, commandes, factures, expéditions…) : le cœur écrit sous la réf. « Réf. client : … », puis le
	// tiers. Comme dans LMB, le tiers passe juste sous la réf. (en plus gros, classe lwstiers), la réf. client en
	// dessous (lwsrefdoc). Fait dès que le parseur a dépassé ce bloc, sinon au DOMContentLoaded.
	// Sans bandeau de titre : rien ne bouge.
	if (getDolGlobalString('LOOKWATTANDSEA_BANDEAU_TITRE', 'mer') != 'non') {
		$js = <<<'JS'
(function () {
	if (!window.MutationObserver) return;
	var banniere = null, bloc = null;
	function range(r) {
		var tiers = null, br = null, n;
		for (n = r.firstChild; n; n = n.nextSibling) {
			if (n.nodeType === 1 && n.matches('a.refurl[data-params*=\'"objecttype":"societe"\']')) { tiers = n; break; }
			if (n.nodeName === 'BR' && !br) br = n;
		}
		if (!tiers || !br) return;
		var ref = document.createElement('div'), ligne = document.createElement('div'), autres = document.createElement('span');
		ref.className = 'lwsrefdoc';
		ligne.className = 'lwstiers';
		autres.className = 'lwsautres';
		while (r.firstChild !== br) ref.appendChild(r.firstChild);
		r.removeChild(br);
		ligne.appendChild(tiers);
		while (r.firstChild && r.firstChild.nodeName !== 'BR') autres.appendChild(r.firstChild);
		if (r.firstChild) r.removeChild(r.firstChild);
		if (autres.textContent.trim() !== '') ligne.appendChild(autres);
		r.insertBefore(ref, r.firstChild);
		r.insertBefore(ligne, ref);
	}
	var o = new MutationObserver(function (lots) {
		for (var i = 0; i < lots.length; i++) for (var j = 0; j < lots[i].addedNodes.length; j++) {
			var n = lots[i].addedNodes[j];
			if (!banniere) {
				if (n.nodeType !== 1 || !n.classList.contains('object-banner-tab-container')) continue;
				banniere = n;
				var barre = n.parentNode, fiche = barre && barre.parentNode;
				if (barre && barre.classList.contains('tabBar') && fiche && fiche.classList.contains('fiche')) {
					for (var t = fiche.firstElementChild; t; t = t.nextElementSibling) if (t.classList.contains('tabs')) { fiche.insertBefore(n, t); break; }
				}
				continue;
			}
			if (!bloc) bloc = banniere.querySelector('div.refidno');
			// Le parseur a dépassé le bloc : il est complet
			if (bloc && n !== bloc && !bloc.contains(n) && (bloc.compareDocumentPosition(n) & Node.DOCUMENT_POSITION_FOLLOWING)) {
				o.disconnect();
				range(bloc);
				return;
			}
		}
	});
	o.observe(document.documentElement, {childList: true, subtree: true});
	document.addEventListener('DOMContentLoaded', function () {
		o.disconnect();
		var r = document.querySelector('div.object-banner-tab-container div.refidno');
		if (r && !r.querySelector('.lwstiers')) range(r);
	});
})();
JS;
		print '<script nonce="'.getNonce().'">'.$js.'</script>'."\n";
	}
	// Reflets du bandeau (js/mer.js) : chargé ici plutôt que par module_parts['js'], qui demanderait de réactiver le module
	if (in_array(getDolGlobalString('LOOKWATTANDSEA_BANDEAU_TITRE', 'mer'), array('mer', 'piscine', 'sable'))) {
		print '<script nonce="'.getNonce().'" src="'.dol_buildpath('/lookwattandsea/js/mer.js', 1).'?v='.getDolGlobalInt('MAIN_IHM_PARAMS_REV').'" defer></script>'."\n";
	}

	// Palette iOS : les graphiques du cœur (DolGraph, chart.js) prennent leurs couleurs dans theme/eldy/theme_vars.inc.php,
	// qu'un module ne peut pas remplacer. Une fois la page chargée, chaque couleur d'eldy des graphiques est remplacée par
	// son homologue iOS (même opacité). Les couleurs déjà choisies par d'autres modules (statsexercice) ne changent pas.
	if (getDolGlobalString('LOOKWATTANDSEA_PALETTE', 'ios') != 'lmb') {
		$js = <<<'JS'
(function () {
	var ios = {
		'137,86,161': '175,82,222', '60,147,183': '48,176,199', '237,130,137': '255,45,85', '80,166,90': '52,199,89',
		'149,148,57': '255,204,0', '91,115,247': '0,122,255', '140,140,220': '88,86,214', '190,120,120': '255,59,48',
		'115,125,150': '142,142,147', '93,161,2': '0,199,190', '150,135,125': '162,132,94', '85,135,150': '50,173,230',
		'150,135,80': '255,149,0', '150,80,150': '175,82,222', '120,130,150': '142,142,147', '160,160,180': '174,174,178',
		'190,190,220': '199,199,204'
	};
	function couleur(c) {
		if (typeof c !== 'string') return c;
		var m = c.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+))?\s*\)/);
		if (!m) return c;
		var v = ios[m[1] + ',' + m[2] + ',' + m[3]];
		return v ? 'rgba(' + v + ',' + (m[4] !== undefined ? m[4] : '1') + ')' : c;
	}
	function recolore() {
		if (!window.Chart || !Chart.instances) return;
		Object.keys(Chart.instances).forEach(function (k) {
			var ch = Chart.instances[k], change = false;
			(ch.data.datasets || []).forEach(function (ds) {
				['backgroundColor', 'borderColor'].forEach(function (p) {
					var avant = ds[p], apres = Array.isArray(avant) ? avant.map(couleur) : couleur(avant);
					if (JSON.stringify(avant) !== JSON.stringify(apres)) { ds[p] = apres; change = true; }
				});
			});
			if (change) ch.update('none');
		});
	}
	window.addEventListener('load', function () { recolore(); setTimeout(recolore, 400); });
})();
JS;
		print '<script nonce="'.getNonce().'">'.$js.'</script>'."\n";
	}

	print '<div class="lwsbarre">';
	print '<ul role="navigation" class="lwsmenu lws'.(getDolGlobalString('LOOKWATTANDSEA_DENSITE', 'compact') == 'compact' ? 'compact' : 'normal').'">';

	// Société, à la manière du bloc « SAS WATT AND SEA » de LMB : logo carré de la société s'il existe,
	// sinon son nom, sinon le logo Dolibarr (règle MAIN_SHOW_LOGO d'eldy)
	if (getDolGlobalString('MAIN_SHOW_LOGO')) {
		$urlaccueil = dolBuildUrl(DOL_URL_ROOT.'/index.php', ['mainmenu' => 'home', 'leftmenu' => '']);
		$logosquarredmini = getDolGlobalString('MAIN_INFO_SOCIETE_LOGO_SQUARRED_MINI');
		$nomsociete = getDolGlobalString('MAIN_INFO_SOCIETE_NOM');
		print '<li class="lwslogo" id="mainmenutd_companylogo"><a href="'.$urlaccueil.'" tabindex="-1" title="'.dol_escape_htmltag($langs->trans("Home")).'">';
		if (!empty($logosquarredmini) && is_readable($conf->mycompany->dir_output.'/logos/thumbs/'.$logosquarredmini)) {
			print '<img class="lwsimglogo" alt="" src="'.dolBuildUrl(DOL_URL_ROOT.'/viewimage.php', ['cache' => 1, 'modulepart' => 'mycompany', 'file' => 'logos/thumbs/'.$logosquarredmini]).'">';
		} elseif ($nomsociete) {
			print '<span class="lwssociete">'.dol_escape_htmltag($nomsociete).'</span>';
		} else {
			print '<img class="lwsimglogo" alt="" src="'.dolBuildUrl(DOL_URL_ROOT.'/theme/dolibarr_512x512_white.png').'">';
		}
		print '</a></li>'."\n";
	}

	$substitarray = getCommonSubstitutionArray($langs, 0, null, null, array('system', 'mycompany', 'date', 'user'));

	foreach ($entrees as $i => $val) {
		$url = (($val['url'] != '#' && !preg_match('/^(http:\/\/|https:\/\/)/i', $val['url'])) ? DOL_URL_ROOT : '').$val['url'];
		$target = ($val['target'] ? $val['target'] : $atarget);
		$classes = 'lwsentree';
		if ($i === $active) {
			$classes .= ' lwssel';
		}
		if ($val['enabled'] != 1) {
			$classes .= ' lwsinactif';
		}
		// Le panneau s'ouvre collé sous son entrée (sans javascript ni anchor positioning) : aligné à gauche,
		// sauf pour le dernier tiers de la barre, aligné à droite. La barre occupe surtout la gauche de l'écran
		// (icônes et utilisateur à droite) : aligner à droite dès la moitié ferait sortir Achats par la gauche.
		$classes .= ($i < 2 * $nb / 3 ? ' lwsgauche' : ' lwsdroite');

		$sousmenu = ($val['enabled'] == 1 ? lookwattandsea_panneau($val['blocs'], $substitarray) : '');
		$nbcolonnes = substr_count($sousmenu, 'class="lwscolonne"');
		if ($nbcolonnes >= 2) {
			$classes .= ($nbcolonnes >= 3 ? ' lwslarge' : ' lwsmoyen');	// repli sur un écran étroit (CSS)
		}
		if ($sousmenu) {
			$classes .= ' lwsavecsous';
		}

		print '<li class="'.$classes.'" id="mainmenutd_'.dol_escape_htmltag($val['idsel']).'">';
		if ($val['enabled'] == 1) {
			print '<a class="lwslien" id="mainmenua_'.dol_escape_htmltag($val['idsel']).'" href="'.$url.'"'.($target ? ' target="'.$target.'"' : '').' title="'.dol_escape_htmltag(dol_string_nohtmltag($val['titre'])).'"'.($sousmenu ? ' aria-haspopup="true"' : '').'>';
		} else {
			print '<span class="lwslien" title="'.dol_escape_htmltag(dol_string_nohtmltag($val['titre']).' - '.$langs->trans("NotAllowed")).'">';
		}
		print lookwattandsea_icone(lookwattandsea_icone_entree($val['mainmenu'], $val['prefix'] ?? ''));
		print lookwattandsea_libelle($val['titre']);
		print ($val['enabled'] == 1 ? '</a>' : '</span>');
		print $sousmenu;
		print '</li>'."\n";
	}

	print '</ul>';
	print '</div>'."\n";
}


/**
 * Remplace l'entrée Commerce par Ventes et Achats, en y regroupant les blocs de Commerce, Facturation et
 * Produits (expéditions, réceptions) selon lookwattandsea_repartition(). Les autres blocs restent à leur place.
 * Facturation ne garde que ce qui n'est ni vente ni achat (charges, TVA, OD, marges) et devient « Charges | TVA ».
 * Chaque bloc garde son mainmenu d'origine pour ses liens : aucun lien n'est modifié.
 *
 * @param	array	$entrees	Entrées du haut, avec leurs blocs
 * @return	array				Entrées du haut réorganisées
 */
function lookwattandsea_ventes_achats($entrees)
{
	global $langs;

	$repartition = lookwattandsea_repartition();
	$sources = array('commercial', 'billing', 'products');
	$groupes = array('ventes' => array(), 'achats' => array());
	$position = null;
	foreach ($entrees as $k => $val) {
		if (!in_array($val['mainmenu'], $sources)) {
			continue;
		}
		if ($val['mainmenu'] == 'commercial' || ($position === null && $val['mainmenu'] == 'billing')) {
			$position = $k;
		}
		$restants = array();
		foreach ($val['blocs'] as $b) {
			$groupe = '';
			foreach ($repartition as $g => $cles) {
				if (in_array($b['cle'], $cles)) {
					$groupe = $g;
				}
			}
			if (!$groupe && $val['mainmenu'] == 'commercial') {
				$groupe = 'ventes';	// bloc de Commerce inconnu (module ajouté plus tard) : côté ventes
			}
			if ($groupe) {
				$groupes[$groupe][] = $b;
			} else {
				$restants[] = $b;
			}
		}
		$entrees[$k]['blocs'] = $restants;
	}
	if ($position === null || (empty($groupes['ventes']) && empty($groupes['achats']))) {
		return $entrees;
	}

	// Ordre d'affichage de lookwattandsea_repartition()
	foreach ($groupes as $g => $blocs) {
		$ordre = array_flip($repartition[$g]);
		usort($blocs, function ($a, $b) use ($ordre) {
			return ($ordre[$a['cle']] ?? 99) - ($ordre[$b['cle']] ?? 99);
		});
		$groupes[$g] = $blocs;
	}

	$nouvelles = array();
	$accueil = array(
		'ventes' => '/comm/index.php?mainmenu=commercial&leftmenu=',
		'achats' => '/fourn/commande/index.php?mainmenu=commercial&leftmenu=orders_suppliers',
	);
	$icones = array('ventes' => '<span class="fas fa-file-signature fa-fw"></span>', 'achats' => '<span class="fas fa-truck-loading fa-fw"></span>');
	foreach ($groupes as $g => $blocs) {
		if (empty($blocs)) {
			continue;
		}
		$actif = 0;
		foreach ($blocs as $b) {
			if (!empty($b['titre']['enabled'])) {
				$actif = 1;
			}
		}
		$nouvelles[] = array(
			'url' => $accueil[$g], 'titre' => $langs->trans($g == 'ventes' ? 'LookWattAndSeaVentes' : 'LookWattAndSeaAchats'),
			'enabled' => ($actif ? 1 : 2), 'target' => '', 'mainmenu' => $g, 'idsel' => $g, 'prefix' => $icones[$g],
			'classname' => 'class="tmenu"', 'blocs' => $blocs,
		);
	}

	$resultat = array();
	foreach ($entrees as $k => $val) {
		if ($k === $position) {
			foreach ($nouvelles as $n) {
				$resultat[] = $n;
			}
		}
		if ($val['mainmenu'] == 'commercial' && empty($val['blocs'])) {
			continue;	// Commerce vidé : remplacé par Ventes et Achats
		}
		if (in_array($val['mainmenu'], $sources) && $val['enabled'] == 1 && empty($val['blocs'])) {
			continue;	// entrée vidée par la répartition
		}
		if ($val['mainmenu'] == 'billing' && !empty($val['blocs'])) {
			// Facturation sans les factures : charges, TVA, OD, marges ; page d'accueil = celle du premier bloc
			$val['titre'] = $langs->trans('LookWattAndSeaCharges');
			$val['url'] = preg_replace('/^'.preg_quote(DOL_URL_ROOT, '/').'/', '', $val['blocs'][0]['titre']['url']);
		}
		$resultat[] = $val;
	}
	return $resultat;
}


/**
 * Entrée du haut à mettre en surbrillance : celle dont un lien mène à la page courante, sinon celle dont un lien
 * est dans le même dossier (fiche, onglets…), sinon celle du mainmenu en session.
 *
 * @param	array	$entrees	Entrées du haut, avec leurs blocs
 * @return	int|null			Indice de l'entrée
 */
function lookwattandsea_entree_active($entrees)
{
	$page = preg_replace('/^'.preg_quote(DOL_URL_ROOT, '/').'/', '', (string) $_SERVER['PHP_SELF']);
	$page = preg_replace('/^\/custom\//', '/', $page);
	if (empty($page) || $page == '/index.php') {
		$page = '';
	}
	// Onglets Client et Fournisseur de la fiche tiers : ils restent sous Tiers
	$alias = array('/comm/card.php' => '/societe/card.php', '/fourn/card.php' => '/societe/card.php');
	if (isset($alias[$page])) {
		$page = $alias[$page];
	}
	$exact = null;
	$dossier = null;
	$longueur = 0;
	foreach ($entrees as $i => $val) {
		$urls = array();
		foreach ($val['blocs'] as $b) {
			$urls[] = $b['titre']['url'];
			foreach ($b['lignes'] as $l) {
				$urls[] = $l['url'];
			}
		}
		// La page d'accueil de l'entrée ne compte que si c'est exactement la page courante : /comm/index.php (Ventes)
		// ne doit pas attirer /comm/card.php, onglet Client de la fiche tiers.
		$chemin = preg_replace('/^'.preg_quote(DOL_URL_ROOT, '/').'/', '', preg_replace('/\?.*$/', '', (string) $val['url']));
		if ($page && $chemin == $page && $exact === null) {
			$exact = $i;
		}
		foreach ($urls as $u) {
			$chemin = preg_replace('/^'.preg_quote(DOL_URL_ROOT, '/').'/', '', preg_replace('/\?.*$/', '', (string) $u));
			if ($page && $chemin == $page && $exact === null) {
				$exact = $i;
			}
			$d = dirname($chemin);
			if ($page && $d != '/' && $d != '.' && strpos($page, $d.'/') === 0 && strlen($d) > $longueur) {
				$longueur = strlen($d);
				$dossier = $i;
			}
		}
	}
	if ($exact !== null) {
		return $exact;
	}
	if ($dossier !== null) {
		return $dossier;
	}
	$session = (empty($_SESSION['mainmenu']) ? 'home' : $_SESSION['mainmenu']);
	foreach ($entrees as $i => $val) {
		if ($val['mainmenu'] == $session || ($session == 'commercial' && $val['mainmenu'] == 'ventes')) {
			return $i;
		}
	}
	return null;
}


/**
 * Blocs du menu de gauche d'eldy pour un mainmenu : une entrée de niveau 0 et ses sous-entrées, avec les règles
 * de visibilité de print_left_eldy_menu().
 *
 * @param	DoliDB		$db					Base
 * @param	string		$mainmenu			mainmenu de l'entrée du haut
 * @param	int			$type_user			0 = interne, 1 = externe
 * @param	array		$tabMenu			Entrées de llx_menu
 * @param	array|null	$menu_array_before	Entrées ajoutées avant
 * @param	array|null	$menu_array_after	Entrées ajoutées après
 * @return	array							Blocs : titre, lignes, source (mainmenu d'origine), cle (leftmenu)
 */
function lookwattandsea_blocs($db, $mainmenu, $type_user, &$tabMenu, $menu_array_before, $menu_array_after)
{
	if (empty($mainmenu)) {
		return array();
	}

	// Même appel que le menu smartphone d'eldy (eldy_menu.php, mode jmobile) : $sub->liste = arbre du menu de gauche
	$sub = new Menu();
	print_left_eldy_menu($db, $menu_array_before, $menu_array_after, $tabMenu, $sub, 1, $mainmenu, 'all', null, $type_user);
	if (empty($sub->liste)) {
		return array();
	}

	$masquer = getDolGlobalString('MAIN_MENU_HIDE_UNAUTHORIZED');
	$blocs = array();
	$courant = -1;
	$etatniveau0 = '';
	foreach ($sub->liste as $val) {
		$niveau = (int) $val['level'];
		$visible = !($masquer && empty($val['enabled']));
		if ($niveau == 0) {
			if ($visible) {
				$courant++;
				$cle = (string) $val['leftmenu'];
				$reg = array();
				if ($cle === '' && preg_match('/[?&;]leftmenu=([a-z0-9_]+)/i', $val['url'], $reg)) {
					$cle = $reg[1];
				}
				$blocs[$courant] = array('titre' => $val, 'lignes' => array(), 'source' => $mainmenu, 'cle' => $cle);
				$etatniveau0 = (empty($val['enabled']) ? 'greyed' : 'enabled');
			} else {
				$etatniveau0 = 'hidden';
			}
			continue;
		}
		if ($courant < 0 || $etatniveau0 != 'enabled' || !$visible) {
			continue;
		}
		$blocs[$courant]['lignes'][] = $val;
	}
	return $blocs;
}


/**
 * Panneau déroulant d'une entrée du haut. Les colonnes sont calculées ici : un bloc court s'empile sous le précédent
 * (Commandes facturables sous Commandes…), un bloc long se répartit sur plusieurs colonnes.
 *
 * @param	array	$blocs			Blocs (lookwattandsea_blocs)
 * @param	array	$substitarray	Substitutions (__LOGIN__…)
 * @return	string					HTML du panneau, '' s'il n'y a rien à montrer
 *
 * Densité (LOOKWATTANDSEA_DENSITE) : « compact » par défaut, les sous-entrées de niveau 2 et plus (Brouillon,
 * Impayée…) sont regroupées sur une ligne sous leur entrée ; « normal » : une ligne par entrée.
 */
function lookwattandsea_panneau($blocs, $substitarray)
{
	$compact = (getDolGlobalString('LOOKWATTANDSEA_DENSITE', 'compact') == 'compact');
	if (empty($blocs)) {
		return '';
	}

	// 1. Rendu de chaque bloc en lignes html (en mode compact, les sous-entrées sont regroupées sur une ligne)
	$rendus = array();
	foreach ($blocs as $b) {
		$lignes = array();
		$groupe = array();
		foreach ($b['lignes'] as $l) {
			$niveau = (int) $l['level'];
			$lien = lookwattandsea_lien($l, $b['source'], $substitarray, '', false);
			if ($compact && $niveau >= 2) {
				$groupe[] = $lien;
				continue;
			}
			if ($groupe) {
				$lignes[] = '<li class="lwsgroupe">'.lookwattandsea_groupe($groupe).'</li>';
				$groupe = array();
			}
			$lignes[] = '<li class="lwsn'.min(3, $niveau).'">'.$lien.'</li>';
		}
		if ($groupe) {
			$lignes[] = '<li class="lwsgroupe">'.lookwattandsea_groupe($groupe).'</li>';
		}
		$rendus[] = array('titre' => lookwattandsea_lien($b['titre'], $b['source'], $substitarray, 'lwstitre', true), 'lignes' => $lignes);
	}

	// 2. Hauteur visée d'une colonne (en lignes, titre compris) : celle du plus haut bloc « normal »,
	//    au moins le tiers du total (3 colonnes en général) et au moins 8 lignes.
	$total = 0;
	$hauteurs = array();
	foreach ($rendus as $k => $r) {
		$hauteurs[$k] = 1 + count($r['lignes']);
		$total += $hauteurs[$k];
	}
	$cible = max(8, (int) ceil($total / 3));
	foreach ($hauteurs as $h) {
		if ($h <= 16) {
			$cible = max($cible, $h);
		}
	}

	// 3. Colonnes : un bloc long est découpé en morceaux de la hauteur visée (suite sans titre) ;
	//    un bloc court s'empile sous le précédent tant que la colonne ne dépasse pas la hauteur visée.
	$colonnes = array();
	$courante = -1;
	$remplie = $cible;	// force une nouvelle colonne pour le premier bloc
	foreach ($rendus as $k => $r) {
		$morceaux = ($hauteurs[$k] > $cible + 2 ? array_chunk($r['lignes'], $cible) : array($r['lignes']));
		foreach ($morceaux as $m => $lignes) {
			$h = count($lignes) + ($m == 0 ? 1 : 0);
			if ($m > 0 || $remplie + $h > $cible + ($h <= 4 ? 2 : 0)) {	// tolérance de 2 lignes pour une petite section (≤ 4 lignes), qui s'empile plutôt que d'ouvrir une colonne
				$colonnes[] = '';
				$courante++;
				$remplie = 0;
			}
			$colonnes[$courante] .= '<div class="lwsbloc'.($m > 0 ? ' lwssuitebloc' : '').'">'.($m == 0 ? $r['titre'] : '')
				.($lignes ? '<ul>'.implode('', $lignes).'</ul>' : '').'</div>';
			$remplie += $h;
		}
	}

	$out = '<div class="lwspanneau" role="menu">';
	$out .= '<div class="lwscolonnes"><div class="lwscolonne">'.implode('</div><div class="lwscolonne">', $colonnes).'</div></div>';
	$out .= '</div>';

	return $out;
}


/**
 * Sous-entrées regroupées sur une ligne : chaque lien garde son séparateur « · » à sa suite, sans coupure,
 * pour qu'une ligne ne commence jamais par un séparateur.
 *
 * @param	string[]	$liens	Liens html
 * @return	string				HTML
 */
function lookwattandsea_groupe($liens)
{
	$out = '';
	$n = count($liens);
	foreach ($liens as $k => $lien) {
		$out .= '<span class="lwsmot">'.$lien.($k < $n - 1 ? '<span class="lwssep"> ·</span>' : '').'</span> ';
	}
	return $out;
}


/**
 * Icônes Font Awesome 5 (fourni avec Dolibarr) par défaut des entrées du haut, par mainmenu.
 * Réglables par LOOKWATTANDSEA_ICONE_<MAINMENU> (page de configuration). Toutes en style plein (fas), monochromes.
 *
 * @return	array<string,string>
 */
function lookwattandsea_icones_defaut()
{
	return array(
		'home' => 'fa-home',
		'companies' => 'fa-building',
		'products' => 'fa-boxes',
		'mrp' => 'fa-industry',
		'ventes' => 'fa-handshake',
		'achats' => 'fa-truck-loading',
		'billing' => 'fa-receipt',
		'bank' => 'fa-university',
		'accountancy' => 'fa-calculator',
		'tools' => 'fa-tools',
	);
}


/**
 * Icône d'une entrée du haut : constante LOOKWATTANDSEA_ICONE_<MAINMENU>, sinon défaut du module, sinon préfixe d'eldy.
 *
 * @param	string	$mainmenu	mainmenu de l'entrée
 * @param	string	$prefix		Préfixe d'eldy
 * @return	string				Classe font-awesome ou préfixe html
 */
function lookwattandsea_icone_entree($mainmenu, $prefix)
{
	$defauts = lookwattandsea_icones_defaut();
	$v = trim(getDolGlobalString('LOOKWATTANDSEA_ICONE_'.strtoupper((string) $mainmenu)));
	if (preg_match('/^(fa[srb] )?fa-[a-z0-9-]+$/', $v)) {
		return (strpos($v, ' ') === false ? 'fas '.$v : $v);
	}
	if (isset($defauts[$mainmenu])) {
		return 'fas '.$defauts[$mainmenu];
	}
	return (string) $prefix;
}


/**
 * Icône d'une entrée du haut (préfixe d'eldy : html <span class="fa..."> ou classe font-awesome).
 *
 * @param	string	$prefix		Préfixe de l'entrée
 * @return	string				HTML
 */
function lookwattandsea_icone($prefix)
{
	$reg = array();
	if (!empty($prefix) && strpos($prefix, '<') === 0) {
		return '<span class="lwsicone">'.$prefix.'</span>';
	}
	if (!empty($prefix) && preg_match('/^(fa[rsb]? )?fa-/', $prefix, $reg)) {
		return '<span class="lwsicone"><span class="'.(empty($reg[1]) ? 'fa ' : '').dol_escape_htmltag($prefix).' fa-fw" aria-hidden="true"></span></span>';
	}
	return '<span class="lwsicone"><span class="fa fa-th-large fa-fw"></span></span>';
}


/**
 * Libellé d'une entrée du haut. « Produits | Services » est coupé en deux : la seconde partie se masque
 * quand la barre manque de place (CSS).
 *
 * @param	string	$titre		Libellé traduit
 * @return	string				HTML
 */
function lookwattandsea_libelle($titre)
{
	$parties = explode(' | ', $titre, 2);
	$out = '<span class="lwslibelle">'.$parties[0];
	if (isset($parties[1])) {
		$out .= '<span class="lwssuite"> | '.$parties[1].'</span>';
	}
	return $out.'</span>';
}



/**
 * Lien d'une entrée de sous-menu. L'url est complétée comme dans print_left_eldy_menu(), avec en plus le
 * mainmenu de l'entrée du haut quand il manque, pour que la bonne entrée du haut reste en surbrillance.
 *
 * @param	array	$val			Entrée (Menu::liste)
 * @param	string	$mainmenu		mainmenu de l'entrée du haut
 * @param	array	$substitarray	Substitutions (__LOGIN__…)
 * @param	string	$classe			Classe CSS du lien
 * @param	bool	$avecicone		Afficher le préfixe (icône) de l'entrée
 * @return	string					HTML
 */
function lookwattandsea_lien($val, $mainmenu, $substitarray, $classe, $avecicone)
{
	global $langs;

	$titre = dol_ucfirst($val['titre']);
	$icone = '';
	if ($avecicone && !empty($val['prefix'])) {
		$reg = array();
		if (preg_match('/^(fa[rsb]? )?fa-/', $val['prefix'], $reg)) {
			$icone = '<span class="'.(empty($reg[1]) ? 'fa ' : '').$val['prefix'].' paddingright pictofixedwidth"></span>';
		} else {
			$icone = $val['prefix'];
		}
	}

	$rawurl = make_substitutions($val['url'], $substitarray);
	if (empty($val['enabled'])) {
		return '<span class="'.trim($classe.' lwsinactif').'" title="'.dol_escape_htmltag(dol_string_nohtmltag($val['titre']).' - '.$langs->trans("NotAllowed")).'">'.$icone.$titre.'</span>';
	}
	if (empty($rawurl)) {
		return '<span class="'.trim($classe.' lwssanslien').'">'.$icone.$titre.'</span>';
	}

	$url = $rawurl;
	if (!preg_match('/^(http:\/\/|https:\/\/)/i', $rawurl)) {
		$tmp = explode('?', $rawurl, 2);
		$param = (isset($tmp[1]) ? $tmp[1] : '');
		if (!preg_match('/mainmenu/i', $param)) {
			$param .= ($param ? '&' : '').'mainmenu='.(!empty($val['mainmenu']) ? $val['mainmenu'] : $mainmenu);
		}
		if (!preg_match('/leftmenu/i', $param)) {
			$param .= '&leftmenu=';
		}
		$url = dol_buildpath($tmp[0], 1).'?'.$param;
	}

	return '<a'.($classe ? ' class="'.$classe.'"' : '').' href="'.$url.'"'.(!empty($val['target']) ? ' target="'.$val['target'].'"' : '').' role="menuitem">'.$icone.$titre.'</a>';
}
