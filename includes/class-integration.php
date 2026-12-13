<?php
/**
 * Intégration « FluentCRM : étiquette » dans le bloc Intégrations des produits SureCart.
 *
 * Chargé seulement quand SureCart et FluentCRM sont actifs (voir bcascf_boot()).
 * Le nom d'intégration « bca/fluentcrm-tag » ne doit jamais changer : SureCart l'enregistre
 * sur chaque produit, le modifier déconnecterait toutes les intégrations déjà réglées.
 *
 * @package BCA_SureCart_FluentCRM
 */

defined( 'ABSPATH' ) || exit;

class BCASCF_Integration extends \SureCart\Integrations\IntegrationService implements \SureCart\Integrations\Contracts\IntegrationInterface, \SureCart\Integrations\Contracts\PurchaseSyncInterface {

	public function getName() {
		return 'bca/fluentcrm-tag';
	}

	public function getModel() {
		return 'product';
	}

	public function getLogo() {
		if ( defined( 'FLUENTCRM_PLUGIN_PATH' ) && defined( 'FLUENTCRM_PLUGIN_URL' ) ) {
			foreach ( array( 'assets/images/fluentcrm-logo.svg', 'assets/images/logo.svg', 'assets/images/fluentcrm.svg', 'assets/images/fluentcrm-logo.png' ) as $file ) {
				if ( file_exists( FLUENTCRM_PLUGIN_PATH . $file ) ) {
					return esc_url_raw( FLUENTCRM_PLUGIN_URL . $file );
				}
			}
		}
		return defined( 'SURECART_PLUGIN_FILE' )
			? esc_url_raw( trailingslashit( plugin_dir_url( SURECART_PLUGIN_FILE ) ) . 'images/integrations/wordpress.svg' )
			: '';
	}

	public function getLabel() {
		return 'FluentCRM : étiquette';
	}

	public function getItemLabel() {
		return 'Étiquette FluentCRM';
	}

	public function getItemHelp() {
		return 'Posée sur le contact à l\'achat, retirée si l\'achat est révoqué (résiliation, remboursement).';
	}

	public function getItems( $items = array(), $search = '' ) {
		$search = trim( wp_strip_all_tags( (string) $search ) );
		$query  = \FluentCrm\App\Models\Tag::orderBy( 'title', 'ASC' );
		if ( '' !== $search ) {
			$query->where( 'title', 'LIKE', '%' . $search . '%' );
		}
		$out   = array();
		$exact = false;
		foreach ( $query->get() as $tag ) {
			if ( 0 === strcasecmp( $tag->title, $search ) ) {
				$exact = true;
			}
			$out[] = array(
				'id'    => (string) $tag->id,
				'label' => $tag->title,
			);
		}
		// Proposition de création quand la recherche ne correspond à aucune étiquette exacte.
		if ( '' !== $search && ! $exact && current_user_can( 'manage_options' ) ) {
			array_unshift(
				$out,
				array(
					'id'    => 'new:' . $search,
					'label' => '+ Créer l\'étiquette « ' . $search . ' »',
				)
			);
		}
		return $out;
	}

	public function getItem( $id ) {
		$tag = $this->resolveTag( $id, true );
		return array(
			'id'    => (string) $id,
			'label' => $tag ? $tag->title : 'Étiquette introuvable (#' . esc_html( (string) $id ) . ')',
		);
	}

	/**
	 * Retrouve l'étiquette à partir de l'identifiant enregistré dans SureCart.
	 * « 123 » = étiquette existante. « new:Titre » = étiquette créée depuis la fiche produit,
	 * retrouvée par son slug et recréée si elle a été supprimée.
	 */
	private function resolveTag( $id, $create = true ) {
		$id = (string) $id;
		if ( ctype_digit( $id ) ) {
			return \FluentCrm\App\Models\Tag::find( (int) $id );
		}
		if ( 0 !== strpos( $id, 'new:' ) ) {
			return null;
		}
		$title = trim( substr( $id, 4 ) );
		if ( '' === $title ) {
			return null;
		}
		$slug = sanitize_title( $title );
		$tag  = \FluentCrm\App\Models\Tag::where( 'slug', $slug )->first();
		if ( ! $tag && $create ) {
			$tag = \FluentCrm\App\Models\Tag::create(
				array(
					'title' => $title,
					'slug'  => $slug,
				)
			);
		}
		return $tag;
	}

	public function onPurchaseCreated( $integration, $wp_user, $purchase = null ) {
		$this->toggleTag( $integration, $wp_user, true );
	}

	public function onPurchaseInvoked( $integration, $wp_user, $purchase = null ) {
		$this->toggleTag( $integration, $wp_user, true );
	}

	public function onPurchaseRevoked( $integration, $wp_user, $purchase = null ) {
		$remove = defined( 'BCA_SC_FCRM_REMOVE_ON_REVOKE' ) ? (bool) BCA_SC_FCRM_REMOVE_ON_REVOKE : true;
		if ( $remove ) {
			$this->toggleTag( $integration, $wp_user, false );
		}
	}

	private function toggleTag( $integration, $wp_user, $add ) {
		if ( ! ( $wp_user instanceof \WP_User ) || ! $wp_user->user_email ) {
			return;
		}

		try {
			$tag    = $this->resolveTag( $integration->integration_id ?? '', $add );
			$tag_id = $tag ? (int) $tag->id : 0;
			if ( ! $tag_id ) {
				return;
			}

			$api     = FluentCrmApi( 'contacts' );
			$contact = $api->getContact( $wp_user->user_email );

			if ( ! $contact ) {
				if ( ! $add ) {
					return; // rien à retirer
				}
				$contact = $api->createOrUpdate(
					array(
						'email'      => $wp_user->user_email,
						'first_name' => $wp_user->first_name,
						'last_name'  => $wp_user->last_name,
						'user_id'    => $wp_user->ID,
						'status'     => defined( 'BCA_SC_FCRM_NEW_STATUS' ) ? BCA_SC_FCRM_NEW_STATUS : 'transactional',
					)
				);
			}

			if ( ! $contact ) {
				return;
			}

			if ( $add ) {
				$contact->attachTags( array( $tag_id ) );
			} else {
				$contact->detachTags( array( $tag_id ) );
			}
		} catch ( \Throwable $e ) {
			error_log( '[BCA SureCart FluentCRM] ' . $e->getMessage() );
		}
	}
}
