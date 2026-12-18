<?php
/**
 * Tableau de bord des propriétaires (WC Vendors) : pagination des listes des commandes et des
 * produits.
 *
 * WC Vendors y dessine des flèches avec Font Awesome, police qu'il ne charge pas : un carré après
 * « Précédent » et « Suivant » (caractères \f104 et \f105 de sa feuille de styles, retirés par
 * habillage.css), et des liens « première page » et « dernière page » sans autre contenu qu'une
 * icône, donc vides (retirés des contenus par Sailingloc_Habillage_Liens, il en restait des
 * éléments de liste vides). La liste des commandes utilise le modèle de l'extension, sans ces deux
 * liens : la première et la dernière page restent proposées par leur numéro. Boutons « Précédent »
 * et « Suivant » nommés de la même façon dans les deux listes, sans flèche.
 *
 * @package Sailingloc_Habillage
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pagination du tableau de bord.
 */
final class Sailingloc_Habillage_Pagination {

	/**
	 * Branche les filtres.
	 */
	public static function init() {
		add_filter( 'wcvendors_order_table_pagination', array( __CLASS__, 'orders_template' ) );
		add_filter( 'wcv_product_pagination_args', array( __CLASS__, 'texts' ) );
	}

	/**
	 * Liste des commandes : modèle de la pagination (inclus par WC Vendors, dans sa méthode
	 * WCV_Order_Controller::table_actions_after()).
	 *
	 * @param string $template Chemin du modèle de WC Vendors.
	 * @return string
	 */
	public static function orders_template( $template ) {
		$own = dirname( __DIR__ ) . '/templates/wc-vendors/pagination-commandes.php';

		return is_readable( $own ) ? $own : $template;
	}

	/**
	 * Boutons « Précédent » et « Suivant » des listes (arguments de paginate_links()).
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	public static function texts( $args ) {
		if ( ! is_array( $args ) ) {
			return $args;
		}

		$args['prev_text'] = __( 'Précédent', 'sailingloc-habillage' );
		$args['next_text'] = __( 'Suivant', 'sailingloc-habillage' );

		return $args;
	}
}
