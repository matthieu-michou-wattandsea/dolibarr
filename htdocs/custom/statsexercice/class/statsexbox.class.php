<?php
/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

include_once DOL_DOCUMENT_ROOT.'/core/boxes/modules_boxes.php';
include_once DOL_DOCUMENT_ROOT.'/core/class/dolgraph.class.php';
dol_include_once('/statsexercice/lib/statsexercice.lib.php');

/**
 * Base des widgets « Statistiques par exercice » : un graphique et un tableau, l'exercice choisi comparé au
 * précédent. Pour l'exercice en cours, la comparaison se fait à même date (du début de l'exercice au même jour,
 * un an plus tôt), sinon sur l'exercice entier.
 */
abstract class StatsExBox extends ModeleBoxes
{
	public $depends = array("facture");

	/**
	 * Couleurs système d'Apple (iOS, mode clair), dans un ordre où deux voisines se distinguent bien : bleu, orange,
	 * vert, violet, sarcelle, rose, indigo, jaune, rouge, menthe, brun, cyan. Une teinte par ligne des graphiques à
	 * barres horizontales : pleine pour l'exercice choisi, pâle pour le précédent.
	 */
	const PALETTE = array('#007AFF', '#FF9500', '#34C759', '#AF52DE', '#30B0C7', '#FF2D55', '#5856D6', '#FFCC00',
		'#FF3B30', '#00C7BE', '#A2845E', '#32ADE6');
	/** Gris système d'Apple : ligne « Autres » */
	const GRIS = '#8E8E93';
	/** Part de blanc de la variante pâle (exercice précédent) */
	const PALE = 0.6;
	/** Séries par gamme du graphique des packs : Cruising en bleu, Racing en orange, comme les lignes des tags */
	const COULEURS_GAMMES = array('#007AFF', '#FF9500', '#34C759', '#AF52DE');
	public $widgettype = 'graph';

	/**
	 * @param DoliDB $db    Base
	 * @param string $param Paramètres
	 */
	public function __construct($db, $param = '')
	{
		global $user;

		$this->db = $db;
		$this->hidden = !$user->hasRight('facture', 'lire') || !empty($user->socid);
	}

	/**
	 * Contenu du widget, une fois les droits vérifiés.
	 *
	 * @param int $exercice Exercice choisi
	 * @param int $max      Nombre de lignes demandé
	 * @return string HTML
	 */
	abstract protected function contenu($exercice, $max);

	/**
	 * Titre du widget.
	 *
	 * @param int $exercice Exercice choisi
	 * @return string
	 */
	abstract protected function titre($exercice);

	/**
	 * @param int $max Nombre de lignes
	 * @return void
	 */
	public function loadBox($max = 5)
	{
		global $user, $langs;

		$langs->loadLangs(array('bills', 'companies', 'products', 'categories', 'statsexercice@statsexercice'));
		$this->max = $max;
		$exercice = statsex_exercice_filtre($this->boxcode);
		$this->info_box_head = statsex_entete($this->titre($exercice));
		if (!$user->hasRight('facture', 'lire')) {
			$this->info_box_contents[0][0] = array('td' => 'class="nohover left"', 'text' => '<span class="opacitymedium">'.$langs->trans("ReadPermissionNotAllowed").'</span>');
			return;
		}
		$html = statsex_filtre_html($this->boxcode, $exercice).$this->contenu($exercice, max(5, (int) $max));
		$this->info_box_contents[0][0] = array('tr' => 'class="oddeven nohover"', 'td' => 'class="nohover center"', 'textnoformat' => $html);
	}

	/**
	 * Affichage du widget (les widgets du cœur passent ainsi leur en-tête et leur contenu à la classe parente).
	 *
	 * @param ?array<array<string,mixed>> $head     Inutilisé
	 * @param ?array<array<string,mixed>> $contents Inutilisé
	 * @param int<0,1>                    $nooutput 1 = renvoyer sans afficher
	 * @return string
	 */
	public function showBox($head = null, $contents = null, $nooutput = 0)
	{
		return parent::showBox($this->info_box_head, $this->info_box_contents, $nooutput);
	}

