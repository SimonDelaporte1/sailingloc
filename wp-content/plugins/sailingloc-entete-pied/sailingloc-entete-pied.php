<?php
/**
 * Plugin Name:       SailingLoc – En-tête et pied de page
 * Description:       En-tête et pied de page de tout le site d'après la charte graphique et les maquettes SailingLoc : fond encre, logo (image choisie dans les réglages, sinon nom du site en logo typographique), menu principal (le menu de navigation du site, avec ses sous-menus), bouton « Top destinations » (un clic déplie l'arborescence des catégories d'annonces), « Proposer mon bateau », connexion, recherche de bateaux ; pied de page avec assistance, réseaux sociaux, trois colonnes de liens, liens légaux, suivis au besoin d'un code HTML des réglages (par exemple le lien qui rouvre le bandeau de cookies), et plan du site (page « Plan du site » créée et mise à jour en un clic dans les réglages). Liens vers l'espace propriétaire signalés « connexion requise » (cadenas). Remplace l'en-tête et le pied de page du thème tant que l'extension est active ; l'en-tête s'affiche d'emblée dans sa présentation finale (pas de décalage de la page), et la police du texte du thème devient celle de la charte sur les pages du site (fichier Inter du thème plus téléchargé). Réglages › En-tête et pied de page.
 * Version:           1.4.0
 * Requires at least: 7.0
 * Requires PHP:      7.4
 * Requires Plugins:  sailingloc-page-accueil
 * Text Domain:       sailingloc-entete-pied
 *
 * @package Sailingloc_Entete_Pied
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-sailingloc-entete-pied-settings.php';
require_once __DIR__ . '/includes/class-sailingloc-entete-pied-view.php';
require_once __DIR__ . '/includes/class-sailingloc-entete-pied-plan.php';

/**
 * En-tête et pied de page : blocs, remplacement de ceux du thème, styles.
 *
 * Les blocs « En-tête SailingLoc » (icademie/entete) et « Pied de page SailingLoc »
 * (icademie/pied-de-page) s'affichent à la place des parties « header » et « footer » du thème
 * (et de leurs variantes), sur toutes les pages : le thème Purple reste intact et retrouve son
 * en-tête si l'extension est désactivée. La page de commande garde un en-tête réduit (logo et
 * compte), sans menu, comme celui du thème.
 */
final class Sailingloc_Entete_Pied {

	const VERSION = '1.4.0';

	/** Fichier principal. */
	const FILE = __FILE__;

	/** Blocs. */
	const BLOCK_HEADER = 'icademie/entete';
	const BLOCK_FOOTER = 'icademie/pied-de-page';

	/** Poignée de la feuille de styles et du script. */
	const HANDLE = 'sailingloc-entete-pied';

	/** Parties du thème remplacées. */
	const HEADER_PARTS = array( 'header', 'header-alternative' );
	const FOOTER_PARTS = array( 'footer', 'footer-alternative' );
	const CHECKOUT_PART = 'checkout-header';

	/** Avis affiché une fois après l'activation. */
	const NOTICE_TRANSIENT = 'sailingloc_entete_pied_activation';

	/** Police du texte de la charte (déclarée par l'extension de la page d'accueil). */
	const CHARTER_FONT = '"Atkinson Hyperlegible", "Segoe UI", system-ui, sans-serif';

