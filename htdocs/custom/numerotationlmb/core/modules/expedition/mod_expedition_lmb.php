<?php
/* Copyright (C) 2011      Juanjo Menent	    <jmenent@2byte.es>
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
 *  \file       htdocs/core/modules/expedition/mod_expedition_safor.php
 *  \ingroup    expedition
 *  \brief      File of class to manage shipments numbering rules Safor
 */
require_once DOL_DOCUMENT_ROOT.'/core/modules/expedition/modules_expedition.php';

/**
 *	Class to manage expedition numbering rules LMB
 */
class mod_expedition_lmb extends ModelNumRefExpedition
{
	/**
	 * Dolibarr version of the loaded document
	 * @var string
	 */
	public $version = 'dolibarr';

	public $prefix = 'BLC';

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var string Nom du modele
	 * @deprecated
	 * @see $name
	 */
	public $nom = 'LMB';

	/**
	 * @var string model name
	 */
	public $name = 'LMB';


	/**
	 *	Return default description of numbering model
	 *
	 * 	@param	Translate	$langs      Lang object to use for output
	 *  @return string      			Descriptive text
	 */
	public function info($langs)
	{
		return "Renvoie une numérotation comme dans LMB";
	}


	/**
	 *	Return numbering example
	 *
	 *	@return     string      Example
	 */
	public function getExample()
	{
		return $this->prefix."-00k52";
	}


	/**
	 *	Test if existing numbers make problems with numbering
	 *
	 *  @param  Object		$object		Object we need next value for
	 *  @return boolean     			false if conflict, true if ok
	 */
	public function canBeActivated($object)
	{

		return true;
	}

	/**
	 *	Return next value
	 *
	 *	@param	Societe		$objsoc     Third party object
	 *	@param	Object		$shipment	Shipment object
	 *	@return string      			Value if OK, 0 if KO
	 */
	public function getNextValue($objsoc, $shipment)
	{
		global $db, $conf;

		// First, we get the max value
		$posindice = strlen($this->prefix) + 2;
		$sql = "SELECT MAX(SUBSTRING(ref FROM ".$posindice.")) as max"; // This is standard SQL
		$sql .= " FROM ".MAIN_DB_PREFIX."expedition";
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
			dol_syslog("mod_expedition_LMB::getNextValue", LOG_DEBUG);
			return -1;
		}

		$compt = $max + 1;
		$int1 = (int) floor($compt / 3600);
		$int3 = (int) ($compt % 100) ;
		$int2 = (int) floor(($compt - $int1*3600 - $int3)/100);
		if ( $int2 < 10) {
			$str2 = strval( $int2 );
		} else {
			$str2 = chr( $int2 + 87);
		}
		$str1 = sprintf('%02d',$int1);
		$str3 = sprintf('%02d',$int3);

		dol_syslog("mod_expedition_LMB::getNextValue return ".$this->prefix."-".$str1.$str2.$str3);
		return $this->prefix."-".$str1.$str2.$str3;
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *  Return next free value
	 *
	 *	@param	Societe		$objsoc     Third party object
	 *	@param	Object		$objforref	Shipment object
	 *	@return string      			Next free value
	 */
	public function expedition_get_num($objsoc, $objforref)
	{
		return $this->getNextValue($objsoc, $objforref);
	}
}
