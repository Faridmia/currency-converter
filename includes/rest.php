<?php
if (! defined('ABSPATH')) exit;

/**
 * Register REST route: /wp-json/wccc/v1/convert
 * Body: { from: 'BDT', to: 'AFN', amount: 100 }
 */
add_action('rest_api_init', function () {
    register_rest_route('wccc/v1', '/convert', [
        'methods'  => 'POST',
        'callback' => 'wccc_convert_handler',
        'permission_callback' => '__return_true',
        'args' => [
            'from'   => ['required' => true],
            'to'     => ['required' => true],
            'amount' => ['required' => true],
        ]
    ]);
});

/**
 * Fetch single pair rate from Yahoo (currency to USD).
 */
function wccc_fetch_rate_from_yahoo($from, $to = 'USD')
{
    $pair = strtoupper($from . $to) . '=X';
    $url  = 'https://query1.finance.yahoo.com/v7/finance/spark?symbols=' . rawurlencode($pair);

    $res = wp_remote_get($url, [
        'timeout' => 10,
        'headers' => ['Accept' => 'application/json'],
    ]);

    if (is_wp_error($res)) return new WP_Error('wccc_http_error', $res->get_error_message());
    $code = wp_remote_retrieve_response_code($res);
    if ($code < 200 || $code >= 300) return new WP_Error('wccc_bad_status', 'HTTP ' . $code);

    $body = wp_remote_retrieve_body($res);
    $json = json_decode($body, true);

    $rate = null;
    if (isset($json['spark']['result'][0]['response'][0]['indicators']['quote'][0]['close'])) {
        $arr = array_filter($json['spark']['result'][0]['response'][0]['indicators']['quote'][0]['close'], function ($v) {
            return $v !== null;
        });
        if (! empty($arr)) {
            $vals = array_values($arr);
            $rate = end($vals);
        }
    }
    if ($rate === null && isset($json['spark']['result'][0]['response'][0]['meta']['regularMarketPrice'])) {
        $rate = floatval($json['spark']['result'][0]['response'][0]['meta']['regularMarketPrice']);
    }
    if ($rate === null && isset($json['spark']['result'][0]['response'][0]['meta']['previousClose'])) {
        $rate = floatval($json['spark']['result'][0]['response'][0]['meta']['previousClose']);
    }

    if ($rate === null) {
        return new WP_Error('wccc_no_rate', 'Unable to parse rate from Yahoo response.');
    }

    return floatval($rate);
}

/**
 * Main conversion handler
 */
function wccc_convert_handler(WP_REST_Request $request)
{
    $from   = strtoupper(sanitize_text_field($request->get_param('from')));
    $to     = strtoupper(sanitize_text_field($request->get_param('to')));
    $amount = floatval($request->get_param('amount'));

    // যদি একই currency হয়
    if ($from === $to) {
        return [
            'status'    => 2,
            'pair'      => $from . $to,
            'rate'      => 1.0,
            'converted' => round($amount, 2),
        ];
    }

    // সব calculation base = USD ধরে হবে
    $rateFromUSD = wccc_fetch_rate_from_yahoo($from, 'USD');
    $rateToUSD   = wccc_fetch_rate_from_yahoo($to, 'USD');

    if (is_wp_error($rateFromUSD) || is_wp_error($rateToUSD)) {
        return new WP_REST_Response([
            'status' => 1,
            'error'  => 'Unable to fetch currency pair. Please try again.',
        ], 200);
    }

    $rate = $rateFromUSD / $rateToUSD;
    $converted = round($amount * $rate, 2);

    return [
        'status'    => 2,
        'pair'      => $from . '/' . $to,
        'rate'      => $rate,
        'converted' => $converted,
    ];
}
