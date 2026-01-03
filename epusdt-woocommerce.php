<?php
/**
 * Plugin Name: Epusdt USDT 支付
 * Plugin URI: https://github.com/assimon/epusdt
 * Description: WooCommerce USDT (TRC20) 支付网关，基于 epusdt 支付中间件
 * Version: 1.0.0
 * Author: Epusdt
 * Author URI: https://github.com/assimon/epusdt
 * Text Domain: epusdt-woocommerce
 *
 * @package Epusdt\Woocommerce
 */

defined('ABSPATH') || exit;

// 加载自动加载器
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    require_once __DIR__ . '/autoload.php';
}

// 检查 WooCommerce 是否激活
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    return;
}

// 注册支付网关
add_filter('woocommerce_payment_gateways', function ($gateways) {
    $gateways[] = \Epusdt\Woocommerce\Gateway::class;
    return $gateways;
});

// 添加插件设置链接
add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    $url = admin_url('admin.php?page=wc-settings&tab=checkout&section=epusdt');
    array_unshift($links, '<a href="' . $url . '">' . __('设置', 'epusdt-woocommerce') . '</a>');
    return $links;
});

// 初始化网关
add_action('plugins_loaded', function () {
    if (class_exists(\Epusdt\Woocommerce\Gateway::class)) {
        new \Epusdt\Woocommerce\Gateway();
    }
});

// ============================================================
// REST API Webhook
// ============================================================

/**
 * 验证 epusdt 签名
 */
function epusdt_verify_signature(array $data, string $token): bool {
    if (empty($data['signature'])) {
        return false;
    }

    $signature = $data['signature'];
    unset($data['signature']);

    // 按 key 字典序排序
    ksort($data);

    // 拼接参数
    $signStr = '';
    foreach ($data as $key => $val) {
        if ($val === '' || $val === null) {
            continue;
        }
        if ($signStr !== '') {
            $signStr .= '&';
        }
        $signStr .= "{$key}={$val}";
    }

    // 追加 token 并计算 MD5
    $expectedSign = strtolower(md5($signStr . $token));

    return hash_equals($expectedSign, $signature);
}

/**
 * Webhook 回调处理
 */
function epusdt_webhook_callback(WP_REST_Request $request) {
    $gateway_settings = get_option('woocommerce_epusdt_settings');
    $api_token = $gateway_settings['api_token'] ?? '';

    $params = $request->get_json_params();

    // 验证签名
    if (!epusdt_verify_signature($params, $api_token)) {
        return new WP_REST_Response(['error' => 'Invalid signature'], 401);
    }

    // 获取订单
    $order_id = $params['order_id'] ?? null;
    if (!$order_id) {
        return new WP_REST_Response(['error' => 'Missing order_id'], 400);
    }

    $order = wc_get_order($order_id);
    if (!$order) {
        return new WP_REST_Response(['error' => 'Order not found'], 404);
    }

    // 检查状态: 2 = 支付成功
    $status = intval($params['status'] ?? 0);
    if ($status === 2) {
        // 避免重复处理
        if (!$order->is_paid()) {
            $order->payment_complete($params['trade_id'] ?? '');
            $order->add_order_note(sprintf(
                __('Epusdt 支付成功。交易号: %s, USDT金额: %s', 'epusdt-woocommerce'),
                $params['trade_id'] ?? '',
                $params['actual_amount'] ?? ''
            ));
        }
    } elseif ($status === 3) {
        // 已过期
        $order->update_status('cancelled', __('Epusdt 支付已过期', 'epusdt-woocommerce'));
    }

    return new WP_REST_Response('ok', 200);
}

// 注册 REST API 路由
add_action('rest_api_init', function () {
    register_rest_route('epusdt-webhook', '/notify', [
        'methods' => 'POST',
        'callback' => 'epusdt_webhook_callback',
        'permission_callback' => '__return_true',
    ]);
});

// ============================================================
// Block Checkout 支持
// ============================================================

/**
 * 声明 Block Checkout 兼容性
 */
function epusdt_declare_cart_checkout_blocks_compatibility() {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
}
add_action('before_woocommerce_init', 'epusdt_declare_cart_checkout_blocks_compatibility');

/**
 * 注册 Block 支付方法
 */
function epusdt_register_block_payment_method() {
    require_once plugin_dir_path(__FILE__) . 'class-block.php';

    add_action(
        'woocommerce_blocks_payment_method_type_registration',
        function (Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $registry) {
            $registry->register(new Epusdt_Gateway_Blocks());
        }
    );
}
add_action('woocommerce_blocks_loaded', 'epusdt_register_block_payment_method');
