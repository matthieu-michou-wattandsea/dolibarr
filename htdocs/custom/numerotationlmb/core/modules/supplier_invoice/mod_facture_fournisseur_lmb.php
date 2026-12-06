<?php
/* Copyright (C) 2005-2008 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2005-2009 Regis Houssin        <regis.houssin@inodbox.com>
 * Copyright (C) 2013-2018 Philippe Grand       <philippe.grand@atoo-net.com>
 * Copyright (C) 2016      Alexandre Spangaro   <aspangaro@open-dsi.fr>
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
 *    	\file       htdocs/core/modules/supplier_invoice/mod_facture_fournisseur_cactus.php
 *		\ingroup    supplier invoice
 *		\brief      File containing class for the numbering module Cactus
 */

require_once DOL_DOCUMENT_ROOT.'/core/modules/supplier_invoice/modules_facturefournisseur.php';


/**
 *  Cactus Class of numbering models of suppliers invoices references
 */
class mod_facture_fournisseur_lmb extends ModeleNumRefSuppliersInvoices
{
	/**
	 * Dolibarr version of the loaded document
	 * @var string
	 */
	public $version = 'dolibarr'; // 'development', 'experimental', 'dolibarr'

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

	public $prefixinvoice = 'FAF';

	public $prefixcreditnote = 'FAF';

	public $prefixdeposit = 'FACF';


		/**
	 *	Return default description of numbering model
	 *
	 *	@param	Translate	$langs      Lang object to use for output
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
		return $this->prefixinvoice."-00k52";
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
	 * Return next value
	 *
	 * @param	Societe		$objsoc     Object third party
	 * @param  	Object		$object		Object invoice
	 * @param   string		$mode       'next' for next value or 'last' for last value
	 * @return 	string      			Value if OK, <=0 if KO
	 */
	public function getNextValue($objsoc, $object, $mode = 'next')
	{
		global $db, $conf;

		$prefix = $this->prefixinvoice;
		if ($object->type == 2) {
			$prefix = $this->prefixcreditnote;
		} elseif ($object->type == 3) {
			$prefix = $this->prefixdeposit;
		}

		// First, we get the max value
		$posindice = strlen($prefix) + 2;
		$sql = "SELECT MAX(SUBSTRING(ref FROM ".$posindice.")) as max"; // This is standard SQL
		$sql .= " FROM ".MAIN_DB_PREFIX."facture_fourn";
		$sql .= " WHERE ref LIKE '".$db->escape($prefix)."-%'";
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
			dol_syslog("mod_facture_fournisseur_lmb::getNextValue", LOG_DEBUG);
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

		dol_syslog("mod_facture_fournisseur_lmb::getNextValue return ".$prefix."-".$str1.$str2.$str3);
		return $prefix."-".$str1.$str2.$str3;
	}


	/**
	 * Return next free value
	 *
	 * @param	Societe		$objsoc     	Object third party
	 * @param	string		$objforref		Object for number to search
	 * @param   string		$mode       	'next' for next value or 'last' for last value
	 * @return  string      				Next free value
	 */
	public function getNumRef($objsoc, $objforref, $mode = 'next')
	{
		return $this->getNextValue($objsoc, $objforref, $mode);
	}
}
