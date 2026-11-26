<?php
/**
 * Integrations section definitions (API secrets etc.).
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

namespace EntireUserSync\Admin\Settings\Sections;

/**
 * Integrations settings section provider.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */
class Integrations {

	/**
	 * Return the integrations section.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return array Integrations section definition.
	 */
	public function get_section(): array {
		return array(
			'integrations' => array(
				'title'       => __( 'Integrations', 'entire-user-sync' ),
				'icon'        => 'dashicons dashicons-shield-alt',
				'description' => __( 'Set the shared secret used to sign every request between sites.', 'entire-user-sync' ),
				'fields'      => $this->fields(),
			),
		);
	}

	/**
	 * Field definitions for integrations.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return array Integrations field definitions.
	 */
	public function fields(): array {
		return array(
			'secret_key' => array(
				'label'    => __( 'Secret Key', 'entire-user-sync' ),
				'type'     => 'password',
				'default'  => '',
				'required' => true,
				'generate' => true,
				'desc'     => __( 'A shared secret of at least 32 characters. Every site in the sync group must use the same value. Generate one with a password manager and keep it private.', 'entire-user-sync' ),
			),
		);
	}
}
