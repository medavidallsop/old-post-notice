import './admin.scss';

jQuery(document).ready(function ($) {
	if ($('.old-post-notice-color-picker').length > 0) {
		$('.old-post-notice-color-picker').wpColorPicker();
	}
});
