<?php
/**
 * Compte client › Mes données personnelles : téléchargement et suppression du compte.
 *
 * @package Sailingloc_Comptes
 *
 * @var array $data « url », « errors » (par champ), « blockers » (HTML échappé), « nonces » (action et nom
 *                   du champ de sécurité de chaque formulaire), « field », « size » (taille du fichier).
 */

defined( 'ABSPATH' ) || exit;

$sailingloc_errors = $data['errors'];
$sailingloc_fields = array(
	'mot_de_passe' => 'sailingloc-comptes-mot-de-passe',
	'confirmation' => 'sailingloc-comptes-confirmation',
);
$sailingloc_listed = array_intersect_key( $sailingloc_errors, $sailingloc_fields );
?>
<div class="sailingloc-comptes">
	<p><?php esc_html_e( 'Récupérez une copie des données personnelles liées à votre compte, ou supprimez votre compte.', 'sailingloc-comptes' ); ?></p>

	<section class="sailingloc-comptes__section" aria-labelledby="sailingloc-comptes-export-titre">
		<h2 id="sailingloc-comptes-export-titre" class="sailingloc-comptes__titre"><?php esc_html_e( 'Télécharger mes données', 'sailingloc-comptes' ); ?></h2>
		<p><?php esc_html_e( 'Un fichier au format JSON (texte structuré, lisible avec un éditeur de texte) qui contient les informations de votre compte, vos adresses, vos locations, vos avis et, si vous proposez des bateaux, vos annonces.', 'sailingloc-comptes' ); ?></p>

		<?php if ( isset( $sailingloc_errors['export'] ) ) : ?>
			<div class="woocommerce-error" role="alert"><?php echo esc_html( $sailingloc_errors['export'] ); ?></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( $data['url'] ); ?>">
			<?php wp_nonce_field( $data['nonces']['export'][0], $data['nonces']['export'][1] ); ?>
			<input type="hidden" name="<?php echo esc_attr( $data['field'] ); ?>" value="export">
			<?php /* translators: %s: taille du fichier (« environ 0,6 Ko »). */ ?>
			<button type="submit" class="woocommerce-Button button"><?php echo esc_html( sprintf( __( 'Télécharger mes données (fichier JSON, %s)', 'sailingloc-comptes' ), $data['size'] ) ); ?></button>
		</form>
	</section>

	<section class="sailingloc-comptes__section" aria-labelledby="sailingloc-comptes-suppression-titre">
		<h2 id="sailingloc-comptes-suppression-titre" class="sailingloc-comptes__titre"><?php esc_html_e( 'Supprimer mon compte', 'sailingloc-comptes' ); ?></h2>
		<p><?php esc_html_e( 'La suppression est définitive :', 'sailingloc-comptes' ); ?></p>
		<ul class="sailingloc-comptes__liste">
			<li><?php esc_html_e( 'votre compte, vos adresses et vos préférences sont effacés ;', 'sailingloc-comptes' ); ?></li>
			<li><?php esc_html_e( 'vos avis restent publiés, signés « Ancien membre » ;', 'sailingloc-comptes' ); ?></li>
			<li><?php esc_html_e( 'vos locations passées sont conservées sans lien avec un compte, pour nos obligations comptables.', 'sailingloc-comptes' ); ?></li>
		</ul>
		<p><?php esc_html_e( 'Pensez à télécharger vos données avant de supprimer votre compte. Un e-mail vous confirmera la suppression.', 'sailingloc-comptes' ); ?></p>

		<?php if ( $data['blockers'] ) : ?>
			<div class="woocommerce-info sailingloc-comptes__blocage" role="status">
				<div>
					<p><strong><?php esc_html_e( 'Votre compte ne peut pas être supprimé pour le moment.', 'sailingloc-comptes' ); ?></strong></p>
					<?php foreach ( $data['blockers'] as $sailingloc_blocker ) : ?>
						<p><?php echo $sailingloc_blocker; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé par Sailingloc_Comptes_Donnees::blockers(). ?></p>
					<?php endforeach; ?>
				</div>
			</div>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( $data['url'] ); ?>" class="sailingloc-comptes__formulaire" novalidate>
				<?php if ( isset( $sailingloc_errors['form'] ) ) : ?>
					<div class="woocommerce-error" role="alert" tabindex="-1" autofocus><?php echo esc_html( $sailingloc_errors['form'] ); ?></div>
				<?php elseif ( $sailingloc_listed ) : ?>
					<div class="woocommerce-error sailingloc-comptes__erreurs" role="alert" tabindex="-1" autofocus>
						<div>
							<p>
								<?php
								echo esc_html(
									sprintf(
										/* translators: %d: nombre d'erreurs. */
										_n( 'Le formulaire contient %d erreur :', 'Le formulaire contient %d erreurs :', count( $sailingloc_listed ), 'sailingloc-comptes' ),
										count( $sailingloc_listed )
									)
								);
								?>
							</p>
							<ul>
								<?php foreach ( $sailingloc_listed as $sailingloc_field => $sailingloc_message ) : ?>
									<li><a href="#<?php echo esc_attr( $sailingloc_fields[ $sailingloc_field ] ); ?>"><?php echo esc_html( $sailingloc_message ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</div>
					</div>
				<?php endif; ?>

				<?php wp_nonce_field( $data['nonces']['suppression'][0], $data['nonces']['suppression'][1] ); ?>
				<input type="hidden" name="<?php echo esc_attr( $data['field'] ); ?>" value="suppression">

				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide<?php echo isset( $sailingloc_errors['mot_de_passe'] ) ? ' woocommerce-invalid' : ''; ?>">
					<label for="sailingloc-comptes-mot-de-passe">
						<?php esc_html_e( 'Mot de passe actuel', 'sailingloc-comptes' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Obligatoire', 'sailingloc-comptes' ); ?></span>
					</label>
					<input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="mot_de_passe" id="sailingloc-comptes-mot-de-passe" autocomplete="current-password" required aria-required="true" aria-describedby="sailingloc-comptes-mot-de-passe-aide<?php echo isset( $sailingloc_errors['mot_de_passe'] ) ? ' sailingloc-comptes-mot-de-passe-erreur' : ''; ?>"<?php echo isset( $sailingloc_errors['mot_de_passe'] ) ? ' aria-invalid="true"' : ''; ?>>
					<span id="sailingloc-comptes-mot-de-passe-aide" class="sailingloc-comptes__aide">
						<?php esc_html_e( 'Pour vérifier qu\'il s\'agit bien de vous. Sensible à la casse (majuscules et minuscules).', 'sailingloc-comptes' ); ?>
						<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Mot de passe oublié ?', 'sailingloc-comptes' ); ?></a>
					</span>
					<?php if ( isset( $sailingloc_errors['mot_de_passe'] ) ) : ?>
						<span id="sailingloc-comptes-mot-de-passe-erreur" class="sailingloc-comptes__erreur"><?php echo esc_html( $sailingloc_errors['mot_de_passe'] ); ?></span>
					<?php endif; ?>
				</p>

				<p class="form-row<?php echo isset( $sailingloc_errors['confirmation'] ) ? ' woocommerce-invalid' : ''; ?>">
					<label class="woocommerce-form__label woocommerce-form__label-for-checkbox" for="sailingloc-comptes-confirmation">
						<input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox" name="confirmation" id="sailingloc-comptes-confirmation" value="1" required aria-required="true"<?php echo isset( $sailingloc_errors['confirmation'] ) ? ' aria-invalid="true" aria-describedby="sailingloc-comptes-confirmation-erreur"' : ''; ?>>
						<span><?php esc_html_e( 'Je comprends que la suppression de mon compte est définitive.', 'sailingloc-comptes' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Obligatoire', 'sailingloc-comptes' ); ?></span></span>
					</label>
					<?php if ( isset( $sailingloc_errors['confirmation'] ) ) : ?>
						<span id="sailingloc-comptes-confirmation-erreur" class="sailingloc-comptes__erreur"><?php echo esc_html( $sailingloc_errors['confirmation'] ); ?></span>
					<?php endif; ?>
				</p>

				<p class="sailingloc-comptes__actions">
					<button type="submit" class="woocommerce-Button button sailingloc-comptes__supprimer"><svg class="sailingloc-comptes__supprimer-icone" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg><?php esc_html_e( 'Supprimer définitivement mon compte', 'sailingloc-comptes' ); ?></button>
				</p>
				<p class="sailingloc-comptes__legende"><?php esc_html_e( 'Les champs marqués d\'un astérisque (*) sont obligatoires.', 'sailingloc-comptes' ); ?></p>
			</form>
		<?php endif; ?>
	</section>
</div>
