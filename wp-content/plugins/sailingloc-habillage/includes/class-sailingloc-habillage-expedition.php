<?php
/**
 * Sans expédition : une location de bateau ne s'expédie pas. La notion d'expédition (livraison,
 * suivi de colis, « Marquer comme expédié ») est retirée des écrans des réservations.
 *
 * - WooCommerce : expédition désactivée, comme le réglage « Lieu(x) de livraison : Désactiver la
 *   livraison et le calcul de livraison » (Réglages › Général), qui l'affiche ainsi. Compte
 *   client : seule l'adresse de facturation reste (tableau de bord, « Adresses ») ; l'ancienne
 *   adresse de la page « Adresse de livraison » mène à « Adresses ».
 * - WC Vendors, tableau de bord des propriétaires : son réglage « expédition désactivée »
 *   (filtre wcvendors_is_vendor_shipping_disabled) retire « En attente d'expédition », la colonne
 *   et le filtre « Statut d'expédition », « Marquer comme expédié », le suivi de colis, les lignes
 *   « Livraison » des totaux et le bloc « Détails de livraison » du détail d'une location (l'e-mail
 *   et le téléphone du locataire restent dans le bloc de facturation) ; la fenêtre « Suivi
 *   d'expédition », restée dans la page, n'est plus écrite. Export CSV des locations : sans
 *   colonne « Expédié », adresse de facturation.
 * - Administration des commandes : colonne « Livrée à » de la liste, colonne « Expédition » et
 *   bouton « Ajouter l'expédition » de l'écran d'une commande ; de WC Vendors, actions « Marquer
 *   comme expédié » (liste, commande, actions groupées) et mention des propriétaires qui ont expédié.
 *
 * Les bateaux sont déjà des produits virtuels (extension « Formulaire vendeur ») : panier,
 * validation, confirmation et e-mails n'avaient pas d'expédition à afficher.
 *
 * @package Sailingloc_Habillage
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sans expédition.
 */
final class Sailingloc_Habillage_Expedition {

	/** Valeur du réglage « Lieu(x) de livraison » qui désactive l'expédition. */
	const SHIPPING_DISABLED = 'disabled';

