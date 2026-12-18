<?php
/**
 * Formulaire du CV Marin (compte, page dédiée, validation de la commande).
 *
 * Fonctionne sans JavaScript sur le compte et la page dédiée (le serveur vérifie tout) ; le script
 * vérifie les champs pendant la saisie avec les mêmes messages, masque les précisions sans objet
 * (numéro du permis côtier, expérience de chef de bord), propose des zones et compte les caractères.
 *
 * @package Sailingloc_Cv_Marin
 *
 * @var array $data « context », « prefix », « cv », « errors », « action », « hidden », « nonce »,
 *                  « submit », « config ».
 */

defined( 'ABSPATH' ) || exit;

$sailingloc_p      = $data['prefix'];
$sailingloc_cv     = $data['cv'];
$sailingloc_errors = (array) $data['errors'];
$sailingloc_field  = Sailingloc_Cv_Marin::FIELD;
$sailingloc_server = 'commande' !== $data['context'];

$sailingloc_name = static function ( $key ) use ( $sailingloc_field ) {
	return $sailingloc_field . '[' . $key . ']';
};

$sailingloc_id = static function ( $key ) use ( $sailingloc_p ) {
	return $sailingloc_p . '-' . $key;
};

// Aide et erreur liées au champ (ou au groupe).
$sailingloc_describedby = static function ( $key, $hint ) use ( $sailingloc_id, $sailingloc_errors ) {
	$ids = array();

	if ( $hint ) {
		$ids[] = $sailingloc_id( $key . '-aide' );
	}

	if ( isset( $sailingloc_errors[ $key ] ) ) {
		$ids[] = $sailingloc_id( $key . '-erreur' );
	}

	return $ids ? ' aria-describedby="' . esc_attr( implode( ' ', $ids ) ) . '"' : '';
};

$sailingloc_invalid = static function ( $key ) use ( $sailingloc_errors ) {
	return isset( $sailingloc_errors[ $key ] ) ? ' aria-invalid="true"' : '';
};

$sailingloc_error = static function ( $key ) use ( $sailingloc_id, $sailingloc_errors ) {
	$message = isset( $sailingloc_errors[ $key ] ) ? $sailingloc_errors[ $key ] : '';

	printf(
		'<p id="%1$s" class="sailingloc-cv-marin__erreur" data-erreur="%2$s"%3$s>%4$s</p>',
		esc_attr( $sailingloc_id( $key . '-erreur' ) ),
		esc_attr( $key ),
		'' === $message ? ' hidden' : '',
		esc_html( $message )
	);
};

$sailingloc_required = '<span class="sailingloc-cv-marin__requis" aria-hidden="true">*</span><span class="screen-reader-text">' . esc_html__( '(obligatoire)', 'sailingloc-cv-marin' ) . '</span>';

// Ancres du récapitulatif des erreurs : premier champ de chaque groupe.
$sailingloc_anchors = array(
	'niveau'        => $sailingloc_id( 'niveau-' . array_key_first( Sailingloc_Cv_Marin_Donnees::niveaux() ) ),
	'permis'        => $sailingloc_id( 'permis-' . array_key_first( Sailingloc_Cv_Marin_Donnees::permis() ) ),
	'cotier_numero' => $sailingloc_id( 'cotier_numero' ),
	'cotier_date'   => $sailingloc_id( 'cotier_date' ),
	'bateaux'       => $sailingloc_id( 'bateaux-' . array_key_first( Sailingloc_Cv_Marin_Donnees::bateaux() ) ),
	'sorties'       => $sailingloc_id( 'sorties' ),
	'milles'        => $sailingloc_id( 'milles' ),
	'longueur'      => $sailingloc_id( 'longueur' ),
	'chef'          => $sailingloc_id( 'chef-oui' ),
	'chef_details'  => $sailingloc_id( 'chef_details' ),
	'zones'         => $sailingloc_id( 'zones' ),
	'bio'           => $sailingloc_id( 'bio' ),
);
$sailingloc_listed  = array_intersect_key( $sailingloc_anchors, $sailingloc_errors );

$sailingloc_number = static function ( $value ) {
	return '' === $value || null === $value ? '' : (string) $value;
};

