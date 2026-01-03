<?php

namespace Epusdt\Woocommerce;

use WC_Payment_Gateway;

/**
 * Epusdt 支付网关
 */
final class Gateway extends WC_Payment_Gateway
{
    /**
     * @var string
     */
    public $id = 'epusdt';

    /**
     * @var string
     */
    public $method_title = 'USDT 支付 (Epusdt)';

    /**
     * @var string
     */
    public $method_description = 'WooCommerce USDT (TRC20) 支付网关，基于 epusdt 支付中间件';

    /**
     * @var bool
     */
    public $has_fields = false;

    /**
     * @var string
     */
    private $api_url;

    /**
     * @var string
     */
    private $api_token;

    public function __construct()
    {
        $this->icon = plugin_dir_url(__DIR__) . 'assets/logo.png';
        $this->supports = ['products'];

        // 加载设置
        $this->init_form_fields();
        $this->init_settings();

        $this->title = $this->get_option('title', 'USDT 支付');
        $this->description = $this->get_option('description', '使用 USDT (TRC20) 支付');
        $this->api_url = rtrim($this->get_option('api_url', ''), '/');
        $this->api_token = $this->get_option('api_token', '');

        // 保存设置钩子
        add_action("woocommerce_update_options_payment_gateways_{$this->id}", [$this, 'process_admin_options']);
    }

    /**
     * 后台设置字段
     */
    public function init_form_fields()
    {
        $this->form_fields = [
            'enabled' => [
                'title' => __('启用/禁用', 'epusdt-woocommerce'),
                'type' => 'checkbox',
                'label' => __('启用 USDT 支付', 'epusdt-woocommerce'),
                'default' => 'no',
            ],
            'title' => [
                'title' => __('标题', 'epusdt-woocommerce'),
                'type' => 'text',
                'description' => __('结账页显示的支付方式名称', 'epusdt-woocommerce'),
                'default' => 'USDT 支付',
                'desc_tip' => true,
            ],
            'description' => [
                'title' => __('描述', 'epusdt-woocommerce'),
                'type' => 'textarea',
                'description' => __('支付方式描述', 'epusdt-woocommerce'),
                'default' => '使用 USDT (TRC20) 支付您的订单',
            ],
            'api_url' => [
                'title' => __('API 地址', 'epusdt-woocommerce'),
                'type' => 'text',
                'description' => __('epusdt 服务器地址，例如: https://pay.example.com', 'epusdt-woocommerce'),
                'default' => '',
                'desc_tip' => true,
            ],
            'api_token' => [
                'title' => __('API Token', 'epusdt-woocommerce'),
                'type' => 'password',
                'description' => __('epusdt API 认证 Token', 'epusdt-woocommerce'),
                'default' => '',
                'desc_tip' => true,
            ],
        ];
    }

    /**
     * 生成签名
     */
    private function generate_signature(array $params): string
    {
        // 按 key 字典序排序
        ksort($params);

        // 拼接参数
        $signStr = '';
        foreach ($params as $key => $val) {
            if ($val === '' || $val === null) {
                continue;
            }
            if ($signStr !== '') {
                $signStr .= '&';
            }
            $signStr .= "{$key}={$val}";
        }

        // 追加 token 并计算 MD5
        return strtolower(md5($signStr . $this->api_token));
    }

    /**
     * 处理支付
     */
    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);

        if (!$order) {
            wc_add_notice(__('订单不存在', 'epusdt-woocommerce'), 'error');
            return ['result' => 'failure'];
        }

        // 构建请求参数
        $params = [
            'order_id' => (string) $order_id,
            'amount' => number_format($order->get_total(), 2, '.', ''),
            'notify_url' => get_site_url(null, '/wp-json/epusdt-webhook/notify'),
            'redirect_url' => $this->get_return_url($order),
        ];

        // 生成签名
        $params['signature'] = $this->generate_signature($params);

        // 发送请求
        $response = wp_remote_post($this->api_url . '/api/v1/order/create-transaction', [
            'headers' => ['Content-Type' => 'application/json'],
            'body' => json_encode($params),
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            wc_add_notice(__('支付请求失败: ', 'epusdt-woocommerce') . $response->get_error_message(), 'error');
            return ['result' => 'failure'];
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (empty($body) || ($body['status_code'] ?? 0) !== 200) {
            $error_msg = $body['message'] ?? '未知错误';
            wc_add_notice(__('支付创建失败: ', 'epusdt-woocommerce') . $error_msg, 'error');
            return ['result' => 'failure'];
        }

        // 更新订单状态
        $order->update_status('pending', __('等待 USDT 支付', 'epusdt-woocommerce'));

        // 清空购物车
        WC()->cart->empty_cart();

        // 重定向到支付页面
        return [
            'result' => 'success',
            'redirect' => $body['data']['payment_url'],
        ];
    }
}
