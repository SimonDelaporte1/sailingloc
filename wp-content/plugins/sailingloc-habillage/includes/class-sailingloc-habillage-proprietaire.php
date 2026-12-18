<?php
/**
 * Propriétaire du bateau mis en évidence sur une location : nom et adresse e-mail du propriétaire
 * (compte WC Vendors qui a publié le bateau) dans « Mes locations › Location n°… », sur la page de
 * confirmation de la demande, et dans la commande de l'administration.
 *
 * @package Sailingloc_Habillage
 */

defined( 'ABSPATH' ) || exit;

/**
 * Propriétaire d'une location.
 */
final class Sailingloc_Habillage_Proprietaire {

	/**
	 * États d'une commande dont la demande n'est pas encore passée (paiement attendu, échoué,
	 * brouillon du tunnel) : le locataire ne voit pas encore le propriétaire.
	 */
	const HIDDEN_STATUSES = array( 'pending', 'failed', 'checkout-draft' );

	/**
	 * Branche les filtres.
	 */
	public static function init() {
		// Avant le bandeau d'assistance (5) et le CV Marin (6) : premier encadré de la location.
		add_action( 'woocommerce_view_order', array( __CLASS__, 'view_order' ), 4 );
		// Avant le rappel du CV Marin (10), sous le récapitulatif de la demande.
		add_filter( 'render_block_woocommerce/order-confirmation-summary', array( __CLASS__, 'confirmation_block' ), 9 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'admin_order' ) );
		// Après WooCommerce, qui enregistre sa feuille de l'administration au même crochet.
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_styles' ), 20 );
	}

	/**
	 * Propriétaires des bateaux d'une commande, dans l'ordre des bateaux. Un bateau publié par un
	 * compte qui n'est pas propriétaire (administration) n'en a pas.
	 *
	 * @param WC_Order $order Commande.
	 * @return array[] « id », « name », « email », « shop », « boats » (noms des bateaux).
	 */
	public static function owners( $order ) {
		$owners = array();

		if ( ! $order instanceof WC_Order || ! class_exists( 'WCV_Vendors' ) ) {
			return $owners;
		}

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$vendor_id = (int) WCV_Vendors::get_vendor_from_product( $item->get_product_id() );
			$user      = $vendor_id > 0 && WCV_Vendors::is_vendor( $vendor_id ) ? get_userdata( $vendor_id ) : false;

			if ( ! $user || ! is_email( $user->user_email ) ) {
				continue;
			}

			if ( ! isset( $owners[ $vendor_id ] ) ) {
				$owners[ $vendor_id ] = array(
					'id'    => $vendor_id,
					'name'  => self::name( $user ),
					'email' => (string) $user->user_email,
					'shop'  => trim( (string) get_user_meta( $vendor_id, 'pv_shop_name', true ) ),
					'boats' => array(),
				);
			}

			$owners[ $vendor_id ]['boats'][] = $item->get_name();
		}

		return array_values( $owners );
	}

	/**
	 * Nom du propriétaire : prénom et nom du compte, sinon nom public.
	 *
	 * @param WP_User $user Compte.
	 * @return string
	 */
	private static function name( $user ) {
		$name = trim( $user->first_name . ' ' . $user->last_name );

		return '' !== $name ? $name : (string) $user->display_name;
	}

	/**
	 * Encadré du locataire.
	 *
	 * @param WC_Order $order Commande.
	 * @return string
	 */
	public static function render( $order ) {
		if ( ! $order instanceof WC_Order || $order->has_status( self::HIDDEN_STATUSES ) ) {
			return '';
		}

		$owners = self::owners( $order );

		if ( ! $owners ) {
			return '';
		}

		/* translators: %s: numéro de la commande. */
		$subject = sprintf( __( 'Location n°%s', 'sailingloc-habillage' ), $order->get_order_number() );

		ob_start();
		include dirname( __DIR__ ) . '/templates/proprietaire.php';

		return (string) ob_get_clean();
	}

	/**
	 * Lien « mailto: » vers le propriétaire, avec l'objet du message.
	 *
	 * @param string $email   Adresse.
	 * @param string $subject Objet.
	 * @return string
	 */
	public static function mailto( $email, $subject ) {
		return 'mailto:' . $email . '?subject=' . rawurlencode( $subject );
	}

	/**
	 * « Mes locations › Location n°… ».
	 *
	 * @param int $order_id Commande.
	 */
	public static function view_order( $order_id ) {
		echo self::render( wc_get_order( $order_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gabarit échappé.
	}

	/**
	 * Page de confirmation : encadré sous le récapitulatif de la demande.
	 *
	 * @param string $content Bloc.
	 * @return string
	 */
	public static function confirmation_block( $content ) {
		if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-received' ) ) {
			return $content;
		}

		$order = self::confirmation_order();

		return $order ? $content . self::render( $order ) : $content;
	}

	/**
	 * Demande affichée par la page de confirmation, si le visiteur peut la voir (mêmes règles que
	 * les blocs de confirmation de WooCommerce : clé de la commande ; titulaire du compte connecté ;
	 * sans compte, même session ou dans les minutes qui suivent la demande).
	 *
	 * @return WC_Order|null
	 */
	private static function confirmation_order() {
		$order_id = absint( get_query_var( 'order-received' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Clé de la commande dans l'adresse de WooCommerce.
		$key   = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		$order = $order_id ? wc_get_order( $order_id ) : null;

		if ( ! $order instanceof WC_Order || '' === $key || ! hash_equals( $order->get_order_key(), $key ) ) {
			return null;
		}

		$customer = (int) $order->get_customer_id();

		if ( $customer ) {
			return get_current_user_id() === $customer ? $order : null;
		}

		$session = function_exists( 'WC' ) ? WC()->session : null;

		if ( $session instanceof WC_Session && $order->get_id() === (int) $session->get( 'store_api_draft_order' ) ) {
			return $order;
		}

		/** Ce filtre est documenté par WooCommerce (blocs de confirmation de commande). */
		$grace   = (int) apply_filters( 'woocommerce_order_email_verification_grace_period', 10 * MINUTE_IN_SECONDS, $order, 'order-received' );
		$created = $order->get_date_created();

		return $created && ( time() - $created->getTimestamp() ) <= $grace ? $order : null;
	}

	/**
	 * Administration : encadré dans la colonne « Général » de la commande.
	 *
	 * @param WC_Order $order Commande.
	 */
	public static function admin_order( $order ) {
		if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() ) {
			return;
		}

		$owners = self::owners( $order );
		$count  = count( $owners );

		// Zone sous les champs flottants de la colonne : l'écart est une marge intérieure (une marge
		// extérieure serait absorbée par « clear »).
		echo '<div class="sailingloc-proprietaire-admin"><div class="sailingloc-proprietaire-admin__cadre">';
		echo '<h3>' . esc_html( _n( 'Propriétaire du bateau', 'Propriétaires des bateaux', max( 1, $count ), 'sailingloc-habillage' ) ) . '</h3>';

		if ( ! $owners ) {
			echo '<p>' . esc_html__( 'Aucun propriétaire : bateau publié par l\'administration, ou bateau supprimé.', 'sailingloc-habillage' ) . '</p></div></div>';
			return;
		}

		/* translators: %s: numéro de la commande. */
		$subject = sprintf( __( 'Location n°%s', 'sailingloc-habillage' ), $order->get_order_number() );

		foreach ( $owners as $owner ) {
			$profile = current_user_can( 'edit_user', $owner['id'] ) ? get_edit_user_link( $owner['id'] ) : '';

			echo '<p class="sailingloc-proprietaire-admin__fiche">';

			if ( $count > 1 ) {
				echo '<span class="sailingloc-proprietaire-admin__bateaux">' . esc_html( implode( ', ', $owner['boats'] ) ) . '</span>';
			}

			echo '<strong class="sailingloc-proprietaire-admin__nom">';
			echo '' !== $profile ? '<a href="' . esc_url( $profile ) . '">' . esc_html( $owner['name'] ) . '</a>' : esc_html( $owner['name'] );
			echo '</strong>';

			if ( '' !== $owner['shop'] && $owner['shop'] !== $owner['name'] ) {
				/* translators: %s: nom de la boutique du propriétaire. */
				echo '<span class="sailingloc-proprietaire-admin__boutique">' . esc_html( sprintf( __( 'Boutique : %s', 'sailingloc-habillage' ), $owner['shop'] ) ) . '</span>';
			}

			echo '<a class="sailingloc-proprietaire-admin__email" href="' . esc_url( self::mailto( $owner['email'], $subject ), array( 'mailto' ) ) . '">' . esc_html( $owner['email'] ) . '</a>';
			echo '</p>';
		}

		echo '</div></div>';
	}

	/**
	 * Administration : styles de l'encadré, sur l'écran d'une commande seulement.
	 */
	public static function admin_styles() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$order  = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';

		if ( ! $screen || $order !== $screen->id || ! wp_style_is( 'woocommerce_admin_styles', 'registered' ) ) {
			return;
		}

		wp_add_inline_style(
			'woocommerce_admin_styles',
			'#order_data .sailingloc-proprietaire-admin{clear:both;padding-top:16px}'
			. '#order_data .sailingloc-proprietaire-admin__cadre{padding:12px 16px;border-left:4px solid #2271b1;background:#f0f6fc}'
			. '#order_data .sailingloc-proprietaire-admin h3{margin:0 0 8px;padding:0;color:#1d2327}'
			. '#order_data .sailingloc-proprietaire-admin p{margin:0;font-size:14px;line-height:1.5}'
			. '#order_data .sailingloc-proprietaire-admin p+p{margin-top:10px}'
			. '#order_data .sailingloc-proprietaire-admin__fiche>*{display:block}'
			. '#order_data .sailingloc-proprietaire-admin__nom{font-size:15px}'
			. '#order_data .sailingloc-proprietaire-admin__bateaux,#order_data .sailingloc-proprietaire-admin__boutique{color:#50575e}'
			. '#order_data .sailingloc-proprietaire-admin__email{font-weight:600;overflow-wrap:anywhere}'
		);
	}
}