	/**
	 * Branche les filtres.
	 */
	public static function init() {
		add_filter( 'pre_option_woocommerce_ship_to_countries', array( __CLASS__, 'ship_to_countries' ) );
		// Avant l'enregistrement d'une adresse par WooCommerce (template_redirect, 10).
		add_action( 'template_redirect', array( __CLASS__, 'shipping_address_redirect' ), 5 );

		add_filter( 'wcvendors_is_vendor_shipping_disabled', '__return_true' );
		add_filter( 'wcv_export_orders_use_shipping_address', '__return_false' );
		add_filter( 'wcv_export_headers', array( __CLASS__, 'export_headers' ) );
		add_filter( 'wcv_order_export_csv_rows', array( __CLASS__, 'export_rows' ) );
		add_filter( 'wc_get_template', array( __CLASS__, 'template' ), 10, 2 );

		// Après WC Vendors (10).
		add_filter( 'woocommerce_admin_order_actions', array( __CLASS__, 'admin_order_actions' ), 20 );
		add_filter( 'bulk_actions-edit-shop_order', array( __CLASS__, 'bulk_actions' ), 20 );
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( __CLASS__, 'bulk_actions' ), 20 );
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'order_actions' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'remove_shipped_details' ) );
		add_filter( 'manage_shop_order_posts_columns', array( __CLASS__, 'admin_columns' ), 20 );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'admin_columns' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_styles' ), 20 );
	}

	/**
	 * Réglage « Lieu(x) de livraison » de WooCommerce : toujours « Désactiver la livraison ».
	 *
	 * @return string
	 */
	public static function ship_to_countries() {
		return self::SHIPPING_DISABLED;
	}

	/**
	 * Compte client : la page « Adresse de livraison » (lien ancien ou favori) mène à « Adresses ».
	 * Avant WooCommerce : une adresse de livraison envoyée n'est pas enregistrée.
	 */
	public static function shipping_address_redirect() {
		global $wp;

		if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'edit-address' ) || empty( $wp->query_vars['edit-address'] ) ) {
			return;
		}

		if ( 'shipping' !== wc_edit_address_i18n( sanitize_title( wp_unslash( $wp->query_vars['edit-address'] ) ), true ) ) {
			return;
		}

		wp_safe_redirect( wc_get_endpoint_url( 'edit-address', '', wc_get_page_permalink( 'myaccount' ) ) );
		exit;
	}

	/**
	 * Tableau de bord, liste des locations : fenêtre « Suivi d'expédition » de chaque location
	 * (masquée, son bouton retiré par WC Vendors) remplacée par un modèle vide.
	 *
	 * @param string $template      Fichier trouvé.
	 * @param string $template_name Nom du modèle.
	 * @return string
	 */
	public static function template( $template, $template_name ) {
		if ( 'tracking_number.php' !== $template_name || ! defined( 'WCV_PLUGIN_DIR' ) ) {
			return $template;
		}

		$own = dirname( __DIR__ ) . '/templates/wc-vendors/sans-suivi-expedition.php';

		return is_readable( $own ) ? $own : $template;
	}

	/**
	 * Export CSV des locations (tableau de bord) : sans colonne « Expédié ».
	 *
	 * @param string[] $headers Titres des colonnes, par clé.
	 * @return string[]
	 */
	public static function export_headers( $headers ) {
		unset( $headers['shipped'] );

		return $headers;
	}

	/**
	 * Export CSV des locations : lignes sans la valeur « Expédié » (mêmes colonnes que les titres).
	 *
	 * @param array[] $rows Lignes, valeurs par clé.
	 * @return array[]
	 */
	public static function export_rows( $rows ) {
		foreach ( (array) $rows as $index => $row ) {
			if ( is_array( $row ) ) {
				unset( $rows[ $index ]['shipped'] );
			}
		}

		return $rows;
	}

	/**
	 * Administration, liste des commandes : sans le bouton « Marquer comme expédié ».
	 *
	 * @param array $actions Actions de la ligne.
	 * @return array
	 */
	public static function admin_order_actions( $actions ) {
		unset( $actions['wcvendors_mark_shipped'] );

		return $actions;
	}

	/**
	 * Administration, actions groupées des commandes : sans « Marquer comme expédié ».
	 *
	 * @param string[] $actions Actions groupées.
	 * @return string[]
	 */
	public static function bulk_actions( $actions ) {
		unset( $actions['wcvendors_bulk_order_shipped'] );

		return $actions;
	}

	/**
	 * Administration, actions d'une commande : sans « Marquer comme (non) expédié ».
	 *
	 * @param string[] $actions Actions de la commande.
	 * @return string[]
	 */
	public static function order_actions( $actions ) {
		unset( $actions['wcvendors_order_shipped'], $actions['wcvendors_order_unshipped'] );

		return $actions;
	}

	/**
	 * Administration, liste des commandes : sans la colonne « Livrée à » (masquée par défaut,
	 * proposée dans « Options de l'écran »), pour les deux stockages des commandes de WooCommerce.
	 *
	 * @param string[] $columns Colonnes, par clé.
	 * @return string[]
	 */
	public static function admin_columns( $columns ) {
		unset( $columns['shipping_address'] );

		return $columns;
	}

	/**
	 * Administration, écran d'une commande : sans la colonne « Expédition » (adresse de livraison)
	 * ni le bouton « Ajouter l'expédition » des articles. WooCommerce les écrit sans condition.
	 */
	public static function admin_styles() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$order  = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';

		if ( ! $screen || $order !== $screen->id || ! wp_style_is( 'woocommerce_admin_styles', 'registered' ) ) {
			return;
		}

		wp_add_inline_style( 'woocommerce_admin_styles', '#order_data .order_data_column_shipping,#woocommerce-order-items .add-order-shipping{display:none!important}' );
	}

	/**
	 * Administration, commande : sans la mention des propriétaires qui ont expédié (WC Vendors,
	 * méthode d'un objet qu'il ne garde pas : retrouvée parmi les fonctions branchées).
	 */
	public static function remove_shipped_details() {
		global $wp_filter;

		$hook = 'woocommerce_admin_order_data_after_shipping_address';

		if ( ! class_exists( 'WCVendors_Admin_Orders' ) || empty( $wp_filter[ $hook ] ) ) {
			return;
		}

		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof WCVendors_Admin_Orders && 'add_vendor_shipped_details' === $callback['function'][1] ) {
					remove_action( $hook, $callback['function'], $priority );
				}
			}
		}
	}
}