	/**
	 * Périodes comparées :l'exercice choisi et le précédent, à même date si l'exercice choisi est en cours.
	 *
	 * @param int $exercice Exercice choisi
	 * @return array{0:array{0:int,1:int},1:array{0:int,1:int},2:bool} Bornes N, bornes N-1, à même date
	 */
	protected function periodes($exercice)
	{
		$a_date = ($exercice == statsex_exercice_courant());
		return array(statsex_bornes($exercice, $a_date), statsex_bornes($exercice - 1, $a_date), $a_date);
	}

	/**
	 * Ligne qui précise les périodes comparées, pour l'exercice en cours (les totaux ne couvrent que le début de
	 * l'exercice) ; vide pour un exercice terminé.
	 *
	 * @param array{0:int,1:int} $pn     Bornes N
	 * @param array{0:int,1:int} $pn1    Bornes N-1
	 * @param bool               $a_date Comparaison à même date
	 * @return string HTML
	 */
	protected function lignePeriode($pn, $pn1, $a_date)
	{
		global $langs;

		if (!$a_date) {
			return '';
		}
		return '<div class="statsex-periode opacitymedium">'.$langs->trans('StatsExPeriode', dol_print_date($pn1[0], 'day', 'gmt'), dol_print_date($pn1[1], 'day', 'gmt'), dol_print_date($pn[0], 'day', 'gmt'), dol_print_date($pn[1], 'day', 'gmt')).'</div>';
	}

	/**
	 * Légendes des deux séries comparées, dans l'ordre chronologique : exercice précédent, puis exercice choisi.
	 *
	 * @param int  $exercice Exercice choisi
	 * @param bool $a_date   Comparaison à même date
	 * @return string[]
	 */
	protected function legendes($exercice, $a_date)
	{
		global $langs;

		$n1 = statsex_libelle($exercice - 1);
		return array($a_date ? $langs->trans('StatsExMemeDate', $n1) : $n1, statsex_libelle($exercice).($a_date ? ' '.$langs->trans('StatsExADate') : ''));
	}

	/**
	 * Chiffre d'affaires HT par clé sur une période.
	 *
	 * @param string $cle    Expression SQL de la clé (alias f facture, s tiers, d ligne si $lignes)
	 * @param int    $debut  Timestamp
	 * @param int    $fin    Timestamp
	 * @param bool   $lignes Par ligne de facture (llx_facturedet d) plutôt que par facture
	 * @return array<string,float>
	 */
	protected function caParCle($cle, $debut, $fin, $lignes = false)
	{
		$sql = "SELECT ".$cle." as cle, SUM(".($lignes ? "d.total_ht" : "f.total_ht").") as ht";
		$sql .= " FROM ".MAIN_DB_PREFIX."facture as f";
		$sql .= " JOIN ".MAIN_DB_PREFIX."societe as s ON s.rowid = f.fk_soc";
		if ($lignes) {
			$sql .= " JOIN ".MAIN_DB_PREFIX."facturedet as d ON d.fk_facture = f.rowid";
		}
		$sql .= " WHERE ".statsex_where_factures($this->db, $debut, $fin);
		$sql .= " GROUP BY ".$cle;
		$res = array();
		$resql = $this->db->query($sql);
		if (!$resql) {
			dol_syslog(get_class($this).' '.$this->db->lasterror(), LOG_ERR);
			return $res;
		}
		while ($o = $this->db->fetch_object($resql)) {
			$res[(string) $o->cle] = (float) $o->ht;
		}
		$this->db->free($resql);
		return $res;
	}

