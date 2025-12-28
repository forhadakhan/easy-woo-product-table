/**
 * Frontend JavaScript.
 *
 * Handles interactivity for the product table on the frontend:
 * 1. AJAX Pagination & Filtering.
 * 2. Search input behavior (clear button, auto-show).
 * 3. Quantity synchronization for 'Add to Cart'.
 * 4. Bulk Add to Cart functionality.
 *
 * @package EasyWooProductTable
 * @since 1.0.0
 */

jQuery(document).ready(function ($) {
	"use strict";

	/**
	 * 1. Search & Filter Form Submission
	 * Intercepts the form submit to perform an AJAX refresh instead of a page reload.
	 */
	$(document).on("submit", ".ewpt-control-form", function (e) {
		e.preventDefault();
		var form = $(this);
		// Reset to page 1 on new search/filter
		form.find('input[name="paged"]').val(1);
		fetchTableData(form);
	});

	/**
	 * 2. Pagination Clicks
	 * Intercepts standard WordPress pagination links.
	 */
	$(document).on("click", ".ewpt-pagination a", function (e) {
		e.preventDefault();
		var link = $(this).attr("href");
		var form = $(this)
			.closest(".ewpt-container")
			.find(".ewpt-control-form");

		// Extract page number from URL
		var paged = 1;
		var match = link.match(/paged=(\d+)/) || link.match(/\/page\/(\d+)/);
		if (match) {
			paged = match[1];
		}

		form.find('input[name="paged"]').val(paged);
		fetchTableData(form);
	});

	/**
	 * 3. Search UI: Reset 'X' Button Visibility
	 */
	$(document).on("keyup change", ".ewpt-search-input", function () {
		var val = $(this).val();
		var resetBtn = $(this).siblings(".ewpt-search-reset");
		val.length > 0 ? resetBtn.show() : resetBtn.hide();
	});

	/**
	 * 4. Search UI: Reset Button Action
	 */
	$(document).on("click", ".ewpt-search-reset", function () {
		var input = $(this).siblings(".ewpt-search-input");
		var form = $(this).closest("form");
		input.val("");
		$(this).hide();
		form.submit(); // Trigger refresh
	});

	/**
	 * 5. Quantity Sync
	 * Syncs the custom quantity input with the WooCommerce Add to Cart button's data attribute.
	 */
	$(document).on("change keyup", ".ewpt-qty-input", function () {
		var input = $(this);
		var val = parseInt(input.val());
		var max = parseInt(input.attr("max"));
		var min = parseInt(input.attr("min")) || 1;

		var wrap = input.closest(".ewpt-add-to-cart-wrap");
		var button = wrap.find(".add_to_cart_button");

		// Logic: if max is defined (not NaN) AND val exceeds max
		if (!isNaN(max) && val > max) {
			val = max;
			input.val(max);
		}

		// Logic: if val is less than min (or empty/NaN)
		if (val < min || isNaN(val)) {
			// Let user type, but clamp for button data
			if (isNaN(val)) val = min;
		}

		if (button.length) {
			button.attr("data-quantity", val);
		}
	});

	/**
	 * Core AJAX Function: Fetch Table Data
	 *
	 * @param {jQuery} form The search/filter form element.
	 */
	function fetchTableData(form) {
		var wrapper = form.closest(".ewpt-container");
		var tableId = wrapper.data("table-id");
		var tableContent = wrapper.find(".ewpt-table-content");

		if (!tableId) return;

		wrapper.addClass("ewpt-loading");

		var data = form.serializeArray();
		data.push({ name: "action", value: "ewpt_load_table_data" });
		data.push({ name: "table_id", value: tableId });
		data.push({ name: "security", value: ewpt_vars.nonce });

		$.ajax({
			url: ewpt_vars.ajax_url,
			type: "POST",
			data: data,
			success: function (response) {
				if (response.success) {
					tableContent.html(response.data.html);
					// Re-run any necessary JS logic on the new content here if needed
				}
				wrapper.removeClass("ewpt-loading");
			},
			error: function () {
				wrapper.removeClass("ewpt-loading");
			},
		});
	}

	/**
	 * 6. Bulk Add to Cart Logic
	 */

	// Helper: Toggle "Add Selected" button state based on checkboxes
	function updateBulkButton(wrapper) {
		var checkedCount = wrapper.find(".ewpt-bulk-checkbox:checked").length;
		var btn = wrapper.find(".ewpt-bulk-add-btn");
		if (checkedCount > 0) {
			btn.removeAttr("disabled").text(
				ewpt_vars.i18n_add_selected + " (" + checkedCount + ")"
			);
		} else {
			btn.attr("disabled", "disabled").text(ewpt_vars.i18n_add_selected);
		}
	}

	// Handle "Select All" in header
	$(document).on("change", ".ewpt-select-all", function () {
		var wrapper = $(this).closest(".ewpt-container");
		var isChecked = $(this).is(":checked");
		wrapper.find(".ewpt-bulk-checkbox").prop("checked", isChecked);
		updateBulkButton(wrapper);
	});

	// Handle Individual Checkbox
	$(document).on("change", ".ewpt-bulk-checkbox", function () {
		var wrapper = $(this).closest(".ewpt-container");
		// If one is unchecked, uncheck "Select All"
		if (!$(this).is(":checked")) {
			wrapper.find(".ewpt-select-all").prop("checked", false);
		}
		updateBulkButton(wrapper);
	});

	// Handle "Add Selected to Cart" Click
	$(document).on("click", ".ewpt-bulk-add-btn", function (e) {
		e.preventDefault();
		var btn = $(this);
		var wrapper = btn.closest(".ewpt-container");
		var items = [];

		// 1. Gather Data
		wrapper.find(".ewpt-bulk-checkbox:checked").each(function () {
			var checkbox = $(this);
			var row = checkbox.closest("tr");
			var pid = checkbox.val();

			// Check if there is a quantity input in this row
			var qtyInput = row.find(".ewpt-qty-input");
			var qty = qtyInput.length ? qtyInput.val() : 1;

			items.push({
				id: pid,
				qty: qty,
			});
		});

		if (items.length === 0) return;

		// 2. Visual Feedback
		btn.addClass("ewpt-loading").prop("disabled", true);

		// 3. Send AJAX
		$.ajax({
			url: ewpt_vars.ajax_url,
			type: "POST",
			data: {
				action: "ewpt_bulk_add_to_cart",
				items: items,
				security: ewpt_vars.nonce,
			},
			success: function (response) {
				btn.removeClass("ewpt-loading");
				if (response.success) {
					// Trigger WooCommerce Cart Fragment Refresh (Update Mini Cart)
					$(document.body).trigger("wc_fragment_refresh");

					// Show success message temporarily
					// var originalText = btn.text(); // stored logically, refreshed below
					btn.text(response.data.message);

					// Reset Checkboxes
					wrapper
						.find(".ewpt-bulk-checkbox, .ewpt-select-all")
						.prop("checked", false);

					// Revert button text after 3 seconds
					setTimeout(function () {
						btn.text(ewpt_vars.i18n_add_selected);
						updateBulkButton(wrapper); // Will disable the button since checkboxes are empty
					}, 3000);
				} else {
					alert(response.data); // Error message
					btn.removeAttr("disabled");
				}
			},
			error: function () {
				btn.removeClass("ewpt-loading").removeAttr("disabled");
				alert("Error processing request.");
			},
		});
	});
});
