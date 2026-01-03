<?php
/**
 * 测试 epusdt 签名生成
 * 运行: php test-signature.php
 */

function epusdt_sign(array $params, string $token): string
{
    ksort($params);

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

    return strtolower(md5($signStr . $token));
}

// 使用文档示例测试
$params = [
    'order_id' => '20220201030210321',
    'amount' => 42,
    'notify_url' => 'http://example.com/notify',
    'redirect_url' => 'http://example.com/redirect',
];

$token = 'epusdt_password_xasddawqe';
$expected = '1cd4b52df5587cfb1968b0c0c6e156cd';

$result = epusdt_sign($params, $token);

echo "Parameters:\n";
print_r($params);
echo "\nToken: {$token}\n";
echo "Expected signature: {$expected}\n";
echo "Generated signature: {$result}\n";
echo "\n";

if ($result === $expected) {
    echo "✓ PASS: Signature matches!\n";
    exit(0);
} else {
    echo "✗ FAIL: Signature does not match!\n";
    exit(1);
}