	/**
	 * Graphique et tableau « clé : N-1 / N / évolution » (ordre chronologique, comme les graphiques) pour un découpage du chiffre d'affaires : les
	 * clés principales (clesDetaillees), le reste regroupé dans « Autres ».
	 *
	 * @param int                  $exercice Exercice choisi
	 * @param int                  $max      Nombre minimal de clés détaillées
	 * @param string               $cle      Expression SQL de la clé
	 * @param callable             $libelle  Libellé d'une clé : function(string $cle): string
	 * @param string               $titrecol Titre de la colonne des clés
	 * @param bool                 $lignes   Par ligne de facture
	 * @param callable|null        $court    Libellé court d'une clé pour le graphique (par défaut, le libellé tronqué)
	 * @param callable|null        $regroupe Regroupement des clés SQL : function(string $cle): string (la clé du
	 *                                       groupe, passée ensuite à $libelle et $court)
	 * @return string HTML
	 */
	protected function comparaisonCA($exercice, $max, $cle, $libelle, $titrecol, $lignes = false, $court = null, $regroupe = null)
	{
		global $langs;

		list($pn, $pn1, $a_date) = $this->periodes($exercice);
		$n = $this->caParCle($cle, $pn[0], $pn[1], $lignes);
		$n1 = $this->caParCle($cle, $pn1[0], $pn1[1], $lignes);
		if ($regroupe) {
			$n = $this->regrouper($n, $regroupe);
			$n1 = $this->regrouper($n1, $regroupe);
		}
		$cles = $this->clesDetaillees($n, $n1, $max);
		$data = array();
		$lignes_tab = array();
		$reste = array(array_sum($n), array_sum($n1));
		foreach ($cles as $k) {
			$a = isset($n[$k]) ? $n[$k] : 0;
			$b = isset($n1[$k]) ? $n1[$k] : 0;
			$reste[0] -= $a;
			$reste[1] -= $b;
			$lib = $libelle((string) $k);
			$data[] = array($court ? $court((string) $k) : dol_trunc($lib, 18), round($b / 1000, 1), round($a / 1000, 1));
			$lignes_tab[] = array(dol_escape_htmltag($lib), statsex_montant($b), statsex_montant($a), $this->evolution($a, $b));
		}
		$autres = -1;
		if (abs($reste[0]) >= 1 || abs($reste[1]) >= 1) {
			$autres = count($data);
			$data[] = array($langs->transnoentitiesnoconv('StatsExAutres'), round($reste[1] / 1000, 1), round($reste[0] / 1000, 1));
			$lignes_tab[] = array($langs->trans('StatsExAutres'), statsex_montant($reste[1]), statsex_montant($reste[0]), $this->evolution($reste[0], $reste[1]));
		}
		$lignes_tab[] = array('<strong>'.$langs->trans('Total').($a_date ? ' '.$langs->trans('StatsExADate') : '').'</strong>', '<strong>'.statsex_montant(array_sum($n1)).'</strong>', '<strong>'.statsex_montant(array_sum($n)).'</strong>', $this->evolution(array_sum($n), array_sum($n1)));
		if (empty($cles)) {
			return '<span class="opacitymedium">'.$langs->trans('StatsExAucuneFacture').'</span>';
		}
		$leg = $this->legendes($exercice, $a_date);
		$graphe = $this->grapheComparaison($data, $leg, max(150, 24 * count($data) + 20), $autres);
		return $graphe.$this->lignePeriode($pn, $pn1, $a_date).statsex_tableau(array($titrecol, statsex_libelle_court($exercice - 1), statsex_libelle_court($exercice), '%'), $lignes_tab);
	}

	/**
	 * Somme des montants par groupe de clés.
	 *
	 * @param array<string,float> $montants Montants par clé
	 * @param callable            $groupe   function(string $cle): string
	 * @return array<string,float>
	 */
	protected function regrouper($montants, $groupe)
	{
		$res = array();
		foreach ($montants as $k => $v) {
			$g = (string) $groupe((string) $k);
			$res[$g] = (isset($res[$g]) ? $res[$g] : 0) + $v;
		}
		return $res;
	}

