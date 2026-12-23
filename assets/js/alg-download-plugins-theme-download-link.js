/**
 * Download Plugins and Themes from Dashboard - Theme Download Link JS
 *
 * @version 2.1.0
 * @since   1.1.0
 *
 * @author WPFactory
 */

jQuery(document).ready(function () {
	function addLinks() {
		jQuery("div.theme[data-slug] div.theme-actions").each(function () {
			if (jQuery(this).find(".alg_download_theme").length) {
				return;
			}
			let theme_name = jQuery(this).parents("div.theme").attr("data-slug");
			let url = new URL(algDownloadPluginsDashboard.themesURL);
			let params = new URLSearchParams(url.search);
			params.set("alg_download_theme", theme_name);
			params.set(
				algDownloadPluginsDashboard.nonce.param,
				algDownloadPluginsDashboard.nonce.value,
			);
			url.search = params.toString();
			jQuery(this).append(
				'<a class="button alg_download_theme" href="' +
					url.toString() +
					'">' +
					algDownloadPluginsDashboard.downloadLinkText +
					"</a>",
			);
		});
	}
	addLinks();

	// WordPress adds more themes on scroll, and builds the list again on search.
	let browser = document.querySelector(".theme-browser");
	if (browser && window.MutationObserver) {
		new MutationObserver(addLinks).observe(browser, {
			childList: true,
			subtree: true,
		});
	}
});
