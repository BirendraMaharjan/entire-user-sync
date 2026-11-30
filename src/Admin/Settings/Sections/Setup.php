<?php
/**
 * Setup section definitions.
 *
 * @version 1.0.1
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

namespace EntireUserSync\Admin\Settings\Sections;

/**
 * Setup settings section provider.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */
class Setup {

	/**
	 * Return setup section.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return array Setup section definition.
	 */
	public function get_section(): array {
		return array(
			'setup' => array(
				'title'       => __( 'Setup', 'entire-user-sync' ),
				'icon'        => 'dashicons dashicons-admin-generic',
				'description' => __( 'Choose the sites that receive user updates and turn sync on.', 'entire-user-sync' ),
				'fields'      => $this->fields(),
			),
		);
	}

	/**
	 * Field definitions for setup.
	 *
	 * @version 1.0.1
	 * @since   1.0.0
	 *
	 * @return array Setup field definitions.
	 */
	public function fields(): array {
		return array(
			'sync_enable' => array(
				'label'   => __( 'Enable Sync', 'entire-user-sync' ),
				'type'    => 'checkbox',
				'default' => '1',
			),
			'sites'       => array(
				'label'      => __( 'Target Sites', 'entire-user-sync' ),
				'type'       => 'repeater',
				'default'    => array(),
				'add_label'  => __( 'Add Site', 'entire-user-sync' ),
				'desc'       => __( 'HTTP supports profile and role sync only; passwords, sign-on and user deletion require HTTPS. HTTP traffic is unencrypted and may expose profile data to network observers.', 'entire-user-sync' ),
				'sub_fields' => array(
					'label'  => array(
						'label'       => __( 'Label', 'entire-user-sync' ),
						'type'        => 'text',
						'placeholder' => __( 'Site Name', 'entire-user-sync' ),
					),
					'url'    => array(
						'label'       => __( 'URL', 'entire-user-sync' ),
						'type'        => 'url',
						'placeholder' => 'https://example.com',
					),
					'active' => array(
						'label' => __( 'Active', 'entire-user-sync' ),
						'type'  => 'checkbox',
					),
					'sso'    => array(
						'label' => __( 'Sign-On', 'entire-user-sync' ),
						'type'  => 'checkbox',
					),
				),
			),
		);
	}
}
