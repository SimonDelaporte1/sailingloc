<?php
/**
 * Données personnelles : le CV Marin dans les exports (« Mes données personnelles » du compte,
 * outils de confidentialité de WordPress et de WooCommerce) et dans les effacements.
 *
 * Le CV d'un compte disparaît avec le compte (métadonnée de l'utilisateur) ; celui d'une demande
 * faite sans compte est effacé quand WooCommerce efface les données personnelles de la commande.
 *
 * @package Sailingloc_Cv_Marin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Données personnelles.
 */
final class Sailingloc_Cv_Marin_Confidentialite {

	/**
	 * Branche les exports et les effacements.
	 */
	public static function init() {
		add_filter( 'sailingloc_comptes_export', array( __CLASS__, 'account_export' ), 10, 2 );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_filter( 'woocommerce_privacy_export_order_personal_data', array( __CLASS__, 'order_export' ), 10, 2 );
		add_action( 'woocommerce_privacy_remove_order_personal_data', array( __CLASS__, 'order_erase' ) );
	}

	/**
	 * CV en paires libellé → valeur (texte).
	 *
	 * @param array $cv CV.
	 * @return string[]
	 */
	public static function pairs( $cv ) {
		$rows    = Sailingloc_Cv_Marin_Vue::rows( $cv );
		$details = $rows['chef_details'];

		return array(
			__( 'Niveau d\'expérience', 'sailingloc-cv-marin' )       => $rows['niveau'],
			__( 'Permis et certifications', 'sailingloc-cv-marin' )   => implode( ' ; ', $rows['permis'] ),
			__( 'Bateaux déjà pilotés', 'sailingloc-cv-marin' )       => implode( ' ; ', $rows['bateaux'] ),
			__( 'Plus grand bateau manœuvré', 'sailingloc-cv-marin' ) => $rows['longueur'],
			__( 'Expérience', 'sailingloc-cv-marin' )                 => implode( ' ; ', $rows['experience'] ),
			__( 'Chef de bord', 'sailingloc-cv-marin' )               => trim( $rows['chef'] . ( '' !== $details ? ' – ' . $details : '' ) ),
			__( 'Zones de navigation', 'sailingloc-cv-marin' )        => implode( ' ; ', $rows['zones'] ),
			__( 'Bio nautique', 'sailingloc-cv-marin' )               => $rows['bio'],
			__( 'Statut', 'sailingloc-cv-marin' )                     => $rows['verifie'] ? __( 'Vérifié par SailingLoc', 'sailingloc-cv-marin' ) : __( 'Non vérifié', 'sailingloc-cv-marin' ),
			__( 'Mis à jour le', 'sailingloc-cv-marin' )              => $rows['maj'],
		);
	}

	/**
	 * Paires au format des exports de WordPress.
	 *
	 * @param array $cv CV.
	 * @return array[]
	 */
	private static function wp_pairs( $cv ) {
		$out = array();

		foreach ( self::pairs( $cv ) as $name => $value ) {
			if ( '' !== $value ) {
				$out[] = array(
					'name'  => $name,
					'value' => $value,
				);
			}
		}

		return $out;
	}

	/**
	 * « Mes données personnelles » (extension « Comptes clients ») : rubrique « cv_marin ».
	 *
	 * @param array   $data Données exportées.
	 * @param WP_User $user Compte.
	 * @return array
	 */
	public static function account_export( $data, $user ) {
		$cv = $user instanceof WP_User ? Sailingloc_Cv_Marin_Donnees::get_user_cv( $user->ID ) : null;

		if ( $cv ) {
			$data['cv_marin'] = self::pairs( $cv );
		}

		return $data;
	}

	/**
	 * Export des outils de confidentialité de WordPress (compte de l'adresse demandée).
	 *
	 * @param array $exporters Exports.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['sailingloc-cv-marin'] = array(
			'exporter_friendly_name' => __( 'CV Marin', 'sailingloc-cv-marin' ),
			'callback'               => array( __CLASS__, 'export_user' ),
		);

		return $exporters;
	}

	/**
	 * Export du CV d'un compte.
	 *
	 * @param string $email Adresse.
	 * @return array
	 */
	public static function export_user( $email ) {
		$user = get_user_by( 'email', $email );
		$cv   = $user ? Sailingloc_Cv_Marin_Donnees::get_user_cv( $user->ID ) : null;

		return array(
			'data' => $cv ? array(
				array(
					'group_id'    => 'sailingloc-cv-marin',
					'group_label' => __( 'CV Marin', 'sailingloc-cv-marin' ),
					'item_id'     => 'cv-marin-' . $user->ID,
					'data'        => self::wp_pairs( $cv ),
				),
			) : array(),
			'done' => true,
		);
	}

	/**
	 * Effacement des outils de confidentialité de WordPress.
	 *
	 * @param array $erasers Effacements.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['sailingloc-cv-marin'] = array(
			'eraser_friendly_name' => __( 'CV Marin', 'sailingloc-cv-marin' ),
			'callback'             => array( __CLASS__, 'erase_user' ),
		);

		return $erasers;
	}

	/**
	 * Efface le CV d'un compte.
	 *
	 * @param string $email Adresse.
	 * @return array
	 */
	public static function erase_user( $email ) {
		$user    = get_user_by( 'email', $email );
		$removed = $user && Sailingloc_Cv_Marin_Donnees::get_user_cv( $user->ID ) ? delete_user_meta( $user->ID, Sailingloc_Cv_Marin_Donnees::META ) : false;

		return array(
			'items_removed'  => (bool) $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Export d'une commande (WooCommerce) : CV d'une demande faite sans compte.
	 *
	 * @param array    $personal_data Paires exportées.
	 * @param WC_Order $order         Commande.
	 * @return array
	 */
	public static function order_export( $personal_data, $order ) {
		$cv = Sailingloc_Cv_Marin_Donnees::get_order_cv( $order );

		if ( $cv ) {
			foreach ( self::wp_pairs( $cv ) as $pair ) {
				$pair['name']    = __( 'CV Marin', 'sailingloc-cv-marin' ) . ' – ' . $pair['name'];
				$personal_data[] = $pair;
			}
		}

		return $personal_data;
	}

	/**
	 * Effacement des données personnelles d'une commande (WooCommerce) : son CV aussi.
	 *
	 * @param WC_Order $order Commande.
	 */
	public static function order_erase( $order ) {
		if ( $order instanceof WC_Order && $order->get_meta( Sailingloc_Cv_Marin_Donnees::META ) ) {
			$order->delete_meta_data( Sailingloc_Cv_Marin_Donnees::META );
			$order->save();
		}
	}
}
