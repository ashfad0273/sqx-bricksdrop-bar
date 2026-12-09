<?php
/**
 * Plugin Name: SquidX Bricksdrop bar
 * Version: 1.0.1
 * Update URI: https://github.com/ashfad0273/sqx-bricksdrop-bar
 * Description: A floating button stack on our template demo sites ("Get this template", "Unlock all templates", "Hire us", "Built with Bricks"), like the Framer template bar. Shows only on our own hosts, so a restored copy on a customer's site renders nothing, and the export filter leaves it out of backups.
 *
 * Install: Plugins > Add New > Upload the zip, activate (or copy the folder to wp-content/plugins/ or the
 * file to mu-plugins/). Then Settings > Bricksdrop bar: paste the template's own page on Bricksdrop
 * (https://bricksdrop.io/templates/details/<id>). Without it the first button goes to
 * https://bricksdrop.io/templates. Instead of the settings page you can define in wp-config.php:
 *
 *     define('SQX_BD_TEMPLATE_URL', 'https://bricksdrop.io/templates/details/<id>');
 *
 * Optional constants:
 *   SQX_BD_PRICING_URL   default https://bricksdrop.io/pricing
 *   SQX_BD_HIRE_URL      default https://cal.com/squidx/15min?user=squidx
 *   SQX_BD_HOSTS         array of host names the bar may show on (default sqxpreview.com, thesquidx.com)
 *   SQX_BD_BAR           false turns the bar off for this site
 * Filter `sqx_bd_bar_items` changes the buttons: array of [label, url, kind] (kind: light | dark | brand).
 * Add ?sqx_bar=0 to any URL to hide it (for screenshots).
 *
 * House rules it follows: no emoji (SVG icon), colours fade in 350ms, press scale, no outline
 * (keyboard focus uses the hover look), phones show the same buttons, slightly smaller.
 */

if (!defined('ABSPATH')) exit;

function sqx_bd_on_our_host() {
	$hosts = defined('SQX_BD_HOSTS') ? SQX_BD_HOSTS : array('sqxpreview.com', 'thesquidx.com');
	$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
	foreach ((array) $hosts as $h) {
		if ($host === $h || substr($host, -strlen('.' . $h)) === '.' . $h) return true;
	}
	return false;
}
if (!sqx_bd_on_our_host()) return;

// Updates from GitHub Releases (ashfad0273/sqx-bricksdrop-bar): a release whose tag is higher than
// this file's Version installs by itself. The release must carry sqx-bricksdrop-bar.zip (the
// GitHub Action in this repo builds it when a v* tag is pushed).
define('SQX_BD_VERSION', '1.0.1');
define('SQX_BD_REPO', 'ashfad0273/sqx-bricksdrop-bar');
function sqx_bd_latest_release() {
	$cached = get_site_transient('sqx_bd_release');
	if (is_array($cached)) return $cached;
	$out = array();
	$res = wp_remote_get('https://api.github.com/repos/' . SQX_BD_REPO . '/releases/latest', array('timeout' => 8, 'headers' => array('Accept' => 'application/vnd.github+json', 'User-Agent' => 'sqx-bricksdrop-bar')));
	if (!is_wp_error($res) && 200 === wp_remote_retrieve_response_code($res)) {
		$j = json_decode(wp_remote_retrieve_body($res), true);
		if (is_array($j) && !empty($j['tag_name'])) {
			foreach ((array) ($j['assets'] ?? array()) as $a) {
				if (isset($a['name']) && 'sqx-bricksdrop-bar.zip' === $a['name']) $out['package'] = $a['browser_download_url'];
			}
			$out['version'] = ltrim($j['tag_name'], 'vV');
			$out['url'] = $j['html_url'] ?? 'https://github.com/' . SQX_BD_REPO;
			$out['notes'] = $j['body'] ?? '';
		}
	}
	set_site_transient('sqx_bd_release', $out, $out ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS); // retry sooner after a failure
	return $out;
}
$sqx_bd_basename = plugin_basename(__FILE__);
add_filter('update_plugins_github.com', function ($update, $data, $file) use ($sqx_bd_basename) {
	if ($file !== $sqx_bd_basename) return $update;
	$r = sqx_bd_latest_release();
	if (empty($r['version']) || empty($r['package'])) return $update;
	return array('slug' => 'sqx-bricksdrop-bar', 'version' => $r['version'], 'url' => $r['url'], 'package' => $r['package']);
}, 10, 3);
add_filter('auto_update_plugin', function ($auto, $item) use ($sqx_bd_basename) {
	return (isset($item->plugin) && $item->plugin === $sqx_bd_basename) ? true : $auto;
}, 10, 2);