	/**
	 * Clés à détailler, les autres allant dans « Autres » : par ordre décroissant (du plus fort des deux exercices),
	 * jusqu'à ce que le reste pèse au plus STATSEXERCICE_PART_AUTRES % du total (10 par défaut), pour les deux
	 * exercices. Au moins $min lignes, au plus STATSEXERCICE_MAX_LIGNES (15). Un reste d'une seule clé est détaillé
	 * plutôt que regroupé.
	 *
	 * @param array<string,float> $n   Montants de l'exercice choisi
	 * @param array<string,float> $n1  Montants de l'exercice précédent
	 * @param int                 $min Nombre minimal de lignes détaillées
	 * @return string[]
	 */
	protected function clesDetaillees($n, $n1, $min)
	{
		$part = getDolGlobalInt('STATSEXERCICE_PART_AUTRES', 10) / 100;
		$plafond = max($min, getDolGlobalInt('STATSEXERCICE_MAX_LIGNES', 15));
		$poids = array();
		foreach (array_unique(array_merge(array_keys($n), array_keys($n1))) as $k) {
			$poids[(string) $k] = max(abs(isset($n[$k]) ? $n[$k] : 0), abs(isset($n1[$k]) ? $n1[$k] : 0));
		}
		arsort($poids);
		$toutes = array_keys($poids);
		$total = array(array_sum($n), array_sum($n1));
		$reste = $total;
		$cles = array();
		foreach ($toutes as $k) {
			$fini = count($cles) >= $min
				&& abs($reste[0]) <= $part * abs($total[0]) && abs($reste[1]) <= $part * abs($total[1]);
			if ($fini || count($cles) >= $plafond) {
				break;
			}
			$cles[] = (string) $k;
			$reste[0] -= isset($n[$k]) ? $n[$k] : 0;
			$reste[1] -= isset($n1[$k]) ? $n1[$k] : 0;
		}
		if (count($toutes) == count($cles) + 1) {
			$cles = $toutes;
		}
		// Affichage : par montant de l'exercice choisi, puis du précédent
		usort($cles, function ($x, $y) use ($n, $n1) {
			$a = array(isset($n[$x]) ? $n[$x] : 0, isset($n1[$x]) ? $n1[$x] : 0);
			$b = array(isset($n[$y]) ? $n[$y] : 0, isset($n1[$y]) ? $n1[$y] : 0);
			return $b <=> $a;
		});
		return $cles;
	}

	/**
	 * Évolution en pourcentage, colorée.
	 *
	 * @param float $a Valeur N
	 * @param float $b Valeur N-1
	 * @return string HTML
	 */
	protected function evolution($a, $b)
	{
		if (abs($b) < 0.5) {
			return '<span class="opacitymedium">–</span>';
		}
		$p = round(($a - $b) / abs($b) * 100);
		return '<span class="'.($p >= 0 ? 'statsex-hausse' : 'statsex-baisse').'">'.($p > 0 ? '+' : '').$p.' %</span>';
	}

	/**
	 * Teinte pâle d'une couleur (mélange avec du blanc).
	 *
	 * @param string $hex   Couleur #rrggbb
	 * @param float  $blanc Part de blanc, de 0 à 1
	 * @return string #rrggbb
	 */
	protected static function pale($hex, $blanc)
	{
		$c = array_map('hexdec', str_split(ltrim($hex, '#'), 2));
		return sprintf('#%02x%02x%02x', ...array_map(function ($v) use ($blanc) {
			return (int) round($v + (255 - $v) * $blanc);
		}, $c));
	}

