(function($) {
	"use strict"
	
	// Preloader
	$(window).on('load', function() {
		$("#preloader").delay(600).fadeOut();
	});

	// Mobile Toggle Btn: the drawer is opened and closed by js/nav-sheet.js, which
	// also locks the page behind it and moves focus into the sheet. Binding the
	// button here as well would toggle twice and open nothing.
	
})(jQuery);