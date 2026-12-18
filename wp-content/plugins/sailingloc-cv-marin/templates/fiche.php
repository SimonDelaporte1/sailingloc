<?php
/**
 * Fiche du CV Marin en lecture (propriétaire dans le détail d'une demande, administration).
 *
 * @package Sailingloc_Cv_Marin
 *
 * @var array $data « context », « heading » (0 : sans titre), « title », « id » (identifiant
 *                  unique), « contact » (« email », « phone », « subject », « name »), « state »,
 *                  « missing », « rows ».
 */

defined( 'ABSPATH' ) || exit;

$sailingloc_rows    = $data['rows'];
$sailingloc_state   = $data['state'];
$sailingloc_id      = isset( $data['id'] ) ? (string) $data['id'] : 'sailingloc-cv-marin-fiche';
$sailingloc_heading = max( 0, min( 6, (int) $data['heading'] ) );
$sailingloc_contact = wp_parse_args( (array) $data['contact'], array( 'email' => '', 'phone' => '', 'subject' => '', 'name' => '' ) );
$sailingloc_mailto  = '' !== $sailingloc_contact['email'] ? 'mailto:' . $sailingloc_contact['email'] . ( '' !== $sailingloc_contact['subject'] ? '?subject=' . rawurlencode( $sailingloc_contact['subject'] ) : '' ) : '';
$sailingloc_tel     = '' !== $sailingloc_contact['phone'] ? 'tel:' . preg_replace( '/[^0-9+]/', '', $sailingloc_contact['phone'] ) : '';
$sailingloc_empty   = __( 'Non renseigné', 'sailingloc-cv-marin' );

