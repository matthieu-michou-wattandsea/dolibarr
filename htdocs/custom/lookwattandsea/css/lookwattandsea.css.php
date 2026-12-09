<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 *	\file       lookwattandsea/css/lookwattandsea.css.php
 *	\brief      Apparence Watt & Sea (palette inspirée de LMB, police Open Sans) et menu déroulant du haut.
 *
 *	Chargé dans le <head> par module_parts['css'], après le CSS du thème eldy : il ne fait que surcharger.
 *	Couleurs : constantes LOOKWATTANDSEA_* (page de configuration du module), valeurs par défaut ci-dessous.
 */

if (!defined('NOREQUIRESOC')) {
	define('NOREQUIRESOC', '1');
}
if (!defined('NOTOKENRENEWAL')) {
	define('NOTOKENRENEWAL', 1);
}
if (!defined('NOLOGIN')) {
	define('NOLOGIN', 1);	// aussi sur la page de connexion
}
if (!defined('NOREQUIREHTML')) {
	define('NOREQUIREHTML', 1);
}
if (!defined('NOREQUIREAJAX')) {
	define('NOREQUIREAJAX', '1');
}
if (!defined('NOREQUIREMENU')) {
	define('NOREQUIREMENU', 1);
}

session_cache_limiter('public');

$res = 0;
if (!$res && file_exists(__DIR__.'/../../../main.inc.php')) {
	$res = @include __DIR__.'/../../../main.inc.php';	// htdocs/custom/lookwattandsea/css → htdocs
}
if (!$res && file_exists(__DIR__.'/../../main.inc.php')) {
	$res = @include __DIR__.'/../../main.inc.php';
}
if (!$res) {
	die("Include of main fails");
}

top_httphead('text/css');
header('Cache-Control: max-age=10800, public, must-revalidate');

/**
 * Couleur d'une constante (« 2b4161 », « #2b4161 » ou « 43,65,97 »), en #rrggbb.
 *
 * @param	string	$nom		Constante
 * @param	string	$defaut		Valeur par défaut, #rrggbb
 * @return	string
 */
function lws_couleur($nom, $defaut)
{
	$v = trim(getDolGlobalString($nom));
	if (preg_match('/^#?([0-9a-f]{6})$/i', $v, $m)) {
		return '#'.strtolower($m[1]);
	}
	if (preg_match('/^(\d{1,3}),\s*(\d{1,3}),\s*(\d{1,3})$/', $v, $m)) {
		return sprintf('#%02x%02x%02x', min(255, (int) $m[1]), min(255, (int) $m[2]), min(255, (int) $m[3]));
	}
	return $defaut;
}

/**
 * #rrggbb en « r, g, b ».
 *
 * @param	string	$hex	Couleur
 * @return	string
 */
function lws_rgb($hex)
{
	return hexdec(substr($hex, 1, 2)).', '.hexdec(substr($hex, 3, 2)).', '.hexdec(substr($hex, 5, 2));
}

/**
 * #rrggbb en teinte, saturation et luminosité (pour les variables --colortextlink-h/s/l d'eldy).
 *
 * @param	string	$hex	Couleur
 * @return	array{0:int,1:int,2:int}
 */
function lws_hsl($hex)
{
	$r = hexdec(substr($hex, 1, 2)) / 255;
	$g = hexdec(substr($hex, 3, 2)) / 255;
	$b = hexdec(substr($hex, 5, 2)) / 255;
	$max = max($r, $g, $b);
	$min = min($r, $g, $b);
	$l = ($max + $min) / 2;
	$h = $s = 0;
	if ($max != $min) {
		$d = $max - $min;
		$s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
		if ($max == $r) {
			$h = ($g - $b) / $d + ($g < $b ? 6 : 0);
		} elseif ($max == $g) {
			$h = ($b - $r) / $d + 2;
		} else {
			$h = ($r - $g) / $d + 4;
		}
		$h /= 6;
	}
	return array((int) round($h * 360), (int) round($s * 100), (int) round($l * 100));
}

/**
 * Mélange une couleur avec du noir (LMB assombrit son bleu par une ombre interne : 50 % pour la barre, 40 % pour les sous-menus).
 *
 * @param	string	$hex		Couleur
 * @param	float	$noir		Part de noir (0 à 1)
 * @return	string				#rrggbb
 */
function lws_assombrir($hex, $noir)
{
	$c = array(hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)));
	return sprintf('#%02x%02x%02x', round($c[0] * (1 - $noir)), round($c[1] * (1 - $noir)), round($c[2] * (1 - $noir)));
}

/**
 * Luminance relative d'une couleur (WCAG).
 *
 * @param	string	$hex	Couleur #rrggbb
 * @return	float
 */
function lws_luminance($hex)
{
	$l = array();
	foreach (array(1, 3, 5) as $i) {
		$c = hexdec(substr($hex, $i, 2)) / 255;
		$l[] = $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
	}
	return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
}

/**
 * Variante d'une couleur qui porte du texte blanc (ou se lit sur du blanc) : assombrie juste assez pour un contraste
 * d'au moins 4,5 (WCAG AA). Une couleur déjà assez foncée est rendue telle quelle.
 *
 * @param	string	$hex	Couleur #rrggbb
 * @return	string			#rrggbb
 */
function lws_lisible($hex)
{
	for ($noir = 0; $noir < 0.9; $noir += 0.02) {
		$c = lws_assombrir($hex, $noir);
		if (1.05 / (lws_luminance($c) + 0.05) >= 4.5) {
			return $c;
		}
	}
	return $c;
}

/**
 * Palettes. « ios » (par défaut depuis le 06/12) : couleurs système d'Apple (iOS, mode clair) ; les fonds qui portent
 * du texte blanc prennent la variante assombrie juste assez (lws_lisible), les pictos et graphiques la teinte vive.
 * « lmb » : la palette d'origine, tirée du CSS de LMB (exemples look LMB/, page Annuaire). Voir README.
 */
