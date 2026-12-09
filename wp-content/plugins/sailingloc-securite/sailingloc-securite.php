<?php
/**
 * Plugin Name:       SailingLoc – Sécurité et performances
 * Description:       Corrections de l'audit Opquast côté serveur : versions de WordPress et des extensions retirées du code des pages et des flux (Opquast 213) ; champs anti-spam de WP Armour masqués aux lecteurs d'écran et retirés de la navigation au clavier, avec des identifiants uniques (Opquast 165, 167, 236) ; fenêtres de Themify Popup : focus visible et nom en français du bouton de fermeture, texte assez contrasté, pas imprimées par-dessus la page (Opquast 132, 162, 165, 182, 196) ; « (nouvel onglet) » ajouté aux liens qui s'ouvrent dans un autre onglet sans le dire, y compris ceux du bandeau de cookies et du bloc de commande (Opquast 146) ; feuilles de styles et scripts des extensions SailingLoc et du thème, et scripts de WP Armour et de WC Vendors, servis minifiés quand leur version « .min » est à jour (Opquast 229, 230), avec l'empreinte de leur contenu dans l'adresse pour un cache long ; connexion ouverte d'avance au serveur des réglages de Cookiebot. Les en-têtes de sécurité (dont la politique de sécurité du contenu qui limite les scripts tiers aux services utilisés, Opquast 214) la page d'erreur 403 et la durée de conservation des fichiers statiques par le navigateur sont réglés dans le fichier .htaccess à la racine du site.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Text Domain:       sailingloc-securite
 *
 * @package Sailingloc_Securite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Extension « Sécurité et performances ».
 */
final class Sailingloc_Securite {

	/** Version. */
	const VERSION = '1.0.0';

	/** Script qui corrige les champs anti-spam. */
	const ANTI_SPAM_HANDLE = 'sailingloc-securite-anti-spam';

	/** Script qui signale les liens ouverts dans un nouvel onglet. */
	const NEW_TAB_HANDLE = 'sailingloc-securite-nouvel-onglet';

	/** Poignée du script de WP Armour (« honeypot »). */
	const WPA_HANDLE = 'wpascript';

	/** En-tête des fichiers « .min » : empreinte MD5 du fichier source dont ils sont tirés. */
	const MIN_HEADER = '#^/\*! source md5:([0-9a-f]{32}) \*/#';

	/**
	 * Paramètre d'adresse des fichiers minifiés : empreinte de leur contenu. L'adresse change dès que
	 * le fichier change : le navigateur peut le garder longtemps en cache (durée réglée dans le
	 * fichier .htaccess pour les adresses qui portent ce paramètre), même si le numéro de version de
	 * l'extension (« ver ») n'a pas changé.
	 */
	const FINGERPRINT_ARG = 'empreinte';

	/** Serveur des réglages et du cadre du bandeau Cookiebot, contacté après son script. */
	const COOKIEBOT_CDN = 'https://consentcdn.cookiebot.com';

	/**
	 * Scripts d'extensions tierces servis minifiés (Opquast 230) : fichier source (dans le dossier
	 * des extensions) => version minifiée, dans cette extension (une mise à jour de l'extension
	 * tierce efface son dossier : la copie minifiée est gardée ici, et n'est servie que si elle est
	 * tirée du fichier source actuel).
	 */
	const THIRD_PARTY = array(
		'honeypot/includes/js/wpa.js'                             => 'assets/tiers/honeypot/wpa.min.js',
		'honeypot/includes/js/wpa_vanilla.js'                     => 'assets/tiers/honeypot/wpa_vanilla.min.js',
		'wc-vendors/assets/js/blocks/cart-checkout-integration.js' => 'assets/tiers/wc-vendors/cart-checkout-integration.min.js',
	);

	/** Feuille de styles de Themify Popup (focus du bouton de fermeture). */
	const POPUP_HANDLE = 'themify-popup';

