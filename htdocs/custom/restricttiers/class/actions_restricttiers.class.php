<?php
/* Copyright (C) 2026 Watt & Sea - GPL v3 or later */

/**
 * \file    restricttiers/class/actions_restricttiers.class.php
 * \ingroup restricttiers
 * \brief   Hooks : refus d'accès (fiches, documents, API) et filtrage des listes pour les tiers restreints.
 */
require_once __DIR__.'/../lib/restricttiers.lib.php';

/**
 * Hooks du module RestrictTiers
 */
class ActionsRestricttiers
{
	/** @var DoliDB */
	public $db;
	/** @var string */
	public $error = '';
	/** @var string[] */
	public $errors = array();
	/** @var array<string,mixed> */
	public $results = array();
	/** @var string */
	public $resprints = '';
	/** @var int Passer avant les autres modules */
	public $priority = 10;

	/**
	 * feature de restrictedArea() (ou tableandshare explicite) => table de l'objet.
	 * Clé "feature/feature2" pour le module fournisseur.
	 */
	const TABLES = array(
		'societe' => 'societe',
		'contact' => 'socpeople',
		'socpeople' => 'socpeople',
		'facture' => 'facture',
		'commande' => 'commande',
		'propal' => 'propal',
		'expedition' => 'expedition',
		'reception' => 'reception',
		'supplier_proposal' => 'supplier_proposal',
		'contrat' => 'contrat',
		'projet' => 'projet',
		'ficheinter' => 'fichinter',
		'fournisseur/facture' => 'facture_fourn',
		'fournisseur/commande' => 'commande_fournisseur',
		'facture_fourn' => 'facture_fourn',
		'commande_fournisseur' => 'commande_fournisseur',
		'paiement' => 'paiement',
		'paiementfourn' => 'paiementfourn',
	);

	/** Paiements : tiers lus via les factures réglées. */
	const PAIEMENTS = array(
		'paiement' => array('paiement_facture', 'fk_paiement', 'fk_facture', 'facture'),
		'paiementfourn' => array('paiementfourn_facturefourn', 'fk_paiementfourn', 'fk_facturefourn', 'facture_fourn'),
	);

	/**
	 * Contexte de liste => clause WHERE ({ids} = ids restreints, {p} = préfixe des tables).
	 * Les listes "s" joignent llx_societe en "s". paymentlist : la 2e requête (orphelins) n'a pas "s", d'où le filtre sur p.rowid.
	 * paymentsupplierlist : hook absent du cœur Dolibarr, ajouté dans le fork (fourn/paiement/list.php).
	 */
	const LISTES = array(
		'thirdpartylist' => 's', 'customerlist' => 's', 'supplierlist' => 's', 'prospectlist' => 's', 'contactlist' => 's',
		'invoicelist' => 's', 'supplierinvoicelist' => 's', 'orderlist' => 's', 'supplierorderlist' => 's', 'propallist' => 's',
		'supplier_proposallist' => 's', 'shipmentlist' => 's', 'receptionlist' => 's', 'contractlist' => 's', 'projectlist' => 's',
		'paymentsupplierlist' => 's',
		'paymentlist' => ' AND p.rowid NOT IN (SELECT rtpf.fk_paiement FROM {p}paiement_facture AS rtpf INNER JOIN {p}facture AS rtf ON rtf.rowid = rtpf.fk_facture WHERE rtf.fk_soc IN ({ids}))',
	);

