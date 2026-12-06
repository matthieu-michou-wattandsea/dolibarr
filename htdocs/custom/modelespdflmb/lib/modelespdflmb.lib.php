<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    modelespdflmb/lib/modelespdflmb.lib.php
 * \ingroup modelespdflmb
 * \brief   Style commun des modèles PDF « LMB » : en-tête (logo, titre, cadre d'adresse arrondi),
 *          tableau des lignes (colonne Réf, lignes de commentaire), récapitulatif TVA / totaux,
 *          pied de page (bloc bancaire pdf_bank() de Dolibarr + mentions de la société).
 *
 * Utilisé par les modèles qui héritent des modèles standard (sponge, cyan, eratosthene, espadon) :
 * toute la mécanique des lignes et des sauts de page reste celle de Dolibarr.
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/compta/bank/class/account.class.php';

/**
 * Style LMB commun aux modèles du module
 */
trait ModelesPdfLmbTrait
{
	/** @var array<string,array{0:bool,1:mixed}> Constantes forcées en mémoire le temps d'une génération */
	protected $lmb_const_sauvees = array();

	/** @var string Réf de la ligne en cours (colonne Réf) */
	protected $lmb_ref_ligne = '';

	/** @var bool La ligne en cours est une ligne de commentaire (pas de quantité ni de prix) */
	protected $lmb_ligne_info = false;

	/** @var Account|null|false Compte bancaire affiché en pied (false = pas encore cherché) */
	protected $lmb_compte = false;

	/** @var string Texte « Contact : … » affiché au-dessus du tableau de la première page */
	protected $lmb_texte_contact = '';

	/** @var bool Lister les règlements dans le récapitulatif (INVOICE_NO_PAYMENT_DETAILS non activé) */
	protected $lmb_detail_reglements = true;

	/** @var bool Nombre de pages inconnu quand le cadre est dessiné (espadon) : alias TCPDF */
	protected $lmb_alias_pages = false;

	/** @var int Numéro de la première page du document */
	protected $lmb_premiere_page = 1;

	/** @var int[] Couleurs reprises des gabarits LMB */
	protected $lmb_orange = array(249, 204, 98);	// #F9CC62 : reste à payer
	/** @var int[] */
	protected $lmb_vert = array(128, 199, 108);		// #80C76C : payé
	/** @var int[] */
	protected $lmb_trait = array(60, 60, 60);		// cadres des tableaux
	/** @var int[] */
	protected $lmb_gris_adresse = array(170, 170, 170);	// cadre d'adresse
	/** @var float */
	protected $lmb_rayon = 0.8;			// rayon des cadres des tableaux
	/** @var float */
	protected $lmb_rayon_adresse = 0.8;	// rayon du cadre d'adresse

	/**
	 * Pays traités en français quand la langue est choisie automatiquement
	 *
	 * @return string[]
	 */
	protected function lmbPaysFrancophones()
	{
		return array('FR', 'BE', 'CH', 'LU', 'MC', 'GP', 'MQ', 'GF', 'RE', 'YT', 'PM', 'NC', 'PF', 'WF', 'BL', 'MF', 'TF');
	}

	/**
	 * Prépare une génération : langue, constantes forcées en mémoire, objet courant.
	 * À appeler au début de write_file(), avec lmbTerminer() à la fin.
	 *
	 * @param CommonObject $object      Objet
	 * @param Translate    $outputlangs Langue demandée
	 * @param bool         $librerecap  Le texte libre est affiché dans le récapitulatif (pas de place réservée en pied)
	 * @return Translate                Langue retenue
	 */
	protected function lmbPreparer($object, $outputlangs, $librerecap = true)
	{
		global $langs;

		if (!is_object($outputlangs)) {
			$outputlangs = $langs;
		}
		if (empty($object->thirdparty) && method_exists($object, 'fetch_thirdparty')) {
			$object->fetch_thirdparty();
		}
		$outputlangs = $this->lmbLangue($object, $outputlangs);
		$outputlangs->loadLangs(array('main', 'bills', 'companies', 'banks', 'dict', 'propal', 'orders', 'sendings', 'products', 'modelespdflmb@modelespdflmb'));

		$this->lmb_compte = false;
		$this->lmb_texte_contact = '';
		$this->lmb_ref_ligne = '';
		$this->lmb_ligne_info = false;

		// Réglages valables le temps de cette génération seulement (jamais enregistrés en base)
		$this->lmb_detail_reglements = !getDolGlobalString('INVOICE_NO_PAYMENT_DETAILS');
		if ($librerecap) {
			$this->lmbForcerConst(array('MAIN_PDF_FREETEXT_HEIGHT' => 0));	// le texte libre est dans le récapitulatif
		}
		$this->lmbForcerConst(array(
			'MAIN_PDF_DASH_BETWEEN_LINES' => 0,				// pas de pointillés entre les lignes, comme LMB
			'INVOICE_NO_PAYMENT_DETAILS' => 1,				// hauteur du récapitulatif fixe (les règlements y sont listés)
			'PDF_BOLD_PRODUCT_LABEL' => 1,					// libellé en gras, description en dessous, comme LMB
			'MAIN_PDF_ENABLE_COL_HEAD_TITLE_REPEAT' => 1,	// titres des colonnes répétés à chaque page
			'MAIN_TVAINTRA_NOT_IN_ADDRESS' => 1,			// le n° de TVA est écrit à part, en bas du cadre d'adresse
			'PDF_BANK_HIDE_NUMBER_SHOW_ONLY_BICIBAN' => 1,	// pied de page : IBAN et BIC seulement, sans le tableau RIB
		));

		return $outputlangs;
	}

	/**
	 * Fin de génération : remet les constantes forcées
	 *
	 * @return void
	 */
	protected function lmbTerminer()
	{
		global $conf;
		foreach ($this->lmb_const_sauvees as $nom => $sauve) {
			if ($sauve[0]) {
				$conf->global->$nom = $sauve[1];
			} else {
				unset($conf->global->$nom);
			}
		}
		$this->lmb_const_sauvees = array();
	}

	/**
	 * Force des constantes en mémoire (pas en base)
	 *
	 * @param array<string,mixed> $valeurs Constantes
	 * @return void
	 */
	protected function lmbForcerConst($valeurs)
	{
		global $conf;
		foreach ($valeurs as $nom => $valeur) {
			if (!array_key_exists($nom, $this->lmb_const_sauvees)) {
				$this->lmb_const_sauvees[$nom] = array(isset($conf->global->$nom), isset($conf->global->$nom) ? $conf->global->$nom : null);
			}
			$conf->global->$nom = $valeur;
		}
	}

	/**
	 * Langue du document : comme LMB, français pour les pays francophones et anglais pour les autres.
	 * Ne s'applique que si la langue demandée est le français ou l'anglais (MODELESPDFLMB_LANGUE_AUTO = 0 pour désactiver).
	 *
	 * @param CommonObject $object      Objet
	 * @param Translate    $outputlangs Langue demandée
	 * @return Translate
	 */
	protected function lmbLangue($object, $outputlangs)
	{
		global $conf;

		if (!getDolGlobalInt('MODELESPDFLMB_LANGUE_AUTO', 1) || empty($object->thirdparty) || empty($object->thirdparty->country_code)) {
			return $outputlangs;
		}
		$actuelle = (string) $outputlangs->defaultlang;
		if (!preg_match('/^(fr|en)_/', $actuelle)) {
			return $outputlangs;
		}
		// en_GB plutôt que en_US : dates jj/mm/aaaa comme LMB
		$voulue = in_array($object->thirdparty->country_code, $this->lmbPaysFrancophones()) ? 'fr_FR' : 'en_GB';
		if (substr($actuelle, 0, 2) == substr($voulue, 0, 2)) {
			return $outputlangs;
		}
		$nouvelle = new Translate('', $conf);
		$nouvelle->setDefaultLang($voulue);
		return $nouvelle;
	}

	/**
	 * Le document est-il affiché dans sa devise (multidevise) ?
	 *
	 * @param CommonObject $object Objet
	 * @return bool
	 */
	protected function lmbEnDevise($object)
	{
		return isModEnabled('multicurrency') && !empty($object->multicurrency_tx) && $object->multicurrency_tx != 1;
	}

	/**
	 * Devise des montants affichés
	 *
	 * @param CommonObject $object Objet
	 * @return string
	 */
	protected function lmbDevise($object)
	{
		global $conf;
		if ($this->lmbEnDevise($object) && !empty($object->multicurrency_code)) {
			return $object->multicurrency_code;
		}
		return $conf->currency;
	}

	/**
	 * Montant formaté avec sa devise
	 *
	 * @param float     $montant     Montant
	 * @param Translate $outputlangs Langue
	 * @param string    $devise      Code devise
	 * @return string
	 */
	protected function lmbPrix($montant, $outputlangs, $devise)
	{
		return price((float) $montant, 0, $outputlangs, 0, -1, 2, $devise);
	}

	/**
	 * Texte d'une traduction avec retours à la ligne
	 *
	 * @param Translate $outputlangs Langue
	 * @param string    $cle         Clé
	 * @return string
	 */
	protected function lmbTrans($outputlangs, $cle)
	{
		return str_replace('\n', "\n", $outputlangs->transnoentities($cle));
	}

	// ------------------------------------------------------------------
	// En-tête
	// ------------------------------------------------------------------

	/**
	 * Logo de la société (configuration Dolibarr). À défaut, nom et adresse de l'émetteur.
	 *
	 * @param TCPDF        $pdf         PDF
	 * @param CommonObject $object      Objet
	 * @param Translate    $outputlangs Langue
	 * @param float        $x           X
	 * @param float        $y           Y
	 * @param float        $wmax        Largeur maximale
	 * @param float        $hmax        Hauteur maximale
	 * @return float                    Y sous le logo
	 */
	protected function lmbLogo(&$pdf, $object, $outputlangs, $x, $y, $wmax, $hmax)
	{
		global $conf;

		$logodir = $conf->mycompany->dir_output;
		if (!empty($conf->mycompany->multidir_output[$object->entity ?? $conf->entity])) {
			$logodir = $conf->mycompany->multidir_output[$object->entity ?? $conf->entity];
		}
		$logo = '';
		if (!empty($this->emetteur->logo)) {
			$logo = $logodir.'/logos/'.$this->emetteur->logo;
		}
		if ($logo && is_readable($logo) && preg_match('/\.(png|jpe?g|gif)$/i', $logo)) {
			$w = $wmax;
			$h = $hmax;
			$taille = @getimagesize($logo);
			if ($taille && $taille[0] > 0) {
				$ratio = $taille[1] / $taille[0];
				$h = $w * $ratio;
				if ($h > $hmax) {
					$h = $hmax;
					$w = $h / $ratio;
				}
			}
			$pdf->Image($logo, $x, $y, $w, $h);
			return $y + $h;
		}

		// Pas de logo lisible : nom et adresse de l'émetteur
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetXY($x, $y);
		$pdf->SetFont('', 'B', $default_font_size + 4);
		$pdf->MultiCell($wmax, 6, $outputlangs->convToOutputCharset($this->emetteur->name), 0, 'L');
		$pdf->SetFont('', '', $default_font_size - 1);
		$pdf->SetX($x);
		$pdf->MultiCell($wmax, 3.5, pdf_build_address($outputlangs, $this->emetteur, null, '', 0, 'source', $object), 0, 'L');
		return $pdf->GetY();
	}

	/**
	 * Titre du document en grandes capitales espacées (« FACTURE », « INVOICE »…)
	 *
	 * @param TCPDF  $pdf   PDF
	 * @param string $titre Titre
	 * @param float  $x     X
	 * @param float  $y     Y
	 * @param float  $w     Largeur disponible
	 * @return float        Y sous le titre
	 */
	protected function lmbTitre(&$pdf, $titre, $x, $y, $w)
	{
		$titre = dol_strtoupper($titre);
		$famille = $pdf->getFontFamily();
		$police = $this->lmbPoliceTitre($pdf);
		$taille = 30;
		$espace = 1.2;
		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetFont($police[0], $police[1], $taille);
		$pdf->setFontSpacing($espace);
		while ($taille > 14 && ($pdf->GetStringWidth($titre) + $espace * dol_strlen($titre)) > $w) {
			$taille--;
			$espace = max(0.3, $espace - 0.1);
			$pdf->SetFont($police[0], $police[1], $taille);
			$pdf->setFontSpacing($espace);
		}
		$pdf->SetXY($x - 0.6, $y);
		$pdf->Cell($w, 11, $titre, 0, 0, 'L');
		$pdf->setFontSpacing(0);
		$pdf->SetFont($famille, '', 10);
		return $y + 13;
	}

	/**
	 * Police des titres : Raleway Light (SIL OFL 1.1, fonts/ralewaylight.ttf).
	 * Le module ne livre que la TTF d'origine ; les fichiers TCPDF sont générés à la première
	 * utilisation dans DOL_DATA_ROOT/modelespdflmb/fonts/. En cas d'échec, police du PDF en gras.
	 *
	 * @param TCPDF $pdf PDF
	 * @return array{0:string,1:string} [famille, style]
	 */
	protected function lmbPoliceTitre(&$pdf)
	{
		$nom = 'ralewaylight';
		$ttf = dirname(__DIR__).'/fonts/'.$nom.'.ttf';
		$dir = DOL_DATA_ROOT.'/modelespdflmb/fonts/';
		if (!is_readable($ttf)) {
			return array('', 'B');
		}
		if (!is_readable($dir.$nom.'.php') || filemtime($dir.$nom.'.php') < filemtime($ttf)) {
			if (dol_mkdir($dir) < 0 || TCPDF_FONTS::addTTFfont($ttf, 'TrueTypeUnicode', '', 32, $dir) !== $nom) {
				dol_syslog(__METHOD__.' conversion de la police '.$ttf.' impossible', LOG_WARNING);
				return array('', 'B');
			}
		}
		$pdf->AddFont($nom, '', $dir.$nom.'.php');
		return array($nom, '');
	}

	/**
	 * Références sous le titre (« Notre référence : … »). La référence client est surlignée en orange.
	 *
	 * @param TCPDF     $pdf         PDF
	 * @param array<int,array{0:string,1:string,2?:bool,3?:bool}> $refs [libellé, valeur, surligner, rouge]
	 * @param float     $x           X
	 * @param float     $y           Y
	 * @param float     $w           Largeur disponible
	 * @param Translate $outputlangs Langue
	 * @return float                 Y sous les références
	 */
	protected function lmbRefs(&$pdf, $refs, $x, $y, $w, $outputlangs)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$pdf->SetFont('', '', $default_font_size - 2);
		$pdf->SetTextColor(0, 0, 0);
		$wl = 0;
		foreach ($refs as $r) {
			$wl = max($wl, $pdf->GetStringWidth($r[0]));
		}
		$wl += 1.5;
		foreach ($refs as $r) {
			$valeur = $outputlangs->convToOutputCharset((string) $r[1]);
			$wv = $w - $wl - 3;
			$pdf->SetXY($x, $y);
			$pdf->Cell($wl, 3.6, $r[0], 0, 0, 'L');
			$pdf->Cell(3, 3.6, ':', 0, 0, 'L');
			if (!empty($r[3])) {
				$pdf->SetTextColor(128, 0, 0);
			}
			if (!empty($r[2]) && $valeur !== '') {
				$valeur = pdf_truncate_text($pdf, $valeur, $wv - 2);
				$pdf->SetFillColor($this->lmb_orange[0], $this->lmb_orange[1], $this->lmb_orange[2]);
				$pdf->Cell(min($wv, $pdf->GetStringWidth($valeur) + 2), 3.6, $valeur, 0, 0, 'L', true);
			} else {
				$pdf->Cell($wv, 3.6, $valeur, 0, 0, 'L');
			}
			$pdf->SetTextColor(0, 0, 0);
			$y += 3.8;
		}
		return $y;
	}

	/**
	 * Destinataire : nom, adresse (sans le n° de TVA), n° de TVA et contact utilisé.
	 * Même logique que les modèles standard : contact externe du type demandé s'il existe.
	 *
	 * @param CommonObject $object      Objet
	 * @param Translate    $outputlangs Langue
	 * @param string       $typecontact Code du contact externe (BILLING, CUSTOMER, SHIPPING)
	 * @param string       $mode        Mode de pdf_build_address (target, targetshipping…)
	 * @param CommonObject|null $porteur Objet qui porte les contacts (commande d'origine d'une expédition), sinon $object
	 * @return array{0:string,1:string,2:string}
	 */
	protected function lmbDestinataire($object, $outputlangs, $typecontact = 'BILLING', $mode = 'target', $porteur = null)
	{
		global $conf;

		$usecontact = false;
		$arrayidcontact = is_object($porteur) ? $porteur->getIdContact('external', $typecontact) : $object->getIdContact('external', $typecontact);
		if (count($arrayidcontact) > 0) {
			$usecontact = true;
			$object->fetch_contact($arrayidcontact[0]);
		}

		if ($usecontact && ($object->contact->socid != $object->thirdparty->id && (!isset($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT) || getDolGlobalString('MAIN_USE_COMPANY_NAME_OF_CONTACT')))) {
			$tiers = $object->contact;
		} else {
			$tiers = $object->thirdparty;
		}
		$nom = is_object($tiers) ? pdfBuildThirdpartyName($tiers, $outputlangs) : '';
		$adresse = pdf_build_address($outputlangs, $this->emetteur, $object->thirdparty, ($usecontact ? $object->contact : ''), ($usecontact ? 1 : 0), $mode, $object);

		// Ligne « Contact : Prénom NOM (tél.) » au-dessus du tableau, si le contact n'est pas la société elle-même
		$this->lmb_texte_contact = '';
		if ($usecontact && is_object($object->contact)) {
			$nomcontact = trim($object->contact->getFullName($outputlangs));
			if ($nomcontact !== '' && dol_strtoupper($nomcontact) != dol_strtoupper((string) $object->thirdparty->name)) {
				$tels = array();
				foreach (array('phone_pro', 'phone_mobile') as $champ) {
					if (!empty($object->contact->$champ)) {
						$tels[] = $object->contact->$champ;
					}
				}
				$this->lmb_texte_contact = $outputlangs->transnoentities('LmbContact').' : '.$nomcontact.(count($tels) ? ' ('.implode(' / ', $tels).')' : '');
			}
		}

		return array($nom, $adresse, (string) $object->thirdparty->tva_intra);
	}

	/**
	 * Cadre d'adresse à coins arrondis (gris clair, comme LMB)
	 *
	 * @param TCPDF     $pdf         PDF
	 * @param Translate $outputlangs Langue
	 * @param float     $x           X
	 * @param float     $y           Y
	 * @param float     $w           Largeur
	 * @param float     $h           Hauteur
	 * @param string    $nom         Nom du destinataire
	 * @param string    $adresse     Adresse
	 * @param string    $tva         N° de TVA ('' = pas de ligne TVA)
	 * @return void
	 */
	protected function lmbCadreAdresse(&$pdf, $outputlangs, $x, $y, $w, $h, $nom, $adresse, $tva)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);

		$pdf->SetDrawColor($this->lmb_gris_adresse[0], $this->lmb_gris_adresse[1], $this->lmb_gris_adresse[2]);
		$pdf->SetLineWidth(0.25);
		$pdf->RoundedRect($x, $y, $w, $h, $this->lmb_rayon_adresse, '1111', 'D');
		$pdf->SetLineWidth(0.2);

		// Le nom n'est pas répété s'il ouvre déjà l'adresse (contact de facturation au nom de la société)
		$lignes = explode("\n", (string) $adresse);
		if (count($lignes) && dol_strtoupper(trim($lignes[0])) == dol_strtoupper(trim(dol_string_nohtmltag($nom)))) {
			array_shift($lignes);
			$adresse = implode("\n", $lignes);
		}

		// Taille de police réduite si l'adresse est longue, pour rester dans le cadre
		$hvat = ($tva !== '') ? 5 : 0;
		$taille = $default_font_size;
		for (; $taille > $default_font_size - 3; $taille -= 0.5) {
			$pdf->SetFont('', 'B', $taille);
			$hnom = $pdf->getStringHeight($w - 8, $nom);
			$pdf->SetFont('', 'B', $taille - 1);
			$hadr = $pdf->getStringHeight($w - 8, $adresse);
			if (6 + $hnom + $hadr + $hvat <= $h) {
				break;
			}
		}
		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetXY($x + 4, $y + 3.5);
		$pdf->SetFont('', 'B', $taille);
		$pdf->MultiCell($w - 8, 4, $nom, 0, 'L');
		$pdf->SetFont('', 'B', $taille - 1);
		$pdf->SetX($x + 4);
		$pdf->MultiCell($w - 8, 3.6, $adresse, 0, 'L');

		if ($tva !== '') {
			$pdf->SetFont('', 'B', $taille - 1.5);
			$pdf->SetXY($x + 4, max($pdf->GetY() + 1, $y + $h - 6.5));
			$pdf->MultiCell($w - 8, 4, $outputlangs->transnoentities('LmbNumTva').' : '.$outputlangs->convToOutputCharset($tva), 0, 'L');
		}
	}

	/**
	 * En-tête complet : logo à gauche ; titre, références et cadre d'adresse à droite.
	 * Sur les pages suivantes ($showaddress = 0), logo réduit, titre et références seulement.
	 *
	 * @param TCPDF        $pdf         PDF
	 * @param CommonObject $object      Objet
	 * @param int          $showaddress 1 = première page
	 * @param Translate    $outputlangs Langue
	 * @param string       $titre       Titre
	 * @param array<int,array{0:string,1:string,2?:bool,3?:bool}> $refs Références
	 * @param array{0:string,1:string,2:string}|null $dest Destinataire (lmbDestinataire)
	 * @return float                    Décalage vers le bas si l'en-tête déborde (0 en général)
	 */
	protected function lmbEntete(&$pdf, $object, $showaddress, $outputlangs, $titre, $refs, $dest)
	{
		pdf_pagehead($pdf, $outputlangs, $this->page_hauteur);

		$xdroite = 110;
		$wdroite = $this->page_largeur - $this->marge_droite - $xdroite;

		if ($showaddress) {
			$this->lmb_premiere_page = $pdf->getPage();
			$this->lmbLogo($pdf, $object, $outputlangs, $this->marge_gauche, $this->marge_haute - 2, 80, 34);
		} else {
			$this->lmbLogo($pdf, $object, $outputlangs, $this->marge_gauche, $this->marge_haute - 2, 60, 22);
			$refs = array_slice($refs, 0, 2);
		}

		$y = $this->lmbTitre($pdf, $titre, $xdroite, $this->marge_haute - 2, $wdroite);
		$y = $this->lmbRefs($pdf, $refs, $xdroite + 1, $y, $wdroite, $outputlangs);

		// Les modèles Dolibarr placent le tableau à marge_haute + 80 (+ 32 sur les pages suivantes) :
		// on le remonte de 6 mm, à 9 mm sous le cadre d'adresse, sauf si l'en-tête est plus haut.
		$decalage = -6;
		if ($showaddress && is_array($dest)) {
			$yadresse = max($y + 2, $this->marge_haute + 27);
			$hadresse = 38;
			$this->lmbCadreAdresse($pdf, $outputlangs, $xdroite, $yadresse, $wdroite, $hadresse, $dest[0], $dest[1], $dest[2]);
			$decalage = max(-6, $yadresse + $hadresse + 9 - ($this->marge_haute + 80));
		}

		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetDrawColor($this->lmb_trait[0], $this->lmb_trait[1], $this->lmb_trait[2]);
		return $decalage;
	}

	// ------------------------------------------------------------------
	// Tableau des lignes
	// ------------------------------------------------------------------

	/**
	 * Colonnes à la LMB : Réf | Désignation | Qté | PU HT | Rem. | Montant HT | TVA.
	 * La colonne « position » de Dolibarr sert de colonne Réf. À appeler après parent::defineColumnField().
	 *
	 * @return void
	 */
	protected function lmbColonnes()
	{
		$titres = array(
			'position' => array('LmbColRef', 'L'),
			'desc' => array('LmbColDesignation', 'L'),
			'qty' => array('LmbColQte', 'C'),
			'subprice' => array('LmbColPuHt', 'R'),
			'discount' => array('LmbColRem', 'C'),
			'totalexcltax' => array('LmbColMontantHt', 'R'),
			'vat' => array('LmbColTva', 'C'),
		);
		foreach ($titres as $col => $t) {
			if (isset($this->cols[$col])) {
				$this->cols[$col]['title']['textkey'] = $t[0];
				$this->cols[$col]['title']['label'] = '';
				$this->cols[$col]['title']['align'] = $t[1];
				if ($t[1] == 'R') {
					// Un peu d'air entre le texte et le trait de colonne
					$this->cols[$col]['title']['padding'] = array(0.5, 1.2, 0.5, 0.5);
					$this->cols[$col]['content']['padding'] = array(1, 1.2, 1, 0.5);
				}
			}
		}

		$this->cols['position']['status'] = true;
		$this->cols['position']['width'] = 26;
		$this->cols['position']['content'] = array('align' => 'L', 'padding' => array(1.0, 0.5, 1.0, 1.0));
		$this->cols['position']['title']['padding'] = array(0.5, 0.5, 0.5, 1.0);
		$this->cols['desc']['border-left'] = true;
		$this->cols['desc']['title']['padding'] = array(0.5, 0.5, 0.5, 1.0);

		// Ordre LMB
		$rangs = array('qty' => 30, 'subprice' => 40, 'discount' => 50, 'totalexcltax' => 1075, 'totalincltax' => 2085, 'vat' => 3000);
		foreach ($rangs as $col => $rang) {
			if (isset($this->cols[$col])) {
				$this->cols[$col]['rank'] = $rang;
			}
		}
		if (isset($this->cols['qty'])) {
			$this->cols['qty']['width'] = 11;
			$this->cols['qty']['content']['align'] = 'C';
		}
		if (isset($this->cols['discount'])) {
			$this->cols['discount']['width'] = 11;
			$this->cols['discount']['status'] = true;	// colonne Rem. toujours présente, comme LMB
		}
		if (isset($this->cols['vat'])) {
			$this->cols['vat']['width'] = 12;
			$this->cols['vat']['content']['align'] = 'C';
		}
		if (isset($this->cols['totalexcltax'])) {
			$this->cols['totalexcltax']['width'] = 25;
		}
	}

	/**
	 * Ligne de commentaire : produit générique de LMB (ou ligne libre) sans prix ni montant.
	 * On n'affiche alors que son texte, sans réf, quantité ni prix.
	 *
	 * @param CommonObjectLine $ligne Ligne
	 * @return bool
	 */
	protected function lmbEstLigneInfo($ligne)
	{
		if (defined('SUBTOTALS_SPECIAL_CODE') && $ligne->special_code == SUBTOTALS_SPECIAL_CODE) {
			return false;
		}
		$generique = getDolGlobalString('MODELESPDFLMB_PRODUIT_INFO', 'A-00002');
		$refprod = (string) ($ligne->product_ref ?? ($ligne->ref ?? ''));
		$sansproduit = empty($ligne->fk_product) || ($generique !== '' && $refprod === $generique);
		if (!$sansproduit) {
			return false;
		}
		$prix = (float) ($ligne->subprice ?? 0);
		$total = (float) ($ligne->total_ht ?? 0);
		return $prix == 0 && $total == 0;
	}

	/**
	 * Réf affichée pour une ligne : réf produit sans le préfixe de l'import LMB (« A-00421__FU-03 » → « FU-03 »)
	 *
	 * @param CommonObjectLine $ligne Ligne
	 * @return string
	 */
	protected function lmbRefLigne($ligne)
	{
		if (empty($ligne->fk_product)) {
			return '';
		}
		$ref = (string) ($ligne->product_ref ?? ($ligne->ref ?? ''));
		$motif = getDolGlobalString('MODELESPDFLMB_REF_REGEX', '/^A-\d+__/');
		if ($motif !== '') {
			$nouvelle = @preg_replace($motif, '', $ref);
			if (is_string($nouvelle) && $nouvelle !== '') {
				$ref = $nouvelle;
			}
		}
		return $ref;
	}

	/**
	 * Désignation : libellé en gras et description, sans la réf (elle a sa colonne).
	 * Lignes de commentaire : texte seul, ou simple espace si la ligne est vide.
	 *
	 * @param TCPDF        $pdf            PDF
	 * @param float        $curY           Y
	 * @param string       $colKey         Colonne
	 * @param CommonObject $object         Objet
	 * @param int          $i              Indice de la ligne
	 * @param Translate    $outputlangs    Langue
	 * @param int          $hideref        Ignoré (réf toujours masquée)
	 * @param int          $hidedesc       Masquer la description
	 * @param int          $issupplierline Ligne fournisseur
	 * @return void
	 */
	public function printColDescContent($pdf, &$curY, $colKey, $object, $i, $outputlangs, $hideref = 0, $hidedesc = 0, $issupplierline = 0)
	{
		$ligne = $object->lines[$i];
		$this->lmb_ligne_info = $this->lmbEstLigneInfo($ligne);
		$this->lmb_ref_ligne = $this->lmb_ligne_info ? '' : $this->lmbRefLigne($ligne);

		if (!$this->lmb_ligne_info) {
			// N° de série : retirés du rendu standard (« Lot/Série: … - Qté: 1 ») et écrits par lmbSeries()
			$series = !empty($ligne->detail_batch) ? $ligne->detail_batch : array();
			if ($series) {
				unset($ligne->detail_batch);
			}
			try {
				parent::printColDescContent($pdf, $curY, $colKey, $object, $i, $outputlangs, 1, $hidedesc, $issupplierline);
			} finally {
				if ($series) {
					$ligne->detail_batch = $series;
				}
			}
			if ($series) {
				$this->lmbSeries($pdf, $object, $series, $colKey, $outputlangs);
			}
			return;
		}

		$libelle = trim((string) ($ligne->label ?? ''));
		$desc = trim((string) ($ligne->desc ?? ($ligne->description ?? '')));
		$html = '';
		if ($libelle !== '' && $libelle != $desc) {
			$html = '<b>'.dol_htmlentitiesbr($libelle).'</b>';
		}
		if ($desc !== '') {
			$html .= ($html ? '<br>' : '').dol_htmlentitiesbr($desc);
		}
		$colDef = $this->cols[$colKey];
		if ($html === '') {
			// Ligne vide de LMB : simple espacement
			$pdf->SetY($curY + 2.5);
			return;
		}
		$pdf->writeHTMLCell($colDef['width'], 3, $colDef['xStartPos'], $curY, $html, 0, 1, false, true, 'L');
		$pdf->SetY($pdf->GetY() + 0.5);
	}

	/**
	 * N° de série sous la désignation, en police fixe, un n° par ligne :
	 * « N° Série : G-600-03-2152 CV-03-3627 » (« Serial Number : » en anglais).
	 * La quantité n'est ajoutée que si elle diffère de 1 (lot) ; l'entrepôt d'origine
	 * si PRODUCTBATCH_SHOW_WAREHOUSE_ON_SHIPMENT est activé (expédition), comme le rendu standard.
	 *
	 * @param TCPDF        $pdf         PDF
	 * @param CommonObject $object      Objet
	 * @param object[]     $series      detail_batch de la ligne (batch, qty, fk_origin_stock)
	 * @param string       $colKey      Colonne
	 * @param Translate    $outputlangs Langue
	 * @return void
	 */
	protected function lmbSeries(&$pdf, $object, $series, $colKey, $outputlangs)
	{
		$colDef = $this->cols[$colKey];
		$entrepot = ($object->element == 'shipping' && getDolGlobalInt('PRODUCTBATCH_SHOW_WAREHOUSE_ON_SHIPMENT'));
		if ($entrepot) {
			include_once DOL_DOCUMENT_ROOT.'/product/stock/class/entrepot.class.php';
			include_once DOL_DOCUMENT_ROOT.'/product/class/productbatch.class.php';
			$tmpentrepot = new Entrepot($this->db);
			$tmplot = new Productbatch($this->db);
		}
		$libelle = $outputlangs->transnoentities('LmbNumSerie');
		$lignes = array();
		foreach ($series as $detail) {
			if (empty($detail->batch)) {
				continue;
			}
			$texte = $libelle.' : '.$outputlangs->convToOutputCharset($detail->batch);
			$qte = (float) ($detail->qty ?? 0);
			if ($qte != 0 && abs($qte) != 1) {
				$texte .= ' - '.$outputlangs->transnoentitiesnoconv('Qty').' : '.price2num(abs($qte));
			}
			if ($entrepot && !empty($detail->fk_origin_stock) && $tmplot->fetch($detail->fk_origin_stock) > 0
				&& $tmpentrepot->fetch($tmplot->warehouseid) > 0) {
				$texte .= ' - '.$tmpentrepot->ref;
			}
			$lignes[] = dol_escape_htmltag($texte);
		}
		if (empty($lignes)) {
			return;
		}
		$police = $pdf->getFontFamily();
		$style = $pdf->getFontStyle();
		$taille = $pdf->getFontSizePt();
		$pdf->SetFont('courier', '', $taille);	// même corps : le courier paraît déjà plus petit
		$pdf->writeHTMLCell($colDef['width'], 3, $colDef['xStartPos'], $pdf->GetY() + 0.5, implode('<br>', $lignes), 0, 1, false, true, 'L');
		$pdf->SetFont($police, $style, $taille);
	}

	/**
	 * Colonnes standard : la colonne « position » affiche la réf ; rien en face d'une ligne de commentaire.
	 *
	 * @param TCPDF  $pdf        PDF
	 * @param float  $curY       Y
	 * @param string $colKey     Colonne
	 * @param string $columnText Texte
	 * @return int
	 */
	public function printStdColumnContent($pdf, &$curY, $colKey, $columnText = '')
	{
		if ($colKey == 'position') {
			$columnText = dol_escape_htmltag($this->lmb_ref_ligne);
		} elseif ($this->lmb_ligne_info && in_array($colKey, array('vat', 'subprice', 'qty', 'unit', 'discount', 'totalexcltax', 'totalincltax', 'progress', 'weight'))) {
			return 0;
		}
		return parent::printStdColumnContent($pdf, $curY, $colKey, $columnText);
	}

	/**
	 * Cadre du tableau des lignes, titres des colonnes en gras, ligne « Contact » et n° de page au-dessus.
	 *
	 * @param TCPDF          $pdf            PDF
	 * @param float          $tab_top        Haut du tableau
	 * @param float          $tab_height     Hauteur
	 * @param float          $nexY           Inutilisé
	 * @param Translate      $outputlangs    Langue
	 * @param int            $hidetop        Masquer les titres
	 * @param int            $hidebottom     Masquer le bas
	 * @param string|object  $object         Objet ou devise (selon le modèle parent)
	 * @param Translate|null $outputlangsbis Seconde langue
	 * @return void
	 */
	protected function _tableau(&$pdf, $tab_top, $tab_height, $nexY, $outputlangs, $hidetop = 0, $hidebottom = 0, $object = '', $outputlangsbis = null)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		if ($hidetop) {
			$hidetop = -1;
		}

		// Au-dessus du tableau : contact (1re page) à gauche, n° de page à droite
		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetFont('', 'I', $default_font_size - 2);
		$ytexte = $tab_top - 4.5;
		if ($pdf->getPage() == $this->lmb_premiere_page && $this->lmb_texte_contact !== '') {
			$pdf->SetXY($this->marge_gauche, $ytexte);
			$pdf->Cell(150, 4, $outputlangs->convToOutputCharset($this->lmb_texte_contact), 0, 0, 'L');
		}
		$texte = $outputlangs->transnoentities('LmbPage').' '.($pdf->getPage() - $this->lmb_premiere_page + 1).'/';
		$xdroite = $this->page_largeur - $this->marge_droite;
		if ($this->lmb_alias_pages) {
			// L'alias du nombre de pages fausse l'alignement à droite : on aligne à gauche sur la largeur de « n/9 »
			$wtexte = $pdf->GetStringWidth($texte.'9') + 2 * $pdf->getCellPaddings()['R'];
			$pdf->SetXY($xdroite - $wtexte, $ytexte);
			$pdf->Cell($wtexte + 5, 4, $texte.$pdf->getAliasNbPages(), 0, 0, 'L');
		} else {
			$pdf->SetXY($xdroite - 30, $ytexte);
			$pdf->Cell(30, 4, $texte.max(1, $pdf->getNumPages() - $this->lmb_premiere_page + 1), 0, 0, 'R');
		}

		// Cadre arrondi et colonnes
		$pdf->SetDrawColor($this->lmb_trait[0], $this->lmb_trait[1], $this->lmb_trait[2]);
		$pdf->SetLineWidth(0.2);
		$this->printRoundedRect($pdf, $this->marge_gauche, $tab_top, $this->page_largeur - $this->marge_gauche - $this->marge_droite, $tab_height, $this->lmb_rayon, $hidetop, $hidebottom, 'D');

		$pdf->SetFont('', 'B', $default_font_size - 1);
		$this->pdfTabTitles($pdf, $tab_top, $tab_height, $outputlangs, $hidetop);
		$pdf->SetFont('', '', $default_font_size - 1);

		if (empty($hidetop)) {
			$pdf->line($this->marge_gauche, $tab_top + $this->tabTitleHeight, $this->page_largeur - $this->marge_droite, $tab_top + $this->tabTitleHeight);
		}
	}

	// ------------------------------------------------------------------
	// Récapitulatif (TVA, conditions, totaux)
	// ------------------------------------------------------------------

	/**
	 * TVA par taux (montants dans la devise affichée)
	 *
	 * @param CommonObject $object Objet
	 * @return array<string,array{base:float,tva:float}>
	 */
	protected function lmbVentilationTva($object)
	{
		$endevise = $this->lmbEnDevise($object);
		$taux = array();
		foreach ($object->lines as $ligne) {
			if (defined('SUBTOTALS_SPECIAL_CODE') && $ligne->special_code == SUBTOTALS_SPECIAL_CODE) {
				continue;
			}
			$cle = (string) price2num($ligne->tva_tx);
			if (((int) $ligne->info_bits & 0x01) == 0x01) {
				$cle .= '*';
			}
			if (!isset($taux[$cle])) {
				$taux[$cle] = array('base' => 0.0, 'tva' => 0.0);
			}
			$taux[$cle]['base'] += (float) ($endevise ? $ligne->multicurrency_total_ht : $ligne->total_ht);
			$taux[$cle]['tva'] += (float) ($endevise ? $ligne->multicurrency_total_tva : $ligne->total_tva);
		}
		$utiles = array_filter($taux, function ($t) {
			return round($t['base'], 2) != 0 || round($t['tva'], 2) != 0;
		});
		if (count($utiles) == 0 && count($taux)) {
			$utiles = array_slice($taux, 0, 1, true);
		}
		krsort($utiles, SORT_NUMERIC);
		return $utiles;
	}

	/**
	 * Mentions en italique au-dessus du récapitulatif : texte libre de la configuration
	 * (ou mentions LMB par défaut), mention de TVA, catégorie d'opérations.
	 *
	 * @param TCPDF        $pdf         PDF
	 * @param CommonObject $object      Objet
	 * @param Translate    $outputlangs Langue
	 * @param string       $constlibre  Constante du texte libre (INVOICE_FREE_TEXT…)
	 * @param bool         $defaut      Mentions LMB par défaut si le texte libre est vide
	 * @param float|null   $y           Y, ou null pour n'obtenir que la hauteur
	 * @return float                    Y sous les mentions (ou leur hauteur, 0 si aucune)
	 */
	protected function lmbMentions(&$pdf, $object, $outputlangs, $constlibre, $defaut, $y)
	{
		global $mysoc;

		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$lignes = array();

		if (getDolGlobalString($constlibre)) {
			$substitutionarray = pdf_getSubstitutionArray($outputlangs, null, $object);
			complete_substitutions_array($substitutionarray, $outputlangs, $object);
			$texte = make_substitutions(getDolGlobalString($constlibre), $substitutionarray, $outputlangs);
			$lignes[] = $outputlangs->convToOutputCharset($texte);
		} elseif ($defaut && getDolGlobalInt('MODELESPDFLMB_MENTIONS', 1)) {
			$lignes[] = $this->lmbTrans($outputlangs, 'LmbMentionsFacture');
		}

		// Mentions de TVA, comme sponge
		if (in_array($this->emetteur->country_code, array('FR')) && empty($object->total_tva) && is_object($object->thirdparty)) {
			if (empty($mysoc->tva_assuj)) {
				$lignes[] = $outputlangs->transnoentities($mysoc->forme_juridique_code == 92 ? 'VATIsNotUsedForInvoiceAsso' : 'VATIsNotUsedForInvoice');
			} elseif (getDolGlobalString('INVOICE_VAT_SHOW_REVERSE_CHARGE_MENTION') && $this->emetteur->country_code != $object->thirdparty->country_code && $this->emetteur->isInEEC() && $object->thirdparty->isInEEC()) {
				$lignes[] = $outputlangs->transnoentities('VATIsNotUsedReverseChargeProcedure');
			}
		}
		if (getDolGlobalInt('INVOICE_CATEGORY_OF_OPERATION') && isset($this->categoryOfOperation) && $this->categoryOfOperation >= 0) {
			$lignes[] = $outputlangs->transnoentities('MentionCategoryOfOperations').' : '.$outputlangs->transnoentities('MentionCategoryOfOperations'.$this->categoryOfOperation);
		}

		if (!count($lignes)) {
			return $y === null ? 0 : $y;
		}
		$texte = implode("\n", $lignes);
		if ($y === null) {
			// Hauteur seulement (réservation de place), sans rien écrire
			$pdf->SetFont('', 'I', $default_font_size - 3.5);
			$hauteur = $pdf->getStringHeight($this->page_largeur - $this->marge_gauche - $this->marge_droite - 2, dol_textishtml($texte) ? dol_string_nohtmltag($texte) : $texte);
			$pdf->SetFont('', '', $default_font_size);
			return $hauteur + 0.5;
		}
		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetFont('', 'I', $default_font_size - 3.5);
		$pdf->SetXY($this->marge_gauche + 1, $y);
		if (dol_textishtml($texte)) {
			$pdf->writeHTMLCell($this->page_largeur - $this->marge_gauche - $this->marge_droite - 2, 2.6, $this->marge_gauche + 1, $y, dol_htmlentitiesbr($texte), 0, 1);
		} else {
			$pdf->MultiCell($this->page_largeur - $this->marge_gauche - $this->marge_droite - 2, 2.6, $texte, 0, 'L');
		}
		return $pdf->GetY() + 0.5;
	}

	/**
	 * Largeur du bloc des totaux, aligné à droite comme dans sponge
	 *
	 * @return float
	 */
	protected function lmbLargeurTotaux($banque = false)
	{
		return $banque ? 60 : 74;
	}

	/**
	 * Largeur du cadre des coordonnées bancaires (à gauche du récapitulatif)
	 *
	 * @return float
	 */
	protected function lmbLargeurBanque()
	{
		return 54;
	}

	/**
	 * Cadre « Coordonnées bancaires » : titulaire, IBAN et BIC du compte, sans légende (données de pdf_bank)
	 *
	 * @param TCPDF     $pdf         PDF
	 * @param Translate $outputlangs Langue
	 * @param Account   $compte      Compte bancaire
	 * @param float     $x           X
	 * @param float     $y           Haut du cadre
	 * @param float     $w           Largeur
	 * @param float     $yfin        Bas du cadre
	 * @return void
	 */
	protected function lmbCadreBanque(&$pdf, $outputlangs, $compte, $x, $y, $w, $yfin)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$hentete = 5;

		$pdf->SetDrawColor($this->lmb_trait[0], $this->lmb_trait[1], $this->lmb_trait[2]);
		$pdf->SetLineWidth(0.2);
		$pdf->RoundedRect($x, $y, $w, $yfin - $y, $this->lmb_rayon, '1111', 'D');
		$pdf->line($x, $y + $hentete, $x + $w, $y + $hentete);
		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetFont('', '', $default_font_size - 2);
		$pdf->SetXY($x + 1, $y + 0.6);
		$pdf->Cell($w - 2, 4, $outputlangs->transnoentities('LmbCoordonneesBancaires'), 0, 0, 'L');

		// Trois lignes sans légende : titulaire, IBAN, BIC (IBAN et BIC en gras)
		$lignes = array();
		if (!empty($compte->owner_name)) {
			$lignes[] = array($outputlangs->convToOutputCharset($compte->owner_name), '');
		}
		if (!empty($compte->iban)) {
			$lignes[] = array(trim(chunk_split(str_replace(' ', '', $outputlangs->convToOutputCharset($compte->iban)), 4, ' ')), 'B');
		}
		if (!empty($compte->bic)) {
			$lignes[] = array($outputlangs->convToOutputCharset($compte->bic), 'B');
		}

		$xc = $x + 1.5;
		$wc = $w - 3;
		$h = 4.4;
		$yl = $y + $hentete + 1.5;
		// Même police pour les trois lignes : la plus grande où chacune tient sur une ligne
		$taille = $default_font_size;
		foreach ($lignes as $l) {
			$pdf->SetFont('', $l[1], $taille);
			while ($taille > $default_font_size - 3 && $pdf->GetStringWidth($l[0]) > $wc - 0.5) {
				$taille -= 0.5;
				$pdf->SetFont('', $l[1], $taille);
			}
		}
		foreach ($lignes as $l) {
			if ($yl + $h > $yfin - 0.5) {
				break;
			}
			$pdf->SetFont('', $l[1], $taille);
			$pdf->SetXY($xc, $yl);
			$pdf->Cell($wc, $h, pdf_truncate_text($pdf, $l[0], $wc), 0, 0, 'L');
			$yl += $h + 0.3;
		}
		$pdf->SetFont('', '', $default_font_size - 2);
	}

	/**
	 * Hauteur utile du bloc des totaux : en-tête, total HT, une ligne de TVA par taux, timbre fiscal,
	 * total TTC et, pour un document en devise, la contre-valeur en euros
	 *
	 * @param CommonObject $object Objet
	 * @return float
	 */
	protected function lmbHauteurTotaux($object)
	{
		$n = 1 + max(1, count($this->lmbVentilationTva($object)));
		if (!empty($object->revenuestamp) && (float) $object->revenuestamp != 0) {
			$n++;
		}
		return 5 + 1 + 4.5 * $n + 1 + 7.5 + ($this->lmbEnDevise($object) ? 6.5 : 0) + 0.5;
	}

	/**
	 * Récapitulatif : à gauche le cadre des conditions de règlement (rempli par chaque modèle),
	 * à droite le bloc des totaux (Total HT, TVA par taux, Total TTC), tous deux à coins arrondis.
	 *
	 * @param TCPDF        $pdf         PDF
	 * @param CommonObject $object      Objet
	 * @param Translate    $outputlangs Langue
	 * @param float        $y           Haut des cadres
	 * @param float        $yfin        Bas des cadres
	 * @param string       $titremilieu En-tête du cadre des conditions
	 * @param Account|null $compte      Compte bancaire à afficher dans un cadre à gauche (null = pas de cadre)
	 * @return array{x:float,w:float,y:float,yfin:float} Zone du cadre des conditions (sous l'en-tête)
	 */
	protected function lmbRecap(&$pdf, $object, $outputlangs, $y, $yfin, $titremilieu, $compte = null)
	{
		global $conf;

		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$devise = $this->lmbDevise($object);
		$endevise = $this->lmbEnDevise($object);

		$x0 = $this->marge_gauche;
		$xmax = $this->page_largeur - $this->marge_droite;
		$wt = $this->lmbLargeurTotaux(!empty($compte));
		if ($compte) {
			$wb = $this->lmbLargeurBanque();
			$this->lmbCadreBanque($pdf, $outputlangs, $compte, $x0, $y, $wb, $yfin);
			$x0 += $wb + 2;
		}
		$xt = $xmax - $wt;
		$wg = $xt - 2 - $x0;
		$hentete = 5;
		$h = $yfin - $y;

		// Cadres
		$pdf->SetDrawColor($this->lmb_trait[0], $this->lmb_trait[1], $this->lmb_trait[2]);
		$pdf->SetLineWidth(0.2);
		$pdf->RoundedRect($x0, $y, $wg, $h, $this->lmb_rayon, '1111', 'D');
		$pdf->line($x0, $y + $hentete, $x0 + $wg, $y + $hentete);
		$pdf->RoundedRect($xt, $y, $wt, $h, $this->lmb_rayon, '1111', 'D');
		$pdf->line($xt, $y + $hentete, $xmax, $y + $hentete);

		// En-têtes
		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetFont('', '', $default_font_size - 2);
		$pdf->SetXY($x0 + 1, $y + 0.6);
		$pdf->Cell($wg - 2, 4, $titremilieu, 0, 0, 'L');
		$titretotal = $devise != $conf->currency ? $outputlangs->transnoentities('LmbMontantTotalEn', $devise) : $outputlangs->transnoentities('LmbMontantTotal');
		$pdf->SetXY($xt, $y + 0.6);
		$pdf->Cell($wt, 4, $titretotal, 0, 0, 'C');

		// Total HT, TVA par taux, timbre fiscal
		$total_ht = (float) ($endevise ? $object->multicurrency_total_ht : $object->total_ht);
		$total_ttc = (float) ($endevise ? $object->multicurrency_total_ttc : $object->total_ttc);
		$lignes = array(array($outputlangs->transnoentities('LmbMontantHT'), $total_ht));
		$tva = $this->lmbVentilationTva($object);
		if (!count($tva)) {
			$tva = array('0' => array('base' => 0.0, 'tva' => (float) ($endevise ? $object->multicurrency_total_tva : $object->total_tva)));
		}
		foreach ($tva as $taux => $v) {
			$libtaux = vatrate(str_replace('*', '', (string) $taux), true).(strpos((string) $taux, '*') !== false ? '*' : '');
			$lignes[] = array($outputlangs->transnoentities('LmbTvaTaux', $libtaux), $v['tva']);
		}
		if (!empty($object->revenuestamp) && (float) $object->revenuestamp != 0) {
			$lignes[] = array($outputlangs->transnoentities('RevenueStamp'), (float) $object->revenuestamp);
		}

		$xc = $xt + 1.5;
		$wc = $wt - 3;
		$yl = $y + $hentete + 1;
		$pdf->SetFont('', '', $default_font_size - 1);
		foreach ($lignes as $t) {
			$pdf->SetXY($xc, $yl);
			$pdf->Cell($wc * 0.55, 4.5, $t[0], 0, 0, 'L');
			$pdf->Cell($wc * 0.45, 4.5, $this->lmbPrix($t[1], $outputlangs, $devise), 0, 0, 'R');
			$yl += 4.5;
		}
		$ysep = $yl + 1;
		$pdf->line($xt, $ysep, $xmax, $ysep);

		$pdf->SetFont('', 'B', $default_font_size + 0.5);
		$pdf->SetXY($xc, $ysep + 1.5);
		$pdf->Cell($wc / 2, 5, $outputlangs->transnoentities('LmbMontantTTC'), 0, 0, 'L');
		$pdf->Cell($wc / 2, 5, $this->lmbPrix($total_ttc, $outputlangs, $devise), 0, 0, 'R');

		if ($endevise) {
			// Contre-valeur en euros, au taux du document
			$pdf->SetFont('', 'I', $default_font_size - 3);
			$pdf->SetXY($xc, $ysep + 7.5);
			$taux = $this->lmbTaux($object->multicurrency_tx, $outputlangs);
			$pdf->MultiCell($wc, 3, $outputlangs->transnoentities('LmbContreValeur', $this->lmbPrix($object->total_ttc, $outputlangs, $conf->currency), $outputlangs->getCurrencySymbol($conf->currency), $taux.' '.$outputlangs->getCurrencySymbol($devise)), 0, 'R');
		}

		$pdf->SetFont('', '', $default_font_size - 2);
		return array('x' => $x0, 'w' => $wg, 'y' => $y + $hentete, 'yfin' => $yfin);
	}

	/**
	 * Ligne de 4 cellules dans la colonne du milieu (libellé, date, mode, montant), surlignée si besoin
	 *
	 * @param TCPDF       $pdf     PDF
	 * @param float       $x       X
	 * @param float       $y       Y
	 * @param float       $w       Largeur
	 * @param string[]    $cells   Les 4 textes
	 * @param int[]|null  $couleur Couleur de fond des 3 dernières cellules (null = aucune)
	 * @param int[]|null  $couleur1 Couleur de fond de la première cellule
	 * @return float               Y suivant
	 */
	protected function lmbLigneEcheance(&$pdf, $x, $y, $w, $cells, $couleur = null, $couleur1 = null)
	{
		$h = 3.6;
		$larg = array($w * 0.21, $w * 0.21, $w * 0.27, 0);
		$larg[3] = $w - $larg[0] - $larg[1] - $larg[2] - 2;
		if ($cells[1] === '' && $cells[2] === '') {
			// Ligne de résumé : le libellé occupe les trois premières cellules
			$larg = array($larg[0] + $larg[1] + $larg[2], 0, 0, $larg[3]);
		}
		$xc = $x + 1;
		for ($k = 0; $k < 4; $k++) {
			if ($larg[$k] <= 0) {
				continue;
			}
			$fond = ($k == 0) ? $couleur1 : $couleur;
			if ($fond) {
				$pdf->SetFillColor($fond[0], $fond[1], $fond[2]);
			}
			$pdf->SetXY($xc, $y);
			$pdf->Cell($larg[$k] - ($k < 3 ? 0.6 : 0), $h, pdf_truncate_text($pdf, (string) $cells[$k], $larg[$k] - 1), 0, 0, $k == 3 ? 'R' : 'L', $fond ? true : false);
			$xc += $larg[$k];
		}
		return $y + $h + 0.6;
	}

	/**
	 * Colonne du milieu des devis et commandes : conditions et mode de règlement, délai ou date de livraison,
	 * acompte demandé. La mention LMB « Bon pour accord » + tampon & signature n'est pas reprise.
	 *
	 * @param TCPDF                                     $pdf         PDF
	 * @param CommonObject                              $object      Devis ou commande
	 * @param Translate                                 $outputlangs Langue
	 * @param array{x:float,w:float,y:float,yfin:float} $zone        Zone de la colonne
	 * @return void
	 */
	protected function lmbColonneConditions(&$pdf, $object, $outputlangs, $zone)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$devise = $this->lmbDevise($object);
		$total_ttc = (float) ($this->lmbEnDevise($object) ? $object->multicurrency_total_ttc : $object->total_ttc);
		$x = $zone['x'];
		$w = $zone['w'];
		$ybas = $zone['yfin'];

		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetFont('', '', $default_font_size - 2.5);
		$y = $zone['y'] + 1;

		// Conditions de règlement et montant
		$cond = '';
		if (!empty($object->cond_reglement_code)) {
			$cond = $outputlangs->transnoentities('PaymentCondition'.$object->cond_reglement_code);
			if ($cond == 'PaymentCondition'.$object->cond_reglement_code) {
				$cond = $object->cond_reglement_doc ? $object->cond_reglement_doc : $object->cond_reglement_label;
			}
			$cond = str_replace('\n', ' ', (string) $cond);
		}
		if (!empty($object->deposit_percent) && (float) $object->deposit_percent > 0) {
			$cond .= ($cond ? ' - ' : '').$outputlangs->transnoentities('DepositPercent').' : '.price2num($object->deposit_percent).' %';
		}
		$wmontant = $w * 0.3;
		$pdf->SetXY($x + 1, $y);
		$pdf->MultiCell($w - $wmontant - 2, 3.6, $cond, 0, 'L');
		$ysuite = $pdf->GetY();
		$pdf->SetXY($x + $w - $wmontant - 1, $y);
		$pdf->Cell($wmontant, 3.6, $this->lmbPrix($total_ttc, $outputlangs, $devise), 0, 0, 'R');
		$y = max($ysuite, $y + 3.6) + 0.6;

		// Mode de règlement, délai et date de livraison
		$infos = array();
		if (!empty($object->mode_reglement_code)) {
			$mode = $outputlangs->transnoentitiesnoconv('PaymentType'.$object->mode_reglement_code);
			if ($mode == 'PaymentType'.$object->mode_reglement_code) {
				$mode = $object->mode_reglement;
			}
			$infos[] = $outputlangs->transnoentities('PaymentMode').' : '.$mode;
		}
		if (!empty($object->availability_code)) {
			$delai = $outputlangs->transnoentities('AvailabilityType'.$object->availability_code);
			if ($delai == 'AvailabilityType'.$object->availability_code) {
				$delai = $object->availability;
			}
			$infos[] = $outputlangs->transnoentities('AvailabilityPeriod').' : '.$delai;
		}
		if (!empty($object->delivery_date)) {
			$infos[] = $outputlangs->transnoentities('LmbDateLivraison').' : '.dol_print_date($object->delivery_date, 'day', false, $outputlangs, true);
		}
		foreach ($infos as $info) {
			if ($y + 3.6 > $ybas) {
				break;
			}
			$pdf->SetXY($x + 1, $y);
			$pdf->Cell($w - 2, 3.6, pdf_truncate_text($pdf, $outputlangs->convToOutputCharset($info), $w - 3), 0, 0, 'L');
			$y += 4;
		}

		$pdf->SetFont('', '', $default_font_size - 2);
	}

	/**
	 * Libellé du mode de règlement pour la colonne « mode » d'une ligne d'échéance :
	 * libellé traduit s'il tient, sinon le code (VIR, CHQ…) comme LMB
	 *
	 * @param TCPDF     $pdf         PDF (police courante)
	 * @param Translate $outputlangs Langue
	 * @param string    $code        Code du mode de règlement
	 * @param float     $w           Largeur de la colonne du milieu
	 * @return string
	 */
	protected function lmbModeReglement(&$pdf, $outputlangs, $code, $w)
	{
		if ($code === '') {
			return '';
		}
		$lib = $outputlangs->transnoentitiesnoconv('PaymentTypeShort'.$code);
		if ($lib == 'PaymentTypeShort'.$code || $pdf->GetStringWidth($lib) > $w * 0.29 - 1.5) {
			return $code;
		}
		return $lib;
	}

	/**
	 * Taux de change lisible (sans zéros inutiles)
	 *
	 * @param float     $taux        Taux
	 * @param Translate $outputlangs Langue
	 * @return string
	 */
	protected function lmbTaux($taux, $outputlangs)
	{
		$texte = rtrim(rtrim(number_format((float) $taux, 6, '.', ''), '0'), '.');
		$sep = $outputlangs->transnoentitiesnoconv('SeparatorDecimal');
		return str_replace('.', ($sep && $sep != 'SeparatorDecimal') ? $sep : '.', $texte);
	}

	// ------------------------------------------------------------------
	// Pied de page
	// ------------------------------------------------------------------

	/**
	 * Compte bancaire à afficher : celui du document, sinon le compte par défaut des factures (FACTURE_RIB_NUMBER)
	 *
	 * @param CommonObject $object Objet
	 * @return Account|null
	 */
	protected function lmbCompteBancaire($object)
	{
		if ($this->lmb_compte !== false) {
			return $this->lmb_compte;
		}
		$id = 0;
		if (!empty($object->fk_account) && $object->fk_account > 0) {
			$id = (int) $object->fk_account;
		} elseif (!empty($object->fk_bank) && $object->fk_bank > 0) {
			$id = (int) $object->fk_bank;
		} else {
			$id = getDolGlobalInt('FACTURE_RIB_NUMBER');
		}
		$this->lmb_compte = null;
		if ($id > 0) {
			$compte = new Account($this->db);
			if ($compte->fetch($id) > 0) {
				$this->lmb_compte = $compte;
			}
		}
		return $this->lmb_compte;
	}

	/**
	 * Pied de page LMB : forme juridique, capital, téléphone, SIRET et TVA à droite.
	 * Filigrane « brouillon » si besoin. Les coordonnées bancaires sont dans le récapitulatif.
	 *
	 * @param TCPDF        $pdf         PDF
	 * @param CommonObject $object      Objet
	 * @param Translate    $outputlangs Langue
	 * @param bool         $banque      Inutilisé (coordonnées bancaires dans le récapitulatif)
	 * @param string       $constlibre  Constante du texte libre à écrire au-dessus du pied ('' = aucun)
	 * @param int          $hidefreetext 1 = ne pas écrire le texte libre sur cette page
	 * @return int                      Hauteur utilisée depuis le bas de la page
	 */
	protected function lmbPied(&$pdf, $object, $outputlangs, $banque = true, $constlibre = '', $hidefreetext = 0)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$hauteur = 20;
		$y0 = $this->page_hauteur - $hauteur;

		if (!empty($this->watermark)) {
			pdf_watermark($pdf, $outputlangs, $this->page_hauteur, $this->page_largeur, 'mm', $this->watermark);
		}

		$pdf->SetTextColor(0, 0, 0);

		// Texte libre juste au-dessus du pied (bons de livraison)
		if ($constlibre !== '' && empty($hidefreetext) && getDolGlobalString($constlibre)) {
			$substitutionarray = pdf_getSubstitutionArray($outputlangs, null, $object);
			complete_substitutions_array($substitutionarray, $outputlangs, $object);
			$texte = dol_htmlentitiesbr($outputlangs->convToOutputCharset(make_substitutions(getDolGlobalString($constlibre), $substitutionarray, $outputlangs)));
			$wlibre = $this->page_largeur - $this->marge_gauche - $this->marge_droite;
			$pdf->SetFont('', 'I', $default_font_size - 3);
			$hlibre = pdfGetHeightForHtmlContent($pdf, $texte);
			$pdf->writeHTMLCell($wlibre, 3, $this->marge_gauche, $y0 - 1.5 - $hlibre, $texte, 0, 1, false, true, 'C');
		}

		// Mentions de la société (configuration Dolibarr)
		$mysoc = $this->emetteur;
		$l1 = array();
		$l2 = array();
		if (!empty($mysoc->capital)) {
			$capital = price((float) $mysoc->capital, 0, $outputlangs, 0, 0, 0, getDolCurrency());
			$forme = !empty($mysoc->forme_juridique_code) ? getFormeJuridiqueLabel($mysoc->forme_juridique_code) : '';
			$l1[] = $forme ? $outputlangs->transnoentities('LmbCapital', $forme, $capital) : $outputlangs->transnoentities('LmbCapitalSeul', $capital);
		}
		if (!empty($mysoc->phone)) {
			$l1[] = $outputlangs->transnoentities('LmbTel', dol_string_nohtmltag(dol_print_phone($mysoc->phone, $mysoc->country_code, 0, 0, '', ' ')));
		}
		if (!empty($mysoc->idprof2)) {
			$l2[] = $outputlangs->transnoentities('LmbSiret', $mysoc->idprof2);
		}
		if (!empty($mysoc->tva_intra)) {
			$l2[] = $outputlangs->transnoentities('LmbTvaIntra', $mysoc->tva_intra);
		}
		$pdf->SetFont('', '', $default_font_size - 2);
		$xd = $this->page_largeur / 2;
		$wd = $this->page_largeur - $this->marge_droite - $xd;
		$yd = $y0 + 9;
		foreach (array($l1, $l2) as $l) {
			if (count($l)) {
				$pdf->SetXY($xd, $yd);
				$pdf->Cell($wd, 3.5, $outputlangs->convToOutputCharset(implode(' - ', $l)), 0, 0, 'R');
			}
			$yd += 3.5;
		}
		return $hauteur;
	}
}
