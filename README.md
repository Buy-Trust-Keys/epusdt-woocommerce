# WooCommerce Epusdt USDT 支付网关

[![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-blue.svg)](https://wordpress.org/)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-6.0%2B-purple.svg)](https://woocommerce.com/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4.svg)](https://php.net/)
[![License](https://img.shields.io/badge/License-GPL--3.0-green.svg)](LICENSE)

基于 [epusdt](https://github.com/assimon/epusdt) 支付中间件的 WooCommerce USDT (TRC20) 支付网关插件。

## ✨ 功能特性

- ✅ 支持 USDT (TRC20) 支付
- ✅ 与 epusdt 支付中间件无缝集成
- ✅ 支持 WooCommerce Block Checkout (新版结账页)
- ✅ 自动签名验证，安全可靠
- ✅ 异步回调自动更新订单状态
- ✅ 中文界面，开箱即用

## 📋 环境要求

- WordPress 5.0+
- WooCommerce 6.0+
- PHP 7.4+
- 已部署的 [epusdt](https://github.com/assimon/epusdt) 服务

## 🚀 安装

### 方式一：直接上传

1. 下载插件 ZIP 包
2. WordPress 后台 → 插件 → 安装插件 → 上传插件
3. 选择 ZIP 文件并安装
4. 激活插件

### 方式二：FTP/手动上传

1. 将 `epusdt-woocommerce` 文件夹上传至 `/wp-content/plugins/`
2. WordPress 后台 → 插件
3. 找到 **"Epusdt USDT 支付"** 并激活

## ⚙️ 配置

1. 进入 **WooCommerce → 设置 → 结算**
2. 点击 **"USDT 支付 (Epusdt)"**
3. 填写配置项：

| 配置项 | 说明 | 示例 |
|--------|------|------|
| 启用/禁用 | 是否启用此支付方式 | ✓ 启用 |
| 标题 | 结账页显示的名称 | `USDT 支付` |
| 描述 | 支付方式描述 | `使用 USDT (TRC20) 支付您的订单` |
| API 地址 | epusdt 服务器地址 | `https://pay.example.com` |
| API Token | epusdt 认证 Token | `your_api_token` |

4. 保存更改

## 🔗 Webhook 说明

插件会在创建支付时自动将回调地址 (`notify_url`) 传递给 epusdt 服务器：

```
https://your-wordpress-site.com/wp-json/epusdt-webhook/notify
```

**您无需在 epusdt 后台手动配置此地址**，每次创建订单时会自动发送。

> 回调流程：用户支付成功 → epusdt 调用此地址 → 插件验证签名 → 更新订单状态

## 📁 文件结构

```
epusdt-woocommerce/
├── epusdt-woocommerce.php    # 主插件入口
├── autoload.php              # PSR-4 自动加载
├── class-block.php           # Block Checkout 支持
├── checkout.js               # Block Checkout JS
├── composer.json             # Composer 配置
├── src/
│   └── Gateway.php           # 网关核心类
└── assets/
    └── logo.png              # USDT 图标
```

## 🔧 开发

如果需要使用 Composer 自动加载：

```bash
cd epusdt-woocommerce
composer install
```

### 签名测试

```bash
php test-signature.php
```

## ❓ 常见问题

### Q: 支付后订单状态没有更新？

请检查：
1. Webhook 地址是否正确配置
2. WordPress REST API 是否正常工作
3. 是否有安全插件阻止了回调请求

### Q: 结账页看不到 USDT 支付选项？

请检查：
1. 插件是否已激活
2. 支付方式是否已启用
3. API 地址和 Token 是否已填写

### Q: Block Checkout 不显示支付方式？

确保 WooCommerce 版本 >= 8.3，并且使用的是区块结账页。

## 📄 License

[GPL-3.0](LICENSE)

## 🙏 致谢

- [epusdt](https://github.com/assimon/epusdt) - Easy Payment USDT
- [WooCommerce](https://woocommerce.com/)
