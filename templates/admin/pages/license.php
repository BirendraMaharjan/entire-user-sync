<?php
/**
 * Admin license page template.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="entireus-card">
	<div class="entireus-card-head">
		<h2 class="entireus-card-head__title"><?php esc_html_e( 'License', 'entire-user-sync' ); ?></h2>
		<p class="entireus-card-head__desc">
			<?php esc_html_e( 'Entire User Sync is free software, released under the GNU General Public License version 2 or later.', 'entire-user-sync' ); ?>
		</p>
	</div>

	<div class="entireus-card-body">
		<div class="entireus-license">
			<span class="entireus-license__icon" aria-hidden="true">
				<span class="dashicons dashicons-shield-alt"></span>
			</span>

			<div>
				<p>
					<?php
					esc_html_e(
						'This plugin is distributed in the hope that it will be useful, but without any warranty.',
						'entire-user-sync'
					);
					?>
				</p>

				<p>
					<a
						class="button"
						href="<?php echo esc_url( 'https://www.gnu.org/licenses/gpl-2.0.html' ); ?>"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php esc_html_e( 'Read the GNU GPL v2', 'entire-user-sync' ); ?>
					</a>
				</p>
			</div>
		</div>
	</div>
</div>
