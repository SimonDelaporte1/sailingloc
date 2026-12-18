<?php
/**
 * Validation de la commande : encart replié du CV Marin, au-dessus du bloc de commande.
 *
 * @package Sailingloc_Cv_Marin
 *
 * @var array $data « state », « missing », « rows », « account » (adresse du CV du compte, vide sans
 *                  compte), « form » (HTML du formulaire).
 */

defined( 'ABSPATH' ) || exit;

$sailingloc_state = $data['state'];
?>
<section class="sailingloc-cv-marin sailingloc-cv-marin--commande alignwide" aria-labelledby="sailingloc-cv-marin-commande-titre" data-commande>
	<div class="sailingloc-cv-marin__commande-tete">
		<?php echo Sailingloc_Cv_Marin_Vue::icon( 'anchor', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
		<div>
			<h2 id="sailingloc-cv-marin-commande-titre" class="sailingloc-cv-marin__titre"><?php esc_html_e( 'Votre CV Marin', 'sailingloc-cv-marin' ); ?> <span class="sailingloc-cv-marin__facultatif"><?php esc_html_e( '(facultatif)', 'sailingloc-cv-marin' ); ?></span></h2>
			<p><?php echo esc_html( Sailingloc_Cv_Marin_Vue::reassurance() ); ?></p>
			<?php if ( Sailingloc_Cv_Marin_Donnees::VIDE !== $sailingloc_state ) : ?>
				<p class="sailingloc-cv-marin__statut">
					<?php
					/* translators: %s: niveau d'expérience. */
					echo esc_html( sprintf( __( 'Votre CV Marin (niveau : %s) sera joint à votre demande.', 'sailingloc-cv-marin' ), '' !== $data['rows']['niveau'] ? $data['rows']['niveau'] : __( 'non renseigné', 'sailingloc-cv-marin' ) ) );

					if ( Sailingloc_Cv_Marin_Donnees::PARTIEL === $sailingloc_state ) {
						/* translators: %s: rubriques manquantes. */
						echo ' ' . esc_html( sprintf( __( 'Il manque encore : %s.', 'sailingloc-cv-marin' ), wp_sprintf( '%l', $data['missing'] ) ) );
					}
					?>
				</p>
			<?php endif; ?>
		</div>
	</div>

	<button type="button" class="sailingloc-cv-marin__deplier" aria-expanded="false" aria-controls="sailingloc-cv-marin-commande-panneau" data-deplier>
		<span><?php echo esc_html( Sailingloc_Cv_Marin_Donnees::COMPLET === $sailingloc_state ? __( 'Vérifier ou modifier mon CV Marin', 'sailingloc-cv-marin' ) : __( 'Compléter mon CV Marin', 'sailingloc-cv-marin' ) ); ?></span>
		<?php echo Sailingloc_Cv_Marin_Vue::icon( 'chevron', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
	</button>

	<div id="sailingloc-cv-marin-commande-panneau" class="sailingloc-cv-marin__panneau" data-panneau hidden>
		<?php if ( '' !== $data['account'] ) : ?>
			<p class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Vos réponses mettront aussi à jour le CV Marin de votre compte, repris pour vos prochaines demandes.', 'sailingloc-cv-marin' ); ?></p>
		<?php endif; ?>
		<?php echo $data['form']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gabarit échappé. ?>
	</div>
</section>