// "Settings" link on the Plugins page row
add_filter('plugin_action_links_' . $sqx_bd_basename, function ($links) {
	array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=sqx-bd')) . '">Settings</a>');
	return $links;
});

// Settings page: Settings > Bricksdrop bar
add_action('admin_init', function () {
	register_setting('sqx_bd', 'sqx_bd_template_url', array('type' => 'string', 'sanitize_callback' => 'esc_url_raw'));
	register_setting('sqx_bd', 'sqx_bd_off', array('type' => 'string', 'sanitize_callback' => function ($v) { return $v ? '1' : ''; }));
});
add_action('admin_menu', function () {
	add_options_page('Bricksdrop bar', 'Bricksdrop bar', 'manage_options', 'sqx-bd', function () {
		?>
		<div class="wrap"><h1>Bricksdrop bar</h1>
		<form method="post" action="options.php"><?php settings_fields('sqx_bd'); ?>
			<table class="form-table">
				<tr><th><label for="sqx_bd_template_url">This template on Bricksdrop</label></th>
					<td><input type="url" class="regular-text" id="sqx_bd_template_url" name="sqx_bd_template_url" value="<?php echo esc_attr(get_option('sqx_bd_template_url', '')); ?>" placeholder="https://bricksdrop.io/templates/details/..."><p class="description">The "Get this template" button goes here. Empty = https://bricksdrop.io/templates.</p></td></tr>
				<tr><th>Show the bar</th>
					<td><label><input type="checkbox" name="sqx_bd_off" value="1" <?php checked(get_option('sqx_bd_off'), '1'); ?>> Hide the bar on this site</label></td></tr>
			</table>
			<?php submit_button(); ?>
		</form></div>
		<?php
	});
});