$palette = getDolGlobalString('LOOKWATTANDSEA_PALETTE', 'ios') == 'lmb' ? 'lmb' : 'ios';
if ($palette == 'ios') {
	$c = array(
		'primaire' => '#007aff', 'accent' => '#34c759', 'lien' => '#0066cc', 'titre' => '#f2f2f7', 'fond' => '#f2f2f7',
		'texte' => '#1c1c1e', 'texte2' => '#6c6c70', 'bordure' => '#e5e5ea', 'bordtitre' => '#d1d1d6',
		'pair' => '#fafafc', 'survol' => '#eaf2ff', 'coche' => '#dceaff', 'gris' => '#8e8e93', 'grisclair' => '#d1d1d6',
		'vert' => '#34c759', 'orange' => '#ff9500', 'rouge' => '#ff3b30', 'jaune' => '#ffcc00', 'sarcelle' => '#30b0c7',
		'indigo' => '#5856d6', 'violet' => '#af52de', 'brun' => '#a2845e', 'menthe' => '#00c7be',
		'orangetexte' => '#2b1d05',
		'orangetuile' => '#dd7a00',	// texte des tuiles orange : plus foncé que l'icône, texte foncé lisible (5,4)
		// pastilles du bandeau (fond sombre) : teintes du mode sombre d'iOS
		'pastillerouge' => '#ff453a', 'pastilleorange' => '#ff9f0a', 'pastillevert' => '#30d158', 'pastillegris' => '#d1d1d6',
	);
} else {
	$c = array(
		'primaire' => '#4c79bc', 'accent' => '#85b655', 'lien' => '#2f64a8', 'titre' => '#f0f2f5', 'fond' => '#f5f5f5',
		'texte' => '#1f2933', 'texte2' => '#6b7280', 'bordure' => '#e1e1e1', 'bordtitre' => '#d9dde3',
		'pair' => '#fafbfc', 'survol' => '#eef3fa', 'coche' => '#e6eef9', 'gris' => '#6b7c93', 'grisclair' => '#d6dbe1',
		'vert' => '#5c9e33', 'orange' => '#f2ae43', 'rouge' => '#db524a', 'jaune' => '#bc9526', 'sarcelle' => '#03b19a',
		'indigo' => '#6c6aa8', 'violet' => '#906080', 'brun' => '#79633f', 'menthe' => '#3bbfa8',
		'orangetexte' => '#2b1d05', 'orangetuile' => '#f2ae43',
		'pastillerouge' => '#ff8a80', 'pastilleorange' => '#ffb74d', 'pastillevert' => '#a5d6a7', 'pastillegris' => '#d6dbe1',
	);
}
// Variantes lisibles (texte blanc dessus, ou texte coloré sur blanc)
foreach (array('vert', 'rouge', 'orange', 'jaune', 'sarcelle', 'gris', 'indigo', 'violet', 'brun', 'menthe') as $k) {
	$c[$k.'fonce'] = lws_lisible($c[$k]);
}
if ($palette == 'ios') {	// variantes « contraste accru » d'Apple (vert un peu plus foncé : 4,4 → 4,8 ; or inventé, le jaune
	// accessible d'Apple se confond avec l'orange)
	$c = array_merge($c, array('vertfonce' => '#1f8336', 'rougefonce' => '#d70015', 'orangefonce' => '#c93400', 'jaunefonce' => '#946200',
		'sarcellefonce' => '#008299', 'grisfonce' => '#6c6c70', 'indigofonce' => '#3634a3', 'violetfonce' => '#8944ab',
		'brunfonce' => '#7f6545', 'menthefonce' => '#0c817b'));
}
if ($palette == 'lmb') {	// valeurs historiques de LMB, choisies à la main
	$c['vertfonce'] = '#4a8429';
	$c['rougefonce'] = '#c81a1a';
	$c['orangefonce'] = '#b45309';
	$c['jaunefonce'] = '#8a6d1c';
	$c['sarcellefonce'] = '#028574';
	$c['grisfonce'] = '#56657a';
}

$primaire = lws_couleur('LOOKWATTANDSEA_PRIMAIRE', $c['primaire']);	// bloc société, boutons, bandeaux
$primairefonce = $palette == 'ios' ? lws_lisible($primaire) : lws_assombrir($primaire, 0.15);	// texte et boutons sur fond clair ou blanc : contraste AA (≥ 4,5)
$bandeau = lws_couleur('LOOKWATTANDSEA_BANDEAU', lws_assombrir($primaire, 0.5));	// barre de menu (LMB : #263c5e)
$panneau = lws_assombrir($primaire, 0.4);							// sous-menus (LMB : #2e4971)
$accent = lws_couleur('LOOKWATTANDSEA_ACCENT', $c['accent']);		// onglet et entrée actifs
$lien = lws_couleur('LOOKWATTANDSEA_LIEN', $c['lien']);				// liens
$titre = lws_couleur('LOOKWATTANDSEA_TITRE', $c['titre']);			// en-têtes de tableaux
$fond = lws_couleur('LOOKWATTANDSEA_FOND', $c['fond']);				// fond des pages
$arrondi = getDolGlobalInt('LOOKWATTANDSEA_ARRONDI', 6);			// rayon des cadres, en px
$police = getDolGlobalString('LOOKWATTANDSEA_POLICE', 'opensans');	// opensans, systeme ou eldy
$hsl = lws_hsl($lien);
$bandeautitre = getDolGlobalString('LOOKWATTANDSEA_BANDEAU_TITRE', 'mer');
$ongletactif = lws_assombrir($primaire, 0.3);	// onglet actif : bleu LMB plus foncé (#436aa4 dans LMB)	// mer (reflets), uni ou non

$fontlist = '';
if ($police == 'opensans') {
	$fontlist = '"Open Sans", "Segoe UI", "Helvetica Neue", Arial, sans-serif';
} elseif ($police == 'systeme') {
	$fontlist = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
}
?>
/* Module lookwattandsea : apparence Watt & Sea */

<?php if ($police == 'opensans') { ?>
@font-face {
	font-family: "Open Sans";
	src: url("<?php echo dol_buildpath('/lookwattandsea/fonts/OpenSans.ttf', 1); ?>") format("truetype");
	font-weight: 300 800;
	font-stretch: 75% 100%;
	font-style: normal;
	font-display: block;	/* pas de changement de police visible en cours d'affichage */
}
<?php } ?>

/* html:root et !important : le CSS personnalisé (THEME_CUSTOM_CSS), chargé après, redéfinit ces variables
   avec !important sur :root ; html:root est plus précis et l'emporte tant que le module est actif. */
html:root {
	--lwsprimaire: <?php echo $primaire; ?> !important;
	--lwsprimairefonce: <?php echo $primairefonce; ?> !important;
	--lwsbandeau: <?php echo $bandeau; ?> !important;
	--lwspanneau: <?php echo $panneau; ?> !important;
	--lwsaccent: <?php echo $accent; ?> !important;
	--lwsarrondi: <?php echo $arrondi; ?>px !important;
	--lwsbordure: <?php echo $c['bordure']; ?> !important;

	/* Variables du thème eldy */
	--colorbackhmenu1: <?php echo $bandeau; ?> !important;
	--colortextbackhmenu: #ffffff !important;
	--colorbackbody: <?php echo $fond; ?> !important;
	--colorbacktitle1: <?php echo $titre; ?> !important;
	--colortexttitle: <?php echo $c['texte']; ?> !important;
	--colortexttitlelink: <?php echo $c['texte']; ?> !important;
	--colortexttitlenotab: <?php echo $primairefonce; ?> !important;
	--colortexttitlenotab2: <?php echo $primairefonce; ?> !important;
	--colortextlink: <?php echo $lien; ?> !important;
	--colortextlink-h: <?php echo $hsl[0]; ?> !important;
	--colortextlink-s: <?php echo $hsl[1]; ?>% !important;
	--colortextlink-l: <?php echo $hsl[2]; ?>% !important;
	--colortopbordertitle1: <?php echo $c['bordtitre']; ?> !important;
	--colorbacklineimpair1: #ffffff !important;
	--colorbacklineimpair2: #ffffff !important;
	--colorbacklinepair1: <?php echo $c['pair']; ?> !important;
	--colorbacklinepair2: <?php echo $c['pair']; ?> !important;
	--colorbacklinepairhover: <?php echo $c['survol']; ?> !important;
	--colorbacklinepairchecked: <?php echo $c['coche']; ?> !important;
	--colorbacktabcard1: #ffffff !important;
	--butactionbg: <?php echo $primairefonce; ?> !important;
	--textbutaction: #ffffff !important;
	--colortextbacktab: <?php echo $c['texte']; ?> !important;
<?php if ($fontlist) { ?>
	--font-main: <?php echo $fontlist; ?> !important;	/* variable de police du CSS personnalisé */
<?php } ?>
}

<?php if ($fontlist) { ?>
/* Police (Open Sans, comme LMB) */
body, button, input, select, textarea, .select2-container, .ui-widget, .ui-widget input, .ui-widget select, .ui-widget textarea, .ui-widget button,
a.tab:link, a.tab:visited, a.tab:hover, a.tab#active, .mainmenuaspan, div.login_block, .tooltip, .classfortooltip {
	font-family: <?php echo $fontlist; ?>;
}
<?php } ?>

/* ====================================================================== */
/* Bandeau du haut                                                        */
/* ====================================================================== */

/* Le CSS personnalisé (Accueil > Configuration > Affichage, THEME_CUSTOM_CSS) est chargé après ce fichier
   et anime le bandeau en dégradé (reste du module abbes) : neutralisé ici par une règle plus précise. */
