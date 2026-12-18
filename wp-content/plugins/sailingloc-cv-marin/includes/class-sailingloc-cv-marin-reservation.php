<?php
/**
 * Tunnel de réservation : CV Marin pendant la demande (validation de la commande) et après
 * (confirmation, e-mails, « Mes locations »).
 *
 * - Validation de la commande, si le panier contient un voilier, un catamaran ou un bateau sans
 *   skipper : encart replié au-dessus du bloc de commande (son contenu est affiché par le script
 *   de WooCommerce : rien ne peut y être ajouté côté serveur). Le lien « Compléter mon CV Marin »
 *   déroule le formulaire ; le script en transmet les réponses aux données de la commande
 *   (extension de l'API Store de WooCommerce, espace « sailingloc-cv-marin »), et bloque l'envoi
 *   tant qu'une réponse est en erreur. Le serveur vérifie tout à nouveau et refuse la demande, avec
 *   le message de l'erreur, si une valeur n'est pas valide.
 * - Après la demande, si le CV est vide ou incomplet : rappel avec le lien dédié sur la page de
 *   confirmation, dans l'e-mail de confirmation et sur la location dans « Mes locations ».
 * - E-mail de la nouvelle demande au propriétaire : état du CV et lien vers son tableau de bord.
 *
 * @package Sailingloc_Cv_Marin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tunnel de réservation.
 */
final class Sailingloc_Cv_Marin_Reservation {

	/** Espace des données de la commande (API Store). */
	const STORE_NAMESPACE = 'sailingloc-cv-marin';

	/** E-mails du locataire qui reçoivent le rappel. */
	const CUSTOMER_EMAILS = array( 'customer_on_hold_order', 'customer_processing_order' );

