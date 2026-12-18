<?php
/**
 * Tableau de bord des propriétaires (WC Vendors) : rapports retirés de la navigation.
 *
 * - Menu : sans l'entrée « Rapports ».
 * - Accueil du tableau de bord : sans le lien rapide « Rapport de ventes : Ce mois-ci » ni le bloc
 *   « Ce mois-ci jusqu'à présent » (graphique des commandes du mois et bouton « Voir le rapport
 *   complet ») ; l'« Instantané des ventes » prend toute la largeur (modèle de l'extension).
 *
 * La page des rapports reste accessible par son adresse (/panneau-vendeur/reports/) : WC Vendors
 * y charge toujours ses graphiques. Sans les données du graphique de l'accueil, son script ne le
 * dessine pas.
 *
 * @package Sailingloc_Habillage
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rapports retirés de la navigation.
 */
final class Sailingloc_Habillage_Rapports {

	/** Modèle de WC Vendors remplacé (instantané des ventes et graphique du mois). */
	const TEMPLATE = 'dashboard/dashboard-tab-content-sales-snapshot.php';

	/**
	 * Branche les filtres.
	 */
	public static function init() {
		add_filter( 'wcv_dashboard_pages_nav', array( __CLASS__, 'nav_pages' ) );
		add_filter( 'wcv_dashboard_quick_links', array( __CLASS__, 'quick_links' ) );
		add_filter( 'wc_get_template', array( __CLASS__, 'template' ), 10, 2 );
	}

	/**
	 * Menu du tableau de bord : sans « Rapports ».
	 *
	 * @param array $pages Entrées, par clé.
	 * @return array
	 */
	public static function nav_pages( $pages ) {
		if ( is_array( $pages ) ) {
			unset( $pages['reports'] );
		}

		return $pages;
	}

	/**
	 * Liens rapides de l'accueil : sans « Rapport de ventes : Ce mois-ci ».
	 *
	 * @param array $links Liens, par clé.
	 * @return array
	 */
	public static function quick_links( $links ) {
		if ( is_array( $links ) ) {
			unset( $links['this_month_report'] );
		}

		return $links;
	}

	/**
	 * Accueil : instantané des ventes sans le graphique du mois. Seulement à la place du fichier de
	 * WC Vendors : une copie du thème garde la priorité.
	 *
	 * @param string $template      Fichier trouvé.
	 * @param string $template_name Nom du modèle.
	 * @return string
	 */
	public static function template( $template, $template_name ) {
		if ( self::TEMPLATE !== $template_name || ! defined( 'WCV_PLUGIN_DIR' ) ) {
			return $template;
		}

		if ( 0 !== strpos( wp_normalize_path( (string) $template ), wp_normalize_path( WCV_PLUGIN_DIR ) ) ) {
			return $template;
		}

		$own = dirname( __DIR__ ) . '/templates/wc-vendors/instantane-ventes.php';

		return is_readable( $own ) ? $own : $template;
	}
}
