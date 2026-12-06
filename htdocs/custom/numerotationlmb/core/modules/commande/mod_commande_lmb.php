<?php
/* Copyright (C) 2005-2010 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2005-2009 Regis Houssin        <regis.houssin@inodbox.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 * or see https://www.gnu.org/
 */

/**
 *  \file       htdocs/core/modules/commande/mod_commande_marbre.php
 *  \ingroup    commande
 *  \brief      File of class to manage Sales Order numbering rules Marbre
 */
require_once DOL_DOCUMENT_ROOT.'/core/modules/commande/modules_commande.php';

/**
 *	Class to manage Sales Order numbering rules Marbre
 */
class mod_commande_lmb extends ModeleNumRefCommandes
{
	/**
	 * Dolibarr version of the loaded document
	 * @var string
	 */
	public $version = 'dolibarr'; // 'development', 'experimental', 'dolibarr'

	public $prefix = 'CDC';

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var string name
	 */
	public $name = 'LMB';


	/**
	 * Constructor
	 */
	public function __construct()
	{
		global $conf, $mysoc;

		// if ((float) $conf->global->MAIN_VERSION_LAST_INSTALL >= 16.0 && $mysoc->country_code != 'FR') {
		// 	$this->prefix = 'SO'; // We use correct standard code "SO = Sale Order"
		// }
	}

	/**
	 *  Return description of numbering module
	 *
	 *	@param	Translate	$langs      Lang object to use for output
	 *  @return string      			Descriptive text
	 */
	public function info($langs)
	{
		return "Renvoie une numérotation comme dans LMB";
	}


	/**
	 *  Return an example of numbering
	 *
	 *  @return     string      Example
	 */
	public function getExample()
	{
		return $this->prefix."-00k52";
	}


	/**
	 *  Checks if the numbers already in the database do not
	 *  cause conflicts that would prevent this numbering working.
	 *
	 *  @param  Object		$object		Object we need next value for
	 *  @return boolean     			false if conflict, true if ok
	 */
	public function canBeActivated($object)
	{
		// global $conf, $langs, $db;

		// $coyymm = '';
		// $max = '';

		// $posindice = strlen($this->prefix) + 6;
		// $sql = "SELECT MAX(CAST(SUBSTRING(ref FROM ".$posindice.") AS SIGNED)) as max";
		// $sql .= " FROM ".MAIN_DB_PREFIX."commande";
		// $sql .= " WHERE ref LIKE '".$db->escape($this->prefix)."____-%'";
		// $sql .= " AND entity = ".$conf->entity;

		// $resql = $db->query($sql);
		// if ($resql) {
		// 	$row = $db->fetch_row($resql);
		// 	if ($row) {
		// 		$coyymm = substr($row[0], 0, 6);
		// 		$max = $row[0];
		// 	}
		// }
		// if ($coyymm && !preg_match('/'.$this->prefix.'[0-9][0-9][0-9][0-9]/i', $coyymm)) {
		// 	$langs->load("errors");
		// 	$this->error = $langs->trans('ErrorNumRefModel', $max);
		// 	return false;
		// }

		return true;
	}

	/**
	 * 	Return next free value
	 *
	 *  @param	Societe		$objsoc     Object thirdparty
	 *  @param  Object		$object		Object we need next value for
	 *  @return string      			Value if KO, <0 if KO
	 */
	public function getNextValue($objsoc, $object)
	{
		global $db, $conf;

		// First, we get the max value
		$posindice = strlen($this->prefix) + 2;
		$sql = "SELECT MAX(SUBSTRING(ref FROM ".$posindice.")) as max"; // This is standard SQL
		$sql .= " FROM ".MAIN_DB_PREFIX."commande";
		$sql .= " WHERE ref LIKE '".$db->escape($this->prefix)."-%'";
		$sql .= " AND entity = ".$conf->entity;

		$resql = $db->query($sql);
		if ($resql) {
			$obj = $db->fetch_object($resql);
			if ($obj->max) {
				$ref_lmb = $obj->max;
				$id0 = intval($ref_lmb[0]);
			    $id1 = intval($ref_lmb[1]);
			    $id3 = intval($ref_lmb[3]);
			    $id4 = intval($ref_lmb[4]);
			    // dertermine si le 2eme digit est un entier ou une lettre
			    if ( (58 > ord($ref_lmb[2])) && (ord($ref_lmb[2]) > 47)) { // c'est un chiffre
			        $id2 = intval($ref_lmb[2]);
			    } else {
			        $id2 = intval(ord($ref_lmb[2]) - 87);
			    }

			    $max = $id4 + $id3*10 + $id2*100 + $id1*3600 + $id0*36000;


			} else {
				$max = 0;
			}
		} else {
			dol_syslog(get_class($this)."::getNextValue", LOG_DEBUG);
			return -1;
		}

		$compt = $max + 1;

		$int1 = (int) floor($compt / 3600);
		$int3 = (int)($compt % 100) ;
		$int2 = (int) floor(($compt - $int1*3600 - $int3)/100);
		if ( $int2 < 10) {
			$str2 = strval( $int2 );
		} else {
			$str2 = chr( $int2 + 87);
		}
		$str1 = sprintf('%02d',$int1);
		$str3 = sprintf('%02d',$int3);

		dol_syslog(get_class($this)."::getNextValue return ".$this->prefix."-".$str1.$str2.$str3);
		return $this->prefix."-".$str1.$str2.$str3;
	}


	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *  Return next free value
	 *
	 *  @param	Societe		$objsoc     Object third party
	 * 	@param	string		$objforref	Object for number to search
	 *  @return string      			Next free value
	 */
	public function commande_get_num($objsoc, $objforref)
	{
		// phpcs:enable
		return $this->getNextValue($objsoc, $objforref);
	}
}
