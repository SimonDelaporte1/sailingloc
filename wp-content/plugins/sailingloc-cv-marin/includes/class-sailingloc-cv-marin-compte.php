<?php
/**
 * Compte client : page « Mon CV Marin » (création et modification du CV du compte) et rappel sur
 * une location de « Mes locations ».
 *
 * @package Sailingloc_Cv_Marin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mon CV Marin.
 */
final class Sailingloc_Cv_Marin_Compte {

	/** Point d'accès du compte client (« /mon-compte/cv-marin/ »). */
	const ENDPOINT = 'cv-marin';

	/** Jeton du formulaire. */
	const NONCE       = 'sailingloc-cv-marin-compte';
	const NONCE_FIELD = 'sailingloc_cv_marin_jeton_compte';

	/**
	 * Erreurs du formulaire envoyé, par champ.
	 *
	 * @var string[]
	 */
	private static $errors = array();

	/**
	 * Valeurs envoyées (réaffichées avec les erreurs).
	 *
	 * @var array|null
	 */
	private static $values = null;

	/**
	 * Branche les filtres.
	 */
	public static function init() {
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'query_vars' ) );
		// Après les libellés de l'habillage (20), avant « Mes données personnelles » (30).
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu_items' ), 25 );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', array( __CLASS__, 'title' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'render' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_post' ), 20 );
		// Après le bandeau d'assistance de l'habillage (5).
		add_action( 'woocommerce_view_order', array( __CLASS__, 'view_order' ), 6 );
	}

	/**
	 * Déclare le point d'accès à WooCommerce.
	 *
	 * @param string[] $vars Points d'accès.
	 * @return string[]
	 */
	public static function query_vars( $vars ) {
		$vars[ self::ENDPOINT ] = self::ENDPOINT;

		return $vars;
	}

	/**
	 * Entrée du menu du compte, juste après « Mes locations ».
	 *
	 * @param string[] $items Entrées.
	 * @return string[]
	 */
	public static function menu_items( $items ) {
		$out = array();

		foreach ( $items as $key => $label ) {
			$out[ $key ] = $label;

			if ( 'orders' === $key ) {
				$out[ self::ENDPOINT ] = self::title();
			}
		}

		if ( ! isset( $out[ self::ENDPOINT ] ) ) {
			$out = array_merge( array_slice( $out, 0, 1, true ), array( self::ENDPOINT => self::title() ), array_slice( $out, 1, null, true ) );
		}

		return $out;
	}

	/**
	 * Titre de la page.
	 *
	 * @return string
	 */
	public static function title() {
		return __( 'Mon CV Marin', 'sailingloc-cv-marin' );
	}

	/**
	 * Adresse de la page.
	 *
	 * @return string
	 */
	public static function url() {
		return wc_get_account_endpoint_url( self::ENDPOINT );
	}

	/**
	 * Sommes-nous sur « Mon CV Marin » ?
	 *
	 * @return bool
	 */
	public static function is_endpoint() {
		return function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( self::ENDPOINT );
	}

	/**
	 * Feuille de styles et script : sur « Mon CV Marin » et sur une location (rappel).
	 */
	public static function detect_assets() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		if ( self::is_endpoint() ) {
			Sailingloc_Cv_Marin::need_assets( true );
		} elseif ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'view-order' ) ) {
			Sailingloc_Cv_Marin::need_assets();
		}
	}

	/**
	 * Traite le formulaire : enregistre le CV du compte connecté, puis revient sur la page (un
	 * rechargement ne renvoie pas le formulaire).
	 */
	public static function handle_post() {
		if ( 'compte' !== Sailingloc_Cv_Marin::posted_action() || ! is_user_logged_in() ) {
			return;
		}

		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) && is_string( $_POST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ) : '';
		$raw   = Sailingloc_Cv_Marin::posted();

		self::$values = Sailingloc_Cv_Marin_Donnees::posted_values( $raw );

		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			wc_add_notice( __( 'La page a expiré : vos réponses sont toujours là, cliquez à nouveau sur « Enregistrer mon CV Marin ».', 'sailingloc-cv-marin' ), 'error' );
			return;
		}

		$result = Sailingloc_Cv_Marin_Donnees::validate( $raw );

		if ( $result['empty'] ) {
			$result['errors']['niveau'] = Sailingloc_Cv_Marin_Donnees::messages()['niveau_requis'];
		}

		if ( $result['errors'] ) {
			self::$errors = $result['errors'];
			return;
		}

		Sailingloc_Cv_Marin_Donnees::save_user_cv( get_current_user_id(), $result['cv'] );

		wc_add_notice( __( 'Votre CV Marin est enregistré. Les propriétaires des bateaux que vous demandez à louer le verront avec vos demandes.', 'sailingloc-cv-marin' ), 'success' );
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Contenu de la page.
	 */
	public static function render() {
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return;
		}

		$cv = Sailingloc_Cv_Marin_Donnees::get_user_cv( $user_id );

		echo Sailingloc_Cv_Marin::view( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gabarit échappé.
			'compte',
			array(
				'state'   => Sailingloc_Cv_Marin_Donnees::state( $cv ),
				'missing' => Sailingloc_Cv_Marin_Donnees::missing( $cv ),
				'rows'    => Sailingloc_Cv_Marin_Vue::rows( $cv ? $cv : array() ),
				'form'    => Sailingloc_Cv_Marin_Vue::form(
					array(
						'context' => 'compte',
						'cv'      => null !== self::$values ? self::$values : ( $cv ? $cv : Sailingloc_Cv_Marin_Donnees::vide() ),
						'errors'  => self::$errors,
						'action'  => self::url(),
						'hidden'  => array( Sailingloc_Cv_Marin::ACTION_FIELD => 'compte' ),
						'nonce'   => array( self::NONCE, self::NONCE_FIELD ),
					)
				),
			)
		);
	}

	/**
	 * Rappel sur une location de « Mes locations » : CV joint, ou à compléter.
	 *
	 * @param int $order_id Commande.
	 */
	public static function view_order( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order || (int) $order->get_customer_id() !== get_current_user_id() || ! $order->has_status( array( 'pending', 'on-hold', 'processing' ) ) ) {
			return;
		}

		echo Sailingloc_Cv_Marin_Reservation::reminder( $order, 'location' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gabarit échappé.
	}
}
