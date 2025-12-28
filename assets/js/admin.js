/**
 * Admin JavaScript.
 *
 * Handles the interactivity for the plugin settings page, including:
 * 1. Column reordering (jQuery UI Sortable).
 * 2. Select2 initialization for dropdowns and AJAX search.
 * 3. Conditional display of settings fields.
 * 4. Syncing active columns with the "Hide on Mobile" selector.
 *
 * @package EasyWooProductTable
 * @since 1.0.0
 */

jQuery(document).ready(function ($) {
	"use strict";

	/**
	 * 1. Initialize Sortable for Columns
	 */
	var columnList = $("#ewpt-sortable-columns");
	if (columnList.length) {
		columnList.sortable({
			placeholder: "ui-state-highlight",
			handle: ".dashicons-sort",
			update: function (event, ui) {
				// Trigger an event so we can sync the Mobile Hide dropdown
				columnList.trigger("sortupdate");
			},
		});
	}

	/**
	 * 2. Initialize Select2
	 */
	if ($.fn.select2) {
		// Standard Select2 for categories/static lists
		$(".ewpt-select2").select2({ width: "100%" });

		// AJAX Select2 for Product Search
		$(".ewpt-product-search").select2({
			placeholder: "Search for a product...",
			minimumInputLength: 3,
			width: "100%",
			ajax: {
				url:
					typeof ewpt_vars !== "undefined"
						? ewpt_vars.ajax_url
						: ajaxurl,
				dataType: "json",
				delay: 250,
				data: function (params) {
					return {
						action: "ewpt_search_products",
						term: params.term,
						nonce:
							typeof ewpt_vars !== "undefined"
								? ewpt_vars.nonce
								: "",
					};
				},
				processResults: function (data) {
					// Select2 expects format: { results: [ {id: 1, text: 'Name'} ] }
					return { results: data.data };
				},
				cache: true,
			},
		});
	}

	/**
	 * 3. Toggle Product Source Rows
	 * Shows/Hides Categories or Product Search based on "Source Type" selection.
	 */
	var sourceSelect = $("#ewpt_source_type");
	var catRow = $("#ewpt_row_categories");
	var prodRow = $("#ewpt_row_products");

	function toggleSourceRows() {
		if (!sourceSelect.length) return;

		catRow.hide();
		prodRow.hide();

		var val = sourceSelect.val();

		if (val === "category") {
			catRow.show();
		} else if (val === "specific") {
			prodRow.show();
		}
	}

	if (sourceSelect.length) {
		sourceSelect.on("change", toggleSourceRows);
		// Run on load
		toggleSourceRows();
	}

	/**
	 * 4. Live Sync: Active Columns -> Hide on Mobile Dropdown
	 * When a user checks/unchecks a column or reorders them, update the
	 * "Hide on Mobile" dropdown to only show currently active columns.
	 */
	var mobileSelect = $("#ewpt_mobile_hide");

	function syncMobileColumns() {
		if (!mobileSelect.length || !columnList.length) return;

		// Get currently selected values to preserve them if possible
		var currentSelection = mobileSelect.val() || [];

		// Clear options
		mobileSelect.empty();

		// Loop through active (checked) columns in the sortable list
		columnList.find('input[type="checkbox"]:checked').each(function () {
			var checkbox = $(this);
			var val = checkbox.val();
			// Get the label text (wrapped in <strong>)
			var label = checkbox.closest("label").find("strong").text();

			// Check if it was previously selected in the mobile dropdown
			var isSelected = currentSelection.indexOf(val) !== -1;

			// Append new option
			mobileSelect.append(new Option(label, val, isSelected, isSelected));
		});

		// Trigger change to update Select2 UI
		mobileSelect.trigger("change");
	}

	if (mobileSelect.length) {
		// Initialize Select2 on the mobile dropdown if not already done
		if (
			$.fn.select2 &&
			!mobileSelect.hasClass("select2-hidden-accessible")
		) {
			mobileSelect.select2({ width: "100%" });
		}

		// Listen for changes in the column list
		columnList.on("change", 'input[type="checkbox"]', syncMobileColumns);
		columnList.on("sortupdate", syncMobileColumns);
	}
});
