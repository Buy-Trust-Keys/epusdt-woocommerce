<?php

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Epusdt Block Checkout 支持
 */
final class Epusdt_Gateway_Blocks extends AbstractPaymentMethodType
{
    /**
     * @var string
     */
    protected $name = 'epusdt';

    /**
     * @var \Epusdt\Woocommerce\Gateway|null
     */
    private $gateway;

    /**
     * 初始化
     */
    public function initialize()
    {
        $this->settings = get_option("woocommerce_{$this->name}_settings", []);
        $gateways = WC()->payment_gateways->payment_gateways();
        $this->gateway = $gateways[$this->name] ?? null;
    }

    /**
     * 检查是否激活
     */
    public function is_active()
    {
        return !empty($this->settings['enabled']) && $this->settings['enabled'] === 'yes';
    }

    /**
     * 注册脚本
     */
    public function get_payment_method_script_handles()
    {
        wp_register_script(
            'epusdt-gateway-blocks',
            plugin_dir_url(__FILE__) . 'checkout.js',
            [
                'wc-blocks-registry',
                'wc-settings',
                'wp-element',
                'wp-html-entities',
                'wp-i18n',
            ],
            '1.0.0',
            true
        );

        return ['epusdt-gateway-blocks'];
    }

    /**
     * 返回支付方法数据
     */
    public function get_payment_method_data()
    {
        return [
            'title' => $this->get_setting('title') ?: 'USDT 支付',
            'description' => $this->get_setting('description') ?: '使用 USDT (TRC20) 支付',
            'supports' => $this->gateway ? array_filter($this->gateway->supports, [$this->gateway, 'supports']) : [],
            'icon' => plugin_dir_url(__FILE__) . 'assets/logo.png',
        ];
    }
}
