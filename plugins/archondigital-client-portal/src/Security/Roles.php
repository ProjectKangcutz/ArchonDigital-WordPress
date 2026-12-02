<?php
/**
 * Role and capability definitions for ArchonDigital Client Portal.
 *
 * @package ArchonDigital\ClientPortal\Security
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Security;

use ArchonDigital\ClientPortal\Support\PortalHelpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class Roles
 */
final class Roles {

	/**
	 * Dedicated customer role slug.
	 */
	public const CLIENT_ROLE = 'archondigital_client';

	/**
	 * Portal capabilities.
	 */
	public const CAP_ACCESS           = 'ad_portal_access';
	public const CAP_SUBMIT_BRIEF     = 'ad_portal_submit_brief';
	public const CAP_MANAGE_REQUESTS  = 'ad_portal_manage_own_requests';
	public const CAP_VIEW_PROJECTS    = 'ad_portal_view_own_projects';
	public const CAP_SEND_MESSAGES    = 'ad_portal_send_messages';
	public const CAP_ADMIN_MANAGE     = 'ad_portal_manage';

	/**
	 * Register runtime guards for client users.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'ensure_roles' ), 5 );
		add_action( 'admin_init', array( $this, 'restrict_client_wp_admin' ) );
		add_filter( 'show_admin_bar', array( $this, 'filter_admin_bar' ) );
	}

	/**
	 * Ensure client role and administrator capabilities exist.
	 */
	public static function ensure_roles(): void {
		$client_caps = array(
			'read'                    => true,
			self::CAP_ACCESS          => true,
			self::CAP_SUBMIT_BRIEF    => true,
			self::CAP_MANAGE_REQUESTS => true,
			self::CAP_VIEW_PROJECTS   => true,
			self::CAP_SEND_MESSAGES   => true,
		);

		$role = get_role( self::CLIENT_ROLE );
		if ( null === $role ) {
			add_role(
				self::CLIENT_ROLE,
				__( 'ArchonDigital Client', 'archondigital-client-portal' ),
				$client_caps
			);
		} else {
			foreach ( $client_caps as $cap => $grant ) {
				if ( $grant && ! $role->has_cap( $cap ) ) {
					$role->add_cap( $cap );
				}
			}
		}

		$customer_role = get_role( 'customer' );
		if ( null !== $customer_role ) {
			foreach ( $client_caps as $cap => $grant ) {
				if ( $grant && ! $customer_role->has_cap( $cap ) ) {
					$customer_role->add_cap( $cap );
				}
			}
		}

		$admin_role = get_role( 'administrator' );
		if ( null !== $admin_role ) {
			$admin_caps = array(
				self::CAP_ACCESS,
				self::CAP_ADMIN_MANAGE,
				self::CAP_SUBMIT_BRIEF,
				self::CAP_MANAGE_REQUESTS,
				self::CAP_VIEW_PROJECTS,
				self::CAP_SEND_MESSAGES,
			);
			foreach ( $admin_caps as $cap ) {
				if ( ! $admin_role->has_cap( $cap ) ) {
					$admin_role->add_cap( $cap );
				}
			}
		}
	}

	/**
	 * Determine if a user is a non-admin portal client or WooCommerce customer.
	 *
	 * @param int $user_id Optional user ID. Defaults to current user.
	 */
	public static function is_portal_client_only( int $user_id = 0 ): bool {
		$user = $user_id > 0 ? get_userdata( $user_id ) : wp_get_current_user();
		if ( ! $user instanceof \WP_User || ! $user->exists() ) {
			return false;
		}

		if (
			user_can( $user, 'manage_options' )
			|| user_can( $user, 'manage_woocommerce' )
			|| user_can( $user, 'edit_posts' )
			|| user_can( $user, self::CAP_ADMIN_MANAGE )
		) {
			return false;
		}

		$roles = (array) $user->roles;
		return in_array( self::CLIENT_ROLE, $roles, true ) || in_array( 'customer', $roles, true );
	}

	/**
	 * Redirect pure client/customer users away from wp-admin to the Unified Customer Dashboard.
	 */
	public function restrict_client_wp_admin(): void {
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		global $pagenow;
		$script_name = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( sanitize_text_field( wp_unslash( (string) $_SERVER['SCRIPT_NAME'] ) ) ) : '';
		if ( 'admin-post.php' === $pagenow || 'admin-post.php' === $script_name ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Action routing gate; each handler validates its own nonce and capabilities.
			$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['action'] ) ) : '';
			if ( 0 === strpos( $action, 'ad_portal_' ) ) {
				return;
			}
		}

		if ( self::is_portal_client_only() ) {
			wp_safe_redirect( PortalHelpers::get_portal_url() );
			exit;
		}
	}

	/**
	 * Hide WordPress admin bar for pure client accounts.
	 *
	 * @param bool $show Current visibility.
	 */
	public function filter_admin_bar( bool $show ): bool {
		if ( self::is_portal_client_only() ) {
			return false;
		}

		return $show;
	}
}
