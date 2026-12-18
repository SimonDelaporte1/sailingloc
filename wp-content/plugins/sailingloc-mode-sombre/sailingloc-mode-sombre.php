<?php
/**
 * Plugin Name:       SailingLoc – Mode sombre
 * Description:       Mode sombre du site : le bouton « Mode sombre » du pied de page (sur toutes les pages) et du menu de l'en-tête (tablette, smartphone) fait passer toutes les pages du mode clair (par défaut) au mode sombre, et inversement. Le choix est retenu par le navigateur (stockage local, aucun cookie, aucune donnée envoyée) et appliqué dès l'affichage de chaque page, sans éclair blanc, y compris sur les pages en cache. Palette « nuit » de la charte (fonds marine, texte craie, bleu Manche éclairci pour l'action), contrastes AA. Sans JavaScript, le bouton n'apparaît pas et le site reste clair ; l'impression reste claire.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Requires PHP:      7.4
 * Requires Plugins:  sailingloc-entete-pied
 * Text Domain:       sailingloc-mode-sombre
 *
 * @package Sailingloc_Mode_Sombre
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mode sombre : script de démarrage, bouton (pied de page et menu de l'en-tête), feuille de styles.
 *
 * Le mode est porté par l'attribut data-sailingloc-mode (« clair » ou « sombre ») de l'élément
 * <html>, posé par le script de démarrage avant la lecture du corps de la page : la feuille de
 * styles ne s'applique qu'à « sombre ». Tout se passe dans le navigateur : les pages mises en cache
 * (WP Super Cache) sont les mêmes pour tous les visiteurs.
 */
final class Sailingloc_Mode_Sombre {

	const VERSION = '1.0.0';

	/** Poignée de la feuille de styles. */
	const HANDLE = 'sailingloc-mode-sombre';

	/** Clé du stockage local du navigateur (« sombre » ou « clair »). */
	const STORAGE_KEY = 'sailingloc-mode';

	/** Attribut de l'élément <html> qui porte le mode. */
	const ATTRIBUTE = 'data-sailingloc-mode';

	/**
	 * Branche l'extension.
	 */
	public static function init() {
		// Avant les feuilles de styles (priorité 8) : le mode est connu avant le premier affichage.
		add_action( 'wp_head', array( __CLASS__, 'print_boot_script' ), 1 );
		// Après les feuilles des pages : à spécificité égale, le mode sombre l'emporte.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 100 );
		// Bouton du pied de page et du panneau du menu (extension « En-tête et pied de page »).
		add_action( 'sailingloc_entete_pied_boutons', array( __CLASS__, 'render_button' ) );
	}

	/**
	 * Feuille de styles, sur toutes les pages du site.
	 */
	public static function enqueue() {
		wp_enqueue_style( self::HANDLE, plugins_url( 'assets/mode-sombre.css', __FILE__ ), array(), self::VERSION );
	}

