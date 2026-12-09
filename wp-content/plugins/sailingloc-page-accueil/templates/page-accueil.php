<?php
/**
 * Contenu de la page d'accueil : zones 2 à 10 des zonings.
 *
 * @package Sailingloc_Page_Accueil
 *
 * @var array $data Données préparées par Sailingloc_Page_Accueil::render_block().
 */

defined( 'ABSPATH' ) || exit;

$icon = array( 'Sailingloc_Page_Accueil', 'icon' );

$hero         = $data['hero'];
$search       = $data['search'];
$types        = $data['types'];
$boats        = $data['boats']['items'];
$destinations = $data['destinations'];
$steps        = $data['steps'];
$owner        = $data['owner'];
$reviews      = $data['reviews'];
$newsletter   = $data['newsletter'];

/* translators: Note moyenne, par exemple « 4,5 ». */
$rating_format = __( '%s sur 5', 'sailingloc-page-accueil' );
?>
<?php if ( $data['setup'] ) : ?>
	<div class="sailingloc-accueil__setup" role="note">
		<p><strong><?php esc_html_e( 'Page d\'accueil : à compléter', 'sailingloc-page-accueil' ); ?></strong> <?php esc_html_e( '(message visible seulement par les administrateurs)', 'sailingloc-page-accueil' ); ?></p>
		<ul>
			<?php foreach ( $data['setup'] as $item ) : ?>
				<li>
					<?php if ( '' !== $item['url'] ) : ?>
						<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $item['label'] ); ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<?php /* Zone 2 : bandeau, accroche et moteur de recherche. */ ?>
