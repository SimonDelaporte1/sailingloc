<?php
/**
 * Compte client › Mon CV Marin.
 *
 * @package Sailingloc_Cv_Marin
 *
 * @var array $data « state », « missing », « rows », « form » (HTML du formulaire).
 */

defined( 'ABSPATH' ) || exit;

$sailingloc_state = $data['state'];
?>
<div class="sailingloc-cv-marin sailingloc-cv-marin--compte">
	<p class="sailingloc-cv-marin__intro"><?php esc_html_e( 'Votre CV Marin présente votre expérience nautique aux propriétaires des bateaux que vous demandez à louer. Il est joint à chacune de vos demandes : seuls ces propriétaires et l\'équipe SailingLoc peuvent le lire.', 'sailingloc-cv-marin' ); ?></p>

	<div class="sailingloc-cv-marin__etat sailingloc-cv-marin__etat--<?php echo esc_attr( $sailingloc_state ); ?>">
		<?php echo Sailingloc_Cv_Marin_Vue::icon( Sailingloc_Cv_Marin_Donnees::COMPLET === $sailingloc_state ? 'check' : 'info', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
		<div>
			<p class="sailingloc-cv-marin__etat-titre">
				<?php
				if ( Sailingloc_Cv_Marin_Donnees::COMPLET === $sailingloc_state ) {
					esc_html_e( 'Votre CV Marin est complet.', 'sailingloc-cv-marin' );
				} elseif ( Sailingloc_Cv_Marin_Donnees::PARTIEL === $sailingloc_state ) {
					/* translators: %s: rubriques manquantes. */
					echo esc_html( sprintf( __( 'Votre CV Marin est enregistré, mais il manque : %s.', 'sailingloc-cv-marin' ), wp_sprintf( '%l', $data['missing'] ) ) );
				} else {
					esc_html_e( 'Vous n\'avez pas encore rempli votre CV Marin.', 'sailingloc-cv-marin' );
				}
				?>
			</p>
			<?php if ( Sailingloc_Cv_Marin_Donnees::VIDE === $sailingloc_state ) : ?>
				<p><?php echo esc_html( Sailingloc_Cv_Marin_Vue::reassurance() ); ?></p>
			<?php else : ?>
				<p>
					<?php
					echo esc_html(
						$data['rows']['verifie']
							? __( 'Vérifié par SailingLoc.', 'sailingloc-cv-marin' )
							: __( 'Pas encore vérifié par SailingLoc : les propriétaires le lisent tel que vous l\'avez rempli.', 'sailingloc-cv-marin' )
					);

					if ( '' !== $data['rows']['maj'] ) {
						/* translators: %s: date. */
						echo ' ' . esc_html( sprintf( __( 'Dernière mise à jour le %s.', 'sailingloc-cv-marin' ), $data['rows']['maj'] ) );
					}
					?>
				</p>
			<?php endif; ?>
		</div>
	</div>

	<?php echo $data['form']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gabarit échappé. ?>
</div>