add_action('wp_footer', function () {
	if (defined('SQX_BD_BAR') && !SQX_BD_BAR) return;
	if ('1' === get_option('sqx_bd_off')) return;
	if (is_admin() || is_customize_preview() || is_feed() || is_embed()) return;
	if (isset($_GET['bricks']) || isset($_GET['sqx_bar']) && '0' === $_GET['sqx_bar']) return; // builder canvas, screenshots
	if (function_exists('bricks_is_builder') && bricks_is_builder()) return;

	$tpl     = get_option('sqx_bd_template_url') ?: (defined('SQX_BD_TEMPLATE_URL') ? SQX_BD_TEMPLATE_URL : 'https://bricksdrop.io/templates');
	$pricing = defined('SQX_BD_PRICING_URL') ? SQX_BD_PRICING_URL : 'https://bricksdrop.io/pricing';
	$hire    = defined('SQX_BD_HIRE_URL') ? SQX_BD_HIRE_URL : 'https://cal.com/squidx/15min?user=squidx';
	$items = apply_filters('sqx_bd_bar_items', array(
		array('Get this template', $tpl, 'light'),
		array('Unlock all templates', $pricing, 'dark'),
		array('Hire us for a custom site', $hire, 'brand'),
	));

	$utm = function ($url) {
		if (false === strpos($url, 'bricksdrop.io')) return $url;
		return add_query_arg(array('utm_source' => 'template-demo', 'utm_medium' => 'bar', 'utm_campaign' => sanitize_title(get_bloginfo('name'))), $url);
	};
	?>
<div class="sqx-bd" id="sqx-bd" role="complementary" aria-label="Template links" hidden>
	<div class="sqx-bd__list">
		<?php foreach ($items as $i => $it) : ?>
			<a class="sqx-bd__btn sqx-bd__btn--<?php echo esc_attr($it[2]); ?>" href="<?php echo esc_url($utm($it[1])); ?>" target="_blank" rel="noopener"><?php echo esc_html($it[0]); ?></a>
		<?php endforeach; ?>
		<button type="button" class="sqx-bd__close" aria-label="Close template links">
		<svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m2 2 8 8M10 2 2 10"/></svg>
		</button>
	</div>
</div>
<style>
#sqx-bd{--sqx-ease:cubic-bezier(.22,1,.36,1);position:fixed;right:20px;bottom:20px;z-index:99999;font:600 13px/1 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;letter-spacing:.04em;text-transform:uppercase;-webkit-font-smoothing:antialiased;opacity:0;transform:translateY(8px);transition:opacity .35s var(--sqx-ease),transform .35s var(--sqx-ease)}
#sqx-bd.is-in{opacity:1;transform:none}
#sqx-bd.is-out{opacity:0;transform:translateY(8px);pointer-events:none;transition-duration:.18s}
#sqx-bd *{box-sizing:border-box;outline:none!important;-webkit-tap-highlight-color:transparent}
#sqx-bd .sqx-bd__list{display:flex;flex-direction:column;align-items:stretch;gap:8px;width:240px}
#sqx-bd .sqx-bd__btn{display:flex;align-items:center;justify-content:center;height:40px;padding:0 16px;white-space:nowrap;border:1px solid transparent;border-radius:10px;font:inherit;letter-spacing:inherit;text-transform:inherit;text-decoration:none;cursor:pointer;box-shadow:0 2px 10px rgba(0,0,0,.18);transition:background-color .35s var(--sqx-ease),color .35s var(--sqx-ease),border-color .35s var(--sqx-ease),transform .12s ease-out}
#sqx-bd .sqx-bd__btn:active{transform:scale(.97)}
#sqx-bd .sqx-bd__btn--light{background:#fff;color:#030712;border-color:rgba(0,0,0,.08)}
#sqx-bd .sqx-bd__btn--dark{background:#030712;color:#fff;border-color:rgba(255,255,255,.14)}
#sqx-bd .sqx-bd__btn--brand{background:#ffd53e;color:#030712}
#sqx-bd .sqx-bd__btn--light:focus-visible{background:#ffd53e;color:#030712;border-color:#ffd53e}
#sqx-bd .sqx-bd__btn--dark:focus-visible{background:#fff;color:#030712}
#sqx-bd .sqx-bd__btn--brand:focus-visible{background:#030712;color:#fff}
@media (hover:hover){
#sqx-bd .sqx-bd__btn--light:hover{background:#ffd53e;color:#030712;border-color:#ffd53e}
#sqx-bd .sqx-bd__btn--dark:hover{background:#fff;color:#030712;border-color:rgba(0,0,0,.12)}
#sqx-bd .sqx-bd__btn--brand:hover{background:#030712;color:#fff}
}
#sqx-bd .sqx-bd__close{align-self:flex-end;display:grid;place-items:center;width:34px;height:34px;padding:0;border:0;border-radius:50%;background:#030712;color:#fff;cursor:pointer;box-shadow:0 2px 10px rgba(0,0,0,.18);transition:background-color .35s var(--sqx-ease),color .35s var(--sqx-ease),transform .12s ease-out}
#sqx-bd .sqx-bd__close:active{transform:scale(.97)}
#sqx-bd .sqx-bd__close:focus-visible{background:#fff;color:#030712}
@media (hover:hover){#sqx-bd .sqx-bd__close:hover{background:#fff;color:#030712}}
@media (max-width:767px){
#sqx-bd{right:12px;bottom:12px}
#sqx-bd .sqx-bd__btn{letter-spacing:.02em}
#sqx-bd .sqx-bd__list{width:min(216px,calc(100vw - 24px));gap:6px}
#sqx-bd .sqx-bd__btn{height:36px;font-size:12px}
}
@media (prefers-reduced-motion:reduce){#sqx-bd,#sqx-bd *{transition-duration:.01ms!important}}
@media print{#sqx-bd{display:none}}
</style>
<script>
(function(){
	var bar=document.getElementById('sqx-bd');
	if(!bar)return;
	bar.hidden=false;
	requestAnimationFrame(function(){requestAnimationFrame(function(){bar.classList.add('is-in');});});
	bar.querySelector('.sqx-bd__close').addEventListener('click',function(){
		bar.classList.add('is-out');
		setTimeout(function(){bar.hidden=true;},200);
	});
	document.addEventListener('touchstart',function(){},{passive:true});
})();
</script>
	<?php
}, 99);