$sailingloc_contact_links = static function ( $primary ) use ( $sailingloc_mailto, $sailingloc_tel, $sailingloc_contact ) {
	if ( '' === $sailingloc_mailto && '' === $sailingloc_tel ) {
		return;
	}
	?>
	<ul class="sailingloc-cv-marin-liste sailingloc-cv-marin-fiche__contact">
		<?php if ( '' !== $sailingloc_mailto ) : ?>
			<li>
				<a class="sailingloc-cv-marin-fiche__bouton<?php echo $primary ? ' sailingloc-cv-marin-fiche__bouton--principal' : ''; ?>" href="<?php echo esc_url( $sailingloc_mailto, array( 'mailto' ) ); ?>">
					<?php echo Sailingloc_Cv_Marin_Vue::icon( 'mail', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
					<span><?php esc_html_e( 'Écrire au locataire', 'sailingloc-cv-marin' ); ?></span>
					<span class="sailingloc-cv-marin-fiche__coordonnee"><?php echo esc_html( $sailingloc_contact['email'] ); ?></span>
				</a>
			</li>
		<?php endif; ?>
		<?php if ( '' !== $sailingloc_tel ) : ?>
			<li>
				<a class="sailingloc-cv-marin-fiche__bouton" href="<?php echo esc_url( $sailingloc_tel, array( 'tel' ) ); ?>">
					<?php echo Sailingloc_Cv_Marin_Vue::icon( 'phone', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
					<span><?php esc_html_e( 'Appeler', 'sailingloc-cv-marin' ); ?></span>
					<span class="sailingloc-cv-marin-fiche__coordonnee"><?php echo esc_html( $sailingloc_contact['phone'] ); ?></span>
				</a>
			</li>
		<?php endif; ?>
	</ul>
	<?php
};
?>
<section class="sailingloc-cv-marin-fiche sailingloc-cv-marin-fiche--<?php echo esc_attr( $sailingloc_state ); ?> sailingloc-cv-marin-fiche--<?php echo esc_attr( $data['context'] ); ?>"<?php echo $sailingloc_heading ? ' aria-labelledby="' . esc_attr( $sailingloc_id . '-titre' ) . '"' : ''; ?> data-etat="<?php echo esc_attr( $sailingloc_state ); ?>">
	<div class="sailingloc-cv-marin-fiche__tete">
		<?php if ( $sailingloc_heading ) : ?>
			<h<?php echo (int) $sailingloc_heading; ?> id="<?php echo esc_attr( $sailingloc_id . '-titre' ); ?>" class="sailingloc-cv-marin-fiche__titre">
				<?php echo Sailingloc_Cv_Marin_Vue::icon( 'anchor', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
				<?php echo esc_html( $data['title'] ); ?>
			</h<?php echo (int) $sailingloc_heading; ?>>
		<?php endif; ?>
		<?php if ( Sailingloc_Cv_Marin_Donnees::VIDE !== $sailingloc_state && $sailingloc_rows['verifie'] ) : ?>
			<span class="sailingloc-cv-marin-fiche__verifie"><?php echo Sailingloc_Cv_Marin_Vue::icon( 'check', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?><?php esc_html_e( 'Vérifié par SailingLoc', 'sailingloc-cv-marin' ); ?></span>
		<?php endif; ?>
	</div>

	<?php if ( Sailingloc_Cv_Marin_Donnees::VIDE === $sailingloc_state ) : ?>
		<div class="sailingloc-cv-marin-fiche__vide">
			<p><?php esc_html_e( 'Ce locataire n\'a pas encore complété son CV Marin en ligne. Nous vous invitons à prendre contact directement avec lui pour échanger sur son expérience nautique avant de valider la sortie.', 'sailingloc-cv-marin' ); ?></p>
			<?php $sailingloc_contact_links( true ); ?>
		</div>
	<?php else : ?>
		<ul class="sailingloc-cv-marin-liste sailingloc-cv-marin-fiche__badges">
			<li class="sailingloc-cv-marin-fiche__badge sailingloc-cv-marin-fiche__badge--niveau<?php echo '' !== $sailingloc_rows['niveau_cle'] ? ' sailingloc-cv-marin-fiche__badge--' . esc_attr( $sailingloc_rows['niveau_cle'] ) : ''; ?>">
				<span class="sailingloc-cv-marin-fiche__badge-cle"><?php esc_html_e( 'Niveau', 'sailingloc-cv-marin' ); ?></span>
				<?php echo esc_html( '' !== $sailingloc_rows['niveau'] ? $sailingloc_rows['niveau'] : $sailingloc_empty ); ?>
			</li>
			<li class="sailingloc-cv-marin-fiche__badge sailingloc-cv-marin-fiche__badge--chef<?php echo '' !== $sailingloc_rows['chef_cle'] ? ' sailingloc-cv-marin-fiche__badge--' . esc_attr( $sailingloc_rows['chef_cle'] ) : ''; ?>">
				<?php echo esc_html( '' !== $sailingloc_rows['chef'] ? $sailingloc_rows['chef'] : __( 'Chef de bord : non renseigné', 'sailingloc-cv-marin' ) ); ?>
			</li>
		</ul>

		<dl class="sailingloc-cv-marin-fiche__liste">
			<div>
				<dt><?php esc_html_e( 'Permis et certifications', 'sailingloc-cv-marin' ); ?></dt>
				<dd>
					<?php if ( $sailingloc_rows['permis'] ) : ?>
						<ul class="sailingloc-cv-marin-liste sailingloc-cv-marin-liste--colonne"><?php foreach ( $sailingloc_rows['permis'] as $sailingloc_item ) : ?><li><?php echo esc_html( $sailingloc_item ); ?></li><?php endforeach; ?></ul>
					<?php else : ?>
						<span class="sailingloc-cv-marin-fiche__manque"><?php echo esc_html( $sailingloc_empty ); ?></span>
					<?php endif; ?>
				</dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Bateaux déjà pilotés', 'sailingloc-cv-marin' ); ?></dt>
				<dd>
					<?php if ( $sailingloc_rows['bateaux'] ) : ?>
						<ul class="sailingloc-cv-marin-liste sailingloc-cv-marin-liste--colonne"><?php foreach ( $sailingloc_rows['bateaux'] as $sailingloc_item ) : ?><li><?php echo esc_html( $sailingloc_item ); ?></li><?php endforeach; ?></ul>
					<?php else : ?>
						<span class="sailingloc-cv-marin-fiche__manque"><?php echo esc_html( $sailingloc_empty ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $sailingloc_rows['longueur'] ) : ?>
						<p class="sailingloc-cv-marin-fiche__detail">
							<?php
							/* translators: %s: longueur (« 12 m »). */
							echo esc_html( sprintf( __( 'Plus grand bateau manœuvré : %s', 'sailingloc-cv-marin' ), $sailingloc_rows['longueur'] ) );
							?>
						</p>
					<?php endif; ?>
				</dd>
			</div>
			<?php if ( $sailingloc_rows['experience'] ) : ?>
				<div>
					<dt><?php esc_html_e( 'Expérience', 'sailingloc-cv-marin' ); ?></dt>
					<dd><?php echo esc_html( implode( ' · ', $sailingloc_rows['experience'] ) ); ?></dd>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $sailingloc_rows['chef_details'] ) : ?>
				<div>
					<dt><?php esc_html_e( 'Expérience de chef de bord', 'sailingloc-cv-marin' ); ?></dt>
					<dd class="sailingloc-cv-marin-fiche__texte"><?php echo nl2br( esc_html( $sailingloc_rows['chef_details'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé avant nl2br. ?></dd>
				</div>
			<?php endif; ?>
			<div>
				<dt><?php esc_html_e( 'Zones de navigation', 'sailingloc-cv-marin' ); ?></dt>
				<dd>
					<?php if ( $sailingloc_rows['zones'] ) : ?>
						<ul class="sailingloc-cv-marin-liste sailingloc-cv-marin-fiche__zones"><?php foreach ( $sailingloc_rows['zones'] as $sailingloc_item ) : ?><li><?php echo esc_html( $sailingloc_item ); ?></li><?php endforeach; ?></ul>
					<?php else : ?>
						<span class="sailingloc-cv-marin-fiche__manque"><?php echo esc_html( $sailingloc_empty ); ?></span>
					<?php endif; ?>
				</dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Bio nautique', 'sailingloc-cv-marin' ); ?></dt>
				<dd class="sailingloc-cv-marin-fiche__texte">
					<?php if ( '' !== $sailingloc_rows['bio'] ) : ?>
						<?php echo nl2br( esc_html( $sailingloc_rows['bio'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé avant nl2br. ?>
					<?php else : ?>
						<span class="sailingloc-cv-marin-fiche__manque"><?php echo esc_html( $sailingloc_empty ); ?></span>
					<?php endif; ?>
				</dd>
			</div>
		</dl>

		<?php if ( Sailingloc_Cv_Marin_Donnees::PARTIEL === $sailingloc_state ) : ?>
			<div class="sailingloc-cv-marin-fiche__partiel">
				<p>
					<?php
					/* translators: %s: rubriques manquantes. */
					echo esc_html( sprintf( __( 'CV Marin incomplet : il manque %s. Nous vous invitons à prendre contact directement avec le locataire pour échanger sur son expérience nautique avant de valider la sortie.', 'sailingloc-cv-marin' ), wp_sprintf( '%l', $data['missing'] ) ) );
					?>
				</p>
				<?php $sailingloc_contact_links( true ); ?>
			</div>
		<?php else : ?>
			<?php $sailingloc_contact_links( false ); ?>
		<?php endif; ?>

		<?php if ( '' !== $sailingloc_rows['maj'] ) : ?>
			<p class="sailingloc-cv-marin-fiche__maj">
				<?php
				/* translators: %s: date. */
				echo esc_html( sprintf( __( 'Mis à jour par le locataire le %s.', 'sailingloc-cv-marin' ), $sailingloc_rows['maj'] ) );
				?>
			</p>
		<?php endif; ?>
	<?php endif; ?>
</section>