<section class="sailingloc-accueil__hero<?php echo '' === $hero['image'] ? ' sailingloc-accueil__hero--illustration' : ''; ?>" aria-labelledby="sailingloc-accueil-titre">
	<div class="sailingloc-accueil__hero-media">
		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image produite par WordPress, ou SVG fixe.
		echo '' !== $hero['image'] ? $hero['image'] : Sailingloc_Page_Accueil::hero_illustration();
		?>
	</div>

	<div class="sailingloc-accueil__hero-inner">
		<h1 id="sailingloc-accueil-titre" class="sailingloc-accueil__hero-title"><?php echo esc_html( $hero['title'] ); ?></h1>

		<?php if ( '' !== $hero['text'] ) : ?>
			<p class="sailingloc-accueil__hero-text"><?php echo esc_html( $hero['text'] ); ?></p>
		<?php endif; ?>

		<?php if ( $search ) : ?>
			<form class="sailingloc-accueil__search" role="search" aria-label="<?php esc_attr_e( 'Rechercher un bateau', 'sailingloc-page-accueil' ); ?>" method="get" action="<?php echo esc_url( $search['action'] ); ?>" data-search>
				<input type="hidden" name="<?php echo esc_attr( $search['marker'] ); ?>" value="1">

				<div class="sailingloc-accueil__field sailingloc-accueil__field--destination">
					<label class="sailingloc-accueil__label" for="sailingloc-accueil-destination">
						<span class="sailingloc-accueil__wide"><?php esc_html_e( 'Destination / port', 'sailingloc-page-accueil' ); ?></span>
						<span class="sailingloc-accueil__narrow"><?php esc_html_e( 'Où partez-vous ?', 'sailingloc-page-accueil' ); ?></span>
					</label>
					<select class="sailingloc-accueil__control" id="sailingloc-accueil-destination" name="destination">
						<option value=""><?php esc_html_e( 'Toutes les destinations', 'sailingloc-page-accueil' ); ?></option>
						<?php foreach ( $search['destinations'] as $option ) : ?>
							<option value="<?php echo esc_attr( $option['value'] ); ?>"><?php echo esc_html( str_repeat( "\u{00A0}\u{00A0}\u{00A0}", $option['depth'] ) . $option['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="sailingloc-accueil__field sailingloc-accueil__field--depart">
					<label class="sailingloc-accueil__label" for="sailingloc-accueil-depart"><?php esc_html_e( 'Départ', 'sailingloc-page-accueil' ); ?></label>
					<input class="sailingloc-accueil__control" type="date" id="sailingloc-accueil-depart" name="depart" min="<?php echo esc_attr( $search['today'] ); ?>" data-search-depart>
				</div>

				<div class="sailingloc-accueil__field sailingloc-accueil__field--retour">
					<label class="sailingloc-accueil__label" for="sailingloc-accueil-retour"><?php esc_html_e( 'Retour', 'sailingloc-page-accueil' ); ?></label>
					<input class="sailingloc-accueil__control" type="date" id="sailingloc-accueil-retour" name="retour" min="<?php echo esc_attr( $search['today'] ); ?>" data-search-retour>
				</div>

				<?php if ( $search['types'] ) : ?>
					<div class="sailingloc-accueil__field sailingloc-accueil__field--type">
						<label class="sailingloc-accueil__label" for="sailingloc-accueil-type"><?php esc_html_e( 'Type de bateau', 'sailingloc-page-accueil' ); ?></label>
						<select class="sailingloc-accueil__control" id="sailingloc-accueil-type" name="type">
							<option value=""><?php esc_html_e( 'Tous les types', 'sailingloc-page-accueil' ); ?></option>
							<?php foreach ( $search['types'] as $option ) : ?>
								<option value="<?php echo esc_attr( $option['value'] ); ?>"><?php echo esc_html( $option['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endif; ?>

				<?php if ( $search['has_passengers'] ) : ?>
					<div class="sailingloc-accueil__field sailingloc-accueil__field--passagers">
						<label class="sailingloc-accueil__label" for="sailingloc-accueil-passagers"><?php esc_html_e( 'Passagers', 'sailingloc-page-accueil' ); ?></label>
						<input class="sailingloc-accueil__control" type="number" id="sailingloc-accueil-passagers" name="passagers" min="1" max="<?php echo esc_attr( (string) ( $search['passengers_max'] ? $search['passengers_max'] : Sailingloc_Page_Accueil_Search::PASSENGERS_LIMIT ) ); ?>" step="1" inputmode="numeric" placeholder="2">
					</div>
				<?php endif; ?>

				<button type="submit" class="sailingloc-accueil__button sailingloc-accueil__search-submit">
					<?php echo call_user_func( $icon, 'search', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
					<?php esc_html_e( 'Rechercher', 'sailingloc-page-accueil' ); ?>
				</button>
			</form>
		<?php endif; ?>
	</div>
</section>

<div class="sailingloc-accueil__zones">

	<?php /* Zone 3 : réassurance. */ ?>
	<?php if ( $data['reassurance'] ) : ?>
		<section class="sailingloc-accueil__reassurance" aria-labelledby="sailingloc-accueil-reassurance-titre">
			<h2 id="sailingloc-accueil-reassurance-titre" class="sailingloc-accueil__sr"><?php esc_html_e( 'Louer en toute confiance', 'sailingloc-page-accueil' ); ?></h2>
			<ul class="sailingloc-accueil__reassurance-list">
				<?php foreach ( $data['reassurance'] as $item ) : ?>
					<?php $tag = '' !== $item['url'] ? 'a' : 'div'; ?>
					<li>
						<<?php echo tag_escape( $tag ); ?> class="sailingloc-accueil__reassurance-item"<?php echo '' !== $item['url'] ? ' href="' . esc_url( $item['url'] ) . '"' : ''; ?>>
							<span class="sailingloc-accueil__reassurance-icon"><?php echo call_user_func( $icon, $item['icon'], 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?></span>
							<span class="sailingloc-accueil__reassurance-content">
								<span class="sailingloc-accueil__reassurance-title"><?php echo esc_html( $item['title'] ); ?></span>
								<?php if ( '' !== $item['text'] ) : ?>
									<span class="sailingloc-accueil__reassurance-text"><?php echo esc_html( $item['text'] ); ?></span>
								<?php endif; ?>
							</span>
						</<?php echo tag_escape( $tag ); ?>>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php /* Zone 4 : catégories de bateaux (attribut « Type de bateau »). */ ?>
	<?php if ( $types ) : ?>
		<section class="sailingloc-accueil__section sailingloc-accueil__types" aria-labelledby="sailingloc-accueil-types-titre">
			<div class="sailingloc-accueil__section-head">
				<h2 id="sailingloc-accueil-types-titre" class="sailingloc-accueil__section-title"><?php esc_html_e( 'Choisissez votre bateau', 'sailingloc-page-accueil' ); ?></h2>
				<a class="sailingloc-accueil__section-link" href="<?php echo esc_url( $data['shop_url'] ); ?>">
					<span class="sailingloc-accueil__wide"><?php esc_html_e( 'Tous les bateaux', 'sailingloc-page-accueil' ); ?></span>
					<span class="sailingloc-accueil__narrow"><?php esc_html_e( 'Tous', 'sailingloc-page-accueil' ); ?><span class="sailingloc-accueil__sr"> <?php esc_html_e( 'les bateaux', 'sailingloc-page-accueil' ); ?></span></span>
					<?php echo call_user_func( $icon, 'arrow-right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
				</a>
			</div>
			<ul class="sailingloc-accueil__types-list" style="--sailingloc-accueil-colonnes: <?php echo (int) min( 6, count( $types ) ); ?>">
				<?php foreach ( $types as $type ) : ?>
					<li class="sailingloc-accueil__types-item">
						<a class="sailingloc-accueil__type" href="<?php echo esc_url( $type['url'] ); ?>">
							<span class="sailingloc-accueil__type-media<?php echo '' === $type['image'] ? ' sailingloc-accueil__type-media--icon' : ''; ?>">
								<?php
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image produite par WordPress, ou SVG fixe.
								echo '' !== $type['image'] ? $type['image'] : call_user_func( $icon, $type['icon'], 56 );
								?>
							</span>
							<span class="sailingloc-accueil__type-name"><?php echo esc_html( $type['name'] ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php /* Zone 5 : bateaux à la une. */ ?>
	<?php if ( $boats ) : ?>
		<section class="sailingloc-accueil__section sailingloc-accueil__boats" aria-labelledby="sailingloc-accueil-bateaux-titre" data-carousel>
			<div class="sailingloc-accueil__section-head">
				<h2 id="sailingloc-accueil-bateaux-titre" class="sailingloc-accueil__section-title"><?php esc_html_e( 'Bateaux à la une', 'sailingloc-page-accueil' ); ?></h2>
				<div class="sailingloc-accueil__carousel-nav" data-carousel-nav hidden>
					<button type="button" class="sailingloc-accueil__round" aria-controls="sailingloc-accueil-bateaux" data-carousel-prev>
						<?php echo call_user_func( $icon, 'chevron-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
						<span class="sailingloc-accueil__sr"><?php esc_html_e( 'Annonces précédentes', 'sailingloc-page-accueil' ); ?></span>
					</button>
					<button type="button" class="sailingloc-accueil__round" aria-controls="sailingloc-accueil-bateaux" data-carousel-next>
						<?php echo call_user_func( $icon, 'chevron-right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
						<span class="sailingloc-accueil__sr"><?php esc_html_e( 'Annonces suivantes', 'sailingloc-page-accueil' ); ?></span>
					</button>
				</div>
			</div>
			<ul class="sailingloc-accueil__track sailingloc-accueil__boats-list" id="sailingloc-accueil-bateaux" data-carousel-track>
				<?php foreach ( $boats as $boat ) : ?>
					<li class="sailingloc-accueil__track-item">
						<article class="sailingloc-accueil__boat">
							<div class="sailingloc-accueil__boat-media<?php echo '' === $boat['image'] ? ' sailingloc-accueil__boat-media--icon' : ''; ?>">
								<?php
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image produite par WordPress, ou SVG fixe.
								echo '' !== $boat['image'] ? $boat['image'] : call_user_func( $icon, 'type-voile', 48 );
								?>
							</div>
							<div class="sailingloc-accueil__boat-body">
								<h3 class="sailingloc-accueil__boat-title"><a href="<?php echo esc_url( $boat['url'] ); ?>"><?php echo esc_html( $boat['title'] ); ?></a></h3>
								<?php if ( '' !== $boat['kicker'] ) : ?>
									<p class="sailingloc-accueil__boat-kicker"><?php echo esc_html( $boat['kicker'] ); ?></p>
								<?php endif; ?>
								<?php if ( '' !== $boat['specs'] ) : ?>
									<p class="sailingloc-accueil__boat-specs"><?php echo esc_html( $boat['specs'] ); ?></p>
								<?php endif; ?>
								<?php if ( $boat['badges'] ) : ?>
									<?php /* Après le titre pour les lecteurs d'écran, posé sur la photo à l'écran. */ ?>
									<ul class="sailingloc-accueil__badges">
										<?php foreach ( $boat['badges'] as $badge ) : ?>
											<li class="sailingloc-accueil__badge sailingloc-accueil__badge--<?php echo esc_attr( $badge['kind'] ); ?>">
												<?php echo '' !== $badge['icon'] ? call_user_func( $icon, $badge['icon'], 15 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
												<?php echo esc_html( $badge['label'] ); ?>
											</li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
								<p class="sailingloc-accueil__boat-foot">
									<?php if ( $boat['reviews'] > 0 ) : ?>
										<span class="sailingloc-accueil__rating">
											<?php echo call_user_func( $icon, 'star', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
											<span class="sailingloc-accueil__sr"><?php esc_html_e( 'Note :', 'sailingloc-page-accueil' ); ?> <?php echo esc_html( sprintf( $rating_format, number_format_i18n( $boat['rating'], 1 ) ) ); ?></span>
											<span aria-hidden="true"><?php echo esc_html( number_format_i18n( $boat['rating'], 1 ) ); ?></span>
											<span class="sailingloc-accueil__rating-count">
												<?php
												/* translators: %s: nombre d'avis. */
												echo esc_html( sprintf( _n( '(%s avis)', '(%s avis)', $boat['reviews'], 'sailingloc-page-accueil' ), number_format_i18n( $boat['reviews'] ) ) );
												?>
											</span>
										</span>
									<?php else : ?>
										<span class="sailingloc-accueil__rating sailingloc-accueil__rating--none"><?php esc_html_e( 'Pas encore d\'avis', 'sailingloc-page-accueil' ); ?></span>
									<?php endif; ?>
									<?php if ( '' !== $boat['price'] ) : ?>
										<span class="sailingloc-accueil__price">
											<?php echo $boat['price']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prix mis en forme par WooCommerce. ?>
											<?php if ( $boat['per_day'] ) : ?>
												<span class="sailingloc-accueil__price-unit"><?php esc_html_e( '/ jour', 'sailingloc-page-accueil' ); ?></span>
											<?php endif; ?>
										</span>
									<?php endif; ?>
								</p>
							</div>
						</article>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="sailingloc-accueil__dots" data-carousel-dots aria-hidden="true" hidden></div>
		</section>
	<?php endif; ?>

	<?php /* Zone 6 : destinations populaires (catégories mises en avant). */ ?>
	<?php if ( $destinations ) : ?>
		<section class="sailingloc-accueil__section sailingloc-accueil__destinations" aria-labelledby="sailingloc-accueil-destinations-titre">
			<div class="sailingloc-accueil__section-head">
				<h2 id="sailingloc-accueil-destinations-titre" class="sailingloc-accueil__section-title"><?php esc_html_e( 'Destinations populaires', 'sailingloc-page-accueil' ); ?></h2>
			</div>
			<ul class="sailingloc-accueil__destinations-list sailingloc-accueil__destinations-list--<?php echo (int) count( $destinations ); ?>">
				<?php foreach ( $destinations as $destination ) : ?>
					<li class="sailingloc-accueil__destinations-item">
						<a class="sailingloc-accueil__destination<?php echo '' === $destination['image'] ? ' sailingloc-accueil__destination--empty' : ''; ?>" href="<?php echo esc_url( $destination['url'] ); ?>">
							<?php echo $destination['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image produite par WordPress. ?>
							<span class="sailingloc-accueil__chip"><?php echo esc_html( $destination['name'] ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php /* Zone 7 : comment ça marche, onglets locataire et propriétaire. */ ?>
	<?php if ( $steps ) : ?>
		<section class="sailingloc-accueil__section sailingloc-accueil__steps" aria-labelledby="sailingloc-accueil-etapes-titre" data-tabs>
			<div class="sailingloc-accueil__section-head">
				<h2 id="sailingloc-accueil-etapes-titre" class="sailingloc-accueil__section-title"><?php esc_html_e( 'Comment ça marche', 'sailingloc-page-accueil' ); ?></h2>
			</div>

			<?php if ( count( $steps ) > 1 ) : ?>
				<div class="sailingloc-accueil__tabs" data-tabs-list hidden>
					<?php foreach ( $steps as $key => $group ) : ?>
						<button type="button" class="sailingloc-accueil__tab" id="sailingloc-accueil-onglet-<?php echo esc_attr( $key ); ?>" aria-controls="sailingloc-accueil-etapes-<?php echo esc_attr( $key ); ?>" data-tab>
							<?php if ( 'locataire' === $key ) : ?>
								<span class="sailingloc-accueil__wide"><?php echo esc_html( $group['label'] ); ?></span>
								<span class="sailingloc-accueil__narrow"><?php esc_html_e( 'Je loue', 'sailingloc-page-accueil' ); ?></span>
							<?php else : ?>
								<?php echo esc_html( $group['label'] ); ?>
							<?php endif; ?>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php foreach ( $steps as $key => $group ) : ?>
				<div class="sailingloc-accueil__steps-panel" id="sailingloc-accueil-etapes-<?php echo esc_attr( $key ); ?>" data-tab-panel>
					<h3 class="sailingloc-accueil__steps-panel-title"><?php echo esc_html( $group['label'] ); ?></h3>
					<ol class="sailingloc-accueil__steps-list">
						<?php foreach ( $group['steps'] as $index => $step ) : ?>
							<li class="sailingloc-accueil__step">
								<span class="sailingloc-accueil__step-number" aria-hidden="true"><?php echo (int) $index + 1; ?></span>
								<span class="sailingloc-accueil__step-content">
									<?php if ( '' !== $step['title'] ) : ?>
										<span class="sailingloc-accueil__step-title"><?php echo esc_html( $step['title'] ); ?></span>
									<?php endif; ?>
									<?php if ( '' !== $step['text'] ) : ?>
										<span class="sailingloc-accueil__step-text"><?php echo esc_html( $step['text'] ); ?></span>
									<?php endif; ?>
								</span>
							</li>
						<?php endforeach; ?>
					</ol>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<?php /* Zone 8 : devenir loueur. */ ?>
	<?php if ( '' !== $owner['title'] ) : ?>
		<section class="sailingloc-accueil__owner" aria-labelledby="sailingloc-accueil-loueur-titre">
			<div class="sailingloc-accueil__owner-media">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image produite par WordPress, ou SVG fixe.
				echo '' !== $owner['image'] ? $owner['image'] : Sailingloc_Page_Accueil::owner_illustration();
				?>
			</div>
			<div class="sailingloc-accueil__owner-body">
				<h2 id="sailingloc-accueil-loueur-titre" class="sailingloc-accueil__owner-title"><?php echo esc_html( $owner['title'] ); ?></h2>
				<?php /* Surtitre de la maquette : après le titre dans le code, au-dessus à l'écran. */ ?>
				<p class="sailingloc-accueil__owner-kicker"><?php esc_html_e( 'Propriétaires', 'sailingloc-page-accueil' ); ?></p>
				<?php if ( '' !== $owner['text'] ) : ?>
					<p class="sailingloc-accueil__owner-text"><?php echo esc_html( $owner['text'] ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $owner['propose'] || '' !== $owner['estimate'] ) : ?>
					<div class="sailingloc-accueil__owner-actions">
						<?php if ( '' !== $owner['propose'] ) : ?>
							<?php
							// Opquast 143 : lien vers l'espace réservé aux propriétaires (« connexion requise »).
							$propose_note = method_exists( 'Sailingloc_Entete_Pied_View', 'access_note' ) ? Sailingloc_Entete_Pied_View::access_note( $owner['propose'] ) : '';
							?>
							<a class="sailingloc-accueil__button" href="<?php echo esc_url( $owner['propose'] ); ?>">
								<?php esc_html_e( 'Proposer mon bateau', 'sailingloc-page-accueil' ); ?>
								<?php if ( '' !== $propose_note ) : ?>
									<?php echo Sailingloc_Page_Accueil::icon( 'lock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
									<span class="sailingloc-accueil__acces"><?php echo esc_html( '(' . $propose_note . ')' ); ?></span>
								<?php endif; ?>
							</a>
						<?php endif; ?>
						<?php if ( '' !== $owner['estimate'] ) : ?>
							<a class="sailingloc-accueil__button sailingloc-accueil__button--secondary" href="<?php echo esc_url( $owner['estimate'] ); ?>"><?php esc_html_e( 'Estimer mes revenus', 'sailingloc-page-accueil' ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php /* Zone 9 : avis des membres. */ ?>
	<?php if ( $reviews['items'] ) : ?>
		<section class="sailingloc-accueil__section sailingloc-accueil__reviews" aria-labelledby="sailingloc-accueil-avis-titre" data-carousel>
			<div class="sailingloc-accueil__section-head">
				<h2 id="sailingloc-accueil-avis-titre" class="sailingloc-accueil__section-title"><?php esc_html_e( 'Ils ont largué les amarres', 'sailingloc-page-accueil' ); ?></h2>
				<?php if ( $reviews['count'] > 0 ) : ?>
					<p class="sailingloc-accueil__reviews-summary">
						<?php echo call_user_func( $icon, 'star', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
						<span class="sailingloc-accueil__sr"><?php esc_html_e( 'Note moyenne :', 'sailingloc-page-accueil' ); ?> <?php echo esc_html( sprintf( $rating_format, number_format_i18n( $reviews['average'], 1 ) ) ); ?>,</span>
						<strong aria-hidden="true"><?php echo esc_html( number_format_i18n( $reviews['average'], 1 ) ); ?>/5</strong>
						<span aria-hidden="true">·</span>
						<?php
						/* translators: %s: nombre d'avis. */
						echo esc_html( sprintf( _n( '%s avis', '%s avis', $reviews['count'], 'sailingloc-page-accueil' ), number_format_i18n( $reviews['count'] ) ) );
						?>
					</p>
				<?php endif; ?>
				<?php /* « Tous les avis » et flèches groupés à droite de l'en-tête (passent ensemble à la ligne). */ ?>
				<div class="sailingloc-accueil__section-tools">
					<?php if ( '' !== $reviews['url'] ) : ?>
						<a class="sailingloc-accueil__section-link" href="<?php echo esc_url( $reviews['url'] ); ?>">
							<?php esc_html_e( 'Tous les avis', 'sailingloc-page-accueil' ); ?>
							<?php echo call_user_func( $icon, 'arrow-right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
						</a>
					<?php endif; ?>
					<?php /* Flèches, comme les bateaux à la une : affichées par le script quand les avis débordent. */ ?>
					<div class="sailingloc-accueil__carousel-nav" data-carousel-nav hidden>
						<button type="button" class="sailingloc-accueil__round" aria-controls="sailingloc-accueil-avis" data-carousel-prev>
							<?php echo call_user_func( $icon, 'chevron-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
							<span class="sailingloc-accueil__sr"><?php esc_html_e( 'Avis précédents', 'sailingloc-page-accueil' ); ?></span>
						</button>
						<button type="button" class="sailingloc-accueil__round" aria-controls="sailingloc-accueil-avis" data-carousel-next>
							<?php echo call_user_func( $icon, 'chevron-right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
							<span class="sailingloc-accueil__sr"><?php esc_html_e( 'Avis suivants', 'sailingloc-page-accueil' ); ?></span>
						</button>
					</div>
				</div>
			</div>
			<?php // Les avis ne contiennent pas de lien : la liste reçoit le focus pour défiler au clavier quand elle déborde. ?>
			<ul class="sailingloc-accueil__track sailingloc-accueil__reviews-list" id="sailingloc-accueil-avis" aria-labelledby="sailingloc-accueil-avis-titre" tabindex="0" data-carousel-track>
				<?php foreach ( $reviews['items'] as $review ) : ?>
					<li class="sailingloc-accueil__track-item">
						<figure class="sailingloc-accueil__review">
							<figcaption class="sailingloc-accueil__review-head">
								<span class="sailingloc-accueil__review-avatar" aria-hidden="true"><?php echo esc_html( $review['initials'] ); ?></span>
								<span class="sailingloc-accueil__review-who">
									<span class="sailingloc-accueil__review-name"><?php echo esc_html( $review['name'] ); ?></span>
									<span class="sailingloc-accueil__review-meta"><?php echo esc_html( $review['boat'] . ' · ' . $review['date'] ); ?></span>
								</span>
								<span class="sailingloc-accueil__review-rating">
									<?php echo call_user_func( $icon, 'star', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
									<span class="sailingloc-accueil__sr"><?php esc_html_e( 'Note :', 'sailingloc-page-accueil' ); ?> <?php echo esc_html( sprintf( $rating_format, number_format_i18n( $review['rating'] ) ) ); ?></span>
									<span aria-hidden="true"><?php echo esc_html( number_format_i18n( $review['rating'] ) ); ?>/5</span>
								</span>
							</figcaption>
							<blockquote class="sailingloc-accueil__review-text">
								<p><?php echo esc_html( $review['text'] ); ?></p>
							</blockquote>
							<?php if ( $review['verified'] ) : ?>
								<p class="sailingloc-accueil__review-verified">
									<?php echo call_user_func( $icon, 'check', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
									<?php esc_html_e( 'Avis vérifié : laissé après une location', 'sailingloc-page-accueil' ); ?>
								</p>
							<?php endif; ?>
						</figure>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="sailingloc-accueil__dots" data-carousel-dots aria-hidden="true" hidden></div>
		</section>
	<?php endif; ?>

	<?php /* Zone 10 : newsletter (formulaire HubSpot de la page Newsletter). */ ?>
	<?php if ( '' !== $newsletter['url'] ) : ?>
		<section class="sailingloc-accueil__newsletter" aria-labelledby="sailingloc-accueil-newsletter-titre">
			<h2 id="sailingloc-accueil-newsletter-titre" class="sailingloc-accueil__newsletter-title"><?php echo esc_html( $newsletter['title'] ? $newsletter['title'] : __( 'Newsletter', 'sailingloc-page-accueil' ) ); ?></h2>

			<div class="sailingloc-accueil__newsletter-form">
				<?php if ( $newsletter['form'] ) : ?>
					<?php echo Sailingloc_Page_Accueil_Newsletter::markup( $newsletter['form'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Conteneur HubSpot aux attributs échappés. ?>
					<noscript>
						<a class="sailingloc-accueil__button" href="<?php echo esc_url( $newsletter['url'] ); ?>"><?php esc_html_e( 'S\'inscrire sur la page Newsletter', 'sailingloc-page-accueil' ); ?></a>
					</noscript>
				<?php else : ?>
					<a class="sailingloc-accueil__button" href="<?php echo esc_url( $newsletter['url'] ); ?>">
						<?php echo call_user_func( $icon, 'mail', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
						<?php esc_html_e( 'S\'inscrire à la newsletter', 'sailingloc-page-accueil' ); ?>
					</a>
				<?php endif; ?>
			</div>

			<?php if ( '' !== $newsletter['text'] || '' !== $newsletter['privacy_url'] ) : ?>
				<p class="sailingloc-accueil__newsletter-text">
					<?php echo esc_html( $newsletter['text'] ); ?>
					<?php if ( '' !== $newsletter['privacy_url'] ) : ?>
						<a href="<?php echo esc_url( $newsletter['privacy_url'] ); ?>"><?php esc_html_e( 'Données personnelles', 'sailingloc-page-accueil' ); ?></a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</section>
	<?php endif; ?>

</div>
