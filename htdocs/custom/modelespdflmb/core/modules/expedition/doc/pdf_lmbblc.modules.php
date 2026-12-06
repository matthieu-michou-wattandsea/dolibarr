<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    modelespdflmb/core/modules/expedition/doc/pdf_lmbblc.modules.php
 * \ingroup modelespdflmb
 * \brief   Bon de livraison au style LMB, construit sur le modèle espadon.
 */

require_once DOL_DOCUMENT_ROOT.'/core/modules/expedition/doc/pdf_espadon.modules.php';
dol_include_once('/modelespdflmb/lib/modelespdflmb.lib.php');

/**
 * Bon de livraison style LMB
 */
class pdf_lmbblc extends pdf_espadon
{
	use ModelesPdfLmbTrait;

	/**
	 * Constructeur
	 *
	 * @param DoliDB $db Base de données
	 */
	public function __construct(DoliDB $db)
	{
		global $langs;

		parent::__construct($db);

		$langs->load('modelespdflmb@modelespdflmb');
		$this->name = 'lmbblc';
		$this->description = $langs->trans('PDFLmbBlcDescription');
		$this->corner_radius = $this->lmb_rayon;
		// espadon ne réserve que marge + 8 mm au pied : on garde la place du bloc bancaire (marge + 12 mm)
		$this->marge_basse += 4;
		// espadon dessine le cadre de chaque page avant de connaître le nombre total de pages
		$this->lmb_alias_pages = true;
	}

	/**
	 * Génère le PDF (mécanique d'espadon, style LMB)
	 *
	 * @param Expedition $object          Expédition
	 * @param Translate  $outputlangs     Langue
	 * @param string     $srctemplatepath Inutilisé
	 * @param int<0,1>   $hidedetails     Masquer le détail des lignes
	 * @param int<0,1>   $hidedesc        Masquer les descriptions
	 * @param int<0,1>   $hideref         Ignoré : la réf est dans sa colonne
	 * @return int<-1,1>
	 */
	public function write_file($object, $outputlangs, $srctemplatepath = '', $hidedetails = 0, $hidedesc = 0, $hideref = 0)
	{
		// phpcs:enable
		$outputlangs = $this->lmbPreparer($object, $outputlangs, false);
		try {
			$res = parent::write_file($object, $outputlangs, $srctemplatepath, $hidedetails, $hidedesc, 1);
		} finally {
			$this->lmbTerminer();
		}
		return $res;
	}

	/**
	 * Colonnes : celles d'espadon (Réf | Désignation | poids | Qté cdée | Qté livrée), titres LMB
	 *
	 * @param CommonObject $object      Objet
	 * @param Translate    $outputlangs Langue
	 * @param int<0,1>     $hidedetails Masquer le détail
	 * @param int<0,1>     $hidedesc    Masquer la description
	 * @param int<0,1>     $hideref     Masquer la réf
	 * @return void
	 */
	public function defineColumnField($object, $outputlangs, $hidedetails = 0, $hidedesc = 0, $hideref = 0)
	{
		parent::defineColumnField($object, $outputlangs, $hidedetails, $hidedesc, $hideref);
		$this->lmbColonnes();
		foreach (array('qty_asked' => 'LmbColQteCommandee', 'qty_shipped' => 'LmbColQteLivree') as $col => $cle) {
			if (isset($this->cols[$col])) {
				$this->cols[$col]['title']['textkey'] = $cle;
				$this->cols[$col]['title']['label'] = '';
				$this->cols[$col]['title']['align'] = 'C';
				$this->cols[$col]['content']['align'] = 'C';
			}
		}
	}

	/**
	 * En-tête LMB : adresse de livraison dans le cadre arrondi
	 *
	 * @param TCPDF          $pdf            PDF
	 * @param Expedition     $object         Expédition
	 * @param int            $showaddress    1 = première page
	 * @param Translate      $outputlangs    Langue
	 * @param Translate|null $outputlangsbis Inutilisé
	 * @return float
	 */
	protected function _pagehead(&$pdf, $object, $showaddress, $outputlangs, $outputlangsbis = null)
	{
		$outputlangs->loadLangs(array('main', 'orders', 'sendings', 'companies'));

		if (empty($object->origin_object) && !empty($object->origin) && !empty($object->origin_id)) {
			$object->fetch_origin();
		}
		$origine = (!empty($object->origin_object) && is_object($object->origin_object)) ? $object->origin_object : null;

		$ref = $outputlangs->convToOutputCharset($object->ref);
		$brouillon = ($object->status == Expedition::STATUS_DRAFT);
		if ($brouillon) {
			$ref .= ' - '.$outputlangs->transnoentities('NotValidated');
		}
		$date = !empty($object->date_shipping) ? $object->date_shipping : (!empty($object->date_creation) ? $object->date_creation : $object->date_valid);
		$refclient = !empty($object->ref_customer) ? $object->ref_customer : ($origine && !empty($origine->ref_client) ? $origine->ref_client : '');
		$refs = array(
			array($outputlangs->transnoentities('LmbNotreReference'), $ref, false, $brouillon),
			array($outputlangs->transnoentities('LmbDate'), dol_print_date($date, 'day', false, $outputlangs, true)),
			array($outputlangs->transnoentities('LmbVotreReference'), (string) $refclient, true),
		);
		if ($origine && !empty($origine->ref)) {
			$refs[] = array($outputlangs->transnoentities('LmbCommande'), $origine->ref);
		}
		if (!empty($object->tracking_number)) {
			$refs[] = array($outputlangs->transnoentities('TrackingNumber'), $object->tracking_number);
		}

		$dest = $showaddress ? $this->lmbDestinataire($object, $outputlangs, 'SHIPPING', 'target', $origine) : null;
		return $this->lmbEntete($pdf, $object, $showaddress, $outputlangs, $outputlangs->transnoentities('LmbTitreBL'), $refs, $dest);
	}

	/**
	 * Pied de page LMB, avec le texte libre des expéditions au-dessus
	 *
	 * @param TCPDF      $pdf          PDF
	 * @param Expedition $object       Expédition
	 * @param Translate  $outputlangs  Langue
	 * @param int        $hidefreetext 1 = pas de texte libre sur cette page
	 * @param int        $heightforqrinvoice Inutilisé
	 * @return int
	 */
	protected function _pagefoot(&$pdf, $object, $outputlangs, $hidefreetext = 0, $heightforqrinvoice = 0)
	{
		return $this->lmbPied($pdf, $object, $outputlangs, false, 'SHIPPING_FREE_TEXT', $hidefreetext);
	}
}