	/**
	 * Branche l'extension.
	 */
	public static function init() {
		// Après les polices de l'extension de la page d'accueil (init, priorité 10).
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
		add_filter( 'pre_render_block', array( __CLASS__, 'replace_template_part' ), 10, 2 );
		add_action( 'wp_head', array( __CLASS__, 'preload_fonts' ), 2 );
		// Avant les feuilles de styles (priorité 8) : présentation finale dès l'affichage.
		add_action( 'wp_head', array( __CLASS__, 'print_boot_script' ), 1 );
		// Pages du site seulement (ni administration, ni éditeur, ni API REST).
		add_action( 'template_redirect', array( __CLASS__, 'use_charter_font' ) );
		add_action( 'admin_notices', array( __CLASS__, 'activation_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'action_links' ) );

		// « Top destinations » : les catégories changent, le cache des pages (WP Super Cache) est vidé.
		foreach ( array( 'created_product_cat', 'edited_product_cat', 'delete_product_cat' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'clear_cache' ) );
		}
		// Image du logo supprimée de la médiathèque : les pages en cache affichent le nom du site.
		add_action( 'delete_attachment', array( __CLASS__, 'clear_cache_for_logo' ) );

		Sailingloc_Entete_Pied_Settings::init();
		Sailingloc_Entete_Pied_Plan::init();
	}

	/**
	 * Enregistre la feuille de styles, le script et les blocs.
	 */
	public static function register() {
		// Polices de la charte : feuille commune de l'extension de la page d'accueil.
		wp_register_style( self::HANDLE, plugins_url( 'assets/entete-pied.css', __FILE__ ), defined( 'Sailingloc_Page_Accueil::FONTS_HANDLE' ) ? array( Sailingloc_Page_Accueil::FONTS_HANDLE ) : array(), self::VERSION );

		wp_register_script(
			self::HANDLE,
			plugins_url( 'assets/entete-pied.js', __FILE__ ),
			array(),
			self::VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$common = array(
			'api_version'         => 3,
			'category'            => 'theme',
			'supports'            => array(
				'autoRegister' => true,
				'html'         => false,
				'reusable'     => false,
			),
			'style_handles'       => array( self::HANDLE ),
			'view_script_handles' => array( self::HANDLE ),
		);

		register_block_type(
			self::BLOCK_HEADER,
			array_merge(
				$common,
				array(
					'title'           => __( 'En-tête SailingLoc', 'sailingloc-entete-pied' ),
					'description'     => __( 'Logo, menu principal, « Proposer mon bateau », connexion et recherche. Réglages › En-tête et pied de page.', 'sailingloc-entete-pied' ),
					'icon'            => 'table-row-before',
					'attributes'      => array(
						'compact' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
					'render_callback' => array( __CLASS__, 'render_header' ),
				)
			)
		);

		register_block_type(
			self::BLOCK_FOOTER,
			array_merge(
				$common,
				array(
					'title'           => __( 'Pied de page SailingLoc', 'sailingloc-entete-pied' ),
					'description'     => __( 'Logo, assistance, réseaux sociaux, colonnes de liens et liens légaux. Réglages › En-tête et pied de page.', 'sailingloc-entete-pied' ),
					'icon'            => 'table-row-after',
					'render_callback' => array( __CLASS__, 'render_footer' ),
				)
			)
		);
	}

	/**
	 * Remplace l'en-tête et le pied de page du thème par ceux de l'extension.
	 *
	 * @param string|null $pre   Rendu déjà fourni (null : rendu normal).
	 * @param array       $block Bloc analysé.
	 * @return string|null
	 */
	public static function replace_template_part( $pre, $block ) {
		if ( null !== $pre || 'core/template-part' !== $block['blockName'] || empty( $block['attrs']['slug'] ) ) {
			return $pre;
		}

		$slug = (string) $block['attrs']['slug'];

		/**
		 * Remplacer les parties « en-tête » et « pied de page » du thème.
		 *
		 * @param bool   $replace Oui par défaut.
		 * @param string $slug    Partie du thème.
		 */
		if ( ! apply_filters( 'sailingloc_entete_pied_remplacer', true, $slug ) ) {
			return $pre;
		}

		if ( in_array( $slug, self::HEADER_PARTS, true ) ) {
			return self::render_block_markup( '<!-- wp:' . self::BLOCK_HEADER . ' /-->' );
		}

		if ( self::CHECKOUT_PART === $slug ) {
			return self::render_block_markup( '<!-- wp:' . self::BLOCK_HEADER . ' {"compact":true} /-->' );
		}

		if ( in_array( $slug, self::FOOTER_PARTS, true ) ) {
			return self::render_block_markup( '<!-- wp:' . self::BLOCK_FOOTER . ' /-->' );
		}

		return $pre;
	}

	/**
	 * Rendu d'un bloc (feuille de styles et script ajoutés par WordPress).
	 *
	 * @param string $markup Bloc sérialisé.
	 * @return string
	 */
	private static function render_block_markup( $markup ) {
		$parsed = parse_blocks( $markup );

		return ( new WP_Block( $parsed[0] ) )->render();
	}

	/**
	 * Affiche l'en-tête.
	 *
	 * @param array $attributes Attributs du bloc.
	 * @return string
	 */
	public static function render_header( $attributes = array() ) {
		$data = Sailingloc_Entete_Pied_View::header( ! empty( $attributes['compact'] ) );
		$icon = array( __CLASS__, 'icon' );

		ob_start();
		include __DIR__ . '/templates/entete.php';
		return (string) ob_get_clean();
	}

	/**
	 * Script de démarrage, écrit dans l'en-tête HTML de la page, avant les feuilles de styles.
	 *
	 * Les scripts de l'en-tête et des pages sont différés (exécutés après la lecture de la page) :
	 * jusque-là, ces composants gardaient leur présentation sans script (en-tête : menu passé à la
	 * ligne et recherche sous la barre, 430 à 510 px de haut au lieu de 60 à 80 ; catégorie sur
	 * smartphone : recherche et filtres dans la page au lieu de leurs panneaux), puis changeaient
	 * d'un coup : toute la page bougeait (décalage de mise en page, CLS de 0,2 à 1 mesuré par
	 * Lighthouse). Ce script pose, dès que chaque composant est lu, ce que son script posera
	 * ensuite : la classe « has-js » et les boutons qu'il affiche ; pour l'en-tête, la loupe, le
	 * panier et, à la première image (styles chargés, avant l'affichage), le menu rangé dans le
	 * panneau s'il ne tient pas dans la barre (mêmes règles que la fonction fit() du script).
	 *
	 * Placé avant les feuilles de styles, il n'attend pas leur chargement (un script écrit après
	 * elles, dans la page, bloquerait sa lecture jusque-là) ; marqué pour que Cookiebot ne le
	 * retienne pas (sur le site en ligne, il s'exécutait sinon après le premier affichage et le
	 * décalage restait entier). Sans JavaScript, rien ne change.
	 */
	public static function print_boot_script() {
		/**
		 * Composants mis d'emblée dans leur présentation « avec script ».
		 *
		 * @param array[] $components Liste de array( 'selector' => élément racine (classe « has-js »),
		 *                            'dialog' => true si le script du composant demande les fenêtres
		 *                            <dialog> du navigateur, 'reveal' => sélecteurs des éléments
		 *                            affichés par le script (attribut hidden retiré) ).
		 */
		$components = (array) apply_filters( 'sailingloc_entete_pied_premier_affichage', array() );

		// « data-cookieconsent=ignore » : le blocage automatique de Cookiebot retient les scripts de la
		// page et ne les exécute qu'une fois le bandeau prêt, c'est-à-dire après le premier affichage.
		// Ce script ne dépose aucun cookie : il doit s'exécuter tout de suite.
		echo wp_get_inline_script_tag( self::boot_script( $components ), array( 'data-cookieconsent' => 'ignore' ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Script fixe et réglages encodés en JSON.
	}

	/**
	 * Code du script de démarrage (voir print_boot_script()).
	 *
	 * @param array[] $components Composants (selector, dialog, reveal).
	 * @return string JavaScript.
	 */
	public static function boot_script( $components = array() ) {
		$config = array();

		foreach ( $components as $component ) {
			if ( ! empty( $component['selector'] ) ) {
				$config[] = array(
					's' => (string) $component['selector'],
					'd' => ! empty( $component['dialog'] ),
					'r' => array_values( array_map( 'strval', (array) ( $component['reveal'] ?? array() ) ) ),
				);
			}
		}

		return '(function(c){if(!window.MutationObserver){return;}'
			. 'var g="function"===typeof window.HTMLDialogElement;'
			// En-tête : menu rangé dans le panneau s'il ne tient pas dans la barre (fit() du script).
			. 'function fit(h){var p=h.querySelector("[data-menu-panel]"),o=h.querySelectorAll("[data-menu-open]"),'
			. 'n=h.querySelector("[data-nav]"),b=h.querySelector(".sailingloc-entete__bar"),'
			. 'd=h.querySelector(".sailingloc-entete__destinations--barre"),w=h.clientWidth>=1024;'
			. 'if(!(p&&o.length&&g)){return;}h.classList.remove("is-collapsed","is-tight");'
			. 'if(n&&w&&n.scrollWidth>n.clientWidth+1){h.classList.add("is-collapsed");}'
			. 'if(d&&d.offsetParent&&b&&b.scrollWidth>b.clientWidth+1){h.classList.add("is-tight");if(w){h.classList.add("is-collapsed");}}}'
			. 'function scan(){'
			. 'document.querySelectorAll("[data-entete]").forEach(function(h){var t=h.querySelector("[data-search-toggle]"),k=h.querySelector("[data-cart]");'
			. 'h.classList.add("has-js");'
			. 'if(t&&h.querySelector("[data-search-panel]")){t.hidden=false;}'
			. 'if(k&&/(^|; )woocommerce_items_in_cart=/.test(document.cookie)){k.hidden=false;}'
			// En-tête lu en entier (élément suivant présent) : mesure à la première image.
			. 'if(!h.hasAttribute("data-demarrage")&&h.nextElementSibling){h.setAttribute("data-demarrage","");requestAnimationFrame(function(){fit(h);});}});'
			. 'c.forEach(function(x){if(x.d&&!g){return;}document.querySelectorAll(x.s).forEach(function(e){e.classList.add("has-js");'
			. 'x.r.forEach(function(r){e.querySelectorAll(r).forEach(function(y){y.hidden=false;});});});});}'
			. 'var m=new MutationObserver(scan);m.observe(document.documentElement,{childList:true,subtree:true});'
			. 'document.addEventListener("DOMContentLoaded",function(){scan();m.disconnect();});'
			. '}(' . wp_json_encode( $config ) . '));';
	}

	/**
	 * Affiche le pied de page.
	 *
	 * @return string
	 */
	public static function render_footer() {
		$data = Sailingloc_Entete_Pied_View::footer();
		$icon = array( __CLASS__, 'icon' );

		ob_start();
		include __DIR__ . '/templates/pied-de-page.php';
		return (string) ob_get_clean();
	}

	/**
	 * Précharge les polices de la charte sur les pages sans extension de page (les pages accueil,
	 * catégorie, annonce et contact les préchargent déjà).
	 */
	public static function preload_fonts() {
		if ( ! method_exists( 'Sailingloc_Page_Accueil', 'print_font_preloads' ) ) {
			return;
		}

		$own = is_front_page()
			|| ( function_exists( 'is_product' ) && ( is_product() || is_shop() || is_product_taxonomy() || is_search() ) )
			|| ( method_exists( 'Sailingloc_Page_Contact', 'is_contact_page' ) && Sailingloc_Page_Contact::is_contact_page() )
			// Pages habillées (compte, panier, commande, contenus) : préchargées par leur extension.
			|| ( method_exists( 'Sailingloc_Habillage', 'is_active' ) && Sailingloc_Habillage::is_active() );

		if ( ! $own ) {
			Sailingloc_Page_Accueil::print_font_preloads();
		}
	}

	/**
	 * Police du texte du thème remplacée par celle de la charte, sur les pages du site.
	 *
	 * Le thème Purple déclare la police Inter (fichier de 345 Ko) pour le texte de toutes les pages.
	 * Les pages du site ont la police de la charte (Atkinson Hyperlegible) ; seuls quelques textes
	 * gardaient celle du thème (lien « Aller au contenu », fenêtre d'information, messages lus par
	 * les lecteurs d'écran), et le fichier d'Inter était téléchargé sur chaque page pour eux. Sur les
	 * pages du site, la police « Inter » du thème devient celle de la charte, sans fichier à
	 * télécharger : ses règles @font-face disparaissent. L'administration et l'éditeur gardent Inter.
	 */
	public static function use_charter_font() {
		if ( ! defined( 'Sailingloc_Page_Accueil::FONTS_HANDLE' ) ) {
			return;
		}

		add_filter( 'wp_theme_json_data_theme', array( __CLASS__, 'charter_font_theme_json' ) );
		// Données du thème peut-être déjà lues pendant le chargement de WordPress.
		WP_Theme_JSON_Resolver::clean_cached_data();
	}

	/**
	 * Données du thème : la police « inter » devient la police de la charte, sans @font-face.
	 *
	 * @param WP_Theme_JSON_Data $theme_json Données du thème.
	 * @return WP_Theme_JSON_Data
	 */
	public static function charter_font_theme_json( $theme_json ) {
		$data     = $theme_json->get_data();
		$families = isset( $data['settings']['typography']['fontFamilies']['theme'] ) ? (array) $data['settings']['typography']['fontFamilies']['theme'] : array();
		$changed  = false;

		foreach ( $families as $index => $family ) {
			if ( isset( $family['slug'] ) && 'inter' === $family['slug'] ) {
				$families[ $index ]['fontFamily'] = self::CHARTER_FONT;
				unset( $families[ $index ]['fontFace'] );
				$changed = true;
			}
		}

		if ( ! $changed ) {
			return $theme_json;
		}

		return $theme_json->update_with(
			array(
				'version'  => 3,
				'settings' => array( 'typography' => array( 'fontFamilies' => array_values( $families ) ) ),
			)
		);
	}

	/**
	 * Vide le cache des pages : l'en-tête est sur toutes les pages.
	 */
	public static function clear_cache() {
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
	}

	/**
	 * Vide le cache des pages quand l'image supprimée est celle du logo.
	 *
	 * @param int $attachment_id Pièce jointe supprimée.
	 */
	public static function clear_cache_for_logo( $attachment_id ) {
		if ( (int) $attachment_id === Sailingloc_Entete_Pied_Settings::logo_id() ) {
			self::clear_cache();
		}
	}

	/**
	 * Active l'extension : avis, cache des pages vidé.
	 */
	public static function activate() {
		set_transient( self::NOTICE_TRANSIENT, 1, HOUR_IN_SECONDS );

		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
	}

	/**
	 * Désactive l'extension : l'en-tête du thème revient (cache vidé).
	 */
	public static function deactivate() {
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
	}

	/**
	 * Avis affiché une fois, après l'activation.
	 */
	public static function activation_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! get_transient( self::NOTICE_TRANSIENT ) ) {
			return;
		}

		delete_transient( self::NOTICE_TRANSIENT );

		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			wp_kses(
				sprintf(
					/* translators: %s: adresse des réglages. */
					__( 'L\'en-tête et le pied de page SailingLoc remplacent ceux du thème. Le menu principal est celui de l\'en-tête du site (Apparence › Éditeur › Navigation) ; le bouton « Proposer mon bateau » et les colonnes du pied de page se règlent dans <a href="%s">Réglages › En-tête et pied de page</a>.', 'sailingloc-entete-pied' ),
					esc_url( admin_url( 'options-general.php?page=' . Sailingloc_Entete_Pied_Settings::PAGE ) )
				),
				array( 'a' => array( 'href' => true ) )
			)
		);
	}

	/**
	 * Lien « Réglages » sur la page des extensions.
	 *
	 * @param string[] $links Liens.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%1$s">%2$s</a>', esc_url( admin_url( 'options-general.php?page=' . Sailingloc_Entete_Pied_Settings::PAGE ) ), esc_html__( 'Réglages', 'sailingloc-entete-pied' ) )
		);

		return $links;
	}

	/**
	 * Icône SVG (tracé au trait de 1,75 px, couleur du texte), décorative.
	 *
	 * @param string $name Nom.
	 * @param int    $size Taille en pixels.
	 * @return string
	 */
	public static function icon( $name, $size = 20 ) {
		$paths = array(
			'user'         => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>',
			'menu'         => '<path d="M4 7h16M4 12h16M4 17h16"/>',
			'close'        => '<path d="M6 6l12 12M18 6 6 18"/>',
			'search'       => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
			'cart'         => '<path d="M3 4h2.5l2.2 11h10.6l2.2-8H7"/><circle cx="9.5" cy="19.5" r="1.5"/><circle cx="17.5" cy="19.5" r="1.5"/>',
			'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
			'lifebuoy'     => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="m5.6 5.6 3.6 3.6m5.6 5.6 3.6 3.6m0-12.8-3.6 3.6m-5.6 5.6-3.6 3.6"/>',
			'external'     => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
			'lock'         => '<rect x="4.5" y="10.5" width="15" height="10.5" rx="2"/><path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"/>',
		);

		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}

		return sprintf(
			'<svg class="sailingloc-ep__icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
			(int) $size,
			$paths[ $name ]
		);
	}
}

Sailingloc_Entete_Pied::init();

register_activation_hook( __FILE__, array( 'Sailingloc_Entete_Pied', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Sailingloc_Entete_Pied', 'deactivate' ) );
