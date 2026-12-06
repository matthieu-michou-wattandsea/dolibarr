<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/*
 * Palette iOS appliquée aux couleurs propres à eldy que le reste de la feuille ne touche pas : badges de statut,
 * textes et encadrés d'information / d'alerte / d'erreur, montants restant dus, pictos d'objets (classes infobox-*
 * et couleurs écrites en ligne par img_picto). Inclus par lookwattandsea.css.php, qui définit $c (palette) et
 * lws_lisible(). Teintes vives pour les pictos ; fonds et textes colorés en variante lisible (contraste ≥ 4,5).
 */

$or = '#ffa800';	// « or » inventé entre l'orange et le jaune iOS (banque : #fdac10 du CSS personnalisé)
$rose = '#ff2d55';	// rose iOS : clients (le CSS personnalisé met #fc52a5)
$pourpre = '#af52de';	// violet iOS : fournisseurs (#9437ff)
$gris2 = '#636366';	// gris système 2 d'iOS (textes atténués)
$gris3 = '#48484a';	// gris système 3 d'iOS
$grisp = '#c7c7cc';	// gris système 4 d'iOS (pictos discrets)
?>

/* ====================================================================== */
/* Palette iOS : badges, alertes et pictos d'eldy                         */
/* ====================================================================== */

html:root {
	--amountremaintopaycolor: <?php echo $c['rougefonce']; ?> !important;
	--amountpaymentcomplete: <?php echo $c['vertfonce']; ?> !important;
	--colorphone: <?php echo $c['texte2']; ?> !important;
}

/* Badges de statut que la feuille principale ne règle pas (0 brouillon, 2 approuvé, 7 et 11 « ok », 8 et 10 refus) */
html body .badge-status0, html body .badge.badge-status0 {
	background-color: <?php echo $c['grisclair']; ?> !important;
	color: <?php echo $c['texte']; ?> !important;
}
html body .badge-status1b, html body .badge-status2, html body .badge.badge-status2 {
	background-color: <?php echo $c['jaunefonce']; ?> !important;
	color: #fff !important;
}
html body .badge-status4b, html body .badge-status7, html body .badge-status11 {
	background-color: <?php echo $c['vertfonce']; ?> !important;
	border-color: <?php echo $c['vertfonce']; ?> !important;
	color: #fff !important;
}
html body .badge-status8, html body .badge-status10 {
	background-color: <?php echo $c['rougefonce']; ?> !important;
	border-color: <?php echo $c['rougefonce']; ?> !important;
	color: #fff !important;
}
html body .badge-status5, html body .badge-status6 {
	border-color: <?php echo $grisp; ?> !important;
}
html body .badge-status9 {
	background-color: <?php echo $c['titre']; ?> !important;
}
/* Pictos de statut (pastilles des listes) : même teinte que le badge */
html body .font-status0 { color: <?php echo $grisp; ?> !important; }
html body .font-status1, html body .font-status1b { color: <?php echo $c['rougefonce']; ?> !important; }
html body .font-status2, html body .font-status3 { color: <?php echo $c['jaunefonce']; ?> !important; }
html body .font-status4, html body .font-status4b, html body .font-status7, html body .font-status11 { color: <?php echo $c['vert']; ?> !important; }
html body .font-status5, html body .font-status6, html body .font-status9 { color: <?php echo $grisp; ?> !important; }
html body .font-status8, html body .font-status10 { color: <?php echo $c['rouge']; ?> !important; }

