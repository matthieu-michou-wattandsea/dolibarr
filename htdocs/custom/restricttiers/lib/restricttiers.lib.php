<?php
/* Copyright (C) 2026 Watt & Sea - GPL v3 or later */

/**
 * \file    restricttiers/lib/restricttiers.lib.php
 * \ingroup restricttiers
 * \brief   Fonctions communes du module RestrictTiers.
 */

/**
 * Ids des tiers restreints, en entiers > 0 et sans doublon.
 *
 * @return int[]
 */
function restricttiers_ids()
{
	$ids = array();
	foreach (explode(',', getDolGlobalString('RESTRICTTIERS_IDS')) as $id) {
		$id = (int) trim($id);
		if ($id > 0) {
			$ids[$id] = $id;
		}
	}
	return array_values($ids);
}

/**
 * L'utilisateur est-il soumis à la restriction ?
 *
 * @param User|null $user Utilisateur
 * @return bool
 */
function restricttiers_est_restreint($user)
{
	if (empty($user) || empty($user->id)) {
		return false;
	}
	if (!empty($user->admin) || $user->hasRight('restricttiers', 'voir')) {
		return false;
	}
	return count(restricttiers_ids()) > 0;
}