html body #id-top, html body header#id-top.side-nav-vert {
	animation: none;
	background: var(--lwsbandeau);
	background-image: none;
	box-shadow: 0 2px 4px rgba(0, 0, 0, .18);
}

/* Bloc de droite (recherche, envoi, impression, aide, version, utilisateur) : centré verticalement dans la barre
   de 50 px. Le CSS personnalisé le décale de 8 px (top: 8px) et eldy aligne chaque élément à sa façon. */
html body #id-top:has(.lwsbarre) div.login_block {
	top: 0;
	height: 50px;
	display: flex;
	align-items: center;
	line-height: normal;
}
#id-top:has(.lwsbarre) div.login_block > div,
#id-top:has(.lwsbarre) div.login_block_tools > div,
#id-top:has(.lwsbarre) div.login_block_other > div,
#id-top:has(.lwsbarre) div.login_block_user > div {
	display: flex !important;
	align-items: center;
	height: 50px;
	padding-top: 0 !important;
	padding-bottom: 0 !important;
	margin-top: 0 !important;
	margin-bottom: 0 !important;
	vertical-align: middle;
}
#id-top:has(.lwsbarre) div.login_block .atoplogin.dropdown,
#id-top:has(.lwsbarre) div.login_block .login_block_elem,
#id-top:has(.lwsbarre) div.login_block .login-dropdown-a,
#id-top:has(.lwsbarre) div.login_block .classfortooltip,
#id-top:has(.lwsbarre) div.login_block .classfortooltip > a {
	display: inline-flex !important;
	align-items: center;
	height: auto;
	padding-top: 0 !important;
	padding-bottom: 0 !important;
	margin-top: 0 !important;
	margin-bottom: 0 !important;
	vertical-align: middle;
}
#id-top:has(.lwsbarre) div.login_block span.atoplogin,
#id-top:has(.lwsbarre) div.login_block .aversion,
#id-top:has(.lwsbarre) div.login_block img.photouserphoto {
	vertical-align: middle;
	margin-top: 0 !important;
	margin-bottom: 0 !important;
	padding-top: 0 !important;
	padding-bottom: 0 !important;
	line-height: 1;
}

/* ====================================================================== */
/* Menu du haut déroulant (mode bureau seulement : classes lws*)          */
/* ====================================================================== */

div.lwsbarre {
	display: block;
	white-space: nowrap;
}
ul.lwsmenu {
	position: relative;		/* repli des panneaux larges sur écran étroit */
	list-style: none;
	margin: 0;
	padding: 0;
	display: flex;
	flex-wrap: wrap;
	align-items: stretch;
	min-height: 50px;
}
ul.lwsmenu > li {
	display: flex;
	position: static;
	margin: 0;
	padding: 0;
}
li.lwslogo > a {
	display: flex;
	align-items: center;
	height: 50px;
	box-sizing: border-box;
	text-decoration: none;
}
li.lwslogo img.lwsimglogo {
	max-height: 30px;
	max-width: 120px;
	margin: 0 14px 0 10px;
}
li.lwslogo .lwssociete {	/* bloc « SAS WATT AND SEA » de LMB */
	display: flex;
	align-items: center;
	height: 100%;
	padding: 0 22px;
	margin-right: 6px;
	background: var(--lwsprimairefonce);	/* contraste du texte blanc ≥ 4,5 */
	color: #fff;
	font-size: 17px;
	font-weight: 300;
	letter-spacing: .01em;
}
ul.lwsmenu .lwslien {
	display: flex;
	align-items: center;
	gap: 7px;
	height: 50px;
	box-sizing: border-box;
	padding: 3px 14px 0;
	border-bottom: 3px solid transparent;
	color: #fff;
	font-size: 13.5px;
	font-weight: 400;
	text-decoration: none;
	white-space: nowrap;
}
ul.lwsmenu .lwsicone, ul.lwsmenu .lwsicone * {
	color: inherit !important;
	opacity: .75;
	font-size: 13px;
}
ul.lwsmenu .lwsicone .pictofixedwidth, ul.lwsmenu .lwsicone .paddingright {
	padding: 0 !important;
	margin: 0 !important;
}
li.lwsentree:hover > .lwslien, li.lwsentree:focus-within > .lwslien {
	background: rgba(255, 255, 255, .07);
}
li.lwssel > .lwslien {
	background: rgba(255, 255, 255, .05);
	border-bottom-color: var(--lwsaccent);
}
li.lwsinactif > .lwslien {
	opacity: .45;
	cursor: not-allowed;
}

/* Panneau déroulant (sous-menus LMB : bleu foncé, texte blanc), visible au survol ou au clavier (:focus-within),
   en CSS seulement. Petits délais d'ouverture et de fermeture pour ne pas ouvrir les menus en traversant la barre. */
.lwspanneau {
	position: absolute;
	top: 100%;
	z-index: 1010;
	box-sizing: border-box;
	max-width: calc(100vw - 16px);
	max-height: calc(100vh - 60px);
	overflow-y: auto;
	padding: 10px 8px 8px;
	background: var(--lwspanneau);
	border-radius: 0 0 var(--lwsarrondi) var(--lwsarrondi);
	box-shadow: 3px 6px 14px rgba(0, 0, 0, .28);
	text-align: left;
	white-space: normal;
	visibility: hidden;
	opacity: 0;
	transition: opacity .1s ease, visibility 0s linear .18s;
}
/* Position : collé sous l'entrée (li en position relative), aligné à gauche pour la moitié gauche de la barre,
   à droite pour la moitié droite (classe posée côté serveur selon le rang de l'entrée). */
ul.lwsmenu > li.lwsentree {
	position: relative;
}
li.lwsgauche > .lwspanneau { left: 0; right: auto; }
li.lwsdroite > .lwspanneau { left: auto; right: 0; }
/* Repli, pour qu'un panneau ne sorte jamais de l'écran : quand la place manque à gauche de l'entrée, le panneau
   s'aligne sur le bord droit de la barre (li statique, ul.lwsmenu relatif) ; il reste sous son entrée, qu'il couvre.
   Panneaux de 3 colonnes ou plus sous 1200 px, de 2 colonnes sous 960 px (mesuré sur la barre de Watt & Sea). */
@media only screen and (max-width: 1200px) {
	ul.lwsmenu > li.lwsentree.lwsdroite.lwslarge {
		position: static;
	}
}
@media only screen and (max-width: 960px) {
	ul.lwsmenu > li.lwsentree.lwsdroite.lwsmoyen {
		position: static;
	}
}
li.lwsentree:hover > .lwspanneau, li.lwsentree:focus-within > .lwspanneau {
	visibility: visible;
	opacity: 1;
	transition: opacity .1s ease .1s, visibility 0s linear .1s;
}
/* Colonnes calculées côté serveur (lookwattandsea_panneau) : chacune prend la largeur de son contenu, au plus
   220 px (les libellés longs passent à la ligne) ; le panneau prend la largeur de ses colonnes. */
