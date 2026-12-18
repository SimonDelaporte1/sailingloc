<?php
/**
 * Page « Mon CV Marin » : lien dédié d'une demande faite sans compte.
 *
 * La page (créée à l'activation, contenu : bloc « sailingloc/cv-marin ») s'ouvre avec le numéro de
 * la demande et un jeton secret propre à cette demande (« ?location=123&jeton=… »), envoyés au
 * locataire dans l'e-mail de confirmation et sur la page de confirmation. Le jeton ne vaut que pour
 * une demande sans compte : le titulaire d'un compte remplit son CV depuis « Mon compte ».
 *
 * Page non indexée (balise robots, réglage de Yoast SEO, donc absente du plan du site), jamais mise
 * en cache (le formulaire contient le CV du locataire).
 *
 * @package Sailingloc_Cv_Marin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page dédiée.
 */
final class Sailingloc_Cv_Marin_Page {

	/** Option : identifiant de la page. */
	const OPTION = 'sailingloc_cv_marin_page';

	/** Bloc de la page. */
	const BLOCK = 'sailingloc/cv-marin';

	/** Paramètres de l'adresse. */
	const ARG_ORDER = 'location';
	const ARG_TOKEN = 'jeton';
	const ARG_SAVED = 'enregistre';

	/** Jeton du formulaire. */
	const NONCE       = 'sailingloc-cv-marin-page';
	const NONCE_FIELD = 'sailingloc_cv_marin_jeton_page';

	/**
	 * Erreurs du formulaire envoyé, par champ.
	 *
	 * @var string[]
	 */
	private static $errors = array();

	/**
	 * Valeurs envoyées (réaffichées avec les erreurs).
	 *
	 * @var array|null
	 */
	private static $values = null;

