<?php
/**
 * En-tête SailingLoc.
 *
 * Ordinateur : logo (image des réglages, sinon nom du site), menu principal (sous-menus déroulants),
 * langue, recherche, panier, « Top destinations » (bouton qui déplie l'arborescence des catégories),
 * « Proposer mon bateau » et connexion. Tablette et smartphone : le menu s'ouvre en plein écran ; sur smartphone, « Top
 * destinations » et « Proposer mon bateau » y sont rangés, au-dessus de la connexion.
 * Sans script, le menu reste affiché dans la barre, à toutes les largeurs.
 *
 * Ordre du code = ordre visuel (Opquast 167) : le bouton « Menu » est à gauche du logo sur
 * smartphone, à droite des boutons sur tablette et ordinateur ; il est donc écrit aux deux places,
 * une seule étant affichée à chaque largeur. Les boutons sans texte visible (recherche, panier)
 * montrent leur nom dans une infobulle au survol et au focus (Opquast 159).
 *
 * @package Sailingloc_Entete_Pied
 *
 * @var array    $data Données préparées par Sailingloc_Entete_Pied_View::header().
 * @var callable $icon Fonction des icônes.
 */

defined( 'ABSPATH' ) || exit;

$uid = wp_unique_id( 'sailingloc-entete-' );

/**
 * Liste des entrées du menu.
 *
 * @param array[]  $items   Entrées.
 * @param string   $prefix  Préfixe des identifiants.
 * @param bool     $panel   Menu du panneau plein écran (sous-menus dépliables).
 * @param callable $icon    Icônes.
 * @param int      $depth   Profondeur.
 */
$sailingloc_entete_menu = static function ( $items, $prefix, $panel, $icon, $depth = 1 ) use ( &$sailingloc_entete_menu ) {
	echo '<ul class="sailingloc-entete__menu sailingloc-entete__menu--' . (int) $depth . '">';

	foreach ( $items as $index => $item ) {
		$id      = $prefix . '-' . $index;
		$classes = 'sailingloc-entete__item' . ( $item['children'] ? ' has-children' : '' ) . ( $item['current'] ? ' is-current' : '' );
		$attrs   = ( $item['page'] ? ' aria-current="page"' : '' ) . ( $item['new_tab'] ? ' target="_blank" rel="noopener"' : '' );

		echo '<li class="' . esc_attr( $classes ) . '">';

		if ( $item['children'] && $panel ) {
			// Panneau : sous-menu dépliable ; le lien de l'entrée, s'il existe, vient en premier (« Tout voir : France »
			// plutôt que « France » répété sous « France »).
			echo '<details class="sailingloc-entete__details"' . ( $item['current'] ? ' open' : '' ) . '><summary class="sailingloc-entete__summary">' . esc_html( $item['label'] ) . call_user_func( $icon, 'chevron-down', 18 ) . '</summary>';
			if ( '' !== $item['url'] ) {
				array_unshift(
					$item['children'],
					array(
						/* translators: %s: entrée du menu. */
						'label'    => sprintf( __( 'Tout voir : %s', 'sailingloc-entete-pied' ), $item['label'] ),
						'url'      => $item['url'],
						'current'  => $item['page'],
						'page'     => $item['page'],
						'new_tab'  => $item['new_tab'],
						'children' => array(),
					)
				);
			}
			$sailingloc_entete_menu( $item['children'], $id, $panel, $icon, $depth + 1 );
			echo '</details>';
		} elseif ( $item['children'] ) {
			// Barre : lien de l'entrée (s'il existe) et bouton du sous-menu.
			if ( '' !== $item['url'] ) {
				echo '<a class="sailingloc-entete__link" href="' . esc_url( $item['url'] ) . '"' . $attrs . '>' . esc_html( $item['label'] ) . '</a>';
				/* translators: %s: entrée du menu. */
				echo '<button type="button" class="sailingloc-entete__toggle" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" data-submenu-toggle><span class="sailingloc-ep__sr">' . esc_html( sprintf( __( 'Sous-menu « %s »', 'sailingloc-entete-pied' ), $item['label'] ) ) . '</span>' . call_user_func( $icon, 'chevron-down', 16 ) . '</button>';
			} else {
				echo '<button type="button" class="sailingloc-entete__link sailingloc-entete__toggle sailingloc-entete__toggle--label" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" data-submenu-toggle>' . esc_html( $item['label'] ) . call_user_func( $icon, 'chevron-down', 16 ) . '</button>';
			}
			echo '<div class="sailingloc-entete__submenu" id="' . esc_attr( $id ) . '">';
			$sailingloc_entete_menu( $item['children'], $id, $panel, $icon, $depth + 1 );
			echo '</div>';
		} else {
			echo '<a class="sailingloc-entete__link" href="' . esc_url( $item['url'] ) . '"' . $attrs . '>' . esc_html( $item['label'] ) . '</a>';
		}

		echo '</li>';
	}

	echo '</ul>';
};