	/** modulepart de document.php / viewimage.php => table (ref = dossier du fichier ; societe/socpeople : id). */
	const DOCUMENTS = array(
		'facture' => 'facture', 'invoice' => 'facture', 'apercufacture' => 'facture',
		'facture_fournisseur' => 'facture_fourn', 'invoice_supplier' => 'facture_fourn', 'supplier_invoice' => 'facture_fourn', 'apercusupplier_invoice' => 'facture_fourn',
		'commande' => 'commande', 'order' => 'commande', 'apercucommande' => 'commande',
		'commande_fournisseur' => 'commande_fournisseur', 'order_supplier' => 'commande_fournisseur', 'supplier_order' => 'commande_fournisseur', 'apercusupplier_order' => 'commande_fournisseur',
		'propal' => 'propal', 'propale' => 'propal', 'apercupropal' => 'propal',
		'supplier_proposal' => 'supplier_proposal', 'apercusupplier_proposal' => 'supplier_proposal',
		'expedition' => 'expedition', 'shipment' => 'expedition', 'shipping' => 'expedition',
		'reception' => 'reception',
		'contract' => 'contrat', 'apercucontract' => 'contrat',
		'project' => 'projet',
		'ficheinter' => 'fichinter', 'fichinter' => 'fichinter', 'apercufichinter' => 'fichinter', 'apercuficheinter' => 'fichinter',
		'societe' => 'societe', 'thirdparty' => 'societe', 'company' => 'societe',
		'contact' => 'socpeople', 'socpeople' => 'socpeople',
	);

	/**
	 * @param DoliDB $db Base de données
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Refuse l'accès à une fiche (tiers, document commercial, paiement) appartenant à un tiers restreint.
	 *
	 * @param array<string,mixed> $parameters  Paramètres de restrictedArea()
	 * @param CommonObject|null   $object      Objet
	 * @param string              $action      Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int 0 : laisser les contrôles standards s'appliquer
	 */
	public function restrictedArea($parameters, &$object, &$action, $hookmanager)
	{
		global $user;

		if (!restricttiers_est_restreint($user)) {
			return 0;
		}
		$objectid = (string) ($parameters['objectid'] ?? '');
		if ($objectid === '' || $objectid === '0' || ($parameters['dbt_select'] ?? 'rowid') !== 'rowid') {
			return 0;
		}
		$table = $this->table($parameters);
		$ids = array_filter(array_map('intval', explode(',', $objectid)));
		if ($table === '' || !$ids) {
			return 0;
		}
		if ($this->concerneRestreint($table, 'rowid', $ids)) {
			dol_syslog('restricttiers: fiche refusée user='.$user->id.' table='.$table.' ids='.implode(',', $ids), LOG_NOTICE);
			$this->results = array('result' => 0);
		}
		return 0;
	}

	/**
	 * Exclut les tiers restreints des listes.
	 *
	 * @param array<string,mixed> $parameters  Paramètres
	 * @param CommonObject|null   $object      Objet
	 * @param string              $action      Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int
	 */
	public function printFieldListWhere($parameters, &$object, &$action, $hookmanager)
	{
		global $user;

		// showrefnav : appel depuis la navigation précédent/suivant d'une fiche, requête sans alias "s"
		if (!empty($parameters['showrefnav']) || !restricttiers_est_restreint($user)) {
			return 0;
		}
		$ids = implode(',', restricttiers_ids());
		foreach (explode(':', $parameters['context'] ?? '') as $context) {
			if (isset(self::LISTES[$context])) {
				$clause = self::LISTES[$context];
				if ($clause === 's') {
					$clause = ' AND (s.rowid IS NULL OR s.rowid NOT IN ({ids}))';
				}
				$this->resprints = str_replace(array('{ids}', '{p}'), array($ids, $this->db->prefix()), $clause);
				break;
			}
		}
		return 0;
	}

	/**
	 * Exclut les tiers restreints des listes déroulantes de tiers.
	 *
	 * @param array<string,mixed> $parameters  Paramètres
	 * @param CommonObject|null   $object      Objet
	 * @param string              $action      Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int
	 */
	public function selectThirdpartyListWhere($parameters, &$object, &$action, $hookmanager)
	{
		global $user;

		if (restricttiers_est_restreint($user)) {
			$this->resprints = ' AND s.rowid NOT IN ('.implode(',', restricttiers_ids()).')';
		}
		return 0;
	}

	/**
	 * Exclut les contacts des tiers restreints des listes déroulantes de contacts.
	 *
	 * @param array<string,mixed> $parameters  Paramètres
	 * @param CommonObject|null   $object      Objet
	 * @param string              $action      Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int
	 */
	public function selectContactListWhere($parameters, &$object, &$action, $hookmanager)
	{
		global $user;

		if (restricttiers_est_restreint($user)) {
			$this->resprints = ' AND (sp.fk_soc IS NULL OR sp.fk_soc NOT IN ('.implode(',', restricttiers_ids()).'))';
		}
		return 0;
	}