.lwscolonnes {
	display: flex;
	align-items: flex-start;
}
.lwscolonne {
	flex: 0 1 auto;
	width: max-content;
	max-width: 220px;
	min-width: 120px;
	padding: 0 4px;
}
.lwscolonne + .lwscolonne {
	border-left: 1px solid rgba(255, 255, 255, .10);
}
.lwsbloc.lwssuitebloc {
	padding-top: 25px;	/* suite d'un bloc long : alignée sous le titre de la colonne précédente */
}
.lwsbloc {
	break-inside: avoid;
	padding: 0 0 10px;
}
.lwspanneau .lwstitre {
	display: block;
	margin: 0 0 2px;
	padding: 6px 12px 7px;
	border-bottom: 1px solid rgba(255, 255, 255, .22);
	color: #fff !important;
	font-size: 12px;
	font-weight: 600;
	letter-spacing: .05em;
	text-transform: uppercase;
	text-decoration: none;
}
ul.lwsmenu .lwspanneau .lwstitre span, ul.lwsmenu .lwspanneau .lwstitre i, .lwspanneau .lwstitre * {
	color: inherit !important;
	opacity: .85;
}
.lwspanneau ul {
	list-style: none;
	margin: 0;
	padding: 0;
}
.lwspanneau li a, .lwspanneau li span {
	display: block;
	padding: 5px 12px;
	border-radius: 4px;
	color: rgba(255, 255, 255, .92);
	font-size: 13px;
	line-height: 1.4;
	text-decoration: none;
	break-inside: avoid;
}
.lwspanneau li.lwsn2 a, .lwspanneau li.lwsn2 span {
	padding-left: 26px;
	color: rgba(255, 255, 255, .72);
	font-size: 12.5px;
}
.lwspanneau li.lwsn3 a, .lwspanneau li.lwsn3 span {
	padding-left: 40px;
	color: rgba(255, 255, 255, .72);
	font-size: 12.5px;
}
.lwspanneau a:hover, .lwspanneau a:focus {
	background: rgba(255, 255, 255, .10);
	color: #fff;
	text-decoration: none;
	outline: none;
}
.lwspanneau .lwsinactif {
	color: rgba(255, 255, 255, .38) !important;
	cursor: not-allowed;
}

/* Place disponible : seconde partie des libellés (« | Services »), icônes, puis nom de la société */
@media only screen and (max-width: 1700px) {
	ul.lwsmenu .lwssuite {
		display: none;
	}
}
/* Icônes : à côté du libellé sur grand écran, au-dessus en dessous de 1280 px, seules (libellé en infobulle)
   en dessous de 900 px. */
@media only screen and (max-width: 1500px) {
	ul.lwsmenu .lwslien {
		padding: 3px 11px 0;
		gap: 6px;
	}
}
@media only screen and (max-width: 1280px) {
	ul.lwsmenu .lwslien {
		flex-direction: column;
		justify-content: center;
		gap: 3px;
		padding: 5px 9px 0;
		font-size: 12px;
		line-height: 1.1;
	}
	ul.lwsmenu .lwsicone, ul.lwsmenu .lwsicone * {
		font-size: 15px;
	}
}
@media only screen and (max-width: 1180px) {
	div.login_block .aversion {	/* le n° de version reste dans l'infobulle de l'utilisateur */
		display: none;
	}
	div#tmenu_tooltip {
		padding-right: 175px;
	}
	div.fiche {
		margin-left: 12px;
		margin-right: 12px;
	}
	li.lwslogo .lwssociete {
		font-size: 13px;
		padding: 0 10px;
		margin-right: 2px;
	}
	ul.lwsmenu .lwslien {
		padding: 5px 6px 0;
		font-size: 11.5px;
	}
}
@media only screen and (max-width: 900px) {
	ul.lwsmenu .lwslibelle {
		display: none;
	}
	ul.lwsmenu .lwsicone, ul.lwsmenu .lwsicone * {
		font-size: 17px;
	}
	ul.lwsmenu .lwslien {
		padding: 3px 10px 0;
	}
	li.lwslogo .lwssociete {
		display: none;
	}
}

/* Densité compacte des panneaux (défaut, LOOKWATTANDSEA_DENSITE) : interlignes et marges réduits,
   sous-entrées regroupées sur une ligne en petits liens séparés par « · ». */
ul.lwscompact .lwspanneau {
	padding: 6px 6px 4px;
}
ul.lwscompact .lwsbloc {
	padding: 0 0 6px;
}
ul.lwscompact .lwspanneau .lwstitre {
	padding: 4px 10px 4px;
	margin: 0 0 1px;
	font-size: 11px;
	letter-spacing: .06em;
}
ul.lwscompact .lwspanneau li a, ul.lwscompact .lwspanneau li span {
	padding: 2px 10px;
	font-size: 12.5px;
	line-height: 1.35;
}
ul.lwscompact .lwspanneau li.lwsgroupe {
	padding: 0 10px 3px 20px;
	line-height: 1.3;
}
ul.lwscompact .lwspanneau li.lwsgroupe a, ul.lwscompact .lwspanneau li.lwsgroupe span {
	display: inline;
	padding: 1px 2px;
	font-size: 11.5px;
	color: rgba(255, 255, 255, .70);
}
ul.lwscompact .lwspanneau li.lwsgroupe a:hover {
	color: #fff;
	text-decoration: underline;
	background: none;
}
ul.lwscompact .lwspanneau li.lwsgroupe span.lwsmot {	/* un libellé et son séparateur ne se coupent pas */
	display: inline-block;
	white-space: nowrap;
	padding: 0;
	font-size: 11.5px;
}
ul.lwscompact .lwspanneau li.lwsgroupe span.lwssep {
	padding: 0;
	color: rgba(255, 255, 255, .35);
}

/* ====================================================================== */
/* Pages : titres, tableaux, onglets, boutons                             */
/* ====================================================================== */

/* Titres de page : bleu LMB, graisse légère (« jumbotron » LMB) */
.titre.inline-block, div.titre, .titre {
	color: var(--lwsprimairefonce);
}
table.table-fiche-title .titre {
	font-weight: 400;
	font-size: 1.35em;
}

/* Listes et blocs : cadres blancs à bord gris clair (« portlets » LMB), coins légèrement arrondis */
div.div-table-responsive, div.div-table-responsive-no-min {
	border-radius: var(--lwsarrondi);
}
tr.liste_titre th, tr.liste_titre td, th.liste_titre, td.liste_titre {
	color: <?php echo $c['texte']; ?>;
	font-weight: 600;
}
div.filtersearch, div.liste_titre_bydiv {
	border-radius: var(--lwsarrondi);
}
.boxstats, div.boxstats, .info-box, .box-flex-item, div.box {
	border-radius: var(--lwsarrondi);
}

/* Onglets des fiches : trait vert LMB sous l'onglet actif */
.tabactive, a.tab#active {
	border-bottom: 3px solid var(--lwsaccent) !important;
	color: <?php echo $c['texte']; ?> !important;
	font-weight: 600;
}
a.tab:hover {
	color: var(--lwsprimaire);
}

/* Boutons d'action : bleu LMB */
.butAction:hover {
	filter: brightness(1.1);
}

/* ====================================================================== */
/* Audit du 05/12 : contrastes (WCAG AA), boutons, tableaux               */
/* ====================================================================== */

/* Titres de section (« Fichiers joints », « Écritures bancaires »…) : bleu foncé, contraste ≥ 4,5 */
span.inline-block.valignbaseline, table.table-fiche-title .titre, div.titre {
	color: var(--lwsprimairefonce) !important;
}