/**
 * Bouton « Top destinations » : un clic déplie l'arborescence des catégories (élément details : il
 * s'ouvre aussi sans script). Barre : carte déroulante, une colonne par catégorie principale ;
 * panneau : liste sous le bouton.
 *
 * @param array    $destinations « label » et « children » (catégories, avec leurs sous-catégories).
 * @param string   $context      « barre » ou « panneau ».
 * @param callable $icon         Icônes.
 */
$sailingloc_entete_destinations = static function ( $destinations, $context, $icon ) {
	$tree = static function ( $items, $depth ) use ( &$tree ) {
		echo '<ul class="sailingloc-entete__tree sailingloc-entete__tree--' . (int) $depth . '">';

		foreach ( $items as $item ) {
			echo '<li class="sailingloc-entete__tree-item' . ( $item['current'] ? ' is-current' : '' ) . '">';
			echo '<a class="sailingloc-entete__tree-link" href="' . esc_url( $item['url'] ) . '"' . ( $item['page'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $item['label'] ) . '</a>';
			if ( $item['children'] ) {
				$tree( $item['children'], $depth + 1 );
			}
			echo '</li>';
		}

		echo '</ul>';
	};
	// Une colonne par catégorie principale, quatre au plus.
	$columns = (int) min( 4, count( $destinations['children'] ) );
	?>
	<details class="sailingloc-entete__destinations sailingloc-entete__destinations--<?php echo esc_attr( $context ); ?>" data-destinations>
		<summary class="sailingloc-entete__button sailingloc-entete__button--outline sailingloc-entete__destinations-toggle">
			<?php echo esc_html( $destinations['label'] ); ?>
			<?php echo call_user_func( $icon, 'chevron-down', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
		</summary>
		<nav class="sailingloc-entete__destinations-menu" aria-label="<?php echo esc_attr( $destinations['label'] ); ?>" style="--ep-colonnes:<?php echo (int) $columns; ?>">
			<?php $tree( $destinations['children'], 1 ); ?>
		</nav>
	</details>
	<?php
};

/**
 * Formulaire de recherche de bateaux (recherche de produits de WooCommerce).
 *
 * @param string $id   Identifiant du champ.
 * @param array  $data Données de l'en-tête.
 * @param callable $icon Icônes.
 */
$sailingloc_entete_search = static function ( $id, $data, $icon ) {
	?>
	<form class="sailingloc-entete__search-form" role="search" method="get" action="<?php echo esc_url( $data['search_action'] ); ?>">
		<label class="sailingloc-entete__search-label" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Rechercher un bateau', 'sailingloc-entete-pied' ); ?></label>
		<span class="sailingloc-entete__search-row">
			<input class="sailingloc-entete__search-input" type="search" id="<?php echo esc_attr( $id ); ?>" name="s" value="<?php echo esc_attr( $data['search_query'] ); ?>" placeholder="<?php esc_attr_e( 'Modèle, type, port…', 'sailingloc-entete-pied' ); ?>">
			<input type="hidden" name="post_type" value="product">
			<button type="submit" class="sailingloc-entete__button">
				<?php echo call_user_func( $icon, 'search', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
				<?php esc_html_e( 'Rechercher', 'sailingloc-entete-pied' ); ?>
			</button>
		</span>
	</form>
	<?php
};

$has_image = '' !== $data['logo_image'];
$has_panel = $data['menu'] || $data['destinations'];

/**
 * Logo : image des réglages (texte de remplacement : nom du site), sinon logo typographique
 * (« Sailing » et « Loc » de deux couleurs).
 *
 * @param array $data Données de l'en-tête.
 */
$sailingloc_entete_logo = static function ( $data ) {
	if ( '' !== $data['logo_image'] ) {
		echo $data['logo_image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image produite par WordPress.
		return;
	}

	echo esc_html( $data['logo']['first'] );
	if ( '' !== $data['logo']['last'] ) {
		echo '<b>' . esc_html( $data['logo']['last'] ) . '</b>';
	}
};

/**
 * Bouton « Menu » (icône et libellé visible), qui ouvre le panneau.
 *
 * @param string   $place « debut » (smartphone) ou « fin » (tablette, ordinateur).
 * @param string   $uid   Préfixe des identifiants.
 * @param callable $icon  Icônes.
 */
$sailingloc_entete_menu_button = static function ( $place, $uid, $icon ) {
	?>
	<button type="button" class="sailingloc-entete__icon-button sailingloc-entete__menu-open sailingloc-entete__menu-open--<?php echo esc_attr( $place ); ?>" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $uid ); ?>-panneau" data-menu-open hidden>
		<?php echo call_user_func( $icon, 'menu', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
		<span class="sailingloc-entete__menu-label"><?php esc_html_e( 'Menu', 'sailingloc-entete-pied' ); ?></span>
	</button>
	<?php
};

/**
 * Mention d'un lien vers l'espace réservé (Opquast 143) : cadenas, texte pour les lecteurs d'écran
 * et en infobulle (barre), ou visible (panneau).
 *
 * @param string   $note    Mention (« connexion requise »), vide : rien.
 * @param bool     $visible Texte visible.
 * @param callable $icon    Icônes.
 */
$sailingloc_entete_access = static function ( $note, $visible, $icon ) {
	if ( '' === $note ) {
		return;
	}

	echo call_user_func( $icon, 'lock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe.
	// Espace avant la mention : nom du lien « Proposer mon bateau (connexion requise) ».
	echo ' <span class="' . ( $visible ? 'sailingloc-entete__acces' : 'sailingloc-ep__sr sailingloc-entete__infobulle' ) . '">' . esc_html( '(' . $note . ')' ) . '</span>';
};
?>
<header class="sailingloc-entete<?php echo $data['compact'] ? ' is-compact' : ''; ?>" data-entete>
	<div class="sailingloc-entete__bar">
		<?php if ( $has_panel ) : ?>
			<?php $sailingloc_entete_menu_button( 'debut', $uid, $icon ); ?>
		<?php endif; ?>

		<a class="sailingloc-ep__logo sailingloc-entete__logo<?php echo $has_image ? ' sailingloc-ep__logo--image' : ''; ?>" href="<?php echo esc_url( $data['home'] ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>>
			<?php $sailingloc_entete_logo( $data ); ?><span class="sailingloc-ep__sr"><?php esc_html_e( ', accueil', 'sailingloc-entete-pied' ); ?></span>
		</a>

		<?php if ( $data['menu'] ) : ?>
			<nav class="sailingloc-entete__nav" aria-label="<?php esc_attr_e( 'Menu principal', 'sailingloc-entete-pied' ); ?>" data-nav>
				<?php $sailingloc_entete_menu( $data['menu'], $uid . '-sous-menu', false, $icon ); ?>
			</nav>
		<?php endif; ?>

		<div class="sailingloc-entete__actions">
			<?php if ( '' !== $data['lang'] && ! $data['compact'] ) : ?>
				<span class="sailingloc-entete__lang"><?php echo esc_html( $data['lang'] ); ?></span>
			<?php endif; ?>
			<?php if ( $data['search'] ) : ?>
				<button type="button" class="sailingloc-entete__icon-button sailingloc-entete__search-open" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid ); ?>-recherche" data-search-toggle hidden>
					<?php echo call_user_func( $icon, 'search', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
					<span class="sailingloc-ep__sr sailingloc-entete__infobulle"><?php esc_html_e( 'Rechercher un bateau', 'sailingloc-entete-pied' ); ?></span>
				</button>
			<?php endif; ?>
			<?php if ( '' !== $data['cart_url'] ) : ?>
				<?php /* Affiché par le script quand le panier n'est pas vide (cookie de WooCommerce) : pages en cache justes. */ ?>
				<a class="sailingloc-entete__icon-button sailingloc-entete__cart" href="<?php echo esc_url( $data['cart_url'] ); ?>" data-cart hidden>
					<?php echo call_user_func( $icon, 'cart', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
					<span class="sailingloc-ep__sr sailingloc-entete__infobulle"><?php esc_html_e( 'Panier', 'sailingloc-entete-pied' ); ?></span>
				</a>
			<?php endif; ?>
			<?php if ( $data['compact'] ) : ?>
				<?php /* En-tête réduit (page de commande, sans menu ni pied de page) : boutons d'autres extensions, voir plus bas. */ ?>
				<?php do_action( 'sailingloc_entete_pied_boutons', 'barre' ); ?>
			<?php endif; ?>
			<?php if ( $data['destinations'] ) : ?>
				<?php $sailingloc_entete_destinations( $data['destinations'], 'barre', $icon ); ?>
			<?php endif; ?>
			<?php if ( '' !== $data['propose'] ) : ?>
				<a class="sailingloc-entete__button sailingloc-entete__button--outline sailingloc-entete__propose" href="<?php echo esc_url( $data['propose'] ); ?>"><?php esc_html_e( 'Proposer mon bateau', 'sailingloc-entete-pied' ); ?><?php $sailingloc_entete_access( $data['propose_note'], false, $icon ); ?></a>
			<?php endif; ?>
			<a class="sailingloc-entete__button sailingloc-entete__button--light sailingloc-entete__account" href="<?php echo esc_url( $data['account_url'] ); ?>">
				<?php echo call_user_func( $icon, 'user', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
				<span class="sailingloc-entete__account-label"><?php echo esc_html( $data['account_label'] ); ?></span>
			</a>
		</div>

		<?php if ( $has_panel ) : ?>
			<?php $sailingloc_entete_menu_button( 'fin', $uid, $icon ); ?>
		<?php endif; ?>
	</div>

	<?php if ( $data['search'] ) : ?>
		<div class="sailingloc-entete__search" id="<?php echo esc_attr( $uid ); ?>-recherche" data-search-panel>
			<?php $sailingloc_entete_search( $uid . '-mots', $data, $icon ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $has_panel ) : ?>
		<dialog class="sailingloc-entete__panel" id="<?php echo esc_attr( $uid ); ?>-panneau" aria-label="<?php esc_attr_e( 'Menu', 'sailingloc-entete-pied' ); ?>" data-menu-panel>
			<div class="sailingloc-entete__panel-head">
				<span class="sailingloc-ep__logo<?php echo $has_image ? ' sailingloc-ep__logo--image' : ''; ?>" aria-hidden="true"><?php $sailingloc_entete_logo( $data ); ?></span>
				<button type="button" class="sailingloc-entete__icon-button sailingloc-entete__menu-close" data-menu-close>
					<?php echo call_user_func( $icon, 'close', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
					<span class="sailingloc-ep__sr sailingloc-entete__infobulle"><?php esc_html_e( 'Fermer le menu', 'sailingloc-entete-pied' ); ?></span>
				</button>
			</div>
			<?php if ( $data['menu'] ) : ?>
				<nav class="sailingloc-entete__panel-nav" aria-label="<?php esc_attr_e( 'Menu principal', 'sailingloc-entete-pied' ); ?>">
					<?php $sailingloc_entete_menu( $data['menu'], $uid . '-panneau-menu', true, $icon ); ?>
				</nav>
			<?php endif; ?>
			<div class="sailingloc-entete__panel-actions">
				<?php if ( $data['destinations'] ) : ?>
					<?php /* Affiché quand le bouton de la barre est masqué (smartphone, barre trop étroite). */ ?>
					<?php $sailingloc_entete_destinations( $data['destinations'], 'panneau', $icon ); ?>
				<?php endif; ?>
				<?php if ( '' !== $data['propose'] ) : ?>
					<a class="sailingloc-entete__button sailingloc-entete__button--outline" href="<?php echo esc_url( $data['propose'] ); ?>"><?php esc_html_e( 'Proposer mon bateau', 'sailingloc-entete-pied' ); ?><?php $sailingloc_entete_access( $data['propose_note'], true, $icon ); ?></a>
				<?php endif; ?>
				<a class="sailingloc-entete__button sailingloc-entete__button--light" href="<?php echo esc_url( $data['account_url'] ); ?>">
					<?php echo call_user_func( $icon, 'user', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
					<?php echo esc_html( $data['account_label'] ); ?>
				</a>
				<?php
				/**
				 * Boutons d'autres extensions, dans le panneau du menu (après la connexion), dans le bas du
				 * pied de page (après la langue) et, sur la page de commande (en-tête réduit, sans menu ni
				 * pied de page), dans la barre (après le panier). Exemple : « Mode sombre ».
				 *
				 * @param string $context « panneau », « pied » ou « barre ».
				 */
				do_action( 'sailingloc_entete_pied_boutons', 'panneau' );
				?>
			</div>
			<?php if ( $data['search'] ) : ?>
				<div class="sailingloc-entete__panel-search">
					<?php $sailingloc_entete_search( $uid . '-panneau-mots', $data, $icon ); ?>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $data['lang'] ) : ?>
				<p class="sailingloc-entete__lang sailingloc-entete__panel-lang"><?php echo esc_html( $data['lang'] ); ?></p>
			<?php endif; ?>
		</dialog>
	<?php endif; ?>
</header>
