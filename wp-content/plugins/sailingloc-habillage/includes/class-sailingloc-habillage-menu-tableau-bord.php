<?php
/**
 * Tableau de bord des propriétaires (WC Vendors) : menu sans l'entrée « Rapports ».
 *
 * Seule l'entrée du menu est retirée (filtre de la barre de navigation) : la page des rapports et
 * ses liens de l'accueil du tableau de bord restent.
 *
 * @package Sailingloc_Habillage
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menu du tableau de bord.
 */
final class Sailingloc_Habillage_Menu_Tableau_Bord {

	/** Clés des entrées retirées du menu (pages du tableau de bord de WC Vendors). */
	const HIDDEN = array( 'reports' );

	/**
	 * Branche le filtre.
	 */
	public static function init() {
		add_filter( 'wcv_dashboard_pages_nav', array( __CLASS__, 'nav_pages' ) );
	}

	/**
	 * Entrées du menu, sans celles retirées.
	 *
	 * @param array $pages Entrées, par clé.
	 * @return array
	 */
	public static function nav_pages( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}

		foreach ( self::HIDDEN as $key ) {
			unset( $pages[ $key ] );
		}

		return $pages;
	}
}
