<?php
/**
 * CV Marin : champs, validation, enregistrement, état, droits de lecture.
 *
 * Un CV Marin est rangé dans une seule métadonnée (tableau) :
 * - méta utilisateur « _sailingloc_cv_marin » pour un locataire qui a un compte : un CV, repris
 *   pour toutes ses demandes ; le propriétaire voit toujours sa dernière version ;
 * - méta de commande « _sailingloc_cv_marin » pour une demande faite sans compte : le CV est
 *   rattaché à cette demande.
 *
 * Valeurs rangées : niveau, permis[], cotier_numero, cotier_date (AAAA-MM-JJ), bateaux[], sorties,
 * milles, longueur (mètres), chef (« oui », « non » ou vide), chef_details, zones[], bio, statut
 * (« unverified » ou « verified », réglé par l'administration), maj (date de la dernière
 * modification par le locataire). Une modification par le locataire repasse le CV à « unverified ».
 *
 * @package Sailingloc_Cv_Marin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Données du CV Marin.
 */
final class Sailingloc_Cv_Marin_Donnees {

	/** Métadonnée (utilisateur ou commande). */
	const META = '_sailingloc_cv_marin';

	/** Limites. */
	const SORTIES_MAX  = 10000;
	const MILLES_MAX   = 1000000;
	const LONGUEUR_MIN = 2;
	const LONGUEUR_MAX = 100;
	const NUMERO_MAX   = 30;
	const DATE_MIN     = '1950-01-01';
	const CHEF_MAX     = 500;
	const ZONES_MAX    = 12;
	const ZONE_MIN     = 2;
	const ZONE_MAX     = 60;
	const BIO_MAX      = 2000;

	/** Statuts de vérification. */
	const NON_VERIFIE = 'unverified';
	const VERIFIE     = 'verified';

	/** États. */
	const VIDE    = 'vide';
	const PARTIEL = 'partiel';
	const COMPLET = 'complet';

	// ------------------------------------------------------------------------------------------
	// Listes de choix.
	// ------------------------------------------------------------------------------------------

	/**
	 * Niveaux d'expérience : libellé, description.
	 *
	 * @return array[]
	 */
	public static function niveaux() {
		return array(
			'debutant'      => array( __( 'Débutant', 'sailingloc-cv-marin' ), __( 'Quelques sorties, le plus souvent accompagné.', 'sailingloc-cv-marin' ) ),
			'intermediaire' => array( __( 'Intermédiaire', 'sailingloc-cv-marin' ), __( 'Sorties à la journée en autonomie, par temps maniable.', 'sailingloc-cv-marin' ) ),
			'confirme'      => array( __( 'Confirmé', 'sailingloc-cv-marin' ), __( 'Navigation autonome, y compris par vent soutenu, manœuvres de port et mouillages maîtrisés.', 'sailingloc-cv-marin' ) ),
			'expert'        => array( __( 'Expert (chef de bord expérimenté)', 'sailingloc-cv-marin' ), __( 'Croisières de plusieurs jours comme responsable du bateau et de l\'équipage.', 'sailingloc-cv-marin' ) ),
		);
	}

	/**
	 * Permis et certifications.
	 *
	 * @return string[]
	 */
	public static function permis() {
		return array(
			'cotier'    => __( 'Permis côtier', 'sailingloc-cv-marin' ),
			'hauturier' => __( 'Extension hauturière', 'sailingloc-cv-marin' ),
			'fluvial'   => __( 'Permis eaux intérieures (fluvial)', 'sailingloc-cv-marin' ),
			'crr'       => __( 'Certificat restreint de radiotéléphoniste (CRR, radio VHF)', 'sailingloc-cv-marin' ),
			'aucun'     => __( 'Aucun permis (navigation à la voile, équipier)', 'sailingloc-cv-marin' ),
		);
	}

	/**
	 * Types de bateaux.
	 *
	 * @return string[]
	 */
	public static function bateaux() {
		return array(
			'voilier'     => __( 'Voilier monocoque', 'sailingloc-cv-marin' ),
			'catamaran'   => __( 'Catamaran', 'sailingloc-cv-marin' ),
			'semi-rigide' => __( 'Semi-rigide', 'sailingloc-cv-marin' ),
			'moteur'      => __( 'Bateau à moteur ou vedette', 'sailingloc-cv-marin' ),
		);
	}

