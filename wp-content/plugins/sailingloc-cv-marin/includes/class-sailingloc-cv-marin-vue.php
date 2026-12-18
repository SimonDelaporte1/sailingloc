<?php
/**
 * Affichage : formulaire du CV Marin (compte, page dédiée, validation de commande) et fiche en
 * lecture (propriétaire, administration, locataire).
 *
 * @package Sailingloc_Cv_Marin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Affichage.
 */
final class Sailingloc_Cv_Marin_Vue {

	/** Message de réassurance (tunnel de réservation, rappels). */
	public static function reassurance() {
		return __( 'Votre CV Marin aide le propriétaire à valider votre demande sereinement. Si vous n\'avez pas encore tout renseigné, le propriétaire prendra directement contact avec vous pour échanger sur votre expérience.', 'sailingloc-cv-marin' );
	}

	/**
	 * Formulaire.
	 *
	 * @param array $args « context » (compte, page, commande), « prefix » (identifiants), « cv »
	 *                    (valeurs affichées), « errors », « action » (adresse d'envoi), « hidden »
	 *                    (champs cachés), « nonce » (action et nom du champ), « submit » (libellé).
	 * @return string
	 */
	public static function form( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'context' => 'compte',
				'prefix'  => 'sailingloc-cv-marin',
				'cv'      => Sailingloc_Cv_Marin_Donnees::vide(),
				'errors'  => array(),
				'action'  => '',
				'hidden'  => array(),
				'nonce'   => null,
				'submit'  => __( 'Enregistrer mon CV Marin', 'sailingloc-cv-marin' ),
			)
		);

		$args['cv']               = array_merge( Sailingloc_Cv_Marin_Donnees::vide(), (array) $args['cv'] );
		$args['errors']           = array_map( array( __CLASS__, 'typo' ), (array) $args['errors'] );
		$args['config']           = self::config( $args['context'] );
		$args['config']['prefix'] = $args['prefix'];

		return Sailingloc_Cv_Marin::view( 'formulaire', $args );
	}

	/**
	 * Réglages du script du formulaire : messages (les mêmes que le serveur) et limites.
	 *
	 * @param string $context Contexte.
	 * @return array
	 */
	public static function config( $context ) {
		return array(
			'context'   => $context,
			'namespace' => 'sailingloc-cv-marin',
			'today'     => current_datetime()->format( 'Y-m-d' ),
			'dateMin'   => Sailingloc_Cv_Marin_Donnees::DATE_MIN,
			'limits'    => array(
				'sorties'      => Sailingloc_Cv_Marin_Donnees::SORTIES_MAX,
				'milles'       => Sailingloc_Cv_Marin_Donnees::MILLES_MAX,
				'longueurMin'  => Sailingloc_Cv_Marin_Donnees::LONGUEUR_MIN,
				'longueurMax'  => Sailingloc_Cv_Marin_Donnees::LONGUEUR_MAX,
				'numero'       => Sailingloc_Cv_Marin_Donnees::NUMERO_MAX,
				'chef'         => Sailingloc_Cv_Marin_Donnees::CHEF_MAX,
				'zones'        => Sailingloc_Cv_Marin_Donnees::ZONES_MAX,
				'zoneMin'      => Sailingloc_Cv_Marin_Donnees::ZONE_MIN,
				'zoneMax'      => Sailingloc_Cv_Marin_Donnees::ZONE_MAX,
				'bio'          => Sailingloc_Cv_Marin_Donnees::BIO_MAX,
			),
			'messages'  => array_map(
				array( __CLASS__, 'typo' ),
				array_merge(
					Sailingloc_Cv_Marin_Donnees::messages(),
					array(
						/* translators: %d: nombre d'erreurs (2 ou plus). */
						'resume'      => __( 'Votre CV Marin contient %d erreurs :', 'sailingloc-cv-marin' ),
						'resume1'     => __( 'Votre CV Marin contient 1 erreur :', 'sailingloc-cv-marin' ),
						/* translators: 1: nombre de caractères saisis, 2: maximum. */
						'compteur'    => __( '%1$s caractères sur %2$s', 'sailingloc-cv-marin' ),
						'commande'    => __( 'Corrigez votre CV Marin avant d\'envoyer votre demande, ou effacez les réponses en erreur.', 'sailingloc-cv-marin' ),
						'pret'        => __( 'Vos réponses seront jointes à votre demande de réservation.', 'sailingloc-cv-marin' ),
						'zoneAjout'   => __( 'Zone ajoutée :', 'sailingloc-cv-marin' ),
						'zoneRetrait' => __( 'Zone retirée :', 'sailingloc-cv-marin' ),
					)
				)
			),
		);
	}

	/**
	 * Espace insécable avant « : ; ? ! » (typographie française : la ponctuation ne passe pas seule
	 * à la ligne).
	 *
	 * @param string $text Texte.
	 * @return string
	 */
	public static function typo( $text ) {
		return (string) preg_replace( '/ ([:;?!])/u', "\u{00A0}$1", (string) $text );
	}

	/**
	 * Lignes de la fiche d'un CV, dans l'ordre d'affichage.
	 *
	 * @param array $cv CV (normalisé).
	 * @return array « niveau » (libellé), « niveau_cle », « chef » (texte), « chef_details »,
	 *               « permis » (libellés), « bateaux » (libellés), « longueur », « experience »
	 *               (textes), « zones », « bio », « verifie » (bool), « maj » (date lisible).
	 */
	public static function rows( $cv ) {
		$cv       = array_merge( Sailingloc_Cv_Marin_Donnees::vide(), (array) $cv );
		$niveaux  = Sailingloc_Cv_Marin_Donnees::niveaux();
		$permis   = Sailingloc_Cv_Marin_Donnees::permis();
		$bateaux  = Sailingloc_Cv_Marin_Donnees::bateaux();
		$licences = array();

		foreach ( $cv['permis'] as $key ) {
			if ( ! isset( $permis[ $key ] ) ) {
				continue;
			}

			$label = $permis[ $key ];

			if ( 'cotier' === $key && ( '' !== $cv['cotier_numero'] || '' !== $cv['cotier_date'] ) ) {
				$details = array();

				if ( '' !== $cv['cotier_numero'] ) {
					/* translators: %s: numéro du permis. */
					$details[] = sprintf( __( 'n° %s', 'sailingloc-cv-marin' ), $cv['cotier_numero'] );
				}

				if ( '' !== $cv['cotier_date'] ) {
					/* translators: %s: date d'obtention. */
					$details[] = sprintf( __( 'obtenu le %s', 'sailingloc-cv-marin' ), self::date( $cv['cotier_date'] ) );
				}

				$label .= ' (' . implode( ', ', $details ) . ')';
			}

			$licences[] = $label;
		}

		$experience = array();

		if ( '' !== $cv['sorties'] && null !== $cv['sorties'] ) {
			/* translators: %s: nombre de sorties. */
			$experience[] = sprintf( _n( 'environ %s sortie', 'environ %s sorties', max( 1, (int) $cv['sorties'] ), 'sailingloc-cv-marin' ), number_format_i18n( (int) $cv['sorties'] ) );
		}

		if ( '' !== $cv['milles'] && null !== $cv['milles'] ) {
			/* translators: %s: nombre de milles. */
			$experience[] = sprintf( _n( 'environ %s mille parcouru', 'environ %s milles parcourus', max( 1, (int) $cv['milles'] ), 'sailingloc-cv-marin' ), number_format_i18n( (int) $cv['milles'] ) );
		}

		$chef = '';

		if ( 'oui' === $cv['chef'] ) {
			$chef = __( 'Chef de bord : oui', 'sailingloc-cv-marin' );
		} elseif ( 'non' === $cv['chef'] ) {
			$chef = __( 'Chef de bord : non', 'sailingloc-cv-marin' );
		}

		return array(
			'niveau'       => isset( $niveaux[ $cv['niveau'] ] ) ? $niveaux[ $cv['niveau'] ][0] : '',
			'niveau_cle'   => isset( $niveaux[ $cv['niveau'] ] ) ? $cv['niveau'] : '',
			'chef'         => $chef,
			'chef_cle'     => in_array( $cv['chef'], array( 'oui', 'non' ), true ) ? $cv['chef'] : '',
			'chef_details' => 'oui' === $cv['chef'] ? (string) $cv['chef_details'] : '',
			'permis'       => $licences,
			'bateaux'      => array_values( array_intersect_key( $bateaux, array_flip( $cv['bateaux'] ) ) ),
			/* translators: %s: longueur en mètres. */
			'longueur'     => '' !== $cv['longueur'] && null !== $cv['longueur'] ? sprintf( __( '%s m', 'sailingloc-cv-marin' ), number_format_i18n( (float) $cv['longueur'], floor( (float) $cv['longueur'] ) == (float) $cv['longueur'] ? 0 : 1 ) ) : '', // phpcs:ignore Universal.Operators.StrictComparisons -- Comparaison de nombres décimaux.
			'experience'   => $experience,
			'zones'        => $cv['zones'],
			'bio'          => (string) $cv['bio'],
			'verifie'      => Sailingloc_Cv_Marin_Donnees::VERIFIE === $cv['statut'],
			'maj'          => self::datetime( $cv['maj'] ),
		);
	}

	/**
	 * Date lisible (« 12 mai 2019 »).
	 *
	 * @param string $date AAAA-MM-JJ.
	 * @return string
	 */
	public static function date( $date ) {
		$value = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $date, wp_timezone() );

		return $value ? wp_date( 'j F Y', $value->getTimestamp() ) : '';
	}

	/**
	 * Date d'une mise à jour (« 18 décembre 2026 »).
	 *
	 * @param string $atom Date ISO 8601.
	 * @return string
	 */
	public static function datetime( $atom ) {
		$time = '' !== (string) $atom ? strtotime( (string) $atom ) : false;

		return $time ? wp_date( 'j F Y', $time ) : '';
	}

	/**
	 * Fiche d'un CV en lecture.
	 *
	 * @param array|null $cv   CV (null : aucun).
	 * @param array      $args « context » (proprietaire, admin, locataire), « heading » (niveau du
	 *                         titre, 0 : sans titre), « title », « contact » (« email », « phone »,
	 *                         « subject »), « edit_url ».
	 * @return string
	 */
	public static function fiche( $cv, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'context'  => 'proprietaire',
				'heading'  => 4,
				'title'    => __( 'CV Marin du locataire', 'sailingloc-cv-marin' ),
				'contact'  => array(),
				'edit_url' => '',
			)
		);

		$args['state']   = Sailingloc_Cv_Marin_Donnees::state( $cv );
		$args['missing'] = Sailingloc_Cv_Marin_Donnees::missing( $cv );
		$args['rows']    = self::rows( $cv ? $cv : array() );

		return Sailingloc_Cv_Marin::view( 'fiche', $args );
	}

	/**
	 * Icône au trait (charte : trait 1,75px, extrémités arrondies, couleur du texte).
	 *
	 * @param string $name Nom.
	 * @param int    $size Taille.
	 * @return string
	 */
	public static function icon( $name, $size = 20 ) {
		$paths = array(
			'anchor' => '<circle cx="12" cy="5" r="2"/><path d="M12 7v14M5 12H3a9 9 0 0 0 18 0h-2M8 11h8"/>',
			'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
			'phone'  => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
			'check'  => '<path d="m5 12 5 5L20 7"/>',
			'info'   => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
			'chevron' => '<path d="m6 9 6 6 6-6"/>',
		);

		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}

		return '<svg class="sailingloc-cv-marin__icone" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}
}