/* Boutons d'action : coins du module (le CSS personnalisé les arrondit à 15 px), fond bleu foncé */
html body .butAction, html body .butActionDelete, html body .butActionRefused,
html body #mainbody input.button, html body #mainbody a.button {
	border-radius: var(--lwsarrondi) !important;
}
html body .butAction, html body a.butAction {
	background-color: var(--lwsprimairefonce);
	color: #fff !important;
}
html body .butAction span.textbutton {	/* le texte prend le fond du bouton (sinon bloc bleu sur les boutons gris) */
	background-color: transparent !important;
	color: inherit !important;
}
/* Fusionner, Supprimer : rouge sur fond rosé (bouton « destructif » iOS) au lieu du gris, qui fait bouton désactivé */
html body .butActionDanger.butActionDanger, html body .butActionDelete.butActionDelete,
html body .buttonDanger.buttonDanger, html body .buttonDelete.buttonDelete {
	background: color-mix(in srgb, <?php echo $c['rouge']; ?> 13%, #fff) !important;
	color: <?php echo $c['rougefonce']; ?> !important;
}
html body .butActionRefused span.textbutton {	/* bouton désactivé : reste lisible */
	color: <?php echo $c['texte2']; ?> !important;
}

/* Badges de statut : le CSS personnalisé met un vert fluo (#20F105, contraste 1,5) et un rouge à 4,4 */
html body .badge-status4, html body .badge.badge-status4 {
	background-color: <?php echo $c['vertfonce']; ?> !important;	/* vert assombri : ≥ 4,5 */
	border-color: <?php echo $c['vertfonce']; ?> !important;
	color: #fff !important;
}
html body .badge-status3 {
	border-color: <?php echo $c['vertfonce']; ?> !important;
	color: <?php echo $c['vertfonce']; ?> !important;
}
html body .badge-status1, html body .badge.badge-status1 {
	background-color: <?php echo $c['rougefonce']; ?> !important;	/* rouge : ≥ 4,5 */
	color: #fff !important;
}
/* Facture sans règlement, échéance pas encore dépassée : « À régler » en orange (hook LibStatut du module) ;
   « En retard » garde le rouge de status1 */
html body .badge.badge-status1.lwsaregler {
	background-color: <?php echo $c['orangefonce']; ?> !important;	/* orange : ≥ 4,5 */
	border-color: <?php echo $c['orangefonce']; ?> !important;
	color: #fff !important;
}
html body .badge-status6, html body .badge-status5, html body .badge-status9 {
	color: <?php echo $palette == 'ios' ? '#48484a' : '#4a4f55'; ?> !important;	/* « Payée », « Hors achat » : gris foncé sur gris clair */
}
/* Compteurs (badges gris et ambre de l'accueil et des onglets) */
html body .badge:not([class*="badge-status"]):not(.badge-warning):not(.badge-danger):not(.badge-success),
html body .badge-secondary, html body .badge-info {
	background-color: <?php echo $c['grisfonce']; ?> !important;	/* ≥ 4,5 */
	color: #fff !important;
}
html body .badge-warning {
	background-color: <?php echo $c['jaunefonce']; ?> !important;	/* ≥ 4,5 */
	color: #fff !important;
}

/* Textes atténués : opacité 0,5 d'eldy (contraste ≈ 3,9) portée à 0,65 */
.opacitymedium, .opacitymediumbycolor {
	opacity: .65;
}
.select2-container--default .select2-selection--single .select2-selection__placeholder,
span.placeholder, input::placeholder {
	color: <?php echo $palette == 'ios' ? $c['texte2'] : '#767676'; ?> !important;
	opacity: 1 !important;
}

/* Tableaux larges : le CSS personnalisé met overflow: hidden sur .div-table-responsive, ce qui coupe les
   dernières colonnes (Solde des écritures bancaires à 1000 px) ; on rend le défilement horizontal d'eldy. */
html body div.div-table-responsive {
	overflow-x: auto !important;
	overflow-y: hidden !important;
}


<?php if ($bandeautitre != 'non') { ?>
/* ====================================================================== */
/* Bandeau de titre façon LMB (LOOKWATTANDSEA_BANDEAU_TITRE)              */
/* ====================================================================== */

/* Le bandeau bleu de LMB, sur toute la largeur, sous le menu : titre des listes et des pages d'accueil,
   en-tête (réf., statut) des fiches. « mer » : reflets de la surface dansant au fond, très lents et pâles,
   calculés dans un canvas WebGL (js/mer.js, sans image), immobiles si le système demande moins d'animations.
   Bureau seulement (barre du module présente).
   Marges de div.fiche fixées ici (eldy : 44 et 38 px) pour que le bandeau aille d'un bord à l'autre. */
html:root {
	--lwsmg: 44px;
	--lwsmd: 38px;
}
@media only screen and (max-width: 1180px) {
	html:root {
		--lwsmg: 12px;
		--lwsmd: 12px;
	}
}
body:has(div.lwsbarre) div.fiche {
	margin-left: var(--lwsmg);
	margin-right: var(--lwsmd);
}

/* Titre de page : le premier titre (avec pictogramme) d'une page sans onglets, posé en tête de div.fiche ou de
   son premier formulaire. Les titres de section (« Fichiers joints »…) n'ont pas de pictogramme. */
body:has(div.lwsbarre) div.fiche:not(:has(> div.tabs)) > table.table-fiche-title:first-of-type:has(.pictotitle):not(.titleforhome),
body:has(div.lwsbarre) div.fiche:not(:has(> div.tabs)) > form:first-of-type > table.table-fiche-title:first-of-type:has(.pictotitle):not(.titleforhome) {
	width: calc(100% + var(--lwsmg) + var(--lwsmd)) !important;
	max-width: none;
	margin: 0 calc(-1 * var(--lwsmd)) 18px calc(-1 * var(--lwsmg)) !important;
}
/* En-tête des fiches (dol_banner_tab) : déplacé au-dessus des onglets par le menu du module (script en tête de
   page, avant le premier affichage), comme dans LMB ; sans javascript il reste sous les onglets. */
body:has(div.lwsbarre) div.tabBar:has(> div.object-banner-tab-container) {
	padding-top: 0;
}
body:has(div.lwsbarre) div.fiche:has(> div.object-banner-tab-container) > div.tabs {
	margin-top: 14px;
}
body:has(div.lwsbarre) div.fiche:has(> div.object-banner-tab-container) > div.tabBar {
	padding-top: 16px;
}
body:has(div.lwsbarre) :is(div.tabBar, div.fiche) > div.object-banner-tab-container {
	width: auto !important;
	margin: 0 calc(-1 * var(--lwsmd)) 14px calc(-1 * var(--lwsmg));
	padding: 30px var(--lwsmd) 26px var(--lwsmg) !important;	/* le CSS personnalisé met .valignmiddle à padding-top: 0 !important */
	box-sizing: border-box;
	min-height: 156px;
}
body:has(div.lwsbarre) div.fiche > div.object-banner-tab-container {
	margin-bottom: 0;
}
/* Accueil : les tuiles posées sur le bandeau, d'un bord à l'autre (06/12) */
body:has(div.lwsbarre) div.fiche div.opened-dash-board-wrap {
	margin: 0 calc(-1 * var(--lwsmd)) 25px calc(-1 * var(--lwsmg));
	padding: 28px var(--lwsmd) 14px var(--lwsmg);
}
/* le <br> qu'index.php met avant les tuiles laissait une bande grise sous le menu */
body:has(div.lwsbarre) div.fiche > br:first-child:has(+ div.fichecenter > div.opened-dash-board-wrap) {
	display: none;
}

<?php
// Les deux sélecteurs du bandeau, réutilisés ci-dessous
$titrepage = 'body:has(div.lwsbarre) div.fiche:not(:has(> div.tabs)) > table.table-fiche-title:first-of-type:has(.pictotitle):not(.titleforhome),'
	.'body:has(div.lwsbarre) div.fiche:not(:has(> div.tabs)) > form:first-of-type > table.table-fiche-title:first-of-type:has(.pictotitle):not(.titleforhome)';
$entete = 'body:has(div.lwsbarre) :is(div.tabBar, div.fiche) > div.object-banner-tab-container';
$tuiles = 'body:has(div.lwsbarre) div.fiche div.opened-dash-board-wrap';	// tuiles de l'accueil (06/12)
$sel = function ($suffixe) use ($titrepage, $entete, $tuiles) {
	$out = array();
	foreach (explode(',', $titrepage.','.$entete.','.$tuiles) as $s) {
		$out[] = $s.$suffixe;
	}
	return implode(",\n", $out);
};
?>
/* Fond commun : eau bleu LMB, plus claire vers la surface */
<?php echo $sel(''); ?> {
	position: relative;
	isolation: isolate;
	clip-path: inset(0);	/* les reflets ne débordent pas (overflow n'agit pas sur une table) */
	color: #fff;
	background: linear-gradient(172deg,
		color-mix(in srgb, var(--lwsprimaire) 88%, #fff) 0%,
		var(--lwsprimaire) 38%,
		color-mix(in srgb, var(--lwsprimaire) 86%, #000) 100%);
}
<?php if ($bandeautitre == 'mer') { ?>
/* Reflets : <canvas class="lwsmer"> ajouté par js/mer.js aux éléments qui portent --lwsmer: 1 */
<?php echo $sel(''); ?> {
	--lwsmer: 1;
}
canvas.lwsmer {
	position: absolute;
	top: 0;
	left: 0;
	width: 100%;
	height: 100%;
	z-index: -1;
	pointer-events: none;
	opacity: .24;
	mix-blend-mode: screen;
}
<?php } elseif (in_array($bandeautitre, array('piscine', 'sable'))) { ?>
/* Piscine (--lwsmer: 2) et sable (3) : js/mer.js peint tout le fond, mosaïque turquoise ou sable blanc ridé sous une
   eau de lagon, éclairé par les reflets. Sans WebGL : le dégradé ci-dessous (blanc sur #0e7c96 : contraste 4,8 ;
   lagon : turquoise #10808c en haut, 4,5 ; sable #8f8c78 en bas, 3,4). */
<?php echo $sel(''); ?> {
	--lwsmer: <?php echo $bandeautitre == 'sable' ? 3 : 2; ?>;
	background: <?php echo $bandeautitre == 'sable' ? 'linear-gradient(180deg, #10808c 0%, #4a8377 55%, #8f8c78 100%)' : 'linear-gradient(172deg, #1a8fa8 0%, #0e7c96 38%, #0b6a80 100%)'; ?>;
	text-shadow: 0 1px 3px rgba(0, 35, 45, .5);	/* lisibilité sur les joints et les reflets */
}
canvas.lwsmer {
	position: absolute;
	top: 0;
	left: 0;
	width: 100%;
	height: 100%;
	z-index: -1;
	pointer-events: none;
}
<?php } ?>

/* Titre de page : rubrique en petit au-dessus, titre en grand, en blanc, sans pictogramme (comme LMB) */
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' > tbody > tr > td';
}, explode(',', $titrepage))); ?> {
	padding-top: 20px !important;
	padding-bottom: 20px !important;
	vertical-align: middle;
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' > tbody > tr > td:first-child, '.$s.' > tbody > tr > td.col-picto + td';
}, explode(',', $titrepage))); ?> {
	padding-left: var(--lwsmg) !important;
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' > tbody > tr > td:last-child';
}, explode(',', $titrepage))); ?> {
	padding-right: var(--lwsmd) !important;
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' td.col-picto';
}, explode(',', $titrepage))); ?> {
	display: none;
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' .titre';
}, explode(',', $titrepage))); ?> {
	color: #fff !important;
	font-size: 26px !important;
	font-weight: 300 !important;
	line-height: 1.15;
	letter-spacing: .005em;
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' .titre::before';
}, explode(',', $titrepage))); ?> {
	content: var(--lwsrubrique, "");
	display: block;
	margin-bottom: 2px;
	font-size: 12.5px;
	font-weight: 600;
	letter-spacing: .02em;
	opacity: .9;
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' .titre .print-barre-liste, '.$s.' .titre span';
}, explode(',', $titrepage))); ?> {
	color: #fff !important;
	vertical-align: baseline;
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' .totalnboflines';
}, explode(',', $titrepage))); ?> {
	font-size: 15px;
	opacity: .75 !important;
}
/* Pagination et boutons (liste, vignettes, graphique, nouveau) : blanc, boutons en cadres clairs façon LMB */
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' .pagination a, '.$s.' .pagination span, '.$s.' .pagination li, '.$s.' a.btnTitle, '.$s.' a.btnTitle .fa, '.$s.' a.btnTitle span, '.$s.' td.col-right a, '.$s.' td.col-right a *, '.$s.' .col-right .fa';
}, explode(',', $titrepage))); ?> {
	color: #fff !important;
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' .pagination li.pagination a, '.$s.' .pagination li.pagination span.inactive';
}, explode(',', $titrepage))); ?> {
	background: transparent;
	border-color: transparent;
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' a.btnTitle';
}, explode(',', $titrepage))); ?> {
	background: rgba(255, 255, 255, .10);
	border: 1px solid rgba(255, 255, 255, .55);
	border-radius: var(--lwsarrondi);
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' a.btnTitle:hover, '.$s.' a.btnTitle.btnTitleSelected';
}, explode(',', $titrepage))); ?> {
	background: rgba(255, 255, 255, .24);
	box-shadow: none;
}
<?php echo implode(",\n", array_map(function ($s) {
	return $s.' .pagination input, '.$s.' select, '.$s.' .select2-selection, '.$s.' .pagination span.select2-selection__rendered';
}, explode(',', $titrepage))); ?> {
	color: <?php echo $c['texte']; ?> !important;
}

