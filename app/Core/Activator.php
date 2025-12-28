<?php
namespace EasyWooProductTable\Core;

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @package EasyWooProductTable\Core
 * @since 1.0.0
 */
class Activator
{
    /**
     * Activate the plugin.
     *
     * Flushes rewrite rules to ensure that any potential URL conflicts are resolved.
     * Note: Since our CPT is not public and has no rewrite rules, this is mostly
     * a housekeeping step for best practice compliance.
     *
     * @since 1.0.0
     * @return void
     */
    public static function activate()
    {
        // Flush rewrite rules to prevent 404s for custom permalinks.
        // This is a standard WordPress activation step.
        flush_rewrite_rules();
    }
}
