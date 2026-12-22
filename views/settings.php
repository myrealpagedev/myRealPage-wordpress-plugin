<?php
/**
 * The settings page, included by MRPListing::optionsPage().
 *
 * @var array|null $notice array(type, text) of the last action
 * @var string $settingsUrl
 * @var array $config listings configuration
 * @var array $cache DBCache::getCacheUsage()
 * @var mixed $debug stored debug option
 */
if (!defined('ABSPATH')) {
    exit;
}

$configVersion = isset($config['version']) ? $config['version'] : '0.0';
?>
<div class="wrap mrp-settings">
	<h1>myRealPage Listings <span class="mrp-settings-version">Plugin <?php echo esc_html(MRPIDX_PLUGIN_VERSION) ?></span></h1>
	<hr class="wp-header-end">

	<?php if ($notice): ?>
		<div class="notice notice-<?php echo esc_attr($notice[0]) ?> is-dismissible"><p><?php echo esc_html($notice[1]) ?></p></div>
	<?php endif ?>

	<div class="mrp-cards">
		<div class="mrp-card mrp-card-wide">
			<h2><label for="mrp_google_api_key">Google Maps API key</label></h2>
			<p>Used by the maps on your listing pages.</p>
			<form method="post" action="<?php echo esc_url($settingsUrl) ?>" class="mrp-card-row">
				<?php wp_nonce_field('mrp_save') ?>
				<input type="hidden" name="mrp_action" value="save">
				<input type="text" id="mrp_google_api_key" name="mrp_google_api_key" class="regular-text code" autocomplete="off" spellcheck="false" value="<?php echo esc_attr($this->getOption('mrp_google_api_key')) ?>">
				<button type="submit" class="button button-primary">Save Changes</button>
			</form>
		</div>

		<div class="mrp-card">
			<h2>Listings configuration</h2>
			<p>Tells the plugin which addresses on your site show listings. It is updated from myRealPage every hour.</p>
			<dl>
				<dt>Version</dt>
				<dd><?php echo $configVersion === '0.0' ? 'Built-in, not updated yet' : esc_html($configVersion) ?></dd>
			</dl>
			<form method="post" action="<?php echo esc_url($settingsUrl) ?>">
				<?php wp_nonce_field('mrp_refresh_config') ?>
				<input type="hidden" name="mrp_action" value="refresh_config">
				<button type="submit" class="button">Refresh Now</button>
			</form>
			<details>
				<summary>Technical details</summary>
				<?php foreach ($config as $name => $value): ?>
					<?php if ($name === 'managed_urls' && is_array($value)): ?>
						<h3>Managed URLs</h3>
						<ul>
							<?php foreach ($value as $pattern => $cached): ?>
								<li><code><?php echo esc_html($pattern) ?></code><?php echo $cached ? ' cached' : '' ?></li>
							<?php endforeach ?>
						</ul>
					<?php elseif ($name !== 'version'): ?>
						<h3><?php echo esc_html($name === 'replaceable_titles' ? 'Replaceable titles' : $name) ?></h3>
						<pre><?php echo esc_html(print_r($value, true)) ?></pre>
					<?php endif ?>
				<?php endforeach ?>
			</details>
		</div>

		<div class="mrp-card">
			<h2>Cache</h2>
			<p>Files kept on your site so that listing pages load faster. It is cleared every hour.</p>
			<dl>
				<dt>Items</dt>
				<dd><?php echo $cache['created'] === 'Yes' ? esc_html($cache['object_count']) : 'Not available: the database table is missing' ?></dd>
				<dt>Last updated</dt>
				<dd><?php echo $cache['last_updated'] === '-' ? 'Never' : esc_html($cache['last_updated']) ?></dd>
			</dl>
			<form method="post" action="<?php echo esc_url($settingsUrl) ?>">
				<?php wp_nonce_field('mrp_clear_cache') ?>
				<input type="hidden" name="mrp_action" value="clear_cache">
				<button type="submit" class="button">Clear Cache</button>
			</form>
		</div>

		<div class="mrp-card mrp-card-wide">
			<h2>Logs</h2>
			<p>myRealPage support may ask you for this file when something is not working.</p>
			<div class="mrp-card-row">
				<a class="button" href="<?php echo esc_url(wp_nonce_url(add_query_arg('mrp_action', 'download_logs', $settingsUrl), 'mrp_download_logs')) ?>">Download Logs</a>
				<form method="post" action="<?php echo esc_url($settingsUrl) ?>">
					<?php wp_nonce_field('mrp_clear_logs') ?>
					<input type="hidden" name="mrp_action" value="clear_logs">
					<button type="submit" class="button">Clear Logs</button>
				</form>
				<?php if ($debug): ?>
					<form method="post" action="<?php echo esc_url($settingsUrl) ?>">
						<?php wp_nonce_field('mrp_debug_off') ?>
						<input type="hidden" name="mrp_action" value="debug_off">
						<button type="submit" class="button">Turn Off Debug Logging</button>
					</form>
				<?php endif ?>
			</div>
		</div>
	</div>
</div>