	/**
	 * Téléchargement (document.php), quel que soit le modulepart : refus si le fichier appartient à un objet
	 * d'un tiers restreint. Les URL sont devinables (ref séquentielle), d'où ce contrôle.
	 *
	 * @param array<string,mixed> $parameters  Paramètres
	 * @param object              $object      Objet
	 * @param string              $action      Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int
	 */
	public function downloadDocument($parameters, &$object, &$action, $hookmanager)
	{
		global $user;

		$this->refuserDocument((string) GETPOST('modulepart', 'alpha'), (string) ($parameters['original_file'] ?? ''), $user);
		return 0;
	}

	/**
	 * Contrôle d'accès générique aux fichiers (viewimage.php et modules sans traitement dédié dans files.lib.php).
	 *
	 * @param array<string,mixed> $parameters  Paramètres de dol_check_secure_access_document()
	 * @param CommonObject|null   $object      Objet
	 * @param string              $action      Action
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int
	 */
	public function checkSecureAccess($parameters, &$object, &$action, $hookmanager)
	{
		$this->refuserDocument((string) ($parameters['modulepart'] ?? ''), (string) ($parameters['original_file'] ?? ''), $parameters['fuser'] ?? null);
		return 0;
	}

	/**
	 * Arrête la page (accès refusé) si le dossier du fichier est celui d'un objet d'un tiers restreint.
	 *
	 * @param string    $modulepart Modulepart
	 * @param string    $fichier    Chemin du fichier (relatif ou complet)
	 * @param User|null $fuser      Utilisateur
	 * @return void
	 */
	private function refuserDocument($modulepart, $fichier, $fuser)
	{
		$table = self::DOCUMENTS[$modulepart] ?? '';
		if ($table === '' || !restricttiers_est_restreint($fuser)) {
			return;
		}
		$dossier = dirname(str_replace('\\', '/', $fichier));
		if (basename($dossier) === 'thumbs') {
			$dossier = dirname($dossier);
		}
		$cle = basename($dossier);
		if ($cle === '' || $cle === '.') {
			return;
		}
		$refuse = in_array($table, array('societe', 'socpeople'), true)
			? ((int) $cle > 0 && $this->concerneRestreint($table, 'rowid', array((int) $cle)))
			: $this->concerneRestreint($table, 'ref', array($cle));
		if ($refuse) {
			dol_syslog('restricttiers: document refusé user='.$fuser->id.' modulepart='.$modulepart.' dossier='.$cle, LOG_NOTICE);
			accessforbidden('', 0, 0, 1);
			exit;
		}
	}

	/**
	 * API REST : appel refusé (403) pour un utilisateur restreint.
	 * Les endpoints n'ont pas de point d'accroche après authentification ; on identifie donc la clé comme
	 * DolibarrApiAccess::__isAllowed() (clé utilisateur ou table oauth_token) avant l'appel.
	 *
	 * @param array<string,mixed> $parameters  Paramètres
	 * @param object              $object      Objet API
	 * @param string              $action      Méthode HTTP
	 * @param HookManager         $hookmanager Gestionnaire de hooks
	 * @return int
	 */
	public function beforeApiCall($parameters, &$object, &$action, $hookmanager)
	{
		if (!restricttiers_ids() || ($parameters['classfile'] ?? '') === 'login') {
			return 0;
		}
		$cle = $this->cleApi();
		if ($cle === '') {
			return 0;
		}
		$enc = dolEncrypt($cle, '', '', 'dolibarr');
		$p = $this->db->prefix();
		$sql = "SELECT u.rowid FROM ".$p."user AS u WHERE u.api_key = '".$this->db->escape($cle)."' OR u.api_key = '".$this->db->escape($enc)."'";
		$sql .= " UNION SELECT oat.fk_user FROM ".$p."oauth_token AS oat WHERE oat.service = 'dolibarr_rest_api'";
		$sql .= " AND (oat.tokenstring = '".$this->db->escape($cle)."' OR oat.tokenstring = '".$this->db->escape($enc)."')";
		$resql = $this->db->query($sql);
		if (!$resql) {
			return 0;
		}
		require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';
		while ($obj = $this->db->fetch_object($resql)) {
			$u = new User($this->db);
			if ($u->fetch((int) $obj->rowid) > 0) {
				$u->loadRights();
				if (restricttiers_est_restreint($u)) {
					dol_syslog('restricttiers: API refusée user='.$u->id, LOG_NOTICE);
					header('HTTP/1.1 403 Forbidden');
					header('Content-Type: application/json');
					print json_encode(array('error' => array('code' => 403, 'message' => 'Forbidden: API reserved to users allowed to see restricted third parties (module restricttiers)')));
					exit;
				}
			}
		}
		return 0;
	}