	/**
	 * Zones proposées en suggestion (la saisie reste libre).
	 *
	 * @return string[]
	 */
	public static function zones_suggerees() {
		/**
		 * Zones de navigation proposées sous le champ « Zones de navigation pratiquées ».
		 *
		 * @param string[] $zones Zones.
		 */
		return (array) apply_filters(
			'sailingloc_cv_marin_zones_suggerees',
			array(
				__( 'Manche / Côte d\'Albâtre', 'sailingloc-cv-marin' ),
				__( 'Bretagne', 'sailingloc-cv-marin' ),
				__( 'Atlantique', 'sailingloc-cv-marin' ),
				__( 'Méditerranée', 'sailingloc-cv-marin' ),
				__( 'Corse', 'sailingloc-cv-marin' ),
				__( 'Baléares', 'sailingloc-cv-marin' ),
				__( 'Lacs et rivières', 'sailingloc-cv-marin' ),
			)
		);
	}

	/**
	 * CV vide (toutes les clés, valeurs par défaut).
	 *
	 * @return array
	 */
	public static function vide() {
		return array(
			'niveau'        => '',
			'permis'        => array(),
			'cotier_numero' => '',
			'cotier_date'   => '',
			'bateaux'       => array(),
			'sorties'       => '',
			'milles'        => '',
			'longueur'      => '',
			'chef'          => '',
			'chef_details'  => '',
			'zones'         => array(),
			'bio'           => '',
			'statut'        => self::NON_VERIFIE,
			'maj'           => '',
		);
	}

	/**
	 * Champs saisis par le locataire (sans statut ni date).
	 *
	 * @return string[]
	 */
	public static function champs() {
		return array( 'niveau', 'permis', 'cotier_numero', 'cotier_date', 'bateaux', 'sorties', 'milles', 'longueur', 'chef', 'chef_details', 'zones', 'bio' );
	}

	// ------------------------------------------------------------------------------------------
	// Validation.
	// ------------------------------------------------------------------------------------------

	/**
	 * Messages d'erreur, par règle (les mêmes dans le navigateur et sur le serveur).
	 *
	 * @return string[]
	 */
	public static function messages() {
		return array(
			'niveau_requis'   => __( 'Choisissez votre niveau d\'expérience.', 'sailingloc-cv-marin' ),
			'niveau_inconnu'  => __( 'Choisissez un niveau d\'expérience de la liste.', 'sailingloc-cv-marin' ),
			'permis_inconnu'  => __( 'Choisissez des permis et certifications de la liste.', 'sailingloc-cv-marin' ),
			'permis_aucun'    => __( '« Aucun permis » ne peut pas être coché avec un permis ou un certificat.', 'sailingloc-cv-marin' ),
			'cotier_requis'   => __( 'Cochez « Permis côtier » pour indiquer son numéro ou sa date d\'obtention.', 'sailingloc-cv-marin' ),
			/* translators: %d: nombre de caractères. */
			'cotier_numero'   => sprintf( __( 'Le numéro du permis contient au plus %d caractères : lettres, chiffres, espaces, points, tirets et barres obliques.', 'sailingloc-cv-marin' ), self::NUMERO_MAX ),
			/* translators: %s: année (1950). */
			'cotier_date'     => sprintf( __( 'Indiquez une date d\'obtention valide, depuis %s et au plus tard aujourd\'hui.', 'sailingloc-cv-marin' ), substr( self::DATE_MIN, 0, 4 ) ),
			'bateaux_inconnu' => __( 'Choisissez des types de bateaux de la liste.', 'sailingloc-cv-marin' ),
			/* translators: %s: nombre maximal. */
			'sorties'         => sprintf( __( 'Indiquez un nombre de sorties entier, entre 0 et %s.', 'sailingloc-cv-marin' ), number_format_i18n( self::SORTIES_MAX ) ),
			/* translators: %s: nombre maximal. */
			'milles'          => sprintf( __( 'Indiquez un nombre de milles entier, entre 0 et %s.', 'sailingloc-cv-marin' ), number_format_i18n( self::MILLES_MAX ) ),
			/* translators: 1: minimum, 2: maximum. */
			'longueur'        => sprintf( __( 'Indiquez une longueur en mètres entre %1$s et %2$s, avec au plus une décimale (par exemple 9,5).', 'sailingloc-cv-marin' ), number_format_i18n( self::LONGUEUR_MIN ), number_format_i18n( self::LONGUEUR_MAX ) ),
			'chef_inconnu'    => __( 'Répondez « Oui » ou « Non ».', 'sailingloc-cv-marin' ),
			'chef_requis'     => __( 'Répondez « Oui » à « Chef de bord » pour décrire cette expérience.', 'sailingloc-cv-marin' ),
			/* translators: %d: nombre de caractères. */
			'chef_details'    => sprintf( __( 'Décrivez votre expérience de chef de bord en %d caractères au plus.', 'sailingloc-cv-marin' ), self::CHEF_MAX ),
			/* translators: %d: nombre de zones. */
			'zones_nombre'    => sprintf( __( 'Indiquez %d zones de navigation au plus.', 'sailingloc-cv-marin' ), self::ZONES_MAX ),
			/* translators: 1: minimum, 2: maximum de caractères. */
			'zones_format'    => sprintf( __( 'Chaque zone contient de %1$d à %2$d caractères : lettres, chiffres, espaces, apostrophes, points, tirets, barres obliques et parenthèses. Séparez les zones par des virgules.', 'sailingloc-cv-marin' ), self::ZONE_MIN, self::ZONE_MAX ),
			/* translators: %s: nombre de caractères. */
			'bio'             => sprintf( __( 'Votre présentation contient au plus %s caractères.', 'sailingloc-cv-marin' ), number_format_i18n( self::BIO_MAX ) ),
		);
	}

