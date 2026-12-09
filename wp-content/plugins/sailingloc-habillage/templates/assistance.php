<?php
/**
 * Bandeau d'assistance pendant la location (charte : fond balise-soft, bouée et titre balise).
 *
 * @package Sailingloc_Habillage
 *
 * @var array $data « number », « href », « contact », « short ».
 */

defined( 'ABSPATH' ) || exit;

$uid = wp_unique_id( 'sailingloc-habillage-assistance-' );
?>
<section class="sailingloc-habillage__assistance<?php echo $data['short'] ? ' is-short' : ''; ?>" aria-labelledby="<?php echo esc_attr( $uid ); ?>">
	<span class="sailingloc-habillage__assistance-icone"><?php echo Sailingloc_Habillage::icon( 'lifebuoy', 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG interne. ?></span>
	<div class="sailingloc-habillage__assistance-texte">
		<h2 class="sailingloc-habillage__assistance-titre" id="<?php echo esc_attr( $uid ); ?>"><?php esc_html_e( 'Assistance pendant la location', 'sailingloc-habillage' ); ?></h2>
		<p>
			<?php if ( '' !== $data['number'] ) : ?>
				<?php esc_html_e( 'Un problème à bord ou au port : appelez la ligne d\'assistance au', 'sailingloc-habillage' ); ?>
				<a href="<?php echo esc_url( $data['href'], array( 'tel' ) ); ?>"><?php echo esc_html( $data['number'] ); ?></a>.
			<?php else : ?>
				<?php esc_html_e( 'Un problème à bord ou au port :', 'sailingloc-habillage' ); ?>
				<a href="<?php echo esc_url( $data['contact'] ); ?>"><?php esc_html_e( 'contactez l\'équipe', 'sailingloc-habillage' ); ?></a>.
			<?php endif; ?>
			<strong><?php echo wp_kses( __( 'Urgence en mer : 196 (<abbr title="Centre régional opérationnel de surveillance et de sauvetage">CROSS</abbr>) ou <abbr title="Very high frequency">VHF</abbr> canal 16.', 'sailingloc-habillage' ), array( 'abbr' => array( 'title' => true ) ) ); ?></strong>
		</p>
	</div>
	<?php if ( '' !== $data['number'] && ! $data['short'] ) : ?>
		<a class="sailingloc-habillage__bouton sailingloc-habillage__bouton--assistance" href="<?php echo esc_url( $data['href'], array( 'tel' ) ); ?>">
			<?php echo Sailingloc_Habillage::icon( 'phone', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG interne. ?>
			<?php esc_html_e( 'Appeler l\'assistance', 'sailingloc-habillage' ); ?>
		</a>
	<?php endif; ?>
</section>
