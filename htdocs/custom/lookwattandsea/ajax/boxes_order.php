<?php
/* Copyright (C) 2026 Watt & Sea - GPL v3 or later */

/**
 * \file    lookwattandsea/ajax/boxes_order.php
 * \brief   Enregistre l'ordre par défaut des widgets d'une page d'accueil (fk_user = 0), rangés par glisser-déposer sur
 *          Configuration > Widgets. POST : token, position, A et B = rowid de llx_boxes séparés par des virgules, dans
 *          l'ordre. box_order devient A01, A03… (colonne gauche) et B02, B04… (colonne droite), comme le cœur.
 */
if (!defined('NOREQUIREMENU')) {
	define('NOREQUIREMENU', '1');
}
if (!defined('NOREQUIREHTML')) {
	define('NOREQUIREHTML', '1');
}
if (!defined('NOREQUIREAJAX')) {
	define('NOREQUIREAJAX', '1');
}
$res = 0;
if (file_exists(__DIR__.'/../../../main.inc.php')) {
	$res = include __DIR__.'/../../../main.inc.php';
} elseif (file_exists(__DIR__.'/../../../../main.inc.php')) {
	$res = include __DIR__.'/../../../../main.inc.php';
}
if (!$res) {
	die('Include of main fails');
}
/** @var DoliDB $db */
/** @var Conf $conf */
/** @var User $user */

top_httphead('application/json');

function lws_fin($ok, $erreur = '')
{
	print json_encode(array('ok' => $ok, 'erreur' => $erreur));
	exit;
}

if (empty($user->admin) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(403);
	lws_fin(false, 'Accès refusé');
}
$position = GETPOSTINT('position');
$listes = array();
foreach (array('A', 'B') as $c) {
	$listes[$c] = array();
	foreach (explode(',', GETPOST($c, 'alpha')) as $id) {
		if ((int) $id > 0) {
			$listes[$c][] = (int) $id;
		}
	}
}
$ids = array_merge($listes['A'], $listes['B']);
if (!$ids || count($ids) != count(array_unique($ids))) {
	lws_fin(false, 'Liste vide ou en double');
}
// Les widgets envoyés doivent tous être des widgets par défaut de cette page (la page n'affiche pas ceux dont le module
// est désactivé : ils gardent leur box_order)
$attendus = array();
$masques = array('A' => array(), 'B' => array());
$resql = $db->query("SELECT rowid, box_order FROM ".$db->prefix()."boxes WHERE fk_user = 0 AND position = ".((int) $position)
	." AND entity = ".((int) $conf->entity)." ORDER BY box_order");
while ($resql && ($o = $db->fetch_object($resql))) {
	$attendus[] = (int) $o->rowid;
	if (!in_array((int) $o->rowid, $ids)) {
		$masques[strtoupper(substr((string) $o->box_order, 0, 1)) === 'B' ? 'B' : 'A'][] = (int) $o->rowid;
	}
}
if (array_diff($ids, $attendus)) {
	lws_fin(false, 'La liste a changé, recharger la page');
}
$db->begin();
foreach (array('A' => 1, 'B' => 2) as $c => $n) {
	foreach (array_merge($listes[$c], $masques[$c]) as $id) {  // widgets masqués (module désactivé) à la suite
		$ordre = $c.sprintf('%02d', $n);
		$n += 2;
		if (!$db->query("UPDATE ".$db->prefix()."boxes SET box_order = '".$db->escape($ordre)."' WHERE rowid = ".((int) $id))) {
			$db->rollback();
			lws_fin(false, $db->lasterror());
		}
	}
}
$db->commit();
lws_fin(true);
