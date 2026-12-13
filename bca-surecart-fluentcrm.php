<?php
/**
 * Plugin Name:       BCA SureCart vers FluentCRM
 * Plugin URI:        https://beclicked.agency
 * Description:       Ajoute « FluentCRM : étiquette » au bloc Intégrations de chaque produit SureCart (étiquette existante ou créée à la volée). L'étiquette est posée à l'achat et retirée si l'achat est révoqué (abonnement résilié, remboursement).
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Be Clicked Agency
 * Author URI:        https://beclicked.agency
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bca-surecart-fluentcrm
 * Update URI:        https://github.com/beclicked/bca-surecart-fluentcrm
 *
 * Nécessite SureCart et FluentCRM actifs. Sans l'un des deux, l'extension ne fait rien.
 *
 * Réglages optionnels (dans wp-config.php) :
 *   define( 'BCA_SC_FCRM_NEW_STATUS', 'transactional' ); // statut d'un contact créé par un achat
 *   define( 'BCA_SC_FCRM_REMOVE_ON_REVOKE', true );      // false = l'étiquette reste après résiliation
 *
 * @package BCA_SureCart_FluentCRM
 */

defined( 'ABSPATH' ) || exit;

define( 'BCASCF_VERSION', '2.0.0' );
define( 'BCASCF_FILE', __FILE__ );
define( 'BCASCF_DIR', plugin_dir_path( __FILE__ ) );

// Dépôt GitHub utilisé pour les mises à jour (format propriétaire/dépôt).
if ( ! defined( 'BCASCF_REPO' ) ) {
	define( 'BCASCF_REPO', 'beclicked/bca-surecart-fluentcrm' );
}

require_once BCASCF_DIR . 'includes/class-updater.php';
BCASCF_Updater::init();

add_action( 'plugins_loaded', 'bcascf_boot', 20 );

/**
 * Branche l'intégration sur SureCart, une fois toutes les extensions chargées.
 */
function bcascf_boot() {
	// L'ancienne version en mu-plugin est encore présente : elle garde la main
	// (même nom d'intégration, sinon le choix apparaîtrait deux fois) et on demande sa suppression.
	if ( function_exists( 'bca_sc_fcrm_boot' ) ) {
		add_action( 'admin_notices', 'bcascf_notice_old_mu_plugin' );
		return;
	}

	if ( ! class_exists( '\SureCart\Integrations\IntegrationService' ) || ! function_exists( 'FluentCrmApi' ) ) {
		add_action( 'admin_notices', 'bcascf_notice_dependencies' );
		return;
	}

	require_once BCASCF_DIR . 'includes/class-integration.php';
	( new BCASCF_Integration() )->bootstrap();
}

/**
 * Ancien mu-plugin détecté : affiché sur tout l'administration, aux administrateurs.
 */
function bcascf_notice_old_mu_plugin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>BCA SureCart vers FluentCRM</strong> : l\'ancienne version est encore présente dans <code>wp-content/mu-plugins/</code>. Elle continue de fonctionner, mais elle ne recevra aucune mise à jour. Supprimez le fichier <code>bca-surecart-fluentcrm.php</code> de ce dossier : l\'extension prend le relais aussitôt, sans rien perdre sur les produits.</p></div>';
}

/**
 * SureCart ou FluentCRM absent : affiché seulement sur l'écran Extensions.
 */
function bcascf_notice_dependencies() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'plugins' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-info"><p><strong>BCA SureCart vers FluentCRM</strong> est en veille : SureCart et FluentCRM doivent être actifs tous les deux.</p></div>';
}