$sailingloc_longueur = '' === $sailingloc_cv['longueur'] || null === $sailingloc_cv['longueur'] ? '' : str_replace( '.', ',', (string) $sailingloc_cv['longueur'] );
$sailingloc_cotier   = in_array( 'cotier', (array) $sailingloc_cv['permis'], true );
$sailingloc_zones    = implode( ', ', (array) $sailingloc_cv['zones'] );
?>
<form class="sailingloc-cv-marin__formulaire sailingloc-cv-marin__formulaire--<?php echo esc_attr( $data['context'] ); ?>" method="post" action="<?php echo esc_url( $data['action'] ); ?>" novalidate data-config="<?php echo esc_attr( wp_json_encode( $data['config'] ) ); ?>" aria-label="<?php esc_attr_e( 'CV Marin', 'sailingloc-cv-marin' ); ?>">

	<?php // Erreurs renvoyées par le serveur : le résumé reçoit le focus (ancre du formulaire, ou script). ?>
	<div id="<?php echo esc_attr( $sailingloc_p . '-resume' ); ?>" class="sailingloc-cv-marin__resume" role="alert" tabindex="-1" data-resume<?php echo $sailingloc_listed ? ' data-focus' : ' hidden'; ?>>
		<div>
			<p data-resume-titre>
				<?php
				echo esc_html(
					1 === count( $sailingloc_listed )
						? $data['config']['messages']['resume1']
						: sprintf( $data['config']['messages']['resume'], count( $sailingloc_listed ) )
				);
				?>
			</p>
			<ul data-resume-liste>
				<?php foreach ( $sailingloc_listed as $sailingloc_key => $sailingloc_anchor ) : ?>
					<li><a href="#<?php echo esc_attr( $sailingloc_anchor ); ?>"><?php echo esc_html( $sailingloc_errors[ $sailingloc_key ] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>

	<p class="sailingloc-cv-marin__legende"><?php echo wp_kses( __( 'Seul le niveau d\'expérience (<span aria-hidden="true">*</span>) est obligatoire. Complétez le reste autant que possible : chaque information rassure le propriétaire.', 'sailingloc-cv-marin' ), array( 'span' => array( 'aria-hidden' => true ) ) ); ?></p>

	<?php if ( $data['nonce'] ) : ?>
		<?php wp_nonce_field( $data['nonce'][0], $data['nonce'][1] ); ?>
	<?php endif; ?>
	<?php foreach ( (array) $data['hidden'] as $sailingloc_hidden => $sailingloc_value ) : ?>
		<input type="hidden" name="<?php echo esc_attr( $sailingloc_hidden ); ?>" value="<?php echo esc_attr( $sailingloc_value ); ?>">
	<?php endforeach; ?>

	<?php /* Niveau d'expérience. */ ?>
	<fieldset class="sailingloc-cv-marin__groupe" data-champ="niveau"<?php echo $sailingloc_describedby( 'niveau', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribut échappé. ?>>
		<legend class="sailingloc-cv-marin__question"><?php esc_html_e( 'Niveau d\'expérience', 'sailingloc-cv-marin' ); ?> <?php echo $sailingloc_required; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Balisage fixe. ?></legend>
		<?php $sailingloc_error( 'niveau' ); ?>
		<div class="sailingloc-cv-marin__choix sailingloc-cv-marin__choix--cartes">
			<?php foreach ( Sailingloc_Cv_Marin_Donnees::niveaux() as $sailingloc_key => $sailingloc_niveau ) : ?>
				<div class="sailingloc-cv-marin__option">
					<input type="radio" id="<?php echo esc_attr( $sailingloc_id( 'niveau-' . $sailingloc_key ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'niveau' ) ); ?>" value="<?php echo esc_attr( $sailingloc_key ); ?>" aria-describedby="<?php echo esc_attr( $sailingloc_id( 'niveau-' . $sailingloc_key . '-aide' ) ); ?>"<?php checked( $sailingloc_cv['niveau'], $sailingloc_key ); ?><?php echo $sailingloc_server ? ' required' : ''; ?><?php echo $sailingloc_invalid( 'niveau' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribut fixe. ?>>
					<label for="<?php echo esc_attr( $sailingloc_id( 'niveau-' . $sailingloc_key ) ); ?>"><?php echo esc_html( $sailingloc_niveau[0] ); ?></label>
					<span id="<?php echo esc_attr( $sailingloc_id( 'niveau-' . $sailingloc_key . '-aide' ) ); ?>" class="sailingloc-cv-marin__option-aide"><?php echo esc_html( $sailingloc_niveau[1] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</fieldset>

	<?php /* Permis et certifications. */ ?>
	<fieldset class="sailingloc-cv-marin__groupe" data-champ="permis"<?php echo $sailingloc_describedby( 'permis', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribut échappé. ?>>
		<legend class="sailingloc-cv-marin__question"><?php esc_html_e( 'Permis et certifications détenus', 'sailingloc-cv-marin' ); ?></legend>
		<p id="<?php echo esc_attr( $sailingloc_id( 'permis-aide' ) ); ?>" class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Cochez tout ce que vous détenez. En France, aucun permis n\'est obligatoire pour louer un voilier : votre expérience compte autant.', 'sailingloc-cv-marin' ); ?></p>
		<?php $sailingloc_error( 'permis' ); ?>
		<div class="sailingloc-cv-marin__choix">
			<?php foreach ( Sailingloc_Cv_Marin_Donnees::permis() as $sailingloc_key => $sailingloc_label ) : ?>
				<div class="sailingloc-cv-marin__option">
					<input type="checkbox" id="<?php echo esc_attr( $sailingloc_id( 'permis-' . $sailingloc_key ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'permis' ) ); ?>[]" value="<?php echo esc_attr( $sailingloc_key ); ?>"<?php checked( in_array( $sailingloc_key, (array) $sailingloc_cv['permis'], true ) ); ?><?php echo $sailingloc_invalid( 'permis' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribut fixe. ?>>
					<label for="<?php echo esc_attr( $sailingloc_id( 'permis-' . $sailingloc_key ) ); ?>"><?php echo esc_html( $sailingloc_label ); ?></label>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="sailingloc-cv-marin__precisions" data-si="cotier" data-ouvert="<?php echo $sailingloc_cotier ? '1' : '0'; ?>">
			<p class="sailingloc-cv-marin__precisions-titre"><?php esc_html_e( 'Votre permis côtier (facultatif)', 'sailingloc-cv-marin' ); ?></p>
			<div class="sailingloc-cv-marin__ligne">
				<div class="sailingloc-cv-marin__champ" data-champ="cotier_numero">
					<label for="<?php echo esc_attr( $sailingloc_id( 'cotier_numero' ) ); ?>"><?php esc_html_e( 'Numéro du permis', 'sailingloc-cv-marin' ); ?></label>
					<input type="text" id="<?php echo esc_attr( $sailingloc_id( 'cotier_numero' ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'cotier_numero' ) ); ?>" value="<?php echo esc_attr( $sailingloc_cv['cotier_numero'] ); ?>" maxlength="<?php echo (int) Sailingloc_Cv_Marin_Donnees::NUMERO_MAX; ?>" autocomplete="off" spellcheck="false"<?php echo $sailingloc_describedby( 'cotier_numero', true ) . $sailingloc_invalid( 'cotier_numero' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs échappés. ?>>
					<p id="<?php echo esc_attr( $sailingloc_id( 'cotier_numero-aide' ) ); ?>" class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Tel qu\'il figure sur votre carte de permis.', 'sailingloc-cv-marin' ); ?></p>
					<?php $sailingloc_error( 'cotier_numero' ); ?>
				</div>
				<div class="sailingloc-cv-marin__champ" data-champ="cotier_date">
					<label for="<?php echo esc_attr( $sailingloc_id( 'cotier_date' ) ); ?>"><?php esc_html_e( 'Date d\'obtention', 'sailingloc-cv-marin' ); ?></label>
					<input type="date" id="<?php echo esc_attr( $sailingloc_id( 'cotier_date' ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'cotier_date' ) ); ?>" value="<?php echo esc_attr( $sailingloc_cv['cotier_date'] ); ?>" min="<?php echo esc_attr( Sailingloc_Cv_Marin_Donnees::DATE_MIN ); ?>" max="<?php echo esc_attr( $data['config']['today'] ); ?>"<?php echo $sailingloc_describedby( 'cotier_date', true ) . $sailingloc_invalid( 'cotier_date' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs échappés. ?>>
					<p id="<?php echo esc_attr( $sailingloc_id( 'cotier_date-aide' ) ); ?>" class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Format jj/mm/aaaa.', 'sailingloc-cv-marin' ); ?></p>
					<?php $sailingloc_error( 'cotier_date' ); ?>
				</div>
			</div>
		</div>
	</fieldset>

	<?php /* Types de bateaux. */ ?>
	<fieldset class="sailingloc-cv-marin__groupe" data-champ="bateaux"<?php echo $sailingloc_describedby( 'bateaux', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribut échappé. ?>>
		<legend class="sailingloc-cv-marin__question"><?php esc_html_e( 'Types de bateaux déjà pilotés', 'sailingloc-cv-marin' ); ?></legend>
		<p id="<?php echo esc_attr( $sailingloc_id( 'bateaux-aide' ) ); ?>" class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Cochez les bateaux que vous avez menés vous-même, à la barre ou aux commandes.', 'sailingloc-cv-marin' ); ?></p>
		<?php $sailingloc_error( 'bateaux' ); ?>
		<div class="sailingloc-cv-marin__choix sailingloc-cv-marin__choix--deux">
			<?php foreach ( Sailingloc_Cv_Marin_Donnees::bateaux() as $sailingloc_key => $sailingloc_label ) : ?>
				<div class="sailingloc-cv-marin__option">
					<input type="checkbox" id="<?php echo esc_attr( $sailingloc_id( 'bateaux-' . $sailingloc_key ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'bateaux' ) ); ?>[]" value="<?php echo esc_attr( $sailingloc_key ); ?>"<?php checked( in_array( $sailingloc_key, (array) $sailingloc_cv['bateaux'], true ) ); ?><?php echo $sailingloc_invalid( 'bateaux' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribut fixe. ?>>
					<label for="<?php echo esc_attr( $sailingloc_id( 'bateaux-' . $sailingloc_key ) ); ?>"><?php echo esc_html( $sailingloc_label ); ?></label>
				</div>
			<?php endforeach; ?>
		</div>
	</fieldset>

	<?php /* Expérience chiffrée. */ ?>
	<fieldset class="sailingloc-cv-marin__groupe">
		<legend class="sailingloc-cv-marin__question"><?php esc_html_e( 'Votre expérience en chiffres', 'sailingloc-cv-marin' ); ?></legend>
		<div class="sailingloc-cv-marin__ligne sailingloc-cv-marin__ligne--trois">
			<div class="sailingloc-cv-marin__champ" data-champ="sorties">
				<label for="<?php echo esc_attr( $sailingloc_id( 'sorties' ) ); ?>"><?php esc_html_e( 'Nombre de sorties (environ)', 'sailingloc-cv-marin' ); ?></label>
				<input type="text" inputmode="numeric" id="<?php echo esc_attr( $sailingloc_id( 'sorties' ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'sorties' ) ); ?>" value="<?php echo esc_attr( $sailingloc_number( $sailingloc_cv['sorties'] ) ); ?>" maxlength="9" autocomplete="off"<?php echo $sailingloc_describedby( 'sorties', true ) . $sailingloc_invalid( 'sorties' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs échappés. ?>>
				<p id="<?php echo esc_attr( $sailingloc_id( 'sorties-aide' ) ); ?>" class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Par exemple 40.', 'sailingloc-cv-marin' ); ?></p>
				<?php $sailingloc_error( 'sorties' ); ?>
			</div>
			<div class="sailingloc-cv-marin__champ" data-champ="milles">
				<label for="<?php echo esc_attr( $sailingloc_id( 'milles' ) ); ?>"><?php esc_html_e( 'Milles parcourus (environ)', 'sailingloc-cv-marin' ); ?></label>
				<input type="text" inputmode="numeric" id="<?php echo esc_attr( $sailingloc_id( 'milles' ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'milles' ) ); ?>" value="<?php echo esc_attr( $sailingloc_number( $sailingloc_cv['milles'] ) ); ?>" maxlength="9" autocomplete="off"<?php echo $sailingloc_describedby( 'milles', true ) . $sailingloc_invalid( 'milles' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs échappés. ?>>
				<p id="<?php echo esc_attr( $sailingloc_id( 'milles-aide' ) ); ?>" class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Si vous les comptez, par exemple 1 500.', 'sailingloc-cv-marin' ); ?></p>
				<?php $sailingloc_error( 'milles' ); ?>
			</div>
			<div class="sailingloc-cv-marin__champ" data-champ="longueur">
				<label for="<?php echo esc_attr( $sailingloc_id( 'longueur' ) ); ?>"><?php esc_html_e( 'Plus grand bateau manœuvré (mètres)', 'sailingloc-cv-marin' ); ?></label>
				<input type="text" inputmode="decimal" id="<?php echo esc_attr( $sailingloc_id( 'longueur' ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'longueur' ) ); ?>" value="<?php echo esc_attr( $sailingloc_longueur ); ?>" maxlength="6" autocomplete="off"<?php echo $sailingloc_describedby( 'longueur', true ) . $sailingloc_invalid( 'longueur' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs échappés. ?>>
				<p id="<?php echo esc_attr( $sailingloc_id( 'longueur-aide' ) ); ?>" class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Longueur hors tout, par exemple 9,5.', 'sailingloc-cv-marin' ); ?></p>
				<?php $sailingloc_error( 'longueur' ); ?>
			</div>
		</div>
	</fieldset>

	<?php /* Chef de bord. */ ?>
	<fieldset class="sailingloc-cv-marin__groupe" data-champ="chef"<?php echo $sailingloc_describedby( 'chef', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribut échappé. ?>>
		<legend class="sailingloc-cv-marin__question"><?php esc_html_e( 'Avez-vous déjà été chef de bord ?', 'sailingloc-cv-marin' ); ?></legend>
		<p id="<?php echo esc_attr( $sailingloc_id( 'chef-aide' ) ); ?>" class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Responsable du bateau, de la navigation et de l\'équipage pendant une sortie.', 'sailingloc-cv-marin' ); ?></p>
		<?php $sailingloc_error( 'chef' ); ?>
		<div class="sailingloc-cv-marin__choix sailingloc-cv-marin__choix--ligne">
			<?php foreach ( array( 'oui' => __( 'Oui', 'sailingloc-cv-marin' ), 'non' => __( 'Non', 'sailingloc-cv-marin' ) ) as $sailingloc_key => $sailingloc_label ) : ?>
				<div class="sailingloc-cv-marin__option">
					<input type="radio" id="<?php echo esc_attr( $sailingloc_id( 'chef-' . $sailingloc_key ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'chef' ) ); ?>" value="<?php echo esc_attr( $sailingloc_key ); ?>"<?php checked( $sailingloc_cv['chef'], $sailingloc_key ); ?><?php echo $sailingloc_invalid( 'chef' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribut fixe. ?>>
					<label for="<?php echo esc_attr( $sailingloc_id( 'chef-' . $sailingloc_key ) ); ?>"><?php echo esc_html( $sailingloc_label ); ?></label>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="sailingloc-cv-marin__precisions sailingloc-cv-marin__champ" data-si="chef" data-ouvert="<?php echo 'oui' === $sailingloc_cv['chef'] ? '1' : '0'; ?>" data-champ="chef_details">
			<label for="<?php echo esc_attr( $sailingloc_id( 'chef_details' ) ); ?>"><?php esc_html_e( 'Votre expérience de chef de bord (facultatif)', 'sailingloc-cv-marin' ); ?></label>
			<textarea id="<?php echo esc_attr( $sailingloc_id( 'chef_details' ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'chef_details' ) ); ?>" rows="3" maxlength="<?php echo (int) Sailingloc_Cv_Marin_Donnees::CHEF_MAX; ?>"<?php echo $sailingloc_describedby( 'chef_details', true ) . $sailingloc_invalid( 'chef_details' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs échappés. ?>><?php echo esc_textarea( $sailingloc_cv['chef_details'] ); ?></textarea>
			<p id="<?php echo esc_attr( $sailingloc_id( 'chef_details-aide' ) ); ?>" class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Par exemple : croisières d\'une semaine en Bretagne avec quatre équipiers, convoyages.', 'sailingloc-cv-marin' ); ?></p>
			<?php $sailingloc_error( 'chef_details' ); ?>
		</div>
	</fieldset>

	<?php /* Zones de navigation. */ ?>
	<div class="sailingloc-cv-marin__groupe sailingloc-cv-marin__champ" data-champ="zones">
		<label class="sailingloc-cv-marin__question" for="<?php echo esc_attr( $sailingloc_id( 'zones' ) ); ?>"><?php esc_html_e( 'Zones de navigation pratiquées', 'sailingloc-cv-marin' ); ?></label>
		<p id="<?php echo esc_attr( $sailingloc_id( 'zones-aide' ) ); ?>" class="sailingloc-cv-marin__aide">
			<?php
			/* translators: %d: nombre de zones. */
			echo esc_html( sprintf( __( 'Séparez les zones par des virgules (%d au plus), par exemple : Méditerranée, Corse.', 'sailingloc-cv-marin' ), Sailingloc_Cv_Marin_Donnees::ZONES_MAX ) );
			?>
		</p>
		<input type="text" id="<?php echo esc_attr( $sailingloc_id( 'zones' ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'zones' ) ); ?>" value="<?php echo esc_attr( $sailingloc_zones ); ?>" maxlength="800" autocomplete="off"<?php echo $sailingloc_describedby( 'zones', true ) . $sailingloc_invalid( 'zones' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs échappés. ?>>
		<?php $sailingloc_error( 'zones' ); ?>
		<div class="sailingloc-cv-marin__suggestions" role="group" aria-labelledby="<?php echo esc_attr( $sailingloc_id( 'zones-suggestions' ) ); ?>" data-suggestions hidden>
			<p id="<?php echo esc_attr( $sailingloc_id( 'zones-suggestions' ) ); ?>" class="sailingloc-cv-marin__suggestions-titre"><?php esc_html_e( 'Ajouter en un clic :', 'sailingloc-cv-marin' ); ?></p>
			<ul class="sailingloc-cv-marin-liste">
				<?php foreach ( Sailingloc_Cv_Marin_Donnees::zones_suggerees() as $sailingloc_zone ) : ?>
					<li><button type="button" class="sailingloc-cv-marin__pastille" aria-pressed="false" data-zone="<?php echo esc_attr( $sailingloc_zone ); ?>"><?php echo esc_html( $sailingloc_zone ); ?></button></li>
				<?php endforeach; ?>
			</ul>
			<span class="screen-reader-text" aria-live="polite" data-annonce></span>
		</div>
	</div>

	<?php /* Présentation. */ ?>
	<div class="sailingloc-cv-marin__groupe sailingloc-cv-marin__champ" data-champ="bio">
		<label class="sailingloc-cv-marin__question" for="<?php echo esc_attr( $sailingloc_id( 'bio' ) ); ?>"><?php esc_html_e( 'Votre bio nautique', 'sailingloc-cv-marin' ); ?></label>
		<p id="<?php echo esc_attr( $sailingloc_id( 'bio-aide' ) ); ?>" class="sailingloc-cv-marin__aide"><?php esc_html_e( 'Présentez vos habitudes de navigation : manœuvres de port, mouillages, navigation de nuit, météo, équipage habituel…', 'sailingloc-cv-marin' ); ?></p>
		<textarea id="<?php echo esc_attr( $sailingloc_id( 'bio' ) ); ?>" name="<?php echo esc_attr( $sailingloc_name( 'bio' ) ); ?>" rows="6" maxlength="<?php echo (int) Sailingloc_Cv_Marin_Donnees::BIO_MAX; ?>"<?php echo $sailingloc_describedby( 'bio', true ) . $sailingloc_invalid( 'bio' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs échappés. ?>><?php echo esc_textarea( $sailingloc_cv['bio'] ); ?></textarea>
		<p class="sailingloc-cv-marin__aide sailingloc-cv-marin__compteur" data-compteur data-max="<?php echo (int) Sailingloc_Cv_Marin_Donnees::BIO_MAX; ?>" hidden><span aria-hidden="true" data-compteur-texte></span><span class="screen-reader-text" aria-live="polite" data-compteur-annonce></span></p>
		<?php $sailingloc_error( 'bio' ); ?>
	</div>

	<?php if ( $sailingloc_server ) : ?>
		<p class="sailingloc-cv-marin__actions">
			<button type="submit" class="woocommerce-Button button sailingloc-cv-marin__enregistrer"><?php echo esc_html( $data['submit'] ); ?></button>
		</p>
	<?php else : ?>
		<p class="sailingloc-cv-marin__envoi" data-etat><?php echo esc_html( $data['config']['messages']['pret'] ); ?></p>
	<?php endif; ?>
</form>
