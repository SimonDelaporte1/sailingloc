<?php
/**
 * Page introuvable (404) ou accès refusé (403) : message, recherche et liens utiles.
 *
 * @package Sailingloc_Habillage
 *
 * @var array $data « code » (404 ou 403), « shop », « home », « contact ».
 */

defined( 'ABSPATH' ) || exit;

$sailingloc_forbidden = 403 === (int) ( $data['code'] ?? 404 );
?>
<div class="sailingloc-habillage__introuvable">
	<?php if ( $sailingloc_forbidden ) : ?>
		<p class="sailingloc-habillage__surtitre"><?php esc_html_e( 'Erreur 403', 'sailingloc-habillage' ); ?></p>
		<h1 class="sailingloc-habillage__titre"><?php esc_html_e( 'Accès refusé', 'sailingloc-habillage' ); ?></h1>
		<p class="sailingloc-habillage__intro"><?php esc_html_e( 'Cette adresse mène à un dossier ou à un fichier technique du site, qui n\'est pas consultable. Cherchez un bateau, ou repartez de l\'accueil.', 'sailingloc-habillage' ); ?></p>
	<?php else : ?>
		<p class="sailingloc-habillage__surtitre"><?php esc_html_e( 'Erreur 404', 'sailingloc-habillage' ); ?></p>
		<h1 class="sailingloc-habillage__titre"><?php esc_html_e( 'Cette page est introuvable', 'sailingloc-habillage' ); ?></h1>
		<p class="sailingloc-habillage__intro"><?php esc_html_e( 'L\'adresse est peut-être mal saisie, ou la page a été déplacée. Cherchez un bateau, ou repartez de l\'accueil.', 'sailingloc-habillage' ); ?></p>
	<?php endif; ?>
	<div class="sailingloc-habillage__boutons">
		<?php if ( '' !== $data['shop'] ) : ?>
			<a class="sailingloc-habillage__bouton" href="<?php echo esc_url( $data['shop'] ); ?>"><?php esc_html_e( 'Voir les bateaux', 'sailingloc-habillage' ); ?></a>
		<?php endif; ?>
		<a class="sailingloc-habillage__bouton sailingloc-habillage__bouton--secondaire" href="<?php echo esc_url( $data['home'] ); ?>"><?php esc_html_e( 'Revenir à l\'accueil', 'sailingloc-habillage' ); ?></a>
	</div>
	<div class="sailingloc-habillage__introuvable-recherche">
		<h2 class="sailingloc-habillage__section-titre"><?php esc_html_e( 'Rechercher dans le site', 'sailingloc-habillage' ); ?></h2>
		<?php get_search_form(); ?>
		<?php if ( '' !== $data['contact'] ) : ?>
			<p>
				<?php esc_html_e( 'Besoin d\'aide ?', 'sailingloc-habillage' ); ?>
				<a href="<?php echo esc_url( $data['contact'] ); ?>"><?php esc_html_e( 'Contacter l\'équipe', 'sailingloc-habillage' ); ?></a>
			</p>
		<?php endif; ?>
	</div>
</div>
