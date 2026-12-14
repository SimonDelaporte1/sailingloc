<?php
/**
 * Plugin Name:       SailingLoc – Formulaire produit des vendeurs
 * Description:       Simplifie le formulaire produit du tableau de bord WC Vendors : produit toujours simple et virtuel (sans choix pour le vendeur), prix de vente sur la ligne du nom du produit (sans les dates « De » / « À »), encarts « Général » et « SEO » et champ « Étiquettes » supprimés (étiquettes et données SEO gardées à l'enregistrement), catégories présentées en « Port d'attache ». Sous le prix, les six conditions de location (caution, annulation, embarquement, débarquement, permis, carburant) quand l'extension « SailingLoc – Page annonce » est active.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce, wc-vendors
 * Text Domain:       sailingloc-formulaire-vendeur
 *
 * @package Sailingloc_Formulaire_Vendeur
 */

defined( 'ABSPATH' ) || exit;

/**
 * Formulaire produit du tableau de bord vendeur.
 */
final class Sailingloc_Formulaire_Vendeur {

	/**
	 * Branche les filtres et actions.
	 */
	public static function init() {
		add_filter( 'wcv_dashboard_template_base_dir', array( __CLASS__, 'product_form_template_dir' ), 10, 4 );
		add_action( 'wcvendors_before_product_save', array( __CLASS__, 'force_simple_virtual' ) );

		// Retire les champs « De » / « À » (dates de la promotion) affichés sous le prix de vente :
		// WC Vendors n'affiche rien pour un champ vide. Sans ces champs, chaque enregistrement par
		// le vendeur efface d'éventuelles anciennes dates et le prix de vente reste le prix du produit.
		add_filter( 'wcv_product_sale_price_date_from', '__return_empty_array' );
		add_filter( 'wcv_product_sale_price_date_to', '__return_empty_array' );

		// Catégories des bateaux = ports : « Port d'attache » dans le formulaire.
		add_filter( 'wcv_product_categories', array( __CLASS__, 'categories_field' ) );

		// Champ « Étiquettes » et encart « SEO » retirés du formulaire (templates/product-edit.php).
		// Sans eux, WC Vendors effacerait à chaque enregistrement les étiquettes et les données SEO
		// du produit : elles sont gardées telles quelles.
		add_action( 'wcvendors_before_product_save_tags', array( __CLASS__, 'keep_tags' ) );
		add_action( 'wcvendors_before_product_save_meta', array( __CLASS__, 'skip_seo_save' ) );
		add_action( 'wcv_save_product_meta', array( __CLASS__, 'end_skip_seo_save' ) );
	}

	/**
	 * Libellé « Port d'attache » pour le champ des catégories.
	 *
	 * @param array $field Réglages du champ (WCV_Form_Helper::select).
	 * @return array
	 */
	public static function categories_field( $field ) {
		$field['label'] = __( 'Port d\'attache', 'sailingloc-formulaire-vendeur' );
		if ( isset( $field['custom_attributes']['data-parsley-error-message'] ) ) {
			$field['custom_attributes']['data-parsley-error-message'] = __( 'Choisissez un port d\'attache.', 'sailingloc-formulaire-vendeur' );
		}

		return $field;
	}

	/**
	 * Renvoie à WC Vendors les étiquettes actuelles du produit, que le formulaire n'envoie plus.
	 *
	 * @param int $product_id Produit enregistré.
	 */
	public static function keep_tags( $product_id ) {
		$tags = wp_get_post_terms( $product_id, 'product_tag', array( 'fields' => 'ids' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce déjà vérifié par WC Vendors avant l'enregistrement.
		$_POST['product_tags'] = is_wp_error( $tags ) ? array() : array_map( 'strval', $tags );
	}

	/**
	 * Le temps d'enregistrer les données du produit, fait voir à WC Vendors l'encart SEO comme
	 * masqué : il n'enregistre alors pas les champs SEO, absents du formulaire.
	 */
	public static function skip_seo_save() {
		add_filter( 'pre_option_wcvendors_hide_product_seo', array( __CLASS__, 'yes' ) );
	}

	/**
	 * Fin de l'enregistrement des données du produit : réglage SEO de WC Vendors rétabli.
	 */
	public static function end_skip_seo_save() {
		remove_filter( 'pre_option_wcvendors_hide_product_seo', array( __CLASS__, 'yes' ) );
	}

	/**
	 * Valeur « yes » d'une option.
	 *
	 * @return string
	 */
	public static function yes() {
		return 'yes';
	}

	/**
	 * Fait charger templates/product-edit.php (ce plugin) au lieu du formulaire de WC Vendors.
	 *
	 * Un fichier wc-vendors/dashboard/product-edit.php placé dans le thème reste prioritaire,
	 * comme pour n'importe quel template WC Vendors.
	 *
	 * @param string $base_dir Dossier par défaut du template.
	 * @param string $object   Objet du tableau de bord (product, order…).
	 * @param string $action   Action demandée (edit…).
	 * @param string $template Variante de formulaire demandée ('' pour le formulaire standard).
	 * @return string
	 */
	public static function product_form_template_dir( $base_dir, $object, $action, $template ) {
		if ( 'product' === $object && 'edit' === $action && empty( $template ) ) {
			return plugin_dir_path( __FILE__ ) . 'templates/';
		}

		return $base_dir;
	}

	/**
	 * Impose un produit simple et virtuel, quelles que soient les valeurs envoyées.
	 *
	 * Le formulaire n'affiche plus ces choix, mais une requête peut être forgée. WC Vendors lit
	 * directement $_POST (sans filtre) pendant tout l'enregistrement : on corrige donc les valeurs
	 * avant qu'il commence, pour que tout le reste (expédition ignorée car virtuel, prix…) suive.
	 * Un produit simple n'a pas de variations : on retire aussi celles qui seraient envoyées.
	 */
	public static function force_simple_virtual() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce déjà vérifié par WC Vendors avant cette action.
		$_POST['product-type'] = 'simple';
		$_POST['_virtual']     = 'yes';
		unset( $_POST['variable_post_id'] );
		// phpcs:enable
	}
}

Sailingloc_Formulaire_Vendeur::init();