/* En-tête des fiches, comme la fiche contact de LMB : pictogramme dans un carré blanc (ou la vraie photo),
   réf. en 40 px blanc, détails en 15 px, statut en cadre blanc comme « DEVIS PRÊT » */
<?php echo $entete; ?> div.divphotoref {
	margin-right: 22px;
	padding: 0 !important;
}
<?php echo $entete; ?> div.divphotoref .photoref {
	display: flex;
	align-items: center;
	justify-content: center;
	box-sizing: border-box;
	width: 100px;
	height: 100px;
	margin: 0;
	padding: 0;
	border: 0;
	border-radius: var(--lwsarrondi);
	background: #fff;
	box-shadow: 0 2px 8px rgba(0, 0, 0, .15);
	overflow: hidden;
}
<?php echo $entete; ?> div.divphotoref img.photoref {
	object-fit: contain;
	padding: 6px;
}
<?php echo $entete; ?> div.divphotoref .photoref span {
	font-size: 46px;
	color: var(--lwsprimaire) !important;
	opacity: 1;
}
<?php echo $entete; ?> .refid, <?php echo $entete; ?> .refid > span.valignmiddle:first-child {
	color: #fff;
}
<?php echo $entete; ?> .refid, <?php echo $entete; ?> .refid > span.valignmiddle:first-child {
	font-weight: 500 !important;	/* le CSS personnalisé met .refidpadding > span à 300 !important */
}
<?php echo $entete; ?> .refid {
	font-size: 40px;
	line-height: 1.15;
	padding-left: 0;
	padding-top: 6px !important;
	text-shadow: 0 1px 2px rgba(0, 0, 0, .12);
}
/* Lien VCard des tiers et contacts (a.refid dans div.refid) : taille d'eldy (1,2 × 14 px), pas celle de la réf. */
<?php echo $entete; ?> div.refid a.refid {
	font-size: 16.8px;
	font-weight: normal !important;
	padding-top: 0 !important;
	text-shadow: none;
}
<?php echo $entete; ?> .refidno {
	margin-top: 8px;
	font-size: 15px;
	font-weight: 400;
	line-height: 1.55;
	color: #fff;
}
<?php echo $entete; ?> .refidno .opacitymedium, <?php echo $entete; ?> .refid .opacitymedium {
	opacity: .92 !important;
}
<?php echo $entete; ?> .pagination li, <?php echo $entete; ?> .pagination a {
	font-size: 15px;
}
<?php echo $entete; ?> a, <?php echo $entete; ?> a:visited, <?php echo $entete; ?> .refidno span,
<?php echo $entete; ?> .fa, <?php echo $entete; ?> .fas, <?php echo $entete; ?> .far, <?php echo $entete; ?> .opacitymedium {
	color: #fff !important;
}
<?php echo $entete; ?> a.editfielda .fa, <?php echo $entete; ?> a.editfielda .fas, <?php echo $entete; ?> .refidno .fa-pencil-alt {
	color: rgba(255, 255, 255, .65) !important;
}
<?php echo $entete; ?> .refidno * {
	border-color: rgba(255, 255, 255, .5) !important;
}
<?php echo $entete; ?> a:hover {
	text-decoration: underline;
}
<?php echo $entete; ?> .pagination li a, <?php echo $entete; ?> .pagination li span {
	background: transparent;
	border-color: transparent;
}
<?php echo $entete; ?> div.statusref .badge {
	padding: 8px 16px;
	border: 1px solid rgba(255, 255, 255, .85) !important;
	border-radius: var(--lwsarrondi);
	background: rgba(255, 255, 255, .10) !important;
	color: #fff !important;
	font-size: 15px;
	font-weight: 400;
	letter-spacing: .04em;
	text-transform: uppercase;
}
/* Repère de couleur du statut, discret : à traiter (rouge), réglé (vert), refusé ou annulé (gris) */
<?php echo $entete; ?> div.statusref .badge::before {
	content: "";
	display: inline-block;
	width: 8px;
	height: 8px;
	margin-right: 8px;
	border-radius: 50%;
	background: rgba(255, 255, 255, .6);
	vertical-align: 1px;
}
<?php echo $entete; ?> div.statusref .badge-status1::before { background: <?php echo $c['pastillerouge']; ?>; }
<?php echo $entete; ?> div.statusref .badge-status1.lwsaregler::before { background: <?php echo $c['pastilleorange']; ?>; }
<?php echo $entete; ?> div.statusref .badge-status4::before { background: <?php echo $c['pastillevert']; ?>; }
<?php echo $entete; ?> div.statusref :is(.badge-status6, .badge-status9)::before { background: <?php echo $c['pastillegris']; ?>; }
<?php echo $entete; ?> div.statusref .badge-status8::before { background: <?php echo $c['pastilleorange']; ?>; }
/* Badges du bandeau en verre dépoli : flou et éclaircissement de ce qui est derrière (reflets compris) */
<?php echo $entete; ?> div.statusref .badge, <?php echo $entete; ?> .refidno .phone-border {
	background: rgba(255, 255, 255, .14) !important;
	-webkit-backdrop-filter: blur(10px) saturate(1.4);
	backdrop-filter: blur(10px) saturate(1.4);
	border: 1px solid rgba(255, 255, 255, .45) !important;
	box-shadow: inset 0 1px 0 rgba(255, 255, 255, .35), 0 2px 10px rgba(0, 0, 0, .08);
}
<?php echo $entete; ?> .refidno .phone-border {
	padding: 2px 8px;
	border-radius: var(--lwsarrondi);
}
/* Documents (devis, commandes, factures…) : blocs réordonnés par le menu du module (lib/lookwattandsea.lib.php),
   comme dans LMB : réf. en léger, nom du tiers juste dessous en plus gros, réf. client ensuite */
