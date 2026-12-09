<?php
/**
 * Liste d'articles en cartes, avec la pagination.
 *
 * @package Sailingloc_Habillage
 *
 * @var array $data « cards », « pages » (liens de paginate_links()), « search ».
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="sailingloc-habillage__articles">
	<?php if ( $data['cards'] ) : ?>
		<ul class="sailingloc-habillage__cartes">
			<?php foreach ( $data['cards'] as $card ) : ?>
				<?php include __DIR__ . '/carte.php'; ?>
			<?php endforeach; ?>
		</ul>

		<?php if ( $data['pages'] ) : ?>
			<nav class="sailingloc-habillage__pagination" aria-label="<?php esc_attr_e( 'Pages de la liste', 'sailingloc-habillage' ); ?>">
				<ul>
					<?php foreach ( $data['pages'] as $link ) : ?>
						<li><?php echo wp_kses_post( $link ); ?></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<div class="sailingloc-habillage__vide">
			<p>
				<?php
				echo esc_html(
					$data['search']
						? __( 'Aucun article ne correspond à cette recherche. Essayez d\'autres mots.', 'sailingloc-habillage' )
						: __( 'Aucun article pour le moment.', 'sailingloc-habillage' )
				);
				?>
			</p>
			<?php get_search_form(); ?>
		</div>
	<?php endif; ?>
</div>
