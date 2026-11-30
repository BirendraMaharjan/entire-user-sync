<?php
/**
 * Admin configuration page template.
 *
 * @version 1.0.1
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="entireus-tabs-wrap">
	<?php $setting->navigation(); ?>
</div>

<?php settings_errors( $setting->setting_option_name ); ?>

<?php foreach ( $sections as $entireus_section_key => $entireus_section ) : ?>
	<section
		class="entire-setting-section <?php echo esc_attr( $active_tab === $entireus_section_key ? 'is-active' : '' ); ?>"
		data-section="<?php echo esc_attr( $entireus_section_key ); ?>"
	>
		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<header class="entireus-card-head">
				<h2 class="entireus-card-head__title">
					<?php echo esc_html( $entireus_section['title'] ); ?>
				</h2>

				<?php if ( ! empty( $entireus_section['description'] ) ) : ?>
					<p class="entireus-card-head__desc">
						<?php echo esc_html( $entireus_section['description'] ); ?>
					</p>
				<?php endif; ?>
			</header>

			<?php settings_fields( $setting->setting_option_name . '_' . $entireus_section_key . '_group' ); ?>
			<?php do_settings_sections( $setting->setting_option_name . '_' . $entireus_section_key ); ?>

			<footer class="entire-section-footer">
				<?php submit_button( __( 'Save Changes', 'entire-user-sync' ), 'primary', 'submit', false ); ?>

				<button
					type="button"
					class="button button-secondary entire-setting-reset"
					data-section="<?php echo esc_attr( $entireus_section_key ); ?>"
				>
					<span class="dashicons dashicons-image-rotate"></span>
					<?php esc_html_e( 'Reset Default', 'entire-user-sync' ); ?>
				</button>

				<span class="entire-setting-reset-notice"></span>
			</footer>
		</form>
	</section>
<?php endforeach; ?>
