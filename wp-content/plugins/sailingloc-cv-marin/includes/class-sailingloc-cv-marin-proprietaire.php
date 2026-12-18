<?php
/**
 * Tableau de bord du propriétaire (WC Vendors) : encart « CV Marin du locataire » dans le détail
 * d'une demande de réservation.
 *
 * WC Vendors affiche ce détail dans deux fenêtres, chacune avec son modèle :
 * - « order_details.php » (page des commandes) : l'encart passe par son action
 *   « wcvendors_order_before_items_detail », entre les coordonnées et les bateaux ;
 * - « order-popup-details.php » (dernières commandes de l'accueil du tableau de bord), sans action :
 *   l'encart est inséré à la même place dans le HTML du modèle.
 * La commande affichée est lue dans les variables du modèle (action « woocommerce_before_template_part »).
 *
 * L'encart n'est affiché qu'au propriétaire d'un des bateaux demandés (ou à la gestion de la
 * boutique). Coordonnées du locataire : selon les réglages de WC Vendors (e-mail, téléphone).
 *
 * @package Sailingloc_Cv_Marin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Propriétaire.
 */
final class Sailingloc_Cv_Marin_Proprietaire {

	/** Modèles de WC Vendors du détail d'une commande. */
	const DETAILS = 'order_details.php';
	const POPUP   = 'order-popup-details.php';

	/** Repère d'insertion dans la fenêtre de l'accueil du tableau de bord. */
	const POPUP_MARKER = '<div class="wcv-order-popup-details';

	/**
	 * Commande du modèle en cours d'affichage.
	 *
	 * @var WC_Order|null
	 */
	private static $order = null;

	/**
	 * Tampons ouverts (fenêtre de l'accueil du tableau de bord).
	 *
	 * @var int
	 */
	private static $buffers = 0;

	/**
	 * Branche l'encart.
	 */
	public static function init() {
		add_action( 'woocommerce_before_template_part', array( __CLASS__, 'before_template' ), 10, 4 );
		add_action( 'woocommerce_after_template_part', array( __CLASS__, 'after_template' ), 10, 4 );
		add_action( 'wcvendors_order_before_items_detail', array( __CLASS__, 'print_panel' ) );
	}

	/**
	 * Page du tableau de bord de WC Vendors ?
	 *
	 * @return bool
	 */
	public static function is_dashboard() {
		if ( class_exists( 'Sailingloc_Habillage_Templates' ) ) {
			return Sailingloc_Habillage_Templates::is_vendor_page();
		}

		$page = is_page() ? get_queried_object() : null;

		return $page instanceof WP_Post && in_array( (int) $page->ID, array_map( 'intval', (array) get_option( 'wcvendors_vendor_dashboard_page_id', array() ) ), true );
	}

	/**
	 * Feuille de styles sur le tableau de bord, pour un propriétaire.
	 */
	public static function detect_assets() {
		if ( is_user_logged_in() && self::is_dashboard() ) {
			Sailingloc_Cv_Marin::need_assets();
		}
	}

	/**
	 * Début d'un modèle : retient la commande du détail ; met de côté la fenêtre de l'accueil.
	 *
	 * @param string $template_name Modèle.
	 * @param string $template_path Dossier.
	 * @param string $located       Fichier.
	 * @param array  $args          Variables du modèle.
	 */
	public static function before_template( $template_name, $template_path = '', $located = '', $args = array() ) {
		if ( self::DETAILS !== $template_name && self::POPUP !== $template_name ) {
			return;
		}

		self::$order = isset( $args['order'] ) && $args['order'] instanceof WC_Order ? $args['order'] : null;

		if ( self::POPUP === $template_name && self::$order ) {
			ob_start();
			++self::$buffers;
		}
	}

	/**
	 * Fin d'un modèle : encart inséré dans la fenêtre de l'accueil.
	 *
	 * @param string $template_name Modèle.
	 * @param string $template_path Dossier.
	 * @param string $located       Fichier.
	 * @param array  $args          Variables du modèle.
	 */
	public static function after_template( $template_name, $template_path = '', $located = '', $args = array() ) {
		if ( self::POPUP === $template_name && self::$buffers > 0 ) {
			--self::$buffers;
			$html  = (string) ob_get_clean();
			$panel = self::$order ? self::panel( self::$order, 'popup' ) : '';
			$at    = strpos( $html, self::POPUP_MARKER );

			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Modèle de WC Vendors et gabarit échappé.
			echo '' !== $panel && false !== $at ? substr_replace( $html, $panel, $at, 0 ) : $html;
		}

		if ( self::DETAILS === $template_name || self::POPUP === $template_name ) {
			self::$order = null;
		}
	}

	/**
	 * Encart dans la fenêtre de la page des commandes.
	 */
	public static function print_panel() {
		if ( self::$order ) {
			echo self::panel( self::$order, 'details' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gabarit échappé.
		}
	}

	/**
	 * Coordonnées du locataire montrées au propriétaire (réglages de WC Vendors).
	 *
	 * @param WC_Order $order Commande.
	 * @return array « email », « phone », « subject », « name ».
	 */
	public static function contact( $order ) {
		$caps = function_exists( 'wcv_get_customer_info_capabilities' ) ? wcv_get_customer_info_capabilities() : array(
			'email' => true,
			'phone' => true,
			'name'  => true,
		);

		return array(
			'email'   => ! empty( $caps['email'] ) && is_email( $order->get_billing_email() ) ? $order->get_billing_email() : '',
			'phone'   => ! empty( $caps['phone'] ) ? (string) $order->get_billing_phone() : '',
			'name'    => ! empty( $caps['name'] ) ? trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) : '',
			/* translators: %s: numéro de la demande. */
			'subject' => sprintf( __( 'Votre demande de réservation n°%s sur SailingLoc', 'sailingloc-cv-marin' ), $order->get_order_number() ),
		);
	}

	/**
	 * Encart « CV Marin du locataire » d'une demande.
	 *
	 * @param WC_Order $order   Commande.
	 * @param string   $context Fenêtre (« details », « popup ») : identifiants uniques.
	 * @return string Vide si l'utilisateur ne peut pas le lire.
	 */
	public static function panel( $order, $context ) {
		$user_id = get_current_user_id();

		// Propriétaire d'un des bateaux demandés, ou gestion de la boutique.
		if ( ! Sailingloc_Cv_Marin_Donnees::is_order_owner( $user_id, $order ) && ! user_can( $user_id, 'manage_woocommerce' ) ) {
			return '';
		}

		$found = Sailingloc_Cv_Marin_Donnees::for_order( $order );

		return Sailingloc_Cv_Marin_Vue::fiche(
			$found['cv'],
			array(
				'context' => 'proprietaire',
				'heading' => 4,
				'id'      => 'sailingloc-cv-marin-' . $context . '-' . $order->get_id(),
				'contact' => self::contact( $order ),
			)
		);
	}
}