	/**
	 * Branche la page.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 20 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	/**
	 * Bloc de la page (déclaré en PHP : aperçu calculé par le serveur dans l'éditeur).
	 */
	public static function register_block() {
		register_block_type(
			self::BLOCK,
			array(
				'api_version'     => 3,
				'title'           => __( 'CV Marin du locataire (lien dédié)', 'sailingloc-cv-marin' ),
				'description'     => __( 'Formulaire du CV Marin ouvert par le lien dédié d\'une demande de réservation faite sans compte.', 'sailingloc-cv-marin' ),
				'category'        => 'widgets',
				'icon'            => 'id-alt',
				'supports'        => array(
					'html'     => false,
					'reusable' => false,
					'multiple' => false,
					'inserter' => false,
				),
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Crée la page si elle n'existe pas.
	 *
	 * @return int Identifiant.
	 */
	public static function create() {
		$id = self::find();

		if ( $id ) {
			return $id;
		}

		$id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => __( 'Mon CV Marin', 'sailingloc-cv-marin' ),
				'post_name'      => 'cv-marin',
				'post_content'   => '<!-- wp:' . self::BLOCK . ' /-->',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'meta_input'     => array(
					// Yoast SEO : non indexée (et absente du plan du site de l'en-tête et pied de page).
					'_yoast_wpseo_meta-robots-noindex' => '1',
				),
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			return 0;
		}

		update_option( self::OPTION, (int) $id, false );

		return (int) $id;
	}

	/**
	 * Page publiée qui contient le bloc.
	 *
	 * @return int Identifiant, 0 sans page.
	 */
	public static function find() {
		$id   = (int) get_option( self::OPTION );
		$page = $id ? get_post( $id ) : null;

		if ( $page instanceof WP_Post && 'page' === $page->post_type && 'publish' === $page->post_status && has_block( self::BLOCK, $page ) ) {
			return $id;
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Recherche ponctuelle (page déplacée ou recréée).
		$found = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID ASC LIMIT 1",
				'%' . $wpdb->esc_like( '<!-- wp:' . self::BLOCK ) . '%'
			)
		);

		if ( $found && $found !== $id ) {
			update_option( self::OPTION, $found, false );
		}

		return $found;
	}

	/**
	 * Sommes-nous sur la page ?
	 *
	 * @return bool
	 */
	public static function is_page() {
		$id = self::find();

		return $id && is_page( $id );
	}

	/**
	 * Lien dédié d'une demande : compte du locataire, ou page avec le jeton (demande sans compte).
	 *
	 * @param WC_Order $order Commande.
	 * @return string Adresse, vide sans page.
	 */
	public static function link( $order ) {
		if ( Sailingloc_Cv_Marin_Donnees::customer_id( $order ) ) {
			return Sailingloc_Cv_Marin_Compte::url();
		}

		$id = self::find();

		if ( ! $id ) {
			return '';
		}

		return add_query_arg(
			array(
				self::ARG_ORDER => $order->get_id(),
				self::ARG_TOKEN => Sailingloc_Cv_Marin_Donnees::token( $order ),
			),
			get_permalink( $id )
		);
	}

	/**
	 * Feuille de styles et script sur la page.
	 */
	public static function detect_assets() {
		if ( self::is_page() ) {
			Sailingloc_Cv_Marin::need_assets( true );
		}
	}

	/**
	 * Page non indexée.
	 *
	 * @param array $robots Directives.
	 * @return array
	 */
	public static function robots( $robots ) {
		if ( self::is_page() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}

		return $robots;
	}

	/**
	 * Demande ouverte par l'adresse (ou par le formulaire envoyé).
	 *
	 * @param bool $post Lire les champs du formulaire (sinon l'adresse).
	 * @return array « status » (ok, compte, invalide, absent), « order ».
	 */
	private static function current( $post = false ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Lien d'un e-mail ; le formulaire est vérifié par handle().
		$source = $post ? $_POST : $_GET;
		$id     = isset( $source[ self::ARG_ORDER ] ) && is_scalar( $source[ self::ARG_ORDER ] ) ? absint( $source[ self::ARG_ORDER ] ) : 0;
		$token  = isset( $source[ self::ARG_TOKEN ] ) && is_string( $source[ self::ARG_TOKEN ] ) ? sanitize_text_field( wp_unslash( $source[ self::ARG_TOKEN ] ) ) : '';
		// phpcs:enable

		if ( ! $id && '' === $token ) {
			return array(
				'status' => 'absent',
				'order'  => null,
			);
		}

		$order = $id ? wc_get_order( $id ) : null;

		if ( $order instanceof WC_Order && ! $order instanceof WC_Order_Refund && Sailingloc_Cv_Marin_Donnees::customer_id( $order ) ) {
			// Une demande liée à un compte : le jeton n'est jamais accepté (même juste).
			return array(
				'status' => 'compte',
				'order'  => null,
			);
		}

		if ( ! $order instanceof WC_Order || $order instanceof WC_Order_Refund || ! Sailingloc_Cv_Marin_Donnees::check_token( $order, $token ) ) {
			return array(
				'status' => 'invalide',
				'order'  => null,
			);
		}

		return array(
			'status' => 'ok',
			'order'  => $order,
		);
	}

	/**
	 * Sur la page : jamais en cache ; formulaire envoyé enregistré, puis retour sur la page.
	 */
	public static function handle() {
		if ( ! self::is_page() ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		nocache_headers();

		if ( 'page' !== Sailingloc_Cv_Marin::posted_action() ) {
			$current = self::current();

			// Sans lien de demande, un locataire connecté remplit son CV depuis son compte.
			if ( 'absent' === $current['status'] && is_user_logged_in() ) {
				wp_safe_redirect( Sailingloc_Cv_Marin_Compte::url() );
				exit;
			}

			return;
		}

		$current = self::current( true );
		$raw     = Sailingloc_Cv_Marin::posted();

		if ( 'ok' !== $current['status'] ) {
			return;
		}

		self::$values = Sailingloc_Cv_Marin_Donnees::posted_values( $raw );

		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) && is_string( $_POST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			self::$errors['form'] = __( 'La page a expiré : vos réponses sont toujours là, cliquez à nouveau sur « Enregistrer mon CV Marin ».', 'sailingloc-cv-marin' );
			return;
		}

		$result = Sailingloc_Cv_Marin_Donnees::validate( $raw );

		if ( $result['empty'] ) {
			$result['errors']['niveau'] = Sailingloc_Cv_Marin_Donnees::messages()['niveau_requis'];
		}

		if ( $result['errors'] ) {
			self::$errors = $result['errors'];
			return;
		}

		Sailingloc_Cv_Marin_Donnees::save_order_cv( $current['order'], $result['cv'] );

		// Ancre sur le message de confirmation (focalisable) : le navigateur lui donne le focus.
		wp_safe_redirect( add_query_arg( self::ARG_SAVED, '1', self::link( $current['order'] ) ) . '#sailingloc-cv-marin-enregistre' );
		exit;
	}

	/**
	 * Contenu du bloc.
	 *
	 * @return string
	 */
	public static function render() {
		// Éditeur (aperçu) : une explication.
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return '<p>' . esc_html__( 'Formulaire du CV Marin, ouvert par le lien dédié d\'une demande de réservation faite sans compte.', 'sailingloc-cv-marin' ) . '</p>';
		}

		$current = 'page' === Sailingloc_Cv_Marin::posted_action() ? self::current( true ) : self::current();
		$data    = array(
			'status'  => $current['status'],
			'account' => Sailingloc_Cv_Marin_Compte::url(),
			'contact' => Sailingloc_Cv_Marin::contact_url(),
			'saved'   => false,
			'error'   => isset( self::$errors['form'] ) ? self::$errors['form'] : '',
			'rental'  => array(),
			'form'    => '',
			'state'   => '',
		);

		if ( 'ok' === $current['status'] ) {
			$order  = $current['order'];
			$cv     = Sailingloc_Cv_Marin_Donnees::get_order_cv( $order );
			$errors = array_diff_key( self::$errors, array( 'form' => true ) );

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Affichage seul.
			$data['saved']  = isset( $_GET[ self::ARG_SAVED ] ) && ! $errors && null === self::$values;
			$data['state']  = Sailingloc_Cv_Marin_Donnees::state( $cv );
			$data['rental'] = Sailingloc_Cv_Marin_Reservation::rental_summary( $order );
			$data['form']   = Sailingloc_Cv_Marin_Vue::form(
				array(
					'context' => 'page',
					'cv'      => null !== self::$values ? self::$values : ( $cv ? $cv : Sailingloc_Cv_Marin_Donnees::vide() ),
					'errors'  => $errors,
					// Ancre sur le résumé des erreurs (focalisable), affiché si le serveur en renvoie.
					'action'  => self::link( $order ) . '#sailingloc-cv-marin-resume',
					'hidden'  => array(
						Sailingloc_Cv_Marin::ACTION_FIELD => 'page',
						self::ARG_ORDER                   => $order->get_id(),
						self::ARG_TOKEN                   => Sailingloc_Cv_Marin_Donnees::token( $order ),
					),
					'nonce'   => array( self::NONCE, self::NONCE_FIELD ),
				)
			);
		}

		return Sailingloc_Cv_Marin::view( 'page', $data );
	}
}