/* Badges génériques */
html body .badge-primary { background-color: <?php echo lws_lisible($c['primaire']); ?> !important; }
html body .badge-success { background-color: <?php echo $c['vertfonce']; ?> !important; color: #fff !important; }
html body .badge-danger { background-color: <?php echo $c['rougefonce']; ?> !important; color: #fff !important; }

/* Textes d'état */
html body .text-success, html body .green { color: <?php echo $c['vertfonce']; ?> !important; }
html body .text-warning, html body .warning:not(div):not(section) { color: <?php echo $c['jaunefonce']; ?> !important; }
html body .text-danger, html body .error:not(div):not(section) { color: <?php echo $c['rougefonce']; ?> !important; }
html body .ok:not(div) { color: <?php echo lws_lisible($c['primaire']); ?>; }
html body a.impayee:is(:link, :visited, :active) { color: <?php echo $c['rougefonce']; ?>; }

/* Encadrés : bordure de la teinte vive, fond très clair, texte normal */
html body :is(div, section).info {
	border-left-color: <?php echo $c['sarcelle']; ?> !important;
	background: #eaf7fa !important;
	color: <?php echo $c['texte']; ?> !important;
}
html body :is(div, section):is(.warning, .warningborder) {
	border-left-color: <?php echo $c['jaune']; ?> !important;
	background: #fff8e1 !important;
}
html body :is(div, section).warning { color: <?php echo $c['texte']; ?> !important; }
html body div.error {
	border-left-color: <?php echo $c['rouge']; ?> !important;
	background: #ffeceb !important;
	color: <?php echo $c['rougefonce']; ?> !important;
}
html body :is(div, section):is(.green, .greenborder) {
	border-left-color: <?php echo $c['vert']; ?> !important;
	background: #e9f8ed !important;
}
html body :is(div, section).green { color: <?php echo $c['vertfonce']; ?> !important; }

/* CSS personnalisé (Configuration > Affichage, MAIN_IHM_CUSTOM_CSS, chargé après le module) : ses couleurs gardent leur
   sens (rose = clients, violet = fournisseurs, or = banque, orange = produits) et passent à l'homologue iOS. Ses
   variables sont redéfinies ici (html:root l'emporte sur :root) ; ses couleurs écrites en dur sont surchargées hors de
   la barre du haut et des onglets, où les pictos restent blancs. */
html:root {
	--hotpink1: <?php echo $rose; ?> !important;
	--purple1: <?php echo $pourpre; ?> !important;
	--vert0: <?php echo $c['vert']; ?> !important;
	--bleu0: <?php echo $c['primaire']; ?> !important;
	--reddarkmode: <?php echo $c['rouge']; ?> !important;
	--redlightmode: <?php echo $c['rouge']; ?> !important;
	--colorbacklinepairselected: <?php echo $c['coche']; ?> !important;
}
html body .fa-building:not(#id-top *, div.tabs *, .info-box-icon *) { color: <?php echo $c['indigo']; ?> !important; }
html body .fa-cube:not(#id-top *, div.tabs *, .info-box-icon *) { color: <?php echo $c['orange']; ?> !important; }
html body .fa-concierge-bell:not(#id-top *, div.tabs *, .info-box-icon *) { color: <?php echo $c['brun']; ?> !important; }
html body .fa-exclamation-triangle:not(#id-top *, div.tabs *, .info-box-icon *) { color: <?php echo $c['rouge']; ?> !important; }
html body .fa-university:not(#id-top *, div.tabs *, .info-box-icon *) { color: <?php echo $or; ?> !important; }

/* Pictos d'objets (classes infobox-*) : clients en rose, fournisseurs en violet, tiers en indigo… */
html body :is(.infobox-adherent, .infobox-member, .infobox-expensereport):not(.pictotitle):not(.info-box-icon *) { color: <?php echo $c['brun']; ?> !important; }
html body .infobox-project:not(.info-box-icon *) { color: <?php echo $c['indigo']; ?> !important; }
html body .infobox-action:not(.info-box-icon *) { color: <?php echo $c['violet']; ?> !important; }
html body :is(.infobox-propal, .infobox-facture, .infobox-commande):not(.pictotitle):not(.error):not(.info-box-icon *) { color: <?php echo $rose; ?> !important; }
html body :is(.infobox-supplier_proposal, .infobox-invoice_supplier, .infobox-order_supplier):not(.pictotitle):not(.error):not(.info-box-icon *) { color: <?php echo $pourpre; ?> !important; }
html body :is(.infobox-contrat, .infobox-ticket):not(.info-box-icon *) { color: <?php echo $c['menthe']; ?> !important; }
html body .infobox-bank_account:not(.info-box-icon *) { color: <?php echo $or; ?> !important; }
html body .infobox-holiday:not(.info-box-icon *) { color: <?php echo $c['brunfonce']; ?> !important; }
html body .infobox-portal:not(.info-box-icon *) { color: <?php echo $c['indigofonce']; ?> !important; }

/* Pictos colorés en ligne par img_picto (core/lib/html.lib.php, $arrayconvpictotocolor) */
<?php
$enligne = array(
	'#6c6aa8' => $c['indigo'],		// tiers, contacts, adresses, partenariats
	'#a69944' => $c['orange'],		// produits, services, stock, lots, nomenclatures, fabrication
	'#986c6a' => $c['brun'],		// pays, projets publics
	'#282' => $c['vert'],			// coche
	'#800' => $c['rougefonce'],		// décoche
	'#600' => $c['rougefonce'],		// super-administrateur
	'#cba' => $c['orange'],			// flux RSS
	'#999' => $c['gris'], '#888' => $c['gris'], '#808080' => $c['gris'], '#aaa' => $c['gris'],
	'#555' => $gris2, '#444' => $gris3,
	'#bbb' => $grisp, '#ccc' => $grisp, '#ddd' => '#d1d1d6',
);
foreach ($enligne as $de => $vers) {
	echo 'html body [style*="color: '.$de.';"] { color: '.$vers.' !important; }'."\n";
}
?>
/* Icônes des tuiles (accueil, modules) : blanches sur la couleur de la tuile, quoi que dise le CSS personnalisé */
html body .info-box > .info-box-icon :is([class*="infobox-"], [class*="fa-"]):not(#id-top *) {
	color: #fff !important;
}
