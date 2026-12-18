<?php
/**
 * Rappel du CV Marin après la demande : page de confirmation, location de « Mes locations ».
 *
 * @package Sailingloc_Cv_Marin
 *
 * @var array $data « context » (confirmation, location), « state », « missing », « url » (lien dédié).
 */

defined( 'ABSPATH' ) || exit;

$sailingloc_state    = $data['state'];
$sailingloc_complete = Sailingloc_Cv_Marin_Donnees::COMPLET === $sailingloc_state;
$sailingloc_id       = 'sailingloc-cv-marin-rappel-' . $data['context'];
?>
<section class="sailingloc-cv-marin-rappel sailingloc-cv-marin-rappel--<?php echo esc_attr( $sailingloc_state ); ?> sailingloc-cv-marin-rappel--<?php echo esc_attr( $data['context'] ); ?>" aria-labelledby="<?php echo esc_attr( $sailingloc_id ); ?>" data-etat="<?php echo esc_attr( $sailingloc_state ); ?>">
	<?php echo Sailingloc_Cv_Marin_Vue::icon( $sailingloc_complete ? 'check' : 'anchor', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
	<div>
		<h2 id="<?php echo esc_attr( $sailingloc_id ); ?>" class="sailingloc-cv-marin-rappel__titre"><?php esc_html_e( 'Votre CV Marin', 'sailingloc-cv-marin' ); ?></h2>
		<?php if ( $sailingloc_complete ) : ?>
			<p><?php esc_html_e( 'Votre CV Marin est joint à votre demande : le propriétaire s\'en sert pour la valider sereinement.', 'sailingloc-cv-marin' ); ?></p>
			<p><a class="sailingloc-cv-marin-rappel__lien" href="<?php echo esc_url( $data['url'] ); ?>"><?php esc_html_e( 'Mettre à jour mon CV Marin', 'sailingloc-cv-marin' ); ?></a></p>
		<?php else : ?>
			<p><?php echo esc_html( Sailingloc_Cv_Marin_Vue::reassurance() ); ?></p>
			<?php if ( Sailingloc_Cv_Marin_Donnees::PARTIEL === $sailingloc_state ) : ?>
				<p>
					<?php
					/* translators: %s: rubriques manquantes. */
					echo esc_html( sprintf( __( 'Il manque encore : %s.', 'sailingloc-cv-marin' ), wp_sprintf( '%l', $data['missing'] ) ) );
					?>
				</p>
			<?php endif; ?>
			<p><a class="sailingloc-cv-marin__bouton" href="<?php echo esc_url( $data['url'] ); ?>"><?php esc_html_e( 'Compléter mon CV Marin', 'sailingloc-cv-marin' ); ?></a></p>
		<?php endif; ?>
	</div>
</section>
