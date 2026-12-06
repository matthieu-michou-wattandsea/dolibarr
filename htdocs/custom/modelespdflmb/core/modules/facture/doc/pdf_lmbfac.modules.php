<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    modelespdflmb/core/modules/facture/doc/pdf_lmbfac.modules.php
 * \ingroup modelespdflmb
 * \brief   Facture au style LMB, construite sur le modèle sponge.
 *
 * Repris de LMB : en-tête (logo, titre espacé, références, cadre d'adresse arrondi), colonnes Réf | Désignation |
 * Qté | PU HT | Rem. | Montant HT | TVA, récapitulatif TVA | Base | Montant | Conditions de règlement | Montant total,
 * surlignage : échéance et reste dû en orange tant que la facture n'est pas réglée, règlements reçus en vert,
 * « Facture acquittée » en vert une fois réglée.
 * Repris de Dolibarr : toute la mécanique de sponge (lignes, sauts de page, multidevise, avoirs, acomptes)
 * et le bloc bancaire standard pdf_bank() en pied de page.
 */

require_once DOL_DOCUMENT_ROOT.'/core/modules/facture/doc/pdf_sponge.modules.php';
dol_include_once('/modelespdflmb/lib/modelespdflmb.lib.php');

/**
 * Facture style LMB
 */
class pdf_lmbfac extends pdf_sponge
{
	use ModelesPdfLmbTrait;

	/**
	 * Constructeur
	 *
	 * @param DoliDB $db Base de données
	 */
	public function __construct($db)
	{
		global $langs;

		parent::__construct($db);

		$langs->load('modelespdflmb@modelespdflmb');
		$this->name = 'lmbfac';
		$this->description = $langs->trans('PDFLmbFacDescription');
		$this->corner_radius = $this->lmb_rayon;
	}

	/**
	 * Génère le PDF (mécanique de sponge, style LMB)
	 *
	 * @param Facture   $object          Facture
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
		$lignesseries = array();
		if (getDolGlobalInt('MODELESPDFLMB_SERIES_FACTURE', 1)) {
			$lignesseries = $this->lmbSeriesFacture($object);
		}
		try {
			$res = parent::write_file($object, $outputlangs, $srctemplatepath, $hidedetails, $hidedesc, 1);
		} finally {
			// les n° de série ne servent qu'au PDF : on les retire de l'objet
			foreach ($lignesseries as $i) {
				unset($object->lines[$i]->detail_batch);
			}
			$this->lmbTerminer();
		}
		return $res;
	}

	/**
	 * N° de série / lots des expéditions liées à la facture, posés sur les lignes de la facture
	 * (même produit, dans l'ordre, au plus la quantité de la ligne).
	 * lmbSeries() les affiche alors sous la désignation, comme sur le bon de livraison.
	 * Expéditions liées : directement à la facture, sinon par les commandes de la facture.
	 * Lecture seule : rien n'est écrit en base.
	 *
	 * @param Facture $object Facture
	 * @return int[]          Indices des lignes complétées
	 */
	protected function lmbSeriesFacture($object)
	{
		$id = (int) $object->id;
		if ($id <= 0 || empty($object->lines)) {
			return array();
		}

		// Expéditions liées directement à la facture
		$expeditions = array();
		$sql = "SELECT fk_source AS id FROM ".MAIN_DB_PREFIX."element_element";
		$sql .= " WHERE sourcetype = 'shipping' AND targettype = 'facture' AND fk_target = ".$id;
		$resql = $this->db->query($sql);
		if ($resql) {
			while ($obj = $this->db->fetch_object($resql)) {
				$expeditions[] = (int) $obj->id;
			}
		}
		// Sinon : expéditions des commandes liées à la facture
		if (empty($expeditions)) {
			$sql = "SELECT ee2.fk_target AS id FROM ".MAIN_DB_PREFIX."element_element AS ee1";
			$sql .= " JOIN ".MAIN_DB_PREFIX."element_element AS ee2 ON ee2.fk_source = ee1.fk_source";
			$sql .= " AND ee2.sourcetype = 'commande' AND ee2.targettype = 'shipping'";
			$sql .= " WHERE ee1.sourcetype = 'commande' AND ee1.targettype = 'facture' AND ee1.fk_target = ".$id;
			$resql = $this->db->query($sql);
			if ($resql) {
				while ($obj = $this->db->fetch_object($resql)) {
					$expeditions[] = (int) $obj->id;
				}
			}
		}
		if (empty($expeditions)) {
			return array();
		}

		// N° par produit, dans l'ordre des expéditions et des lignes.
		// Un avoir reprend les n° retournés (quantité négative), une facture les n° livrés.
		$avoir = ($object->type == Facture::TYPE_CREDIT_NOTE);
		$series = array();
		$sql = "SELECT ed.fk_product, b.batch, b.qty";
		$sql .= " FROM ".MAIN_DB_PREFIX."expeditiondet_batch AS b";
		$sql .= " JOIN ".MAIN_DB_PREFIX."expeditiondet AS ed ON ed.rowid = b.fk_expeditiondet";
		$sql .= " JOIN ".MAIN_DB_PREFIX."expedition AS e ON e.rowid = ed.fk_expedition";
		$sql .= " WHERE e.rowid IN (".implode(',', array_unique($expeditions)).") AND e.fk_statut > 0";
		$sql .= " AND b.batch IS NOT NULL AND b.batch <> ''";
		$sql .= " AND b.qty ".($avoir ? "< 0" : "> 0");
		$sql .= " ORDER BY e.date_delivery, e.rowid, ed.rang, ed.rowid, b.rowid";
		$resql = $this->db->query($sql);
		if (!$resql) {
			dol_syslog(__METHOD__.' '.$this->db->lasterror(), LOG_WARNING);
			return array();
		}
		while ($obj = $this->db->fetch_object($resql)) {
			$series[(int) $obj->fk_product][] = $obj;
		}

		// Répartition sur les lignes de la facture
		$lignes = array();
		foreach ($object->lines as $i => $ligne) {
			$fk = (int) $ligne->fk_product;
			$reste = abs((float) $ligne->qty);
			if ($fk <= 0 || $reste <= 0 || empty($series[$fk])) {
				continue;
			}
			$details = array();
			while ($reste > 0 && !empty($series[$fk])) {
				$s = array_shift($series[$fk]);
				$qte = abs((float) $s->qty);
				$detail = new stdClass();
				$detail->batch = $s->batch;
				$detail->qty = $qte;	// affichée par lmbSeries() seulement si elle diffère de 1 (lot)
				$details[] = $detail;
				$reste -= $qte;
			}
			$ligne->detail_batch = $details;
			$lignes[] = $i;
		}
		return $lignes;
	}

	/**
	 * Colonnes : celles de sponge, renommées et réordonnées comme LMB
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
	 * Titre du document selon le type de facture
	 *
	 * @param Facture   $object      Facture
	 * @param Translate $outputlangs Langue
	 * @return string
	 */
	protected function lmbTitreFacture($object, $outputlangs)
	{
		if ($object->type == Facture::TYPE_REPLACEMENT) {
			return $outputlangs->transnoentities('InvoiceReplacement');
		}
		if ($object->type == Facture::TYPE_CREDIT_NOTE) {
			return $outputlangs->transnoentities('CreditNote');
		}
		if ($object->type == Facture::TYPE_DEPOSIT) {
			return $outputlangs->transnoentities('PdfInvoiceDepositTitle');
		}
		if (!empty($object->situation_cycle_ref)) {
			return $outputlangs->transnoentities('PDFInvoiceSituation').' '.$outputlangs->transnoentities('NumberingShort').$object->situation_counter;
		}
		return $outputlangs->transnoentities('PdfInvoiceTitle');
	}

	/**
	 * En-tête LMB
	 *
	 * @param TCPDF          $pdf            PDF
	 * @param Facture        $object         Facture
	 * @param int            $showaddress    1 = première page
	 * @param Translate      $outputlangs    Langue
	 * @param Translate|null $outputlangsbis Seconde langue (inutilisée)
	 * @return array{top_shift:float,shipp_shift:float}
	 */
	protected function _pagehead(&$pdf, $object, $showaddress, $outputlangs, $outputlangsbis = null)
	{
		$outputlangs->loadLangs(array('main', 'bills', 'propal', 'companies'));

		$ref = $outputlangs->convToOutputCharset($object->ref);
		$brouillon = ($object->status == Facture::STATUS_DRAFT);
		if ($brouillon) {
			$ref .= ' - '.$outputlangs->transnoentities('NotValidated');
		}
		$refs = array(
			array($outputlangs->transnoentities('LmbNotreReference'), $ref, false, $brouillon),
			array($outputlangs->transnoentities('LmbDate'), dol_print_date($object->date, 'day', false, $outputlangs, true)),
			array($outputlangs->transnoentities('LmbVotreReference'), (string) $object->ref_customer, true),
		);
		if ($object->type == Facture::TYPE_CREDIT_NOTE && !empty($object->fk_facture_source)) {
			$source = new Facture($this->db);
			if ($source->fetch($object->fk_facture_source) > 0) {
				$refs[] = array($outputlangs->transnoentities('LmbFactureOrigine'), $source->ref);
			}
		}
		if ($object->type == Facture::TYPE_REPLACEMENT && !empty($object->fk_facture_source)) {
			$source = new Facture($this->db);
			if ($source->fetch($object->fk_facture_source) > 0) {
				$refs[] = array($outputlangs->transnoentities('LmbFactureRemplacee'), $source->ref);
			}
		}

		if ($showaddress) {
			// sponge réserve 50 mm au récapitulatif : on ne réserve que la place utile
			$this->heightforinfotot = $this->lmbHauteurInfoTable($pdf, $object, $outputlangs);
		}

		$dest = $showaddress ? $this->lmbDestinataire($object, $outputlangs, 'BILLING') : null;
		$decalage = $this->lmbEntete($pdf, $object, $showaddress, $outputlangs, $this->lmbTitreFacture($object, $outputlangs), $refs, $dest);

		return array('top_shift' => $decalage, 'shipp_shift' => 0);
	}

	/**
	 * Pied de page LMB
	 *
	 * @param TCPDF     $pdf                PDF
	 * @param Facture   $object             Facture
	 * @param Translate $outputlangs        Langue
	 * @param int       $hidefreetext       Inutilisé (le texte libre est dans le récapitulatif)
	 * @param int       $heightforqrinvoice Inutilisé
	 * @return int
	 */
	protected function _pagefoot(&$pdf, $object, $outputlangs, $hidefreetext = 0, $heightforqrinvoice = 0)
	{
		return $this->lmbPied($pdf, $object, $outputlangs, true);
	}

	/**
	 * Récapitulatif LMB (dernière page) : mentions, TVA, conditions et règlements, totaux.
	 *
	 * @param TCPDF          $pdf            PDF
	 * @param Facture        $object         Facture
	 * @param float          $posy           Haut de la zone
	 * @param Translate      $outputlangs    Langue
	 * @param Translate|null $outputlangsbis Seconde langue (inutilisée)
	 * @return float
	 */
	protected function drawInfoTable(&$pdf, $object, $posy, $outputlangs, $outputlangsbis)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$yfin = $this->page_hauteur - $this->heightforfooter - 1;

		$y = $this->lmbMentions($pdf, $object, $outputlangs, 'INVOICE_FREE_TEXT', true, $posy + 0.5);
		$y = max($y, $posy + 2);
		$hrecap = $this->lmbHauteurRecap($object);
		if ($yfin - $y < $hrecap) {
			$y = $yfin - $hrecap;
		}

		$avoir = ($object->type == Facture::TYPE_CREDIT_NOTE);
		// Coordonnées bancaires seulement s'il reste à payer : ni avoir, ni facture acquittée ou abandonnée
		$compte = ($avoir || $object->status == Facture::STATUS_ABANDONED || $this->lmbAcquittee($object)) ? null : $this->lmbCompteBancaire($object);
		$zone = $this->lmbRecap($pdf, $object, $outputlangs, $y, $yfin, $outputlangs->transnoentities('LmbConditionsReglement'), $compte);
		$this->lmbReglements($pdf, $object, $outputlangs, $zone, $avoir);

		$pdf->SetFont('', '', $default_font_size - 1);
		return $yfin;
	}

	/**
	 * Nombre de règlements affichés en entier dans le récapitulatif (au-delà, les plus anciens sont résumés)
	 */
	const LMB_REGLEMENTS_MAX = 6;

	/**
	 * Hauteur du récapitulatif : la plus grande du bloc des totaux et du cadre des règlements
	 * (en-tête, échéance, « Règlements reçus », un règlement par ligne, reste dû ou acquittée)
	 *
	 * @param Facture $object Facture
	 * @return float
	 */
	protected function lmbHauteurRecap($object)
	{
		$nb = 0;
		if ($this->lmb_detail_reglements) {
			$nb = count($object->getListOfPayments('', $this->lmbEnDevise($object) ? 1 : 0, 0));
		}
		$nb = min(max(1, $nb), self::LMB_REGLEMENTS_MAX);
		$avoir = ($object->type == Facture::TYPE_CREDIT_NOTE);
		$gauche = 5 + 1 + ($avoir ? 0 : 4.2) + 1 + 4 + 4.2 * $nb + 0.5 + 6;
		return max(26, $gauche, $this->lmbHauteurTotaux($object));
	}

	/**
	 * Place à réserver sous le tableau de la dernière page : mentions puis récapitulatif
	 *
	 * @param TCPDF     $pdf         PDF
	 * @param Facture   $object      Facture
	 * @param Translate $outputlangs Langue
	 * @return float
	 */
	protected function lmbHauteurInfoTable(&$pdf, $object, $outputlangs)
	{
		$mentions = $this->lmbMentions($pdf, $object, $outputlangs, 'INVOICE_FREE_TEXT', true, null);
		return max($mentions + 0.5, 2) + $this->lmbHauteurRecap($object) + 2;
	}

	/**
	 * Facture acquittée : classée payée, ou validée sans reste à payer (pas une facture abandonnée)
	 *
	 * @param Facture $object Facture
	 * @return bool
	 */
	protected function lmbAcquittee($object)
	{
		if ($object->status == Facture::STATUS_ABANDONED) {
			return false;
		}
		if ($object->status == Facture::STATUS_CLOSED || !empty($object->paye)) {
			return true;
		}
		return $object->status == Facture::STATUS_VALIDATED && round((float) $object->getRemainToPay($this->lmbEnDevise($object) ? 1 : 0), 2) == 0;
	}

	/**
	 * Colonne du milieu : échéance, règlements reçus, reste dû ou « Facture acquittée ».
	 *
	 * Surlignage repris des gabarits LMB de l'utilisateur (FAC_pied.html) :
	 * - échéance (date, mode, montant) en orange tant que la facture n'est pas acquittée ;
	 * - chaque règlement reçu en vert ;
	 * - en bas : « Restant dû : montant » en orange, ou « Facture acquittée » en vert.
	 *
	 * @param TCPDF                                         $pdf         PDF
	 * @param Facture                                       $object      Facture
	 * @param Translate                                     $outputlangs Langue
	 * @param array{x:float,w:float,y:float,yfin:float}     $zone        Zone de la colonne
	 * @param bool                                          $avoir       Avoir
	 * @return void
	 */
	protected function lmbReglements(&$pdf, $object, $outputlangs, $zone, $avoir)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$devise = $this->lmbDevise($object);
		$endevise = $this->lmbEnDevise($object);
		$x = $zone['x'];
		$w = $zone['w'];
		$hstatut = 6;
		$ystatut = $zone['yfin'] - $hstatut;

		$reste = (float) $object->getRemainToPay($endevise ? 1 : 0);
		$abandonnee = ($object->status == Facture::STATUS_ABANDONED);
		$acquittee = $this->lmbAcquittee($object);
		$apayer = !$acquittee && !$abandonnee;
		$total_ttc = (float) ($endevise ? $object->multicurrency_total_ttc : $object->total_ttc);

		$pdf->SetFont('', '', $default_font_size - 2.5);
		$pdf->SetTextColor(0, 0, 0);
		$y = $zone['y'] + 1;

		// Échéance (pas pour un avoir)
		if (!$avoir) {
			$cond = '100%';
			if (!empty($object->cond_reglement_code)) {
				$tradcond = $outputlangs->transnoentities('PaymentConditionShort'.$object->cond_reglement_code);
				if ($tradcond == 'PaymentConditionShort'.$object->cond_reglement_code) {
					$tradcond = $object->cond_reglement_doc ? $object->cond_reglement_doc : $object->cond_reglement_label;
				}
				$cond = str_replace('\n', ' ', (string) $tradcond);
			}
			$mode = $this->lmbModeReglement($pdf, $outputlangs, (string) $object->mode_reglement_code, $w);
			$y = $this->lmbLigneEcheance($pdf, $x, $y, $w, array(
				$cond,
				dol_print_date($object->date_lim_reglement, 'day', false, $outputlangs, true),
				$mode,
				$this->lmbPrix($total_ttc, $outputlangs, $devise),
			), $apayer ? $this->lmb_orange : null);
		}

		// Règlements reçus (et avoirs / acomptes imputés)
		$pdf->line($x, $y + 0.3, $x + $w, $y + 0.3);
		$y += 1;
		$pdf->SetXY($x + 1, $y);
		$pdf->Cell($w - 2, 3.6, $outputlangs->transnoentities($avoir ? 'LmbRemboursements' : 'LmbReglementsRecus'), 0, 0, 'L');
		$y += 4;

		$reglements = !$this->lmb_detail_reglements ? array() : $object->getListOfPayments('', $endevise ? 1 : 0, 0);
		$place = max(0, (int) floor(($ystatut - 0.5 - $y) / 4.2));
		$masques = array();
		if (count($reglements) > $place && $place > 0) {
			// Trop de règlements pour la place : les plus anciens sont résumés en une ligne
			$masques = array_slice($reglements, 0, count($reglements) - $place + 1);
			$reglements = array_slice($reglements, count($reglements) - $place + 1);
		}
		if (count($masques)) {
			$somme = 0;
			foreach ($masques as $r) {
				$somme += (float) $r['amount'];
			}
			$y = $this->lmbLigneEcheance($pdf, $x, $y, $w, array($outputlangs->transnoentities('LmbAutresReglements', count($masques)), '', '', $this->lmbPrix($somme, $outputlangs, $devise)), $this->lmb_vert, $this->lmb_vert);
		}
		foreach ($reglements as $r) {
			if ($y + 3.6 > $ystatut) {
				break;
			}
			$date = is_numeric($r['date']) ? (int) $r['date'] : $this->db->jdate($r['date']);
			if ($r['typeline'] == 'discount') {
				$lib = $outputlangs->transnoentities('LmbAvoir');
				if ($r['type'] == '(DEPOSIT)') {
					$lib = $outputlangs->transnoentities('LmbAcompte');
				} elseif ($r['type'] == '(EXCESS RECEIVED)') {
					$lib = $outputlangs->transnoentities('LmbTropPercu');
				}
				$mode = $r['ref'];
			} else {
				$lib = $outputlangs->transnoentities('LmbReglement');
				$mode = $this->lmbModeReglement($pdf, $outputlangs, (string) $r['type'], $w);
			}
			$y = $this->lmbLigneEcheance($pdf, $x, $y, $w, array($lib, dol_print_date($date, 'day', false, $outputlangs, true), $mode, $this->lmbPrix($r['amount'], $outputlangs, $devise)), $this->lmb_vert, $this->lmb_vert);
		}

		// Bas de colonne : reste dû (orange) ou facture acquittée (vert)
		$pdf->line($x, $ystatut, $x + $w, $ystatut);
		$pdf->SetFont('', 'B', $default_font_size - 0.5);
		if ($apayer) {
			$pdf->SetFillColor($this->lmb_orange[0], $this->lmb_orange[1], $this->lmb_orange[2]);
			$pdf->Rect($x + 0.3, $ystatut + 0.3, $w - 0.6, $hstatut - 0.6, 'F');
			$pdf->SetXY($x + 0.3, $ystatut + 0.3);
			$pdf->Cell($w / 2, $hstatut - 0.6, ' '.$outputlangs->transnoentities($avoir ? 'LmbResteARembourser' : 'LmbRestantDu'), 0, 0, 'L');
			$pdf->Cell($w / 2 - 0.6, $hstatut - 0.6, $this->lmbPrix($reste, $outputlangs, $devise).' ', 0, 0, 'R');
		} elseif ($acquittee) {
			$texte = $outputlangs->transnoentities($avoir ? 'LmbAvoirSolde' : 'LmbFactureAcquittee');
			$wtexte = $pdf->GetStringWidth($texte) + 4;
			$pdf->SetFillColor($this->lmb_vert[0], $this->lmb_vert[1], $this->lmb_vert[2]);
			$pdf->SetXY($x + $w - $wtexte - 0.3, $ystatut + 0.3);
			$pdf->Cell($wtexte, $hstatut - 0.6, $texte, 0, 0, 'C', true);
		} else {
			$pdf->SetTextColor(110, 110, 110);
			$pdf->SetXY($x + 1, $ystatut + 0.3);
			$pdf->Cell($w - 2, $hstatut - 0.6, $outputlangs->transnoentities('LmbFactureAbandonnee'), 0, 0, 'R');
			$pdf->SetTextColor(0, 0, 0);
		}
	}

	/**
	 * Les totaux sont dans le récapitulatif (drawInfoTable)
	 *
	 * @param TCPDF          $pdf            PDF
	 * @param Facture        $object         Facture
	 * @param float          $deja_regle     Déjà réglé
	 * @param float          $posy           Y
	 * @param Translate      $outputlangs    Langue
	 * @param Translate|null $outputlangsbis Seconde langue
	 * @return float
	 */
	protected function drawTotalTable(&$pdf, $object, $deja_regle, $posy, $outputlangs, $outputlangsbis)
	{
		return $posy;
	}

	/**
	 * Les règlements sont dans le récapitulatif (drawInfoTable)
	 *
	 * @param TCPDF     $pdf         PDF
	 * @param Facture   $object      Facture
	 * @param float     $posy        Y
	 * @param Translate $outputlangs Langue
	 * @return float
	 */
	public function drawPaymentsTable(&$pdf, $object, $posy, $outputlangs)
	{
		return $posy;
	}
}
