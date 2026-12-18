<?php
/**
 * Page « Mon CV Marin » (lien dédié d'une demande faite sans compte).
 *
 * @package Sailingloc_Cv_Marin
 *
 * @var array $data « status » (ok, compte, invalide, absent), « account », « contact », « saved »,
 *                  « error », « rental » (« number », « lines »), « form », « state ».
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="sailingloc-cv-marin-page" class="sailingloc-cv-marin sailingloc-cv-marin--page">
	<?php if ( 'ok' === $data['status'] ) : ?>
		<?php if ( $data['saved'] ) : ?>
			<div id="sailingloc-cv-marin-enregistre" class="sailingloc-cv-marin__message sailingloc-cv-marin__message--succes" role="status" tabindex="-1" data-focus>
				<?php echo Sailingloc_Cv_Marin_Vue::icon( 'check', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
				<p>
					<?php
					echo esc_html(
						Sailingloc_Cv_Marin_Donnees::COMPLET === $data['state']
							? __( 'Merci, votre CV Marin est enregistré : le propriétaire le verra avec votre demande.', 'sailingloc-cv-marin' )
							: __( 'Merci, votre CV Marin est enregistré : le propriétaire le verra avec votre demande. Vous pouvez le compléter à tout moment avec ce même lien.', 'sailingloc-cv-marin' )
					);
					?>
				</p>
			</div>
		<?php endif; ?>
		<?php if ( '' !== $data['error'] ) : ?>
			<div class="sailingloc-cv-marin__message sailingloc-cv-marin__message--erreur" role="alert" tabindex="-1" data-focus><p><?php echo esc_html( $data['error'] ); ?></p></div>
		<?php endif; ?>

		<div class="sailingloc-cv-marin__demande">
			<p class="sailingloc-cv-marin__demande-titre">
				<?php
				/* translators: %s: numéro de la demande. */
				echo esc_html( sprintf( __( 'Votre demande de réservation n°%s', 'sailingloc-cv-marin' ), $data['rental']['number'] ) );
				?>
			</p>
			<?php if ( $data['rental']['lines'] ) : ?>
				<ul>
					<?php foreach ( $data['rental']['lines'] as $sailingloc_line ) : ?>
						<li><?php echo esc_html( $sailingloc_line ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<p class="sailingloc-cv-marin__intro"><?php echo esc_html( Sailingloc_Cv_Marin_Vue::reassurance() ); ?></p>
		<p class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Ce lien est personnel : ne le partagez pas. Seuls le propriétaire du bateau demandé et l\'équipe SailingLoc liront votre CV Marin.', 'sailingloc-cv-marin' ); ?></p>

		<?php echo $data['form']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gabarit échappé. ?>

	<?php elseif ( 'compte' === $data['status'] ) : ?>
		<div class="sailingloc-cv-marin__message sailingloc-cv-marin__message--info" role="status">
			<p><?php esc_html_e( 'Cette demande de réservation est liée à un compte SailingLoc : votre CV Marin se remplit depuis votre compte, une fois connecté.', 'sailingloc-cv-marin' ); ?></p>
		</div>
		<p><a class="sailingloc-cv-marin__bouton" href="<?php echo esc_url( $data['account'] ); ?>"><?php esc_html_e( 'Accéder à mon CV Marin', 'sailingloc-cv-marin' ); ?></a></p>

	<?php elseif ( 'invalide' === $data['status'] ) : ?>
		<div class="sailingloc-cv-marin__message sailingloc-cv-marin__message--erreur" role="alert">
			<p><?php esc_html_e( 'Ce lien n\'est pas valide. Ouvrez le lien « Compléter mon CV Marin » de l\'e-mail de confirmation de votre demande, sans le modifier.', 'sailingloc-cv-marin' ); ?></p>
		</div>
		<?php if ( '' !== $data['contact'] ) : ?>
			<p>
				<?php
				printf(
					/* translators: %s: lien vers la page Contact. */
					esc_html__( 'Le problème continue ? %s, nous transmettrons votre expérience au propriétaire.', 'sailingloc-cv-marin' ),
					'<a href="' . esc_url( $data['contact'] ) . '">' . esc_html__( 'Écrivez-nous', 'sailingloc-cv-marin' ) . '</a>'
				);
				?>
			</p>
		<?php endif; ?>

	<?php else : ?>
		<p class="sailingloc-cv-marin__intro"><?php esc_html_e( 'Cette page sert à compléter votre CV Marin après une demande de réservation faite sans compte : ouvrez le lien « Compléter mon CV Marin » de l\'e-mail de confirmation de votre demande.', 'sailingloc-cv-marin' ); ?></p>
		<p>
			<?php esc_html_e( 'Vous avez un compte SailingLoc ?', 'sailingloc-cv-marin' ); ?>
			<a href="<?php echo esc_url( $data['account'] ); ?>"><?php esc_html_e( 'Remplir mon CV Marin depuis mon compte', 'sailingloc-cv-marin' ); ?></a>
		</p>
	<?php endif; ?>
</div>
