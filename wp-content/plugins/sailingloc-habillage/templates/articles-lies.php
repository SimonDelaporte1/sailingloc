<?php
/**
 * Articles liés, sous un article.
 *
 * @package Sailingloc_Habillage
 *
 * @var array $data « cards ».
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sailingloc-habillage__lies" aria-labelledby="sailingloc-habillage-lies-titre">
	<h2 class="sailingloc-habillage__section-titre" id="sailingloc-habillage-lies-titre"><?php esc_html_e( 'À lire aussi', 'sailingloc-habillage' ); ?></h2>
	<ul class="sailingloc-habillage__cartes">
		<?php foreach ( $data['cards'] as $card ) : ?>
			<?php include __DIR__ . '/carte.php'; ?>
		<?php endforeach; ?>
	</ul>
</section>
