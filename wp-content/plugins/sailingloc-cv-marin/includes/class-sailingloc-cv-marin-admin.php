<?php
/**
 * Administration : CV Marin en lecture et statut de vérification, sur le profil d'un compte et sur
 * l'écran d'une commande.
 *
 * Statut réglé par qui peut modifier les comptes (« edit_users ») ou gérer la boutique
 * (« manage_woocommerce »). Une modification du CV par le locataire le repasse à « Non vérifié ».
 *
 * @package Sailingloc_Cv_Marin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Administration.
 */
final class Sailingloc_Cv_Marin_Admin {

	/** Champs du statut. */
	const FIELD       = 'sailingloc_cv_marin_statut';
	const NONCE       = 'sailingloc-cv-marin-statut';
	const NONCE_FIELD = 'sailingloc_cv_marin_jeton_statut';

	/**
	 * Branche l'administration.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'show_user_profile', array( __CLASS__, 'user_section' ), 30 );
		add_action( 'edit_user_profile', array( __CLASS__, 'user_section' ), 30 );
		add_action( 'personal_options_update', array( __CLASS__, 'save_user' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_user' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ), 30 );
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save_order' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Feuille de styles de la fiche (profil, commande).
	 *
	 * @param string $hook Écran.
	 */
	public static function enqueue( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$order  = $screen && in_array( $screen->id, self::order_screens(), true );

		if ( in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) || $order ) {
			wp_enqueue_style( Sailingloc_Cv_Marin::HANDLE, plugins_url( 'assets/cv-marin.css', __DIR__ ), array(), Sailingloc_Cv_Marin::VERSION );
		}
	}

	/**
	 * Écrans d'une commande (stockage en articles ou en tables de WooCommerce).
	 *
	 * @return string[]
	 */
	private static function order_screens() {
		$screens = array( 'shop_order' );

		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}

		return array_values( array_unique( array_filter( $screens ) ) );
	}

	/**
	 * Liste du statut de vérification.
	 *
	 * @param array  $cv CV.
	 * @param string $id Identifiant du champ.
	 */
	private static function status_field( $cv, $id ) {
		wp_nonce_field( self::NONCE, self::NONCE_FIELD );
		?>
		<p>
			<label for="<?php echo esc_attr( $id ); ?>"><strong><?php esc_html_e( 'Statut de vérification', 'sailingloc-cv-marin' ); ?></strong></label><br>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::FIELD ); ?>">
				<option value="<?php echo esc_attr( Sailingloc_Cv_Marin_Donnees::NON_VERIFIE ); ?>"<?php selected( $cv['statut'], Sailingloc_Cv_Marin_Donnees::NON_VERIFIE ); ?>><?php esc_html_e( 'Non vérifié', 'sailingloc-cv-marin' ); ?></option>
				<option value="<?php echo esc_attr( Sailingloc_Cv_Marin_Donnees::VERIFIE ); ?>"<?php selected( $cv['statut'], Sailingloc_Cv_Marin_Donnees::VERIFIE ); ?>><?php esc_html_e( 'Vérifié par SailingLoc', 'sailingloc-cv-marin' ); ?></option>
			</select>
		</p>
		<p class="description"><?php esc_html_e( 'Les propriétaires voient la mention « Vérifié par SailingLoc ». Si le locataire modifie son CV Marin, il repasse à « Non vérifié ».', 'sailingloc-cv-marin' ); ?></p>
		<?php
	}

	/**
	 * Statut envoyé, ou vide.
	 *
	 * @return string
	 */
	private static function posted_status() {
		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) && is_string( $_POST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || ! isset( $_POST[ self::FIELD ] ) || ! is_string( $_POST[ self::FIELD ] ) ) {
			return '';
		}

		$status = sanitize_key( wp_unslash( $_POST[ self::FIELD ] ) );

		return in_array( $status, array( Sailingloc_Cv_Marin_Donnees::VERIFIE, Sailingloc_Cv_Marin_Donnees::NON_VERIFIE ), true ) ? $status : '';
	}

	/**
	 * Profil d'un compte : CV Marin et statut.
	 *
	 * @param WP_User $user Compte affiché.
	 */
	public static function user_section( $user ) {
		$cv = Sailingloc_Cv_Marin_Donnees::get_user_cv( $user->ID );
		?>
		<h2 id="sailingloc-cv-marin"><?php esc_html_e( 'CV Marin', 'sailingloc-cv-marin' ); ?></h2>
		<div class="sailingloc-cv-marin-admin">
			<?php if ( ! $cv ) : ?>
				<p><?php esc_html_e( 'Ce compte n\'a pas encore rempli de CV Marin.', 'sailingloc-cv-marin' ); ?></p>
			<?php else : ?>
				<?php
				echo Sailingloc_Cv_Marin_Vue::fiche( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gabarit échappé.
					$cv,
					array(
						'context' => 'admin',
						'heading' => 0,
						'id'      => 'sailingloc-cv-marin-compte-' . $user->ID,
					)
				);

				if ( current_user_can( 'edit_users' ) ) {
					self::status_field( $cv, 'sailingloc-cv-marin-statut-compte' );
				}
				?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Enregistre le statut du CV d'un compte.
	 *
	 * @param int $user_id Compte.
	 */
	public static function save_user( $user_id ) {
		if ( ! current_user_can( 'edit_users' ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		$status = self::posted_status();

		if ( '' !== $status ) {
			Sailingloc_Cv_Marin_Donnees::set_statut( (int) $user_id, $status );
		}
	}

	/**
	 * Boîte « CV Marin du locataire » de l'écran d'une commande.
	 */
	public static function meta_box() {
		foreach ( self::order_screens() as $screen ) {
			add_meta_box( 'sailingloc-cv-marin', __( 'CV Marin du locataire', 'sailingloc-cv-marin' ), array( __CLASS__, 'render_meta_box' ), $screen, 'side', 'default' );
		}
	}

	/**
	 * Contenu de la boîte.
	 *
	 * @param WP_Post|WC_Order $object Commande.
	 */
	public static function render_meta_box( $object ) {
		$order = $object instanceof WC_Order ? $object : wc_get_order( $object instanceof WP_Post ? $object->ID : 0 );

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$found = Sailingloc_Cv_Marin_Donnees::for_order( $order );

		echo Sailingloc_Cv_Marin_Vue::fiche( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gabarit échappé.
			$found['cv'],
			array(
				'context' => 'admin',
				'heading' => 0,
				'id'      => 'sailingloc-cv-marin-commande-' . $order->get_id(),
			)
		);

		if ( 'compte' === $found['source'] ) {
			echo '<p><a href="' . esc_url( get_edit_user_link( (int) $order->get_customer_id() ) . '#sailingloc-cv-marin' ) . '">' . esc_html__( 'CV du compte du locataire : statut à régler sur son profil', 'sailingloc-cv-marin' ) . '</a></p>';
		} elseif ( 'reservation' === $found['source'] && current_user_can( 'manage_woocommerce' ) ) {
			self::status_field( $found['cv'], 'sailingloc-cv-marin-statut-commande' );
		}
	}

	/**
	 * Enregistre le statut du CV d'une demande faite sans compte.
	 *
	 * @param int $order_id Commande.
	 */
	public static function save_order( $order_id ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$status = self::posted_status();
		$order  = '' !== $status ? wc_get_order( $order_id ) : null;

		if ( $order instanceof WC_Order && 'reservation' === Sailingloc_Cv_Marin_Donnees::for_order( $order )['source'] ) {
			Sailingloc_Cv_Marin_Donnees::set_statut( $order, $status );
		}
	}
}