	/**
	 * Graphique à barres horizontales « exercice précédent / exercice choisi » : une teinte de PALETTE par ligne,
	 * pâle pour l'exercice précédent, pleine pour l'exercice choisi, gris pour « Autres ». DolGraph ne donne qu'une
	 * couleur par série : chaque série reçoit une couleur repère, remplacée ensuite dans le code chart.js généré par
	 * un tableau de couleurs, une par barre. La légende de chart.js (qui ne montrerait que la 1re teinte) est
	 * remplacée par une légende HTML en gris, pâle et plein.
	 *
	 * @param array<int,array<int,int|float|string>> $data    Lignes : libellé, valeur N-1, valeur N
	 * @param string[]                                $legende Noms des deux séries (N-1, N)
	 * @param int                                     $hauteur Hauteur en px
	 * @param int                                     $autres  Indice de la ligne « Autres », -1 sans elle
	 * @return string HTML
	 */
	protected function grapheComparaison($data, $legende, $hauteur, $autres)
	{
		global $langs;

		$pleines = array();
		foreach (array_keys($data) as $i) {
			$pleines[] = ($i === $autres) ? self::GRIS : self::PALETTE[$i % count(self::PALETTE)];
		}
		$pales = array_map(function ($c) {
			return self::pale($c, self::PALE);
		}, $pleines);
		$reperes = array('#010203', '#040506');	// couleurs repères, remplacées ci-dessous
		$html = $this->graphe($data, $legende, 'horizontalbars', $langs->transnoentitiesnoconv('StatsExMontantK'), $hauteur, $reperes, 0);
		foreach (array($pales, $pleines) as $k => $couleurs) {
			$js = "['".implode("', '", $couleurs)."']";
			$html = str_replace(array("backgroundColor: '".$reperes[$k]."'", "borderColor: '".$reperes[$k]."'"), array('backgroundColor: '.$js, 'borderColor: '.$js), $html);
		}
		$leg = '<div class="statsex-legende">';
		foreach (array(self::pale(self::GRIS, self::PALE), self::GRIS) as $k => $c) {
			$leg .= '<span class="statsex-pastille" style="background: '.$c.'"></span>'.dol_escape_htmltag($legende[$k]).' ';
		}
		return $leg.'</div>'.$html;
	}

	/**
	 * Graphique chart.js (DolGraph), sans fichier image.
	 *
	 * @param array<int,array<int,int|float|string>> $data    Lignes : libellé puis une valeur par série
	 * @param string[]                                $legende Nom des séries
	 * @param string                                  $type    bars, horizontalbars…
	 * @param string                                  $ylabel  Libellé de l'axe des valeurs
	 * @param int                                     $hauteur Hauteur en px
	 * @param string[]                                $couleurs Couleur de chaque série
	 * @param int                                     $legendechart 1 = légende de chart.js, 0 = sans
	 * @return string HTML
	 */
	protected function graphe($data, $legende, $type, $ylabel, $hauteur, $couleurs, $legendechart = 1)
	{
		global $conf, $langs;

		if (empty($conf->use_javascript_ajax)) {
			$langs->load("errors");
			return '<span class="opacitymedium">'.$langs->trans("WarningFeatureDisabledWithDisplayOptimizedForBlindNoJs").'</span>';
		}
		$px = new DolGraph();
		if ($px->isGraphKo()) {
			return '';
		}
		$px->SetData($data);
		$px->SetLegend($legende);
		$px->SetType(array_fill(0, count($legende), $type));
		$px->SetDataColor($couleurs);
		$px->setShowLegend($legendechart);
		$px->SetMaxValue($px->GetCeilMaxValue());
		$px->SetMinValue(min(0, $px->GetFloorMinValue()));
		$px->SetWidth('100%');
		$px->SetHeight($hauteur);
		$px->SetYLabel($ylabel);
		$px->SetShading(3);
		$px->SetHorizTickIncrement(1);
		$px->SetCssPrefix("cssboxes");
		$px->mode = 'depth';
		$px->draw('statsex_'.$this->boxcode);
		return $px->show();
	}
}