<?php echo $entete; ?>:has(.lwstiers) .refid, <?php echo $entete; ?>:has(.lwstiers) .refid > span.valignmiddle:first-child {
	font-weight: 300 !important;
}
<?php echo $entete; ?> .lwstiers {
	margin: 0 0 4px;
	font-size: 22px;
	font-weight: 600;
	line-height: 1.3;
}
<?php echo $entete; ?> .lwstiers a.refurl {
	font-weight: 600 !important;
}
<?php echo $entete; ?> .lwstiers a.refurl > .fas {
	display: none;	/* le nom seul, comme dans LMB */
}
<?php echo $entete; ?> .lwsautres {
	display: inline-block;
	white-space: nowrap;	/* « (Autres propositions) » d'un bloc, même après un nom long */
	margin-left: 10px;
	font-size: 13px;
	font-weight: 400;
	opacity: .85;
}
<?php } ?>

/* ====================================================================== */
/* Onglets en barre bleue (LMB : « Document | Ajouter un article | … »)    */
/* ====================================================================== */

/* Barre au bleu foncé du module (texte blanc lisible : contraste 5,7), onglet actif plus foncé, sans soulignement */
html body div.tabs {
	display: flex;
	flex-wrap: wrap;
	align-items: stretch;
	margin-left: 0;
	margin-right: 0;
	padding: 0 !important;
	background: var(--lwsprimairefonce);
	border: 0 !important;
	border-radius: var(--lwsarrondi);
	box-shadow: 0 1px 3px rgba(0, 0, 0, .12);
	overflow: hidden;
}
html body div.tabs div.tabsElem {
	display: flex;
	margin: 0 !important;
}
html body div.tabs div.tab {
	display: flex;
	align-items: center;
	margin: 0 !important;
	padding: 0 !important;
	border: 0 !important;
	border-radius: 0 !important;
	background: transparent !important;
	box-shadow: none !important;
}
html body div.tabs a.tab, html body div.tabs a.tab:link, html body div.tabs a.tab:visited, html body div.tabs a.tab#active {
	display: flex;
	align-items: center;
	height: 100%;
	box-sizing: border-box;
	margin: 0 !important;
	padding: 12px 18px !important;
	border: 0 !important;
	color: #fff !important;
	text-decoration: none;
	white-space: nowrap;
}
html body div.tabs div.tab.tabactive, html body div.tabs div.tabsElemActive div.tab {
	background: <?php echo $ongletactif; ?> !important;
	border-bottom: 0 !important;
}
html body div.tabs div.tab.tabactive a.tab, html body div.tabs a.tab#active {
	font-weight: 600 !important;
	border-bottom: 0 !important;
}
html body div.tabs div.tab:not(.tabactive):hover {
	background: rgba(255, 255, 255, .12) !important;
}
html body div.tabs .imgTabTitle, html body div.tabs a.tab .fa, html body div.tabs a.tab .fas, html body div.tabs a.tab .far {
	color: #fff !important;
	opacity: .9;
}
html body div.tabs .badge {
	background-color: rgba(255, 255, 255, .25) !important;
	color: #fff !important;
}
/* Trait sous les onglets d'eldy : inutile sous une barre pleine */
html body div.tabs + div.tabBar, html body div.tabs + div.tabBar.tabBarWithBottom {
	border-top: 0 !important;
}

/* ====================================================================== */
/* Tuiles de l'accueil (LMB : DEV turquoise, CDC bleu, FAC orange…)       */
/* ====================================================================== */

/* Bloc de l'icône dans la couleur vive de LMB, texte sur la même teinte assombrie pour que le blanc reste lisible
   (contraste ≥ 4,5). L'orange de LMB ne porte pas le blanc (1,9) : texte foncé sur orange vif. */