	/**
	 * Branche le tunnel.
	 */
	public static function init() {
		add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'checkout_block' ), 5 );
		add_action( 'woocommerce_blocks_loaded', array( __CLASS__, 'register_store_api' ) );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'update_order' ), 10, 2 );
		add_filter( 'render_block_woocommerce/order-confirmation-summary', array( __CLASS__, 'confirmation_block' ), 10, 2 );
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'customer_email' ), 15, 4 );
		add_action( 'wcvendors_email_customer_details', array( __CLASS__, 'vendor_email' ), 30, 4 );
	}

	/**
	 * Feuille de styles et script : validation de la commande (panier concerné), confirmation.
	 */
	public static function detect_assets() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}

		if ( is_wc_endpoint_url( 'order-received' ) ) {
			Sailingloc_Cv_Marin::need_assets();
		} elseif ( ! is_wc_endpoint_url( 'order-pay' ) && Sailingloc_Cv_Marin_Donnees::cart_requires_cv() ) {
			Sailingloc_Cv_Marin::need_assets( true, true );
		}
	}

	// ------------------------------------------------------------------------------------------
	// Validation de la commande.
	// ------------------------------------------------------------------------------------------

	/**
	 * Encart replié au-dessus du bloc de commande.
	 *
	 * @param string $content Bloc.
	 * @return string
	 */
	public static function checkout_block( $content ) {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url() || ! Sailingloc_Cv_Marin_Donnees::cart_requires_cv() ) {
			return $content;
		}

		$user_id = get_current_user_id();
		$cv      = $user_id ? Sailingloc_Cv_Marin_Donnees::get_user_cv( $user_id ) : null;

		$panel = Sailingloc_Cv_Marin::view(
			'commande',
			array(
				'state'   => Sailingloc_Cv_Marin_Donnees::state( $cv ),
				'missing' => Sailingloc_Cv_Marin_Donnees::missing( $cv ),
				'rows'    => Sailingloc_Cv_Marin_Vue::rows( $cv ? $cv : array() ),
				'account' => $user_id ? Sailingloc_Cv_Marin_Compte::url() : '',
				'form'    => Sailingloc_Cv_Marin_Vue::form(
					array(
						'context' => 'commande',
						'prefix'  => 'sailingloc-cv-marin-commande',
						'cv'      => $cv ? $cv : Sailingloc_Cv_Marin_Donnees::vide(),
					)
				),
			)
		);

		return $panel . $content;
	}

	/**
	 * Déclare les réponses du CV Marin dans les données de la commande (API Store).
	 */
	public static function register_store_api() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) || ! class_exists( '\Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema' ) ) {
			return;
		}

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema::IDENTIFIER,
				'namespace'       => self::STORE_NAMESPACE,
				'schema_callback' => array( __CLASS__, 'schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Schéma des réponses : types seulement. Les valeurs sont vérifiées par
	 * Sailingloc_Cv_Marin_Donnees::validate(), avec des messages en français.
	 *
	 * @return array
	 */
	public static function schema() {
		$schema = array();

		foreach ( Sailingloc_Cv_Marin_Donnees::champs() as $key ) {
			$list           = in_array( $key, array( 'permis', 'bateaux' ), true );
			$schema[ $key ] = array(
				'description' => $key,
				'type'        => $list ? array( 'array', 'null' ) : array( 'string', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'optional'    => true,
			);

			if ( $list ) {
				$schema[ $key ]['items'] = array( 'type' => 'string' );
			}
		}

		return $schema;
	}

	/**
	 * Commande envoyée : vérifie et enregistre les réponses du CV Marin (sur le compte du locataire,
	 * ou sur la demande faite sans compte). Une réponse non valide refuse la demande.
	 *
	 * @param WC_Order        $order   Commande en cours de création.
	 * @param WP_REST_Request $request Requête.
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException Réponse non valide.
	 */
	public static function update_order( $order, $request ) {
		if ( ! $order instanceof WC_Order || ! $request instanceof WP_REST_Request || 'POST' !== $request->get_method() ) {
			return;
		}

		$extensions = $request['extensions'];
		$raw        = is_array( $extensions ) && isset( $extensions[ self::STORE_NAMESPACE ] ) && is_array( $extensions[ self::STORE_NAMESPACE ] ) ? $extensions[ self::STORE_NAMESPACE ] : null;

		if ( null === $raw ) {
			return;
		}

		$result = Sailingloc_Cv_Marin_Donnees::validate( $raw );

		// Rien de saisi : le CV du compte (s'il y en a un) reste tel quel.
		if ( $result['empty'] ) {
			return;
		}

		if ( $result['errors'] ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
				'sailingloc_cv_marin_invalide',
				// Texte seul (sans balise) : le bloc de commande l'affiche dans ses messages.
				Sailingloc_Cv_Marin_Vue::typo( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages fixes de l'extension, sans balise.
					sprintf(
						/* translators: %s: messages d'erreur. */
						__( 'Votre CV Marin contient une erreur : %s Corrigez-la, puis envoyez à nouveau votre demande.', 'sailingloc-cv-marin' ),
						implode( ' ', $result['errors'] )
					)
				),
				400
			);
		}

		// La commande est enregistrée par WooCommerce juste après.
		Sailingloc_Cv_Marin_Donnees::save_for_order( $order, $result['cv'], false );
	}

	// ------------------------------------------------------------------------------------------
	// Après la demande.
	// ------------------------------------------------------------------------------------------

	/**
	 * Résumé d'une demande : numéro, bateaux et dates.
	 *
	 * @param WC_Order $order Commande.
	 * @return array « number », « lines ».
	 */
	public static function rental_summary( $order ) {
		$lines = array();

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$dates = class_exists( 'Sailingloc_Habillage_Compte' ) ? Sailingloc_Habillage_Compte::dates_text( (string) $item->get_meta( '_sailingloc_date_debut' ), (string) $item->get_meta( '_sailingloc_date_fin' ) ) : '';

			$lines[] = '' !== $dates ? $item->get_name() . ' – ' . $dates : $item->get_name();
		}

		return array(
			'number' => $order->get_order_number(),
			'lines'  => $lines,
		);
	}

	/**
	 * Rappel : CV joint à la demande, ou à compléter avec le lien dédié.
	 *
	 * Rien pour une demande sans bateau concerné et sans CV.
	 *
	 * @param WC_Order $order   Commande.
	 * @param string   $context « confirmation » ou « location ».
	 * @return string
	 */
	public static function reminder( $order, $context ) {
		$found = Sailingloc_Cv_Marin_Donnees::for_order( $order );
		$state = Sailingloc_Cv_Marin_Donnees::state( $found['cv'] );

		if ( Sailingloc_Cv_Marin_Donnees::VIDE === $state && ! Sailingloc_Cv_Marin_Donnees::order_requires_cv( $order ) ) {
			return '';
		}

		$url = Sailingloc_Cv_Marin_Page::link( $order );

		if ( '' === $url ) {
			return '';
		}

		return Sailingloc_Cv_Marin::view(
			'rappel',
			array(
				'context' => $context,
				'state'   => $state,
				'missing' => Sailingloc_Cv_Marin_Donnees::missing( $found['cv'] ),
				'url'     => $url,
			)
		);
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

		$session = WC()->session;

		if ( $session instanceof WC_Session && $order->get_id() === (int) $session->get( 'store_api_draft_order' ) ) {
			return $order;
		}

		/** Ce filtre est documenté par WooCommerce (blocs de confirmation de commande). */
		$grace   = (int) apply_filters( 'woocommerce_order_email_verification_grace_period', 10 * MINUTE_IN_SECONDS, $order, 'order-received' );
		$created = $order->get_date_created();

		return $created && ( time() - $created->getTimestamp() ) <= $grace ? $order : null;
	}

	/**
	 * Page de confirmation : rappel sous le récapitulatif de la commande.
	 *
	 * @param string $content Bloc.
	 * @return string
	 */
	public static function confirmation_block( $content ) {
		if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-received' ) ) {
			return $content;
		}

		$order = self::confirmation_order();

		return $order ? $content . self::reminder( $order, 'confirmation' ) : $content;
	}

	/**
	 * E-mail de confirmation au locataire : lien pour compléter un CV vide ou incomplet.
	 *
	 * @param WC_Order $order         Commande.
	 * @param bool     $sent_to_admin Envoyé à l'administration.
	 * @param bool     $plain_text    Texte brut.
	 * @param WC_Email $email         E-mail.
	 */
	public static function customer_email( $order, $sent_to_admin, $plain_text, $email = null ) {
		if ( $sent_to_admin || ! $order instanceof WC_Order || ! is_object( $email ) || ! in_array( $email->id ?? '', self::CUSTOMER_EMAILS, true ) || ! Sailingloc_Cv_Marin_Donnees::order_requires_cv( $order ) ) {
			return;
		}

		$found = Sailingloc_Cv_Marin_Donnees::for_order( $order );

		if ( Sailingloc_Cv_Marin_Donnees::COMPLET === Sailingloc_Cv_Marin_Donnees::state( $found['cv'] ) ) {
			return;
		}

		$url = Sailingloc_Cv_Marin_Page::link( $order );

		if ( '' === $url ) {
			return;
		}

		$title = __( 'Complétez votre CV Marin', 'sailingloc-cv-marin' );
		$text  = Sailingloc_Cv_Marin_Vue::reassurance();

		if ( $plain_text ) {
			// E-mail en texte brut : textes fixes de l'extension, sans échappement HTML (« n&#039;a »).
			echo "\n" . mb_strtoupper( $title ) . "\n\n" . $text . "\n" . esc_url_raw( $url ) . "\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Texte brut.
			return;
		}

		echo '<h2>' . esc_html( $title ) . '</h2>';
		echo '<p>' . esc_html( $text ) . '</p>';
		echo '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Compléter mon CV Marin', 'sailingloc-cv-marin' ) . '</a></p>';
	}

	/**
	 * E-mail de la nouvelle demande au propriétaire (WC Vendors) : état du CV Marin du locataire.
	 *
	 * @param WC_Order $order         Commande.
	 * @param bool     $sent_to_admin Envoyé à l'administration.
	 * @param bool     $plain_text    Texte brut.
	 * @param WC_Email $email         E-mail.
	 */
	public static function vendor_email( $order, $sent_to_admin, $plain_text, $email = null ) {
		if ( ! $order instanceof WC_Order || ! is_object( $email ) || 'vendor_notify_order' !== ( $email->id ?? '' ) ) {
			return;
		}

		$found = Sailingloc_Cv_Marin_Donnees::for_order( $order );
		$state = Sailingloc_Cv_Marin_Donnees::state( $found['cv'] );
		$texts = array(
			Sailingloc_Cv_Marin_Donnees::COMPLET => __( 'Le locataire a rempli son CV Marin : consultez-le dans le détail de la demande, sur votre tableau de bord.', 'sailingloc-cv-marin' ),
			Sailingloc_Cv_Marin_Donnees::PARTIEL => __( 'Le locataire a rempli une partie de son CV Marin : consultez-le dans le détail de la demande, sur votre tableau de bord, et prenez contact avec lui pour échanger sur son expérience nautique avant de valider la sortie.', 'sailingloc-cv-marin' ),
			Sailingloc_Cv_Marin_Donnees::VIDE    => __( 'Ce locataire n\'a pas encore complété son CV Marin en ligne. Nous vous invitons à prendre contact directement avec lui pour échanger sur son expérience nautique avant de valider la sortie.', 'sailingloc-cv-marin' ),
		);
		$url   = class_exists( 'WCV_Vendor_Dashboard' ) && method_exists( 'WCV_Vendor_Dashboard', 'get_dashboard_page_url' ) ? (string) WCV_Vendor_Dashboard::get_dashboard_page_url( 'order' ) : '';
		$title = __( 'CV Marin du locataire', 'sailingloc-cv-marin' );

		if ( $plain_text ) {
			// E-mail en texte brut : textes fixes de l'extension, sans échappement HTML.
			echo "\n" . mb_strtoupper( $title ) . "\n\n" . $texts[ $state ] . "\n" . ( '' !== $url ? esc_url_raw( $url ) . "\n" : '' ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Texte brut.
			return;
		}

		echo '<h2>' . esc_html( $title ) . '</h2>';
		echo '<p>' . esc_html( $texts[ $state ] ) . '</p>';

		if ( '' !== $url ) {
			echo '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Voir mes demandes de réservation', 'sailingloc-cv-marin' ) . '</a></p>';
		}
	}
}