	/**
	 * Script de démarrage, écrit dans l'en-tête HTML de la page, avant les feuilles de styles.
	 *
	 * Il pose le mode retenu sur <html> (clair par défaut, ou si le stockage local est indisponible),
	 * puis gère les boutons : un clic change de mode et le retient ; l'état des boutons (aria-pressed)
	 * suit le mode. Le changement fait dans un autre onglet s'applique aussi (événement « storage »),
	 * comme au retour sur une page gardée en mémoire par le navigateur (bouton Précédent).
	 *
	 * Le stockage local ne garde que le choix d'affichage fait par le visiteur, pour lui seul : pas
	 * de consentement à demander (personnalisation de l'interface demandée par l'utilisateur).
	 * « data-cookieconsent=ignore » : le blocage automatique de Cookiebot retiendrait sinon le script
	 * jusqu'à l'affichage du bandeau, et la page s'afficherait d'abord en clair.
	 */
	public static function print_boot_script() {
		echo wp_get_inline_script_tag( self::boot_script(), array( 'data-cookieconsent' => 'ignore' ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Script fixe.
	}

	/**
	 * Code du script de démarrage (voir print_boot_script()).
	 *
	 * @return string JavaScript.
	 */
	public static function boot_script() {
		return '(function(d,w,k,a){var h=d.documentElement;'
			. 'function lire(){try{return w.localStorage.getItem(k);}catch(e){return null;}}'
			. 'function sombre(){return h.getAttribute(a)==="sombre";}'
			. 'function etat(){var s=sombre()?"true":"false";d.querySelectorAll("[data-sailingloc-mode-sombre]").forEach(function(b){b.setAttribute("aria-pressed",s);});}'
			. 'function poser(m){h.setAttribute(a,m==="sombre"?"sombre":"clair");etat();}'
			. 'poser(lire());'
			. 'd.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-sailingloc-mode-sombre]");if(!b){return;}'
			. 'var m=sombre()?"clair":"sombre";poser(m);try{w.localStorage.setItem(k,m);}catch(x){}});'
			. 'w.addEventListener("storage",function(e){if(e.key===k){poser(e.newValue);}});'
			. 'w.addEventListener("pageshow",function(e){if(e.persisted){poser(lire());}});'
			. 'd.addEventListener("DOMContentLoaded",etat);'
			. '}(document,window,' . wp_json_encode( self::STORAGE_KEY ) . ',' . wp_json_encode( self::ATTRIBUTE ) . '));';
	}

	/**
	 * Bouton « Mode sombre » (bouton à bascule : aria-pressed), avec son libellé visible et un
	 * interrupteur dessiné (position du curseur : l'état ne tient pas qu'à la couleur).
	 *
	 * Pied de page (toutes les pages, toutes les largeurs) : à côté de la langue, avec les réglages
	 * d'affichage. Panneau du menu (tablette, smartphone) : sous la connexion, à portée de main.
	 * Pas dans la barre de l'en-tête : sur ordinateur, elle n'a que 31 px de libres à côté du menu
	 * principal, qui passerait sinon dans le panneau. Sauf sur la page de commande, qui n'a ni menu
	 * ni pied de page : bouton à icône dans la barre de son en-tête réduit, comme le panier, nom en
	 * infobulle (Opquast 159), fond craie quand le mode est actif.
	 *
	 * Sans JavaScript, le bouton ne servirait à rien : la feuille de styles le masque.
	 *
	 * @param string $context « pied » (pied de page), « panneau » (menu de l'en-tête) ou « barre »
	 *                        (barre de l'en-tête réduit de la page de commande).
	 */
	public static function render_button( $context ) {
		$label = esc_html__( 'Mode sombre', 'sailingloc-mode-sombre' );
		$icon  = '<svg class="sailingloc-ep__icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z"/></svg>';

		if ( 'barre' === $context ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe, libellé échappé.
			echo '<button type="button" class="sailingloc-entete__icon-button sailingloc-mode-sombre sailingloc-mode-sombre--barre" aria-pressed="false" data-sailingloc-mode-sombre>' . sprintf( $icon, 20 ) . '<span class="sailingloc-ep__sr sailingloc-entete__infobulle">' . $label . '</span></button>';
			return;
		}

		$classes = 'panneau' === $context
			? 'sailingloc-entete__button sailingloc-entete__button--outline sailingloc-mode-sombre sailingloc-mode-sombre--panneau'
			: 'sailingloc-mode-sombre sailingloc-mode-sombre--pied';

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe, classes fixes, libellé échappé.
		echo '<button type="button" class="' . $classes . '" aria-pressed="false" data-sailingloc-mode-sombre>' . sprintf( $icon, 18 ) . '<span class="sailingloc-mode-sombre__libelle">' . $label . '</span><span class="sailingloc-mode-sombre__interrupteur" aria-hidden="true"></span></button>';
	}

	/**
	 * Active ou désactive l'extension : l'en-tête change, le cache des pages est vidé.
	 */
	public static function clear_cache() {
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
	}
}

Sailingloc_Mode_Sombre::init();

register_activation_hook( __FILE__, array( 'Sailingloc_Mode_Sombre', 'clear_cache' ) );
register_deactivation_hook( __FILE__, array( 'Sailingloc_Mode_Sombre', 'clear_cache' ) );