	/**
	 * Clé API de la requête, lue comme DolibarrApiAccess::__isAllowed().
	 *
	 * @return string
	 */
	private function cleApi()
	{
		$cle = '';
		if (isset($_GET['api_key'])) {
			$cle = $_GET['api_key'];
		}
		if (isset($_GET['DOLAPIKEY'])) {
			$cle = $_GET['DOLAPIKEY'];
		}
		if (isset($_SERVER['HTTP_DOLAPIKEY'])) {
			$cle = $_SERVER['HTTP_DOLAPIKEY'];
		} elseif ($cle === '' && function_exists('getallheaders')) {
			$headers = getallheaders();
			$cle = preg_replace('/^Bearer\s+/i', '', empty($headers['Authorization']) ? '' : $headers['Authorization']);
		}
		return dol_string_nounprintableascii((string) $cle, 1);
	}

	/**
	 * Table à interroger selon les paramètres de restrictedArea().
	 *
	 * @param array<string,mixed> $parameters Paramètres
	 * @return string Table sans préfixe, '' si inconnue
	 */
	private function table($parameters)
	{
		// tableandshare explicite ('facture_fourn', 'socpeople&societe', 'paiement') ; '&societe' => vide
		$explicite = explode('&', (string) ($parameters['tableandshare'] ?? ''))[0];
		if ($explicite !== '') {
			return self::TABLES[$explicite] ?? '';
		}
		$feature = preg_split('/[&|]/', (string) ($parameters['features'] ?? ''))[0];
		$feature2 = explode('|', (string) ($parameters['feature2'] ?? ''))[0];
		return self::TABLES[$feature.'/'.$feature2] ?? (self::TABLES[$feature] ?? '');
	}

	/**
	 * Un des objets appartient-il à un tiers restreint ?
	 *
	 * @param string            $table   Table sans préfixe
	 * @param string            $colonne 'rowid' ou 'ref'
	 * @param array<int|string> $valeurs Ids ou refs
	 * @return bool
	 */
	private function concerneRestreint($table, $colonne, $valeurs)
	{
		$restreints = implode(',', restricttiers_ids());
		if ($table === 'societe') {
			return (bool) array_intersect(array_map('intval', $valeurs), restricttiers_ids());
		}
		$p = $this->db->prefix();
		$in = $colonne === 'rowid'
			? implode(',', array_map('intval', $valeurs))
			: "'".implode("','", array_map(array($this->db, 'escape'), $valeurs))."'";
		if (isset(self::PAIEMENTS[$table])) {
			list($lien, $fkp, $fkf, $tf) = self::PAIEMENTS[$table];
			$sql = "SELECT 1 FROM ".$p.$lien." AS l INNER JOIN ".$p.$tf." AS f ON f.rowid = l.".$fkf;
			$sql .= " WHERE l.".$fkp." IN (".$in.") AND f.fk_soc IN (".$restreints.")";
		} else {
			$sql = "SELECT 1 FROM ".$p.$table." WHERE ".$colonne." IN (".$in.") AND fk_soc IN (".$restreints.")";
		}
		$resql = $this->db->query($sql.' LIMIT 1');
		if (!$resql) {
			dol_syslog('restricttiers: '.$this->db->lasterror(), LOG_ERR);
			return false;
		}
		return $this->db->num_rows($resql) > 0;
	}
}
