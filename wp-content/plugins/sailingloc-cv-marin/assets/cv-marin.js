/**
 * SailingLoc – CV Marin.
 *
 * Améliore le formulaire du CV Marin, qui fonctionne aussi sans JavaScript sur le compte et la page
 * dédiée (le serveur vérifie tout) :
 * - les réponses sont vérifiées avec les mêmes règles et les mêmes messages que le serveur : sous
 *   chaque champ quand on le quitte, puis toutes, résumées en haut du formulaire, à l'envoi ;
 * - les précisions sans objet sont masquées et non envoyées (numéro et date du permis côtier sans
 *   « Permis côtier », expérience de chef de bord sans « Oui ») ;
 * - zones proposées en un clic, nombre de caractères de la présentation.
 *
 * Validation de la commande : le lien « Compléter mon CV Marin » déroule l'encart ; les réponses
 * modifiées sont jointes aux données de la commande (extension de l'API Store de WooCommerce) ; tant
 * qu'une réponse est en erreur, la commande ne part pas et l'encart s'ouvre sur le résumé des erreurs.
 */
( function () {
	'use strict';

	const ORDER = [ 'niveau', 'permis', 'cotier_numero', 'cotier_date', 'bateaux', 'sorties', 'milles', 'longueur', 'chef', 'chef_details', 'zones', 'bio' ];
	const GROUPS = [ 'niveau', 'permis', 'bateaux', 'chef' ];
	const ZONE_PATTERN = /^[\p{L}\p{N}][\p{L}\p{N} '’./()-]*$/u;
	const VALIDATION_ID = 'sailingloc-cv-marin';

	document.querySelectorAll( '[data-commande]' ).forEach( initPanel );
	document.querySelectorAll( 'form.sailingloc-cv-marin__formulaire[data-config]' ).forEach( initForm );

	// Après un enregistrement, le message affiché reçoit le focus.
	const notice = document.querySelector( '.sailingloc-cv-marin [data-focus]' );

	if ( notice ) {
		notice.focus();
	}

	/**
	 * Encart replié de la validation de la commande.
	 *
	 * @param {HTMLElement} section Encart.
	 */
	function initPanel( section ) {
		const button = section.querySelector( '[data-deplier]' );
		const panel = section.querySelector( '[data-panneau]' );

		if ( ! button || ! panel ) {
			return;
		}

		section.sailingCvOpen = ( open ) => {
			panel.hidden = ! open;
			button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			section.classList.toggle( 'is-ouvert', open );
		};

		button.addEventListener( 'click', () => section.sailingCvOpen( panel.hidden ) );
	}

	/**
	 * Nombre de caractères (comme le serveur : caractères, et non unités UTF-16).
	 *
	 * @param {string} text Texte.
	 * @return {number} Longueur.
	 */
	function length( text ) {
		return Array.from( text ).length;
	}

	/**
	 * Zones saisies, comme le serveur : séparées par des virgules, points-virgules ou retours à la
	 * ligne ; espaces réduits ; doublons retirés.
	 *
	 * @param {string} text Saisie.
	 * @return {string[]} Zones.
	 */
	function splitZones( text ) {
		const seen = new Set();
		const out = [];

		text.split( /[,;\n]+/ ).forEach( ( part ) => {
			const zone = part.replace( /\s+/g, ' ' ).trim();
			const key = zone.toLocaleLowerCase( 'fr' );

			if ( zone && ! seen.has( key ) ) {
				seen.add( key );
				out.push( zone );
			}
		} );

		return out;
	}

	/**
	 * Formulaire du CV Marin.
	 *
	 * @param {HTMLFormElement} form Formulaire.
	 */
	function initForm( form ) {
		let config;

		try {
			config = JSON.parse( form.dataset.config || '{}' );
		} catch ( error ) {
			return;
		}

		const messages = config.messages || {};
		const limits = config.limits || {};
		const prefix = config.prefix || 'sailingloc-cv-marin';
		const checkout = 'commande' === config.context;
		const name = ( key ) => 'sailingloc_cv_marin[' + key + ']';
		const control = ( key ) => form.elements[ name( key ) ];
		const boxes = ( key ) => Array.from( form.querySelectorAll( 'input[name="' + name( key ) + '[]"]' ) );
		const radios = ( key ) => Array.from( form.querySelectorAll( 'input[type="radio"][name="' + name( key ) + '"]' ) );
		const box = ( key ) => form.querySelector( '[data-champ="' + key + '"]' );
		const summary = form.querySelector( '[data-resume]' );

		// Après une première tentative d'envoi (ou des erreurs du serveur), toutes les erreurs se
		// mettent à jour pendant la saisie.
		let attempted = !! form.querySelector( '[aria-invalid="true"]' );
		let dirty = false;

		/* Précisions sans objet : masquées, et non envoyées. */

		const conditions = {
			cotier: () => boxes( 'permis' ).some( ( input ) => 'cotier' === input.value && input.checked ),
			chef: () => radios( 'chef' ).some( ( input ) => 'oui' === input.value && input.checked ),
		};

		const syncConditions = () => {
			form.querySelectorAll( '[data-si]' ).forEach( ( block ) => {
				const shown = conditions[ block.dataset.si ] ? conditions[ block.dataset.si ]() : true;

				block.hidden = ! shown;
				block.querySelectorAll( 'input, textarea, select' ).forEach( ( input ) => {
					input.disabled = ! shown;
				} );
			} );
		};

		/* Réponses et vérification (mêmes règles que Sailingloc_Cv_Marin_Donnees::validate()). */

		const text = ( key ) => {
			const input = control( key );

			return input && ! input.disabled ? input.value.trim() : '';
		};

		const values = () => {
			const checked = ( key ) => boxes( key ).filter( ( input ) => input.checked ).map( ( input ) => input.value );
			const radio = ( key ) => ( radios( key ).find( ( input ) => input.checked ) || { value: '' } ).value;

			return {
				niveau: radio( 'niveau' ),
				permis: checked( 'permis' ),
				cotier_numero: text( 'cotier_numero' ),
				cotier_date: text( 'cotier_date' ),
				bateaux: checked( 'bateaux' ),
				sorties: text( 'sorties' ),
				milles: text( 'milles' ),
				longueur: text( 'longueur' ),
				chef: radio( 'chef' ),
				chef_details: text( 'chef_details' ),
				zones: text( 'zones' ),
				bio: text( 'bio' ),
			};
		};

		const isEmpty = ( v ) => ORDER.every( ( key ) => ( Array.isArray( v[ key ] ) ? 0 === v[ key ].length : '' === v[ key ] ) );

		const integer = ( value, max ) => {
			const clean = value.replace( /[\s  ]+/g, '' );

			return /^\d{1,7}$/.test( clean ) && Number( clean ) <= max;
		};

		const validate = ( v ) => {
			const errors = {};

			if ( isEmpty( v ) ) {
				// Commande : rien à joindre. Compte et page dédiée : le niveau est demandé.
				if ( ! checkout ) {
					errors.niveau = messages.niveau_requis;
				}

				return errors;
			}

			if ( '' === v.niveau ) {
				errors.niveau = messages.niveau_requis;
			}

			if ( v.permis.includes( 'aucun' ) && v.permis.length > 1 ) {
				errors.permis = messages.permis_aucun;
			}

			const dateInput = control( 'cotier_date' );
			const badDate = dateInput && ! dateInput.disabled && dateInput.validity && dateInput.validity.badInput;

			if ( '' !== v.cotier_numero && ( length( v.cotier_numero ) > limits.numero || ! /^[A-Za-z0-9][A-Za-z0-9 ./-]*$/.test( v.cotier_numero ) ) ) {
				errors.cotier_numero = messages.cotier_numero;
			}

			if ( badDate ) {
				errors.cotier_date = messages.cotier_date;
			} else if ( '' !== v.cotier_date ) {
				const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec( v.cotier_date );
				const date = match ? new Date( Date.UTC( +match[ 1 ], +match[ 2 ] - 1, +match[ 3 ] ) ) : null;
				const real = date && date.toISOString().slice( 0, 10 ) === v.cotier_date;

				if ( ! real || v.cotier_date < config.dateMin || v.cotier_date > config.today ) {
					errors.cotier_date = messages.cotier_date;
				}
			}

			if ( '' !== v.sorties && ! integer( v.sorties, limits.sorties ) ) {
				errors.sorties = messages.sorties;
			}

			if ( '' !== v.milles && ! integer( v.milles, limits.milles ) ) {
				errors.milles = messages.milles;
			}

			if ( '' !== v.longueur ) {
				const value = v.longueur.replace( /\s+/g, '' ).replace( ',', '.' ).replace( /m$/i, '' );

				if ( ! /^\d{1,3}(\.\d)?$/.test( value ) || Number( value ) < limits.longueurMin || Number( value ) > limits.longueurMax ) {
					errors.longueur = messages.longueur;
				}
			}

			if ( '' !== v.chef_details && length( v.chef_details ) > limits.chef ) {
				errors.chef_details = messages.chef_details;
			}

			const zones = splitZones( v.zones );

			if ( zones.length > limits.zones ) {
				errors.zones = messages.zones_nombre;
			} else if ( zones.some( ( zone ) => length( zone ) < limits.zoneMin || length( zone ) > limits.zoneMax || ! ZONE_PATTERN.test( zone ) ) ) {
				errors.zones = messages.zones_format;
			}

			if ( length( v.bio ) > limits.bio ) {
				errors.bio = messages.bio;
			}

			return errors;
		};

		/* Affichage des erreurs. */

		const fieldInputs = ( key ) => {
			if ( 'niveau' === key || 'chef' === key ) {
				return radios( key );
			}

			if ( 'permis' === key || 'bateaux' === key ) {
				return boxes( key );
			}

			const input = control( key );

			return input ? [ input ] : [];
		};

		const describe = ( element, id, add ) => {
			const ids = ( element.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( ( item ) => item && item !== id );

			if ( add ) {
				ids.push( id );
			}

			if ( ids.length ) {
				element.setAttribute( 'aria-describedby', ids.join( ' ' ) );
			} else {
				element.removeAttribute( 'aria-describedby' );
			}
		};

		const showError = ( key, message ) => {
			const error = form.querySelector( '[data-erreur="' + key + '"]' );
			const id = prefix + '-' + key + '-erreur';

			if ( error ) {
				error.textContent = message || '';
				error.hidden = ! message;
			}

			fieldInputs( key ).forEach( ( input ) => {
				if ( message ) {
					input.setAttribute( 'aria-invalid', 'true' );
				} else {
					input.removeAttribute( 'aria-invalid' );
				}

				// Groupe : l'erreur est liée au groupe ; champ : au champ.
				if ( ! GROUPS.includes( key ) ) {
					describe( input, id, !! message );
				}
			} );

			const wrapper = box( key );

			if ( wrapper ) {
				wrapper.classList.toggle( 'is-erreur', !! message );

				if ( GROUPS.includes( key ) && 'FIELDSET' === wrapper.tagName ) {
					describe( wrapper, id, !! message );
				}
			}
		};

		const anchor = ( key ) => {
			const inputs = fieldInputs( key );

			return inputs.length ? inputs[ 0 ].id : '';
		};

		const showSummary = ( errors ) => {
			if ( ! summary ) {
				return;
			}

			const keys = ORDER.filter( ( key ) => errors[ key ] );
			const list = summary.querySelector( '[data-resume-liste]' );
			const title = summary.querySelector( '[data-resume-titre]' );

			summary.hidden = 0 === keys.length;

			if ( ! keys.length ) {
				return;
			}

			title.textContent = 1 === keys.length ? messages.resume1 : messages.resume.replace( '%d', String( keys.length ) );
			list.textContent = '';

			keys.forEach( ( key ) => {
				const item = document.createElement( 'li' );
				const link = document.createElement( 'a' );

				link.href = '#' + anchor( key );
				link.textContent = errors[ key ];
				link.addEventListener( 'click', ( event ) => {
					const target = document.getElementById( anchor( key ) );

					if ( target ) {
						event.preventDefault();
						target.focus();
					}
				} );
				item.appendChild( link );
				list.appendChild( item );
			} );
		};

		const showAll = ( errors, withSummary ) => {
			ORDER.forEach( ( key ) => showError( key, errors[ key ] ) );

			if ( withSummary || ( summary && ! summary.hidden ) ) {
				showSummary( errors );
			}
		};

		/* Validation de la commande : données de WooCommerce. */

		const status = form.querySelector( '[data-etat]' );
		const wpData = window.wp && window.wp.data;

		const pushToCheckout = () => {
			if ( ! checkout || ! wpData ) {
				return {};
			}

			const v = values();
			const errors = validate( v );
			const hasErrors = Object.keys( errors ).length > 0;
			const checkoutStore = wpData.dispatch( 'wc/store/checkout' );
			const validationStore = wpData.dispatch( 'wc/store/validation' );

			if ( dirty && checkoutStore ) {
				const payload = Object.assign( {}, v );
				const setter = checkoutStore.setExtensionData || checkoutStore.__internalSetExtensionData;

				if ( setter ) {
					setter( config.namespace, payload, true );
				}
			}

			if ( validationStore ) {
				if ( hasErrors ) {
					// Erreur non affichée par WooCommerce (aucun de ses champs) : elle bloque l'envoi ;
					// l'encart affiche les erreurs.
					validationStore.setValidationErrors( { [ VALIDATION_ID ]: { message: messages.commande, hidden: true } } );
				} else {
					validationStore.clearValidationError( VALIDATION_ID );
				}
			}

			if ( status ) {
				status.textContent = hasErrors ? messages.commande : messages.pret;
				status.classList.toggle( 'is-erreur', hasErrors );
			}

			return errors;
		};

		if ( checkout ) {
			// « Commander » : réponses en erreur, la commande ne part pas ; l'encart s'ouvre sur le résumé.
			document.addEventListener(
				'click',
				( event ) => {
					if ( ! event.target.closest || ! event.target.closest( '.wc-block-components-checkout-place-order-button' ) ) {
						return;
					}

					const errors = pushToCheckout();

					if ( Object.keys( errors ).length ) {
						const section = form.closest( '[data-commande]' );

						attempted = true;

						if ( section && section.sailingCvOpen ) {
							section.sailingCvOpen( true );
						}

						showAll( errors, true );

						// Après le défilement de WooCommerce vers ses propres erreurs.
						setTimeout( () => {
							summary.scrollIntoView( { block: 'center' } );
							summary.focus( { preventScroll: true } );
						}, 100 );
					}
				},
				true
			);
		}

		/* Événements. */

		let timer = 0;

		const onChange = ( event ) => {
			dirty = true;
			syncConditions();

			if ( event && event.target && 'zones' === event.target.dataset.zoneField ) {
				syncSuggestions();
			}

			clearTimeout( timer );
			timer = setTimeout( () => {
				const errors = checkout ? pushToCheckout() : validate( values() );

				if ( attempted ) {
					showAll( errors, false );
				}
			}, 150 );
		};

		form.addEventListener( 'input', onChange );
		form.addEventListener( 'change', onChange );

		// En quittant un champ rempli : son erreur seule, sans attendre l'envoi.
		form.addEventListener( 'focusout', ( event ) => {
			const wrapper = event.target.closest && event.target.closest( '[data-champ]' );

			if ( ! wrapper || attempted || ! event.target.matches( 'input[type="text"], input[type="date"], textarea' ) ) {
				return;
			}

			const key = wrapper.dataset.champ;
			const errors = validate( values() );

			if ( '' !== event.target.value.trim() || ( event.target.validity && event.target.validity.badInput ) ) {
				showError( key, errors[ key ] );
			} else {
				showError( key, '' );
			}
		} );

		form.addEventListener( 'submit', ( event ) => {
			if ( checkout ) {
				// Touche Entrée dans un champ : rien à envoyer ici, les réponses partent avec la commande.
				event.preventDefault();
				return;
			}

			const errors = validate( values() );

			if ( Object.keys( errors ).length ) {
				event.preventDefault();
				attempted = true;
				showAll( errors, true );
				summary.focus();
			}
		} );

		/* Zones proposées. */

		const zonesInput = control( 'zones' );
		const suggestions = form.querySelector( '[data-suggestions]' );
		const announce = suggestions ? suggestions.querySelector( '[data-annonce]' ) : null;

		const syncSuggestions = () => {
			if ( ! suggestions || ! zonesInput ) {
				return;
			}

			const current = splitZones( zonesInput.value ).map( ( zone ) => zone.toLocaleLowerCase( 'fr' ) );

			suggestions.querySelectorAll( '[data-zone]' ).forEach( ( button ) => {
				button.setAttribute( 'aria-pressed', current.includes( button.dataset.zone.toLocaleLowerCase( 'fr' ) ) ? 'true' : 'false' );
			} );
		};

		if ( suggestions && zonesInput ) {
			zonesInput.dataset.zoneField = 'zones';
			suggestions.hidden = false;
			syncSuggestions();

			suggestions.addEventListener( 'click', ( event ) => {
				const button = event.target.closest( '[data-zone]' );

				if ( ! button ) {
					return;
				}

				const zone = button.dataset.zone;
				const key = zone.toLocaleLowerCase( 'fr' );
				const zones = splitZones( zonesInput.value );
				const present = zones.some( ( item ) => item.toLocaleLowerCase( 'fr' ) === key );
				const next = present ? zones.filter( ( item ) => item.toLocaleLowerCase( 'fr' ) !== key ) : zones.concat( zone );

				zonesInput.value = next.join( ', ' );
				syncSuggestions();

				if ( announce ) {
					announce.textContent = ( present ? messages.zoneRetrait : messages.zoneAjout ) + ' ' + zone;
				}

				zonesInput.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );
		}

		/* Nombre de caractères de la présentation. */

		const counter = form.querySelector( '[data-compteur]' );
		const bio = control( 'bio' );

		if ( counter && bio ) {
			const max = Number( counter.dataset.max ) || limits.bio;
			const visible = counter.querySelector( '[data-compteur-texte]' );
			const spoken = counter.querySelector( '[data-compteur-annonce]' );
			let spokenTimer = 0;

			const format = ( n ) => n.toLocaleString( 'fr-FR' );
			const update = () => {
				const count = length( bio.value );
				const label = messages.compteur.replace( '%1$s', format( count ) ).replace( '%2$s', format( max ) );

				visible.textContent = label;
				counter.classList.toggle( 'is-limite', count >= max * 0.9 );

				// Annoncé seulement près de la limite, après une pause de saisie.
				clearTimeout( spokenTimer );

				if ( count >= max * 0.9 ) {
					spokenTimer = setTimeout( () => {
						spoken.textContent = label;
					}, 800 );
				}
			};

			counter.hidden = false;
			bio.addEventListener( 'input', update );
			update();
		}

		syncConditions();

		// Commande : erreurs déjà présentes (valeurs du compte) signalées à WooCommerce.
		if ( checkout ) {
			pushToCheckout();
		}
	}
}() );
