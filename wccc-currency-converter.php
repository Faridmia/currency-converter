<?php
/**
 * Plugin Name: WooCommerce Currency Converter
 * Plugin URI:  https://example.com/
 * Description: Simple currency converter widget for WooCommerce or any page. Uses Yahoo Finance Spark API for live exchange rates. Provides a shortcode [wccc_converter].
 * Version:     1.0.0
 * Author:      Farid Mia
 * Text Domain: wccc
 * Requires PHP: 7.4
 * License:     GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'WCCC_VERSION', '1.0.0' );
define( 'WCCC_FILE', __FILE__ );
define( 'WCCC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCCC_URL', plugin_dir_url( __FILE__ ) );

require_once WCCC_DIR . 'includes/currencies.php';
require_once WCCC_DIR . 'includes/rest.php';

/**
 * Register frontend assets
 */
function wccc_register_assets() {
    wp_register_style(
        'wccc-converter',
        WCCC_URL . 'assets/css/converter.css',
        [],
        WCCC_VERSION
    );

    wp_register_script(
        'wccc-converter',
        WCCC_URL . 'assets/js/converter.js',
        [ 'wp-i18n' ],
        WCCC_VERSION,
        true
    );

    // Localize REST info
    wp_add_inline_script(
        'wccc-converter',
        'window.wcccRest = ' . wp_json_encode([
            'endpoint' => esc_url_raw( rest_url( 'wccc/v1/convert' ) ),
            'nonce'    => wp_create_nonce( 'wp_rest' ),
        ]),
        'before'
    );
}
add_action( 'init', 'wccc_register_assets' );

/**
 * Shortcode to render the converter widget
 */
function wccc_converter_shortcode( $atts ) {
    wp_enqueue_style( 'wccc-converter' );
    wp_enqueue_script( 'wccc-converter' );

    $currencies = wccc_get_currencies();

    ob_start();
    ?>
    <div class="wccc-card">
        <div class="wccc-field">
            <label><?php esc_html_e( 'Enter Amount', 'wccc' ); ?></label>
            <input type="number" class="wccc-amount" min="0" step="0.01" value="100" />
        </div>

        <div class="wccc-row">
            <div class="wccc-field wccc-select">
                <label><?php esc_html_e( 'From', 'wccc' ); ?></label>
                <select class="wccc-from">
                    <?php foreach ( $currencies as $code => $c ) : ?>
                        <option value="<?php echo esc_attr( $code ); ?>">
                            <?php echo esc_html( $c['flag'] . ' ' . $code . ' ' . $c['symbol'] ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="wccc-swap" type="button" aria-label="<?php esc_attr_e('Swap', 'wccc'); ?>">&#8646;</button>

            <div class="wccc-field wccc-select">
                <label><?php esc_html_e( 'To', 'wccc' ); ?></label>
                <select class="wccc-to">
                    <?php foreach ( $currencies as $code => $c ) : ?>
                        <option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, 'USD' ); ?>>
                            <?php echo esc_html( $c['flag'] . ' ' . $code . ' ' . $c['symbol'] ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button class="wccc-submit" type="button"><?php esc_html_e( 'Get Exchanged Amount', 'wccc' ); ?></button>

        <div class="wccc-result" aria-live="polite"></div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'wccc_converter', 'wccc_converter_shortcode' );

/**
 * Optional: add a WooCommerce widget area block using a simple hook
 * Users can place [wccc_converter] via a shortcode block on product/cart pages.
 */