	/**
	 * Valeur texte d'une saisie (sans balises, espaces de début et de fin retirés).
	 *
	 * @param mixed $value Valeur.
	 * @param bool  $multiline Garder les retours à la ligne.
	 * @return string
	 */
	private static function text( $value, $multiline = false ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$value = str_replace( array( "\r\n", "\r" ), "\n", (string) $value );
		$value = $multiline ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );

		// Balises retirées, mais « < », « > » et « & » laissés en entités par sanitize_*_field() :
		// gardés en texte brut (échappé à l'affichage), sinon « 12 m &lt; » s'afficherait tel quel.
		return trim( wp_specialchars_decode( $value, ENT_QUOTES ) );
	}

	/**
	 * Saisie telle qu'envoyée (espaces réduits), pour vérifier le format des champs stricts : une
	 * balise n'est pas retirée en silence, elle est refusée (comme dans le navigateur).
	 *
	 * @param mixed $value Valeur.
	 * @return string
	 */
	private static function raw_text( $value ) {
		return is_scalar( $value ) ? trim( (string) preg_replace( '/\s+/u', ' ', (string) $value ) ) : '';
	}

	/**
	 * Liste de valeurs d'une saisie (cases à cocher).
	 *
	 * @param mixed $value Valeur.
	 * @return string[]
	 */
	private static function keys( $value ) {
		$out = array();

		foreach ( is_array( $value ) ? $value : array() as $item ) {
			if ( is_scalar( $item ) && '' !== (string) $item ) {
				$out[] = sanitize_key( (string) $item ) === (string) $item ? (string) $item : '?';
			}
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * Nombre de caractères.
	 *
	 * @param string $text Texte.
	 * @return int
	 */
	private static function length( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : (int) preg_match_all( '/./us', $text );
	}

	/**
	 * Zones saisies : séparées par des virgules, points-virgules ou retours à la ligne ; espaces
	 * réduits ; doublons (sans tenir compte des majuscules) retirés.
	 *
	 * @param mixed $value Texte, ou liste.
	 * @return string[]
	 */
	public static function split_zones( $value ) {
		$parts = is_array( $value ) ? $value : preg_split( '/[,;\n]+/u', is_scalar( $value ) ? (string) $value : '' );
		$out   = array();
		$seen  = array();

		foreach ( (array) $parts as $part ) {
			$zone = trim( (string) preg_replace( '/\s+/u', ' ', self::text( $part ) ) );
			$key  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $zone, 'UTF-8' ) : strtolower( $zone );

			if ( '' !== $zone && ! isset( $seen[ $key ] ) ) {
				$seen[ $key ] = true;
				$out[]        = $zone;
			}
		}

		return $out;
	}

	/**
	 * Nombre entier saisi (espaces de milliers acceptés), ou null s'il n'est pas valide.
	 *
	 * @param string $value Saisie.
	 * @param int    $max   Maximum.
	 * @return int|null
	 */
	private static function integer( $value, $max ) {
		$value = preg_replace( '/[\s\x{00a0}\x{202f}]+/u', '', $value );

		if ( ! preg_match( '/^\d{1,7}$/', $value ) || (int) $value > $max ) {
			return null;
		}

		return (int) $value;
	}

	/**
	 * Vérifie et normalise une saisie du formulaire.
	 *
	 * @param mixed $raw Saisie (tableau de champs du formulaire, ou données de l'API Store).
	 * @return array « cv » : valeurs normalisées (sans statut ni date) ; « errors » : messages par
	 *               champ ; « empty » : rien n'a été saisi.
	 */
	public static function validate( $raw ) {
		$raw      = is_array( $raw ) ? $raw : array();
		$messages = self::messages();
		$errors   = array();
		$cv       = array_intersect_key( self::vide(), array_flip( self::champs() ) );

		$niveau        = self::text( $raw['niveau'] ?? '' );
		$permis        = self::keys( $raw['permis'] ?? array() );
		$cotier_numero = self::text( $raw['cotier_numero'] ?? '' );
		$numero_brut   = self::raw_text( $raw['cotier_numero'] ?? '' );
		$cotier_date   = self::text( $raw['cotier_date'] ?? '' );
		$bateaux       = self::keys( $raw['bateaux'] ?? array() );
		$sorties       = self::text( $raw['sorties'] ?? '' );
		$milles        = self::text( $raw['milles'] ?? '' );
		$longueur      = self::text( $raw['longueur'] ?? '' );
		$chef          = self::text( $raw['chef'] ?? '' );
		$chef_details  = self::text( $raw['chef_details'] ?? '', true );
		$zones         = self::split_zones( $raw['zones'] ?? '' );
		$bio           = self::text( $raw['bio'] ?? '', true );

		$empty = '' === $niveau && ! $permis && '' === $cotier_numero && '' === $cotier_date && ! $bateaux && '' === $sorties && '' === $milles
			&& '' === $longueur && '' === $chef && '' === $chef_details && ! $zones && '' === $bio;

		if ( $empty ) {
			return array(
				'cv'     => $cv,
				'errors' => array(),
				'empty'  => true,
			);
		}

		// Niveau : obligatoire pour enregistrer un CV.
		if ( '' === $niveau ) {
			$errors['niveau'] = $messages['niveau_requis'];
		} elseif ( ! isset( self::niveaux()[ $niveau ] ) ) {
			$errors['niveau'] = $messages['niveau_inconnu'];
		} else {
			$cv['niveau'] = $niveau;
		}

		// Permis.
		if ( array_diff( $permis, array_keys( self::permis() ) ) ) {
			$errors['permis'] = $messages['permis_inconnu'];
		} elseif ( in_array( 'aucun', $permis, true ) && count( $permis ) > 1 ) {
			$errors['permis'] = $messages['permis_aucun'];
		} else {
			// Dans l'ordre de la liste.
			$cv['permis'] = array_values( array_intersect( array_keys( self::permis() ), $permis ) );
		}

		$cotier = in_array( 'cotier', $permis, true );

		if ( ( '' !== $cotier_numero || '' !== $cotier_date ) && ! $cotier && ! isset( $errors['permis'] ) ) {
			$errors['permis'] = $messages['cotier_requis'];
		}

		if ( '' !== $cotier_numero ) {
			if ( self::length( $numero_brut ) > self::NUMERO_MAX || ! preg_match( '#^[A-Za-z0-9][A-Za-z0-9 ./-]*$#', $numero_brut ) ) {
				$errors['cotier_numero'] = $messages['cotier_numero'];
			} elseif ( $cotier ) {
				$cv['cotier_numero'] = $cotier_numero;
			}
		}

		if ( '' !== $cotier_date ) {
			$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $cotier_date );
			$today = current_datetime()->format( 'Y-m-d' );

			if ( ! $date || $date->format( 'Y-m-d' ) !== $cotier_date || $cotier_date < self::DATE_MIN || $cotier_date > $today ) {
				$errors['cotier_date'] = $messages['cotier_date'];
			} elseif ( $cotier ) {
				$cv['cotier_date'] = $cotier_date;
			}
		}

		// Bateaux.
		if ( array_diff( $bateaux, array_keys( self::bateaux() ) ) ) {
			$errors['bateaux'] = $messages['bateaux_inconnu'];
		} else {
			$cv['bateaux'] = array_values( array_intersect( array_keys( self::bateaux() ), $bateaux ) );
		}

		// Expérience chiffrée.
		if ( '' !== $sorties ) {
			$number = self::integer( $sorties, self::SORTIES_MAX );

			if ( null === $number ) {
				$errors['sorties'] = $messages['sorties'];
			} else {
				$cv['sorties'] = $number;
			}
		}

		if ( '' !== $milles ) {
			$number = self::integer( $milles, self::MILLES_MAX );

			if ( null === $number ) {
				$errors['milles'] = $messages['milles'];
			} else {
				$cv['milles'] = $number;
			}
		}

		if ( '' !== $longueur ) {
			$value = str_replace( ',', '.', preg_replace( '/\s+/u', '', $longueur ) );
			$value = preg_replace( '/\s*m$/i', '', $value );

			if ( ! preg_match( '/^\d{1,3}(\.\d)?$/', $value ) || (float) $value < self::LONGUEUR_MIN || (float) $value > self::LONGUEUR_MAX ) {
				$errors['longueur'] = $messages['longueur'];
			} else {
				$cv['longueur'] = (float) $value;
			}
		}

		// Chef de bord.
		if ( '' !== $chef && ! in_array( $chef, array( 'oui', 'non' ), true ) ) {
			$errors['chef'] = $messages['chef_inconnu'];
		} else {
			$cv['chef'] = $chef;
		}

		if ( '' !== $chef_details ) {
			if ( 'oui' !== $chef && ! isset( $errors['chef'] ) ) {
				$errors['chef_details'] = $messages['chef_requis'];
			} elseif ( self::length( $chef_details ) > self::CHEF_MAX ) {
				$errors['chef_details'] = $messages['chef_details'];
			} elseif ( 'oui' === $chef ) {
				$cv['chef_details'] = $chef_details;
			}
		}

		// Zones.
		if ( count( $zones ) > self::ZONES_MAX ) {
			$errors['zones'] = $messages['zones_nombre'];
		} else {
			// Format vérifié sur la saisie brute (une balise est refusée, pas retirée).
			$typed = $raw['zones'] ?? '';
			$parts = is_array( $typed ) ? $typed : preg_split( '/[,;\r\n]+/u', is_scalar( $typed ) ? (string) $typed : '' );

			foreach ( (array) $parts as $part ) {
				$zone = self::raw_text( $part );

				if ( '' === $zone ) {
					continue;
				}

				$length = self::length( $zone );

				if ( $length < self::ZONE_MIN || $length > self::ZONE_MAX || ! preg_match( '#^[\p{L}\p{N}][\p{L}\p{N} \'’./()-]*$#u', $zone ) ) {
					$errors['zones'] = $messages['zones_format'];
					break;
				}
			}

			if ( ! isset( $errors['zones'] ) ) {
				$cv['zones'] = $zones;
			}
		}

		// Présentation.
		if ( self::length( $bio ) > self::BIO_MAX ) {
			$errors['bio'] = $messages['bio'];
		} else {
			$cv['bio'] = $bio;
		}

		return array(
			'cv'     => $cv,
			'errors' => $errors,
			'empty'  => false,
		);
	}

	/**
	 * Valeurs saisies, pour réafficher le formulaire après une erreur (sans validation).
	 *
	 * @param mixed $raw Saisie.
	 * @return array
	 */
	public static function posted_values( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$cv  = self::vide();

		foreach ( self::champs() as $key ) {
			if ( ! isset( $raw[ $key ] ) ) {
				continue;
			}

			if ( in_array( $key, array( 'permis', 'bateaux' ), true ) ) {
				$cv[ $key ] = self::keys( $raw[ $key ] );
			} elseif ( 'zones' === $key ) {
				$cv[ $key ] = self::split_zones( $raw[ $key ] );
			} else {
				$cv[ $key ] = self::text( $raw[ $key ], in_array( $key, array( 'bio', 'chef_details' ), true ) );
			}
		}

		return $cv;
	}

	// ------------------------------------------------------------------------------------------
	// Lecture et enregistrement.
	// ------------------------------------------------------------------------------------------

	/**
	 * CV rangé, complété des clés manquantes ; null s'il n'y en a pas.
	 *
	 * @param mixed $stored Valeur rangée.
	 * @return array|null
	 */
	public static function normalize( $stored ) {
		if ( ! is_array( $stored ) ) {
			return null;
		}

		$cv = array_merge( self::vide(), array_intersect_key( $stored, self::vide() ) );

		foreach ( array( 'permis', 'bateaux', 'zones' ) as $key ) {
			$cv[ $key ] = array_values( array_filter( (array) $cv[ $key ], 'is_string' ) );
		}

		$cv['statut'] = self::VERIFIE === $cv['statut'] ? self::VERIFIE : self::NON_VERIFIE;

		return $cv;
	}

	/**
	 * CV d'un compte.
	 *
	 * @param int $user_id Compte.
	 * @return array|null
	 */
	public static function get_user_cv( $user_id ) {
		return $user_id > 0 ? self::normalize( get_user_meta( (int) $user_id, self::META, true ) ) : null;
	}

	/**
	 * CV rattaché à une demande faite sans compte.
	 *
	 * @param WC_Order $order Commande.
	 * @return array|null
	 */
	public static function get_order_cv( $order ) {
		return $order instanceof WC_Order ? self::normalize( $order->get_meta( self::META ) ) : null;
	}

	/**
	 * Prépare un CV saisi par le locataire : non vérifié, daté.
	 *
	 * @param array $cv Valeurs validées.
	 * @return array
	 */
	private static function stamp( $cv ) {
		$out           = array_merge( self::vide(), array_intersect_key( $cv, array_flip( self::champs() ) ) );
		$out['statut'] = self::NON_VERIFIE;
		$out['maj']    = current_datetime()->format( DATE_ATOM );

		return $out;
	}

	/**
	 * Enregistre le CV d'un compte (saisi par son titulaire).
	 *
	 * @param int   $user_id Compte.
	 * @param array $cv      Valeurs validées.
	 */
	public static function save_user_cv( $user_id, $cv ) {
		update_user_meta( (int) $user_id, self::META, self::stamp( $cv ) );

		/**
		 * Après l'enregistrement du CV Marin d'un compte par son titulaire.
		 *
		 * @param int $user_id Compte.
		 */
		do_action( 'sailingloc_cv_marin_enregistre', (int) $user_id, null );
	}

	/**
	 * Enregistre le CV d'une demande faite sans compte.
	 *
	 * @param WC_Order $order Commande.
	 * @param array    $cv    Valeurs validées.
	 * @param bool     $save  Enregistrer la commande.
	 */
	public static function save_order_cv( $order, $cv, $save = true ) {
		$order->update_meta_data( self::META, self::stamp( $cv ) );

		if ( $save ) {
			$order->save();
		}

		/** Ce hook est documenté dans save_user_cv(). */
		do_action( 'sailingloc_cv_marin_enregistre', 0, $order );
	}

	/**
	 * Compte du locataire d'une commande (s'il existe encore).
	 *
	 * @param WC_Order $order Commande.
	 * @return int
	 */
	public static function customer_id( $order ) {
		$id = $order instanceof WC_Order ? (int) $order->get_customer_id() : 0;

		return $id > 0 && get_userdata( $id ) ? $id : 0;
	}

	/**
	 * CV d'une demande : celui du compte du locataire, sinon celui de la demande.
	 *
	 * @param WC_Order $order Commande.
	 * @return array « cv » (ou null), « source » (« compte », « reservation » ou vide).
	 */
	public static function for_order( $order ) {
		$user_id = self::customer_id( $order );
		$cv      = $user_id ? self::get_user_cv( $user_id ) : null;

		if ( $cv ) {
			return array(
				'cv'     => $cv,
				'source' => 'compte',
			);
		}

		$cv = self::get_order_cv( $order );

		return array(
			'cv'     => $cv,
			'source' => $cv ? 'reservation' : '',
		);
	}

	/**
	 * Enregistre le CV saisi pour une demande : sur le compte du locataire s'il en a un, sinon
	 * sur la demande.
	 *
	 * @param WC_Order $order Commande.
	 * @param array    $cv    Valeurs validées.
	 * @param bool     $save  Enregistrer la commande (CV d'une demande sans compte).
	 */
	public static function save_for_order( $order, $cv, $save = true ) {
		$user_id = self::customer_id( $order );

		if ( $user_id ) {
			self::save_user_cv( $user_id, $cv );
		} else {
			self::save_order_cv( $order, $cv, $save );
		}
	}

	/**
	 * Change le statut de vérification (administration).
	 *
	 * @param int|WC_Order $target Compte ou commande.
	 * @param string       $statut Statut.
	 * @return bool
	 */
	public static function set_statut( $target, $statut ) {
		$statut = self::VERIFIE === $statut ? self::VERIFIE : self::NON_VERIFIE;

		if ( $target instanceof WC_Order ) {
			$cv = self::get_order_cv( $target );

			if ( ! $cv ) {
				return false;
			}

			$cv['statut'] = $statut;
			$target->update_meta_data( self::META, $cv );
			$target->save();

			return true;
		}

		$cv = self::get_user_cv( (int) $target );

		if ( ! $cv ) {
			return false;
		}

		$cv['statut'] = $statut;
		update_user_meta( (int) $target, self::META, $cv );

		return true;
	}

	// ------------------------------------------------------------------------------------------
	// État.
	// ------------------------------------------------------------------------------------------

	/**
	 * Le CV est-il vide ?
	 *
	 * @param array|null $cv CV.
	 * @return bool
	 */
	public static function is_empty( $cv ) {
		if ( ! is_array( $cv ) ) {
			return true;
		}

		foreach ( self::champs() as $key ) {
			if ( isset( $cv[ $key ] ) && array() !== $cv[ $key ] && '' !== $cv[ $key ] && null !== $cv[ $key ] ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Rubriques essentielles qui manquent : niveau, permis, bateaux, chef de bord.
	 *
	 * @param array|null $cv CV.
	 * @return string[] Libellés.
	 */
	public static function missing( $cv ) {
		$cv      = is_array( $cv ) ? $cv : self::vide();
		$missing = array();

		if ( '' === ( $cv['niveau'] ?? '' ) ) {
			$missing[] = __( 'niveau d\'expérience', 'sailingloc-cv-marin' );
		}

		if ( empty( $cv['permis'] ) ) {
			$missing[] = __( 'permis et certifications', 'sailingloc-cv-marin' );
		}

		if ( empty( $cv['bateaux'] ) ) {
			$missing[] = __( 'types de bateaux pilotés', 'sailingloc-cv-marin' );
		}

		if ( '' === ( $cv['chef'] ?? '' ) ) {
			$missing[] = __( 'expérience de chef de bord', 'sailingloc-cv-marin' );
		}

		return $missing;
	}

	/**
	 * État : vide, partiel, complet.
	 *
	 * @param array|null $cv CV.
	 * @return string
	 */
	public static function state( $cv ) {
		if ( self::is_empty( $cv ) ) {
			return self::VIDE;
		}

		return self::missing( $cv ) ? self::PARTIEL : self::COMPLET;
	}

	// ------------------------------------------------------------------------------------------
	// Bateaux concernés.
	// ------------------------------------------------------------------------------------------

	/**
	 * Le locataire de ce bateau navigue-t-il lui-même, ou est-ce un voilier ?
	 *
	 * Voilier ou catamaran (« Type de bateau ») ; sinon tout bateau qui se loue sans skipper
	 * (« Skipper » : « Sans skipper », ou aucune valeur).
	 *
	 * @param WC_Product|int $product Bateau.
	 * @return bool
	 */
	public static function requires_cv( $product ) {
		$product = $product instanceof WC_Product ? $product : wc_get_product( $product );

		if ( ! $product ) {
			return false;
		}

		$id      = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$types   = (array) wc_get_product_terms( $id, 'pa_type-de-bateau', array( 'fields' => 'slugs' ) );
		$skipper = (array) wc_get_product_terms( $id, 'pa_skipper', array( 'fields' => 'slugs' ) );
		$sailing = (bool) array_intersect( $types, array( 'voile', 'voilier', 'catamaran' ) );
		$without = ! $skipper || (bool) preg_grep( '/^sans/', $skipper );

		/**
		 * Le CV Marin est-il demandé pour ce bateau ?
		 *
		 * @param bool       $required Voilier, catamaran ou bateau sans skipper.
		 * @param WC_Product $product  Bateau.
		 */
		return (bool) apply_filters( 'sailingloc_cv_marin_bateau_concerne', $sailing || $without, $product );
	}

	/**
	 * Une commande contient-elle un bateau concerné ?
	 *
	 * @param WC_Order $order Commande.
	 * @return bool
	 */
	public static function order_requires_cv( $order ) {
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof WC_Order_Item_Product && self::requires_cv( $item->get_product_id() ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Le panier contient-il un bateau concerné ?
	 *
	 * @return bool
	 */
	public static function cart_requires_cv() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}

		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! empty( $item['product_id'] ) && self::requires_cv( (int) $item['product_id'] ) ) {
				return true;
			}
		}

		return false;
	}

	// ------------------------------------------------------------------------------------------
	// Droits.
	// ------------------------------------------------------------------------------------------

	/**
	 * L'utilisateur est-il le propriétaire d'un des bateaux de la commande ?
	 *
	 * @param int      $user_id Utilisateur.
	 * @param WC_Order $order   Commande.
	 * @return bool
	 */
	public static function is_order_owner( $user_id, $order ) {
		if ( $user_id <= 0 || ! $order instanceof WC_Order ) {
			return false;
		}

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$product_id = $item->get_product_id();
			$author     = class_exists( 'WCV_Vendors' ) ? (int) WCV_Vendors::get_vendor_from_product( $product_id ) : (int) get_post_field( 'post_author', $product_id );

			if ( $author === (int) $user_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Qui peut lire le CV d'une demande : le locataire, les propriétaires des bateaux demandés, la
	 * gestion de la boutique.
	 *
	 * @param int      $user_id Utilisateur.
	 * @param WC_Order $order   Commande.
	 * @return bool
	 */
	public static function can_read( $user_id, $order ) {
		if ( $user_id <= 0 || ! $order instanceof WC_Order ) {
			return false;
		}

		if ( user_can( $user_id, 'manage_woocommerce' ) || (int) $order->get_customer_id() === (int) $user_id ) {
			return true;
		}

		return self::is_order_owner( $user_id, $order );
	}

	/**
	 * Jeton du lien dédié d'une demande faite sans compte (ne révèle pas la clé de la commande).
	 *
	 * @param WC_Order $order Commande.
	 * @return string
	 */
	public static function token( $order ) {
		return substr( hash_hmac( 'sha256', 'sailingloc-cv-marin|' . $order->get_id() . '|' . $order->get_order_key(), wp_salt( 'auth' ) ), 0, 32 );
	}

	/**
	 * Le jeton ouvre-t-il le CV de cette demande ? Jamais pour une demande liée à un compte (le
	 * titulaire se connecte).
	 *
	 * @param WC_Order $order Commande.
	 * @param string   $token Jeton reçu.
	 * @return bool
	 */
	public static function check_token( $order, $token ) {
		return $order instanceof WC_Order && is_string( $token ) && 32 === strlen( $token ) && ! self::customer_id( $order ) && '' !== $order->get_order_key() && hash_equals( self::token( $order ), $token );
	}
}
