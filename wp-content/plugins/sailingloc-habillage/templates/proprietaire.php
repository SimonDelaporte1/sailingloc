<?php
/**
 * Propriétaire du bateau sur une location (compte du locataire, page de confirmation) : nom et
 * adresse e-mail, mis en évidence (charte : fond écume, icône et titre manche).
 *
 * @package Sailingloc_Habillage
 *
 * @var array[] $owners  Propriétaires (« name », « email », « boats »).
 * @var string  $subject Objet proposé pour l'e-mail.
 */

defined( 'ABSPATH' ) || exit;

$sailingloc_uid       = wp_unique_id( 'sailingloc-habillage-proprietaire-' );
$sailingloc_plusieurs = count( $owners ) > 1;
$sailingloc_tag       = $sailingloc_plusieurs ? 'li' : 'div';
?>
<section class="sailingloc-habillage__proprietaire" aria-labelledby="<?php echo esc_attr( $sailingloc_uid ); ?>">
	<span class="sailingloc-habillage__proprietaire-icone"><?php echo Sailingloc_Habillage::icon( 'user', 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG interne. ?></span>
	<div class="sailingloc-habillage__proprietaire-texte">
		<h2 class="sailingloc-habillage__proprietaire-titre" id="<?php echo esc_attr( $sailingloc_uid ); ?>"><?php echo esc_html( $sailingloc_plusieurs ? __( 'Propriétaires des bateaux', 'sailingloc-habillage' ) : __( 'Propriétaire du bateau', 'sailingloc-habillage' ) ); ?></h2>
		<?php if ( $sailingloc_plusieurs ) : ?>
			<ul class="sailingloc-habillage__proprietaires">
		<?php endif; ?>
		<?php foreach ( $owners as $sailingloc_owner ) : ?>
			<<?php echo $sailingloc_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- « li » ou « div ». ?> class="sailingloc-habillage__proprietaire-fiche">
				<?php if ( $sailingloc_plusieurs ) : ?>
					<span class="sailingloc-habillage__proprietaire-bateau"><?php echo esc_html( implode( ', ', $sailingloc_owner['boats'] ) ); ?></span>
				<?php endif; ?>
				<strong class="sailingloc-habillage__proprietaire-nom"><?php echo esc_html( $sailingloc_owner['name'] ); ?></strong>
				<a class="sailingloc-habillage__proprietaire-email" href="<?php echo esc_url( Sailingloc_Habillage_Proprietaire::mailto( $sailingloc_owner['email'], $subject ), array( 'mailto' ) ); ?>">
					<?php echo Sailingloc_Habillage::icon( 'mail', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG interne. ?>
					<span><?php echo esc_html( $sailingloc_owner['email'] ); ?></span>
				</a>
			</<?php echo $sailingloc_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- « li » ou « div ». ?>>
		<?php endforeach; ?>
		<?php if ( $sailingloc_plusieurs ) : ?>
			</ul>
		<?php endif; ?>
	</div>
</section>