html body .info-box:has(> .info-box-icon) {
	--lwstuile: var(--lwsprimaire);
	--lwstuilefonce: var(--lwsprimairefonce);
	--lwstuiletexte: #fff;
	--lwstuilebadge: rgba(255, 255, 255, .22);
	background: var(--lwstuilefonce) !important;
	color: var(--lwstuiletexte);
	border: 0 !important;
	border-radius: var(--lwsarrondi) !important;
	box-shadow: 0 1px 3px rgba(0, 0, 0, .15);
	overflow: hidden;
}
html body .info-box:has(> .info-box-icon.bg-infobox-propal),
html body .info-box:has(> .info-box-icon.bg-infobox-supplier_proposal) {
	--lwstuile: <?php echo $c['sarcelle']; ?>;
	--lwstuilefonce: <?php echo $c['sarcellefonce']; ?>;
}
html body .info-box:has(> .info-box-icon.bg-infobox-commande),
html body .info-box:has(> .info-box-icon.bg-infobox-order_supplier),
html body .info-box:has(> .info-box-icon.bg-infobox-expedition),
html body .info-box:has(> .info-box-icon.bg-infobox-reception) {
	--lwstuile: <?php echo $palette == 'ios' ? $c['primaire'] : '#3f8acd'; ?>;
	--lwstuilefonce: <?php echo $palette == 'ios' ? lws_lisible($c['primaire']) : '#3675ae'; ?>;
}
html body .info-box:has(> .info-box-icon.bg-infobox-facture),
html body .info-box:has(> .info-box-icon.bg-infobox-invoice_supplier) {
	--lwstuile: <?php echo $c['orange']; ?>;
	--lwstuilefonce: <?php echo $c['orangetuile']; ?>;
	--lwstuiletexte: <?php echo $c['orangetexte']; ?>;
	--lwstuilebadge: rgba(0, 0, 0, .16);
}
html body .info-box:has(> .info-box-icon.bg-infobox-cubes),
html body .info-box:has(> .info-box-icon.bg-infobox-mrp) {
	--lwstuile: <?php echo $c['gris']; ?>;
	--lwstuilefonce: <?php echo $c['grisfonce']; ?>;
}
html body .info-box:has(> .info-box-icon.bg-infobox-bank_account) {
	--lwstuile: <?php echo $palette == 'ios' ? $c['indigo'] : 'var(--lwsprimaire)'; ?>;
	--lwstuilefonce: <?php echo $palette == 'ios' ? $c['indigofonce'] : 'var(--lwsprimairefonce)'; ?>;
}
html body .info-box:has(> .info-box-icon.bg-infobox-expensereport),
html body .info-box:has(> .info-box-icon.bg-infobox-holiday) {
	--lwstuile: <?php echo $palette == 'ios' ? $c['brun'] : 'var(--lwsprimaire)'; ?>;
	--lwstuilefonce: <?php echo $palette == 'ios' ? $c['brunfonce'] : 'var(--lwsprimairefonce)'; ?>;
}
/* Configuration > Modules (vue en tuiles) : module désactivé en gris, activé dans la couleur du module (08/12) */
html body .info-box.info-box-module:not(:has(.info-box-module-enabled)) {
	--lwstuile: <?php echo $c['gris']; ?>;
	--lwstuilefonce: <?php echo $c['grisfonce']; ?>;
}
html body .info-box.info-box-module:not(:has(.info-box-module-enabled)) .fa-toggle-off {	/* interrupteur « éteint » lisible sur le gris */
	color: rgba(255, 255, 255, .8) !important;
}
/* Vue globale (météo) : vert, orange ou rouge selon le retard */
html body .info-box.info-box-weather-level0, html body .info-box.info-box-weather-level1 {
	--lwstuile: <?php echo $palette == 'ios' ? $c['vert'] : '#03b19a'; ?>;
	--lwstuilefonce: <?php echo $palette == 'ios' ? $c['vertfonce'] : '#028574'; ?>;
}
html body .info-box.info-box-weather-level2 {
	--lwstuile: <?php echo $c['orange']; ?>;
	--lwstuilefonce: <?php echo $c['orangetuile']; ?>;
	--lwstuiletexte: <?php echo $c['orangetexte']; ?>;
	--lwstuilebadge: rgba(0, 0, 0, .16);
}
html body .info-box.info-box-weather-level3, html body .info-box.info-box-weather-level4 {
	--lwstuile: <?php echo $c['rouge']; ?>;
	--lwstuilefonce: <?php echo $palette == 'ios' ? $c['rougefonce'] : '#ba463f'; ?>;
}
html body .info-box > .info-box-icon, html body .info-box-weather > .info-box-icon,
html body .opened-dash-board-wrap .info-box > .info-box-icon {	/* le CSS personnalisé y arrondit les coins à 20 px */
	background: var(--lwstuile) !important;	/* le CSS personnalisé met un gris foncé */
	color: #fff !important;
	border-radius: 0 !important;
	opacity: 1;
	filter: none;
}
html body .info-box > .info-box-icon i, html body .info-box > .info-box-icon i::before, html body .info-box > .info-box-icon .fa,
html body .info-box > .info-box-icon span {
	color: #fff !important;	/* le CSS personnalisé colore certaines icônes (banque en jaune) */
}
html body .info-box .info-box-content,
html body .info-box .info-box-title,
html body .info-box .info-box-number,
html body .info-box .progress-description,
html body .info-box .info-box-content a,
html body .info-box .info-box-line-text,
html body .info-box .info-box-content .opacitymedium {
	color: var(--lwstuiletexte) !important;
	opacity: 1 !important;
}
html body .info-box .info-box-title {
	font-weight: 600;
	letter-spacing: .03em;
}
html body .info-box .info-box-number {
	font-size: 1.35em;
	font-weight: 700;
}
html body .info-box .info-box-content a:hover {
	text-decoration: underline;
}
html body .info-box .info-box-content .badge:not(.badge-warning):not(.badge-danger):not([class*="badge-status"]) {	/* passe devant la règle des compteurs gris */
	background-color: var(--lwstuilebadge) !important;
	color: var(--lwstuiletexte) !important;
	font-weight: 700;
}
html body .info-box .info-box-content .badge-warning, html body .info-box .info-box-content .badge-danger {
	background-color: #fff !important;	/* en retard : pastille blanche, chiffre rouge */
	color: <?php echo $c['rougefonce']; ?> !important;
}

<?php if ($fontlist) { ?>
/* ====================================================================== */
/* Montants : police de l'interface en chiffres tabulaires                */
/* ====================================================================== */

/* Le CSS personnalisé met les montants en Menlo (monospace). Open Sans en chiffres tabulaires garde l'alignement
   des colonnes, comme LMB. Désactiver le module rend le monospace. */
html body :is(td.amount, span.amount, div.amount, b.amount, td.amountneg, span.amountneg, div.amountneg, b.amountneg),
html body table:is(#tablelines, .noborder) td:is(.linecoluht, .linecoluttc, .linecolht, .linecolmargin1, .linecoldiscount, .linecolqty) {
	font-family: <?php echo $fontlist; ?> !important;
	font-variant-numeric: tabular-nums !important;
	font-feature-settings: "tnum" 1;
}
<?php } ?>

/* ====================================================================== */
/* Listes : nom du tiers en gras et noir, plus lisible (05/12)            */
/* ====================================================================== */
html body table.liste a.refurl[data-params*='"objecttype":"societe"'] {
	color: <?php echo $c['texte']; ?> !important;
	font-weight: 700;
}
/* Largeurs : les filtres de date « Du » et « au » côte à côte élargissaient les colonnes de dates (250 px) ;
   superposés, la colonne revient à la largeur d'une date. Le tiers, bridé à 125-150 px (tdoverflowmax*), prend la
   place libérée. */
html body tr.liste_titre_filter td div.nowrapfordate {
	display: block;
}
html body tr.liste_titre_filter td div.nowrapfordate + div.nowrapfordate {
	margin-top: 2px;
}
html body table.liste td:has(> a.refurl[data-params*='"objecttype":"societe"']) {
	max-width: 320px !important;
}
/* Infobulles (tiers, documents…) : eldy y demande font-stretch: condensed, sans effet avec les polices système, mais
   l'Open Sans du module a un axe de largeur (75 à 100 %) : le texte devenait très serré. Largeur normale. */
html body div.ui-tooltip.mytooltip {
	font-stretch: normal;
}
/* eldy impose 550 px de large à toutes les infobulles : une infobulle de texte simple (« Cloner », « Fusionner
   tiers ») se limite à son texte ; celles des objets (picto, référence, montants…) gardent la largeur d'eldy. */
html body div.ui-tooltip.mytooltip:not(:has(.ui-tooltip-content :is(img, table, u, div, span[class*="fa-"]))) {
	min-width: 0;
	padding: 8px 14px;
}

<?php
// Palette iOS : couleurs propres à eldy (badges, alertes, pictos d'objets)
if ($palette == 'ios') {
	include __DIR__.'/palette_ios.inc.php';
}
