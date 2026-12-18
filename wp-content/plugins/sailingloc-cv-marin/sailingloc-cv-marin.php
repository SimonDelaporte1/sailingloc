<?php
/**
 * Plugin Name:       SailingLoc – CV Marin
 * Description:       CV Marin du locataire : niveau d'expérience, permis et certifications, bateaux déjà pilotés, expérience chiffrée, chef de bord, zones de navigation et présentation. Rempli dans « Mon compte › Mon CV Marin », pendant la demande de réservation (encart replié de la validation de la commande, pour un voilier ou un bateau sans skipper), ou après la demande par un lien dédié (compte, ou lien secret d'une demande faite sans compte, sur la page « Mon CV Marin »). Lu par le propriétaire dans le détail de la demande (tableau de bord WC Vendors), avec un état vide qui invite à contacter le locataire. Statut « vérifié » réglé par l'administration (profil du compte, écran de la commande).
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Text Domain:       sailingloc-cv-marin
 *
 * @package Sailingloc_Cv_Marin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-sailingloc-cv-marin-donnees.php';
require_once __DIR__ . '/includes/class-sailingloc-cv-marin-vue.php';
require_once __DIR__ . '/includes/class-sailingloc-cv-marin-compte.php';
require_once __DIR__ . '/includes/class-sailingloc-cv-marin-page.php';
require_once __DIR__ . '/includes/class-sailingloc-cv-marin-reservation.php';
require_once __DIR__ . '/includes/class-sailingloc-cv-marin-proprietaire.php';
require_once __DIR__ . '/includes/class-sailingloc-cv-marin-admin.php';
require_once __DIR__ . '/includes/class-sailingloc-cv-marin-confidentialite.php';

/**
 * Extension « CV Marin ».
 */
final class Sailingloc_Cv_Marin {

	/** Version (feuilles de styles et script). */
	const VERSION = '1.0.0';

	/** Feuille de styles et script. */
	const HANDLE = 'sailingloc-cv-marin';

	/** Nom des champs du formulaire (« sailingloc_cv_marin[niveau] »…). */
	const FIELD = 'sailingloc_cv_marin';

	/** Champ caché : formulaire envoyé (« compte » ou « page »). */
	const ACTION_FIELD = 'sailingloc_cv_marin_action';

	/** Option : règles de réécriture à régénérer (nouveau point d'accès du compte). */
	const FLUSH_OPTION = 'sailingloc_cv_marin_flush';

	/**
	 * Feuille de styles et script à charger sur la page affichée.
	 *
	 * @var array « style », « script » (bool), « checkout » (script de la validation de commande).
	 */
	private static $assets = array(
		'style'    => false,
		'script'   => false,
		'checkout' => false,
	);

	/**
	 * Branche l'extension.
	 */
	public static function init() {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}

		Sailingloc_Cv_Marin_Compte::init();
		Sailingloc_Cv_Marin_Page::init();
		Sailingloc_Cv_Marin_Reservation::init();
		Sailingloc_Cv_Marin_Proprietaire::init();
		Sailingloc_Cv_Marin_Admin::init();
		Sailingloc_Cv_Marin_Confidentialite::init();

		// Après l'ajout des points d'accès de WooCommerce (init, priorité 10).
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
	}

	/**
	 * Activation : page « Mon CV Marin » (lien des demandes faites sans compte) et règles de
	 * réécriture à régénérer au prochain chargement (point d'accès « cv-marin » du compte).
	 */
	public static function activate() {
		update_option( self::FLUSH_OPTION, 1, false );

		if ( function_exists( 'WC' ) ) {
			Sailingloc_Cv_Marin_Page::create();
		}
	}

	/**
	 * Régénère les règles de réécriture une fois après l'activation.
	 */
	public static function maybe_flush() {
		if ( get_option( self::FLUSH_OPTION ) ) {
			delete_option( self::FLUSH_OPTION );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Demande la feuille de styles (et le script) sur la page affichée. À appeler avant
	 * « wp_enqueue_scripts » (priorité 20), par exemple depuis « wp » ou « template_redirect ».
	 *
	 * @param bool $script   Script du formulaire.
	 * @param bool $checkout Script de la validation de commande (données de WooCommerce).
	 */
	public static function need_assets( $script = false, $checkout = false ) {
		self::$assets['style']    = true;
		self::$assets['script']   = self::$assets['script'] || $script || $checkout;
		self::$assets['checkout'] = self::$assets['checkout'] || $checkout;
	}

	/**
	 * Charge la feuille de styles et le script demandés.
	 */
	public static function enqueue() {
		Sailingloc_Cv_Marin_Compte::detect_assets();
		Sailingloc_Cv_Marin_Page::detect_assets();
		Sailingloc_Cv_Marin_Reservation::detect_assets();
		Sailingloc_Cv_Marin_Proprietaire::detect_assets();

		if ( ! self::$assets['style'] ) {
			return;
		}

		wp_enqueue_style( self::HANDLE, plugins_url( 'assets/cv-marin.css', __FILE__ ), array(), self::VERSION );

		if ( self::$assets['script'] ) {
			// À la validation de commande, le script transmet les réponses aux données de WooCommerce.
			$deps = self::$assets['checkout'] ? array( 'wp-data', 'wc-blocks-data-store' ) : array();

			wp_enqueue_script(
				self::HANDLE,
				plugins_url( 'assets/cv-marin.js', __FILE__ ),
				$deps,
				self::VERSION,
				array(
					'in_footer' => true,
					'strategy'  => self::$assets['checkout'] ? '' : 'defer',
				)
			);
		}
	}

	/**
	 * Gabarit de l'extension, rendu dans un tampon.
	 *
	 * @param string $name Gabarit (templates/{name}.php).
	 * @param array  $data Données.
	 * @return string
	 */
	public static function view( $name, $data ) {
		ob_start();
		include __DIR__ . '/templates/' . $name . '.php';

		return (string) ob_get_clean();
	}

	/**
	 * Saisie envoyée du formulaire (tableau « sailingloc_cv_marin »).
	 *
	 * @return array
	 */
	public static function posted() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce vérifié par l'appelant ; valeurs nettoyées par Sailingloc_Cv_Marin_Donnees::validate().
		return isset( $_POST[ self::FIELD ] ) && is_array( $_POST[ self::FIELD ] ) ? wp_unslash( $_POST[ self::FIELD ] ) : array();
	}

	/**
	 * Formulaire envoyé : « compte », « page », ou vide.
	 *
	 * @return string
	 */
	public static function posted_action() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Vérifié par l'appelant.
		return isset( $_POST[ self::ACTION_FIELD ] ) && is_string( $_POST[ self::ACTION_FIELD ] ) ? sanitize_key( wp_unslash( $_POST[ self::ACTION_FIELD ] ) ) : '';
	}

	/**
	 * Adresse de la page Contact (bloc de l'extension « Page Contact », sinon page « contact »).
	 *
	 * @return string
	 */
	public static function contact_url() {
		$page_id = method_exists( 'Sailingloc_Page_Contact', 'find_contact_page' ) ? (int) Sailingloc_Page_Contact::find_contact_page() : 0;
		$page    = $page_id ? get_post( $page_id ) : get_page_by_path( 'contact' );

		return $page instanceof WP_Post && 'publish' === $page->post_status ? (string) get_permalink( $page ) : '';
	}
}

register_activation_hook( __FILE__, array( 'Sailingloc_Cv_Marin', 'activate' ) );
add_action( 'plugins_loaded', array( 'Sailingloc_Cv_Marin', 'init' ) );
