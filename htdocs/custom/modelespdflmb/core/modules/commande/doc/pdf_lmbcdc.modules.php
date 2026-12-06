<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    modelespdflmb/core/modules/commande/doc/pdf_lmbcdc.modules.php
 * \ingroup modelespdflmb
 * \brief   Commande client au style LMB, construite sur le modèle eratosthene.
 */

require_once DOL_DOCUMENT_ROOT.'/core/modules/commande/doc/pdf_eratosthene.modules.php';
dol_include_once('/modelespdflmb/lib/modelespdflmb.lib.php');

/**
 * Commande client style LMB
 */
class pdf_lmbcdc extends pdf_eratosthene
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
		$this->name = 'lmbcdc';
		$this->description = $langs->trans('PDFLmbCdcDescription');
		$this->corner_radius = $this->lmb_rayon;
		// eratosthene ne réserve que marge + 8 mm au pied : on garde la place du bloc bancaire (marge + 12 mm)
		$this->marge_basse += 4;
	}

	/**
	 * Génère le PDF (mécanique d'eratosthene, style LMB)
	 *
	 * @param Commande  $object          Commande
	 * @param Translate $outputlangs     Langue
	 * @param string    $srctemplatepath Inutilisé
	 * @param int<0,1>  $hidedetails     Masquer le détail des lignes
	 * @param int<0,1>  $hidedesc        Masquer les descriptions
	 * @param int<0,1>  $hideref         Ignoré : la réf est dans sa colonne
	 * @return int<-1,1>
	 */
	public function write_file($object, $outputlangs, $srctemplatepath = '', $hidedetails = 0, $hidedesc = 0, $hideref = 0)
	{
		// phpcs:enable
		$outputlangs = $this->lmbPreparer($object, $outputlangs);
		try {
			$res = parent::write_file($object, $outputlangs, $srctemplatepath, $hidedetails, $hidedesc, 1);
		} finally {
			$this->lmbTerminer();
		}
		return $res;
	}

	/**
	 * Colonnes : celles d'eratosthene, renommées et réordonnées comme LMB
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
	}

	/**
	 * En-tête LMB
	 *
	 * @param TCPDF          $pdf            PDF
	 * @param Commande       $object         Commande
	 * @param int            $showaddress    1 = première page
	 * @param Translate      $outputlangs    Langue
	 * @param Translate|null $outputlangsbis Seconde langue (inutilisée)
	 * @param string         $titlekey       Clé du titre (PdfOrderTitle par défaut)
	 * @return array{top_shift:float,shipp_shift:float}
	 */
	protected function _pagehead(&$pdf, $object, $showaddress, $outputlangs, $outputlangsbis = null, $titlekey = "PdfOrderTitle")
	{
		$outputlangs->loadLangs(array('main', 'orders', 'companies', 'bills'));

		$ref = $outputlangs->convToOutputCharset($object->ref);
		$brouillon = ($object->status == Commande::STATUS_DRAFT);
		if ($brouillon) {
			$ref .= ' - '.$outputlangs->transnoentities('NotValidated');
		}
		$refs = array(
			array($outputlangs->transnoentities('LmbNotreReference'), $ref, false, $brouillon),
			array($outputlangs->transnoentities('LmbDate'), dol_print_date($object->date, 'day', false, $outputlangs, true)),
			array($outputlangs->transnoentities('LmbVotreReference'), (string) $object->ref_client, true),
		);
		if (!empty($object->delivery_date)) {
			$refs[] = array($outputlangs->transnoentities('LmbDateLivraison'), dol_print_date($object->delivery_date, 'day', false, $outputlangs, true));
		}

		$dest = null;
		if ($showaddress) {
			$type = count($object->getIdContact('external', 'BILLING')) ? 'BILLING' : 'CUSTOMER';
			$dest = $this->lmbDestinataire($object, $outputlangs, $type);
		}
		$titre = ($titlekey == 'PdfOrderTitle') ? $outputlangs->transnoentities('LmbTitreCommande') : $outputlangs->transnoentities($titlekey);
		$decalage = $this->lmbEntete($pdf, $object, $showaddress, $outputlangs, $titre, $refs, $dest);
		return array('top_shift' => $decalage, 'shipp_shift' => 0);
	}

	/**
	 * Pied de page LMB
	 *
	 * @param TCPDF     $pdf          PDF
	 * @param Commande  $object       Commande
	 * @param Translate $outputlangs  Langue
	 * @param int       $hidefreetext Inutilisé (le texte libre est dans le récapitulatif)
	 * @param int       $heightforqrinvoice Inutilisé
	 * @return int
	 */
	protected function _pagefoot(&$pdf, $object, $outputlangs, $hidefreetext = 0, $heightforqrinvoice = 0)
	{
		return $this->lmbPied($pdf, $object, $outputlangs, true);
	}

	/**
	 * Récapitulatif LMB : mentions, TVA, conditions de règlement, totaux
	 *
	 * @param TCPDF     $pdf         PDF
	 * @param Commande  $object      Commande
	 * @param float     $posy        Haut de la zone
	 * @param Translate $outputlangs Langue
	 * @return float
	 */
	protected function drawInfoTable(&$pdf, $object, $posy, $outputlangs)
	{
		$yfin = $this->page_hauteur - $this->marge_basse - 8 - (getDolGlobalString('MAIN_GENERATE_DOCUMENTS_SHOW_FOOT_DETAILS') ? 6 : 0) - 1;
		$y = $this->lmbMentions($pdf, $object, $outputlangs, 'ORDER_FREE_TEXT', true, $posy + 0.5);
		$y = max($y, $posy + 2);
		if ($yfin - $y < 26) {
			$y = $yfin - 26;
		}
		$zone = $this->lmbRecap($pdf, $object, $outputlangs, $y, $yfin, $outputlangs->transnoentities('LmbConditionsReglement'), $this->lmbCompteBancaire($object));
		$this->lmbColonneConditions($pdf, $object, $outputlangs, $zone);
		return $yfin;
	}

	/**
	 * Les totaux sont dans le récapitulatif (drawInfoTable)
	 *
	 * @param TCPDF          $pdf            PDF
	 * @param Commande       $object         Commande
	 * @param float          $deja_regle     Déjà réglé
	 * @param float          $posy           Y
	 * @param Translate      $outputlangs    Langue
	 * @param Translate|null $outputlangsbis Seconde langue
	 * @return float
	 */
	protected function drawTotalTable(&$pdf, $object, $deja_regle, $posy, $outputlangs, $outputlangsbis = null)
	{
		return $posy;
	}
}