	/**
	 * Branche l'extension.
	 */
	public static function init() {
		// Versions des logiciels.
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'the_generator', '__return_empty_string' );
		add_filter( 'googlesitekit_generator', '__return_empty_string' );
		add_filter( 'wpseo_debug_markers', '__return_false' );

		// Champs anti-spam (après le script de WP Armour, chargé en pied de page).
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_anti_spam' ), 100 );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'enqueue_anti_spam' ), 100 );

		// Liens ouverts dans un nouvel onglet sans le dire (bandeau de cookies, bloc de commande…).
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_new_tab' ) );

		// Fichiers minifiés (avec l'empreinte de leur contenu dans l'adresse : cache long, .htaccess).
		add_filter( 'style_loader_src', array( __CLASS__, 'minified_src' ), 20 );
		add_filter( 'script_loader_src', array( __CLASS__, 'minified_src' ), 20 );

		// Connexion ouverte d'avance au serveur des réglages du bandeau de cookies (Cookiebot).
		add_filter( 'wp_resource_hints', array( __CLASS__, 'resource_hints' ), 10, 2 );

		// Fenêtres de Themify Popup : focus visible et nom en français du bouton de fermeture,
		// contraste du texte, impression sans la fenêtre. Themify Popup déclare sa feuille de
		// styles et son script dans le pied de page (wp_footer, priorité 1), imprimés ensuite.
		add_action( 'wp_footer', array( __CLASS__, 'popup_styles' ), 2 );
		add_action( 'wp_footer', array( __CLASS__, 'popup_close_label' ), 2 );
	}

	// ------------------------------------------------------------------------------------------
	// Liens ouverts dans un nouvel onglet.
	// ------------------------------------------------------------------------------------------

	/**
	 * Script qui ajoute « (nouvel onglet) » au nom des liens qui s'ouvrent dans un autre onglet
	 * sans le dire (Opquast 146), y compris ceux qu'écrivent des services tiers après le chargement
	 * de la page (bandeau Cookiebot, conditions du bloc de commande de WooCommerce). Les liens des
	 * extensions SailingLoc l'annoncent déjà : le script n'y touche pas.
	 */
	public static function enqueue_new_tab() {
		wp_enqueue_script(
			self::NEW_TAB_HANDLE,
			plugins_url( 'assets/nouvel-onglet.js', __FILE__ ),
			array(),
			self::VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script( self::NEW_TAB_HANDLE, 'sailinglocNouvelOnglet', array( 'text' => __( '(nouvel onglet)', 'sailingloc-securite' ) ) );
	}

	// ------------------------------------------------------------------------------------------
	// Fenêtres de Themify Popup.
	// ------------------------------------------------------------------------------------------

	/**
	 * Styles ajoutés à la feuille de Themify Popup (chargée seulement sur les pages qui affichent
	 * une fenêtre) :
	 *
	 * - le bouton « × » n'a pas d'indicateur de focus (« outline: none » de sa feuille de styles) :
	 *   contour blanc et bleu, visible sur tous les fonds (Opquast 165) ;
	 * - le texte de la fenêtre d'exemple de Themify Popup (« .welcome-popup », reprise pour la
	 *   fenêtre d'information de l'accueil) est gris #777 sur blanc, contraste 4,48:1, sous le
	 *   minimum de 4,5:1 (Opquast 182) : encre secondaire de la charte, #4a5866 (7,3:1). Cette
	 *   couleur est écrite dans le CSS personnalisé de la fenêtre, enregistré en base et visé par
	 *   l'identifiant de la fenêtre (« #themify-popup-80 .welcome-popup ») : la règle est
	 *   « !important ». Titres (noir), liens et boutons (violet #755ebb, 5,2:1) inchangés ;
	 * - à l'impression, une fenêtre ouverte (celle de l'accueil s'ouvre à la première visite) et
	 *   son voile, fixés à l'écran, étaient imprimés par-dessus le contenu de chaque page : ils ne
	 *   sont plus imprimés (Opquast 196).
	 */
	public static function popup_styles() {
		if ( ! wp_style_is( self::POPUP_HANDLE, 'registered' ) ) {
			return;
		}

		wp_add_inline_style(
			self::POPUP_HANDLE,
			'button.themify-popup-close:focus-visible,.mfp-wrap button.mfp-close:focus-visible{outline:3px solid #fff!important;outline-offset:2px;box-shadow:0 0 0 6px #1d5a80!important}'
			. '.themify-popup .welcome-popup{color:#4a5866!important}'
			. '@media print{.mfp-bg,.mfp-wrap,.themify-popup{display:none!important}}'
		);
	}

	// ------------------------------------------------------------------------------------------
	// Champs anti-spam.
	// ------------------------------------------------------------------------------------------

	/**
	 * Script de correction, seulement là où WP Armour ajoute ses champs (il en dépend : sans WP
	 * Armour, WordPress ne le charge pas).
	 */
	public static function enqueue_anti_spam() {
		if ( ! wp_script_is( self::WPA_HANDLE, 'enqueued' ) ) {
			return;
		}

		wp_enqueue_script( self::ANTI_SPAM_HANDLE, plugins_url( 'assets/anti-spam.js', __FILE__ ), array( self::WPA_HANDLE ), self::VERSION, true );

		wp_localize_script(
			self::ANTI_SPAM_HANDLE,
			'sailinglocAntiSpam',
			array( 'label' => __( 'Ne pas modifier ce champ (protection contre les messages indésirables)', 'sailingloc-securite' ) )
		);
	}

	/**
	 * Bouton de fermeture des fenêtres de Themify Popup : nom explicite en français (Opquast 162)
	 * et infobulle en français (Opquast 132). Selon le style choisi pour chaque fenêtre :
	 *
	 * - « classic » et « fullscreen » (celui du site) : bouton « × » de Magnific Popup, d'infobulle
	 *   « Close (Esc) » et de seul nom « × ». Magnific est chargé par Themify Popup seulement à
	 *   l'ouverture d'une fenêtre ($.getScript) : à chaque ouverture (événement « mfpOpen » sur
	 *   document), le script donne au bouton son nom et son infobulle ; la touche Échap n'est
	 *   mentionnée que si elle ferme bien la fenêtre (réglage de chaque fenêtre) ;
	 * - « slide-out » (panneau dans un coin de la page) : bouton créé par Themify Popup à
	 *   l'affichage du panneau, de seul nom « x » (texte décalé hors de l'écran, croix dessinée en
	 *   CSS). Le script le nomme dès qu'il est ajouté. Échap ne ferme pas ces panneaux.
	 *
	 * Les boutons de fermeture qui ont un texte (« Non merci »…, écrits dans le contenu d'une
	 * fenêtre) le gardent pour nom.
	 */
	public static function popup_close_label() {
		if ( ! wp_script_is( self::POPUP_HANDLE, 'registered' ) ) {
			return;
		}

		$labels = array(
			'name'   => __( 'Fermer la fenêtre', 'sailingloc-securite' ),
			'escape' => __( 'Fermer (touche Échap)', 'sailingloc-securite' ),
			'close'  => __( 'Fermer', 'sailingloc-securite' ),
		);

		wp_add_inline_script(
			self::POPUP_HANDLE,
			'(function($){var l=' . wp_json_encode( $labels ) . ';'
			. 'function name(b,t){b.setAttribute("aria-label",l.name);b.setAttribute("title",t);}'
			// Styles « classic » et « fullscreen » : bouton de Magnific Popup.
			. 'function f(){var m=$.magnificPopup,esc=!!(m&&m.instance&&m.instance.st&&m.instance.st.enableEscapeKey);'
			. 'document.querySelectorAll(".mfp-wrap .mfp-close").forEach(function(b){name(b,esc?l.escape:l.close);});}'
			. 'if($){$(document).on("mfpOpen",function(){setTimeout(f,0);});if($.magnificPopup){$.magnificPopup.defaults.tClose=l.close;}}'
			// Style « slide-out » : bouton ajouté au panneau quand il s'affiche.
			. 'function s(p){var b=p.querySelector(":scope > button.themify-popup-close");if(b&&!b.hasAttribute("aria-label")&&/^[\sx×]*$/i.test(b.textContent)){name(b,l.close);}}'
			. 'document.querySelectorAll(".themify-popup[data-style=slide-out]").forEach(function(p){s(p);'
			. 'if(window.MutationObserver){new MutationObserver(function(){s(p);}).observe(p,{childList:true});}});'
			. '}(window.jQuery));'
		);
	}

	// ------------------------------------------------------------------------------------------
	// Fichiers minifiés.
	// ------------------------------------------------------------------------------------------

	/**
	 * Feuille de styles ou script d'une extension SailingLoc (« sailingloc-… ») ou du thème : la
	 * version « .min » si elle est tirée du fichier source actuel. Sinon (fichier modifié sans
	 * relancer la minification, ou SCRIPT_DEBUG), le fichier source : jamais une version périmée.
	 *
	 * Les fichiers « .min » se fabriquent avec sailingloc-tests/outils/minifier.sh.
	 *
	 * @param string|false $src Adresse du fichier.
	 * @return string|false
	 */
	public static function minified_src( $src ) {
		if ( ! is_string( $src ) || '' === $src || ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ) {
			return $src;
		}

		$third_party = self::third_party_src( $src );

		if ( '' !== $third_party ) {
			return $third_party;
		}

		$path = self::local_path( $src );

		if ( '' === $path || ! preg_match( '#(?<!\.min)\.(css|js)$#', $path, $match ) ) {
			return $src;
		}

		$min = substr( $path, 0, -strlen( $match[0] ) ) . '.min.' . $match[1];

		if ( ! self::is_fresh( $path, $min ) ) {
			return $src;
		}

		$parts         = explode( '?', $src, 2 );
		$parts[0]      = substr( $parts[0], 0, -strlen( basename( $path ) ) ) . basename( $min );

		return self::with_fingerprint( implode( '?', $parts ), $min );
	}

	/**
	 * Adresse d'un fichier minifié avec l'empreinte de son contenu (voir FINGERPRINT_ARG).
	 *
	 * @param string $url Adresse.
	 * @param string $min Fichier minifié.
	 * @return string
	 */
	private static function with_fingerprint( $url, $min ) {
		static $hashes = array();

		if ( ! isset( $hashes[ $min ] ) ) {
			$hashes[ $min ] = substr( (string) md5_file( $min ), 0, 10 );
		}

		return '' !== $hashes[ $min ] ? add_query_arg( self::FINGERPRINT_ARG, $hashes[ $min ], $url ) : $url;
	}

	/**
	 * Version minifiée d'un script d'extension tierce (voir THIRD_PARTY), si elle est à jour.
	 *
	 * @param string $src Adresse du fichier.
	 * @return string Adresse de la version minifiée (paramètres de l'adresse d'origine gardés), ou vide.
	 */
	private static function third_party_src( $src ) {
		$host = wp_parse_url( $src, PHP_URL_HOST );

		if ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) {
			return '';
		}

		$base     = (string) wp_parse_url( plugins_url(), PHP_URL_PATH ) . '/';
		$url_path = (string) wp_parse_url( $src, PHP_URL_PATH );

		if ( 0 !== strpos( $url_path, $base ) ) {
			return '';
		}

		$relative = substr( $url_path, strlen( $base ) );

		if ( ! isset( self::THIRD_PARTY[ $relative ] ) || ! self::is_fresh( WP_PLUGIN_DIR . '/' . $relative, __DIR__ . '/' . self::THIRD_PARTY[ $relative ] ) ) {
			return '';
		}

		$query = (string) wp_parse_url( $src, PHP_URL_QUERY );

		return self::with_fingerprint( plugins_url( self::THIRD_PARTY[ $relative ], __FILE__ ) . ( '' !== $query ? '?' . $query : '' ), __DIR__ . '/' . self::THIRD_PARTY[ $relative ] );
	}

	// ------------------------------------------------------------------------------------------
	// Connexions ouvertes d'avance.
	// ------------------------------------------------------------------------------------------

	/**
	 * Préconnexion au serveur des réglages de Cookiebot, quand son extension est active.
	 *
	 * Le script du bandeau (consent.cookiebot.com, lu dès le début de la page) demande ensuite ses
	 * réglages à consentcdn.cookiebot.com : sans préconnexion, la connexion à ce second serveur
	 * (résolution du nom, TLS) s'ouvre seulement à ce moment-là, et retarde l'affichage du bandeau.
	 * Demande faite par le script (mode CORS) : préconnexion « crossorigin ».
	 *
	 * @param array  $urls     Adresses.
	 * @param string $relation Type d'indication (dns-prefetch, preconnect…).
	 * @return array
	 */
	public static function resource_hints( $urls, $relation ) {
		if ( 'preconnect' !== $relation || is_admin() || ! preg_grep( '#^cookiebot/#', (array) get_option( 'active_plugins', array() ) ) ) {
			return $urls;
		}

		$urls[] = array(
			'href'        => self::COOKIEBOT_CDN,
			'crossorigin' => 'anonymous',
		);

		return $urls;
	}

	/**
	 * Chemin du fichier d'une adresse, s'il appartient à une extension SailingLoc ou au thème.
	 *
	 * @param string $src Adresse.
	 * @return string Chemin, ou chaîne vide.
	 */
	private static function local_path( $src ) {
		static $bases = null;

		if ( null === $bases ) {
			$bases = array(
				(string) wp_parse_url( plugins_url(), PHP_URL_PATH ) . '/' => array( WP_PLUGIN_DIR . '/', '#^sailingloc-[a-z0-9-]+/#' ),
				(string) wp_parse_url( get_template_directory_uri(), PHP_URL_PATH ) . '/' => array( get_template_directory() . '/', '#^#' ),
			);
		}

		$host = wp_parse_url( $src, PHP_URL_HOST );

		if ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) {
			return '';
		}

		$url_path = (string) wp_parse_url( $src, PHP_URL_PATH );

		foreach ( $bases as $base => $target ) {
			if ( 0 !== strpos( $url_path, $base ) ) {
				continue;
			}

			$relative = substr( $url_path, strlen( $base ) );

			if ( false !== strpos( $relative, '..' ) || ! preg_match( $target[1], $relative ) ) {
				return '';
			}

			return $target[0] . $relative;
		}

		return '';
	}

	/**
	 * La version « .min » est-elle tirée du fichier source tel qu'il est ?
	 *
	 * @param string $source Fichier source.
	 * @param string $min    Fichier minifié.
	 * @return bool
	 */
	private static function is_fresh( $source, $min ) {
		static $checked = array();

		if ( isset( $checked[ $min ] ) ) {
			return $checked[ $min ];
		}

		$fresh = false;

		if ( is_readable( $source ) && is_readable( $min ) ) {
			$handle = fopen( $min, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Lecture de la première ligne.
			$header = $handle ? (string) fgets( $handle, 128 ) : '';

			if ( $handle ) {
				fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			}

			$fresh = (bool) preg_match( self::MIN_HEADER, $header, $match ) && hash_equals( $match[1], (string) md5_file( $source ) );
		}

		$checked[ $min ] = $fresh;

		return $fresh;
	}
}

add_action( 'plugins_loaded', array( 'Sailingloc_Securite', 'init' ) );
