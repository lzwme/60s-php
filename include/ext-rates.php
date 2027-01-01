<?php
require_once __DIR__ . '/utils.php';

function requestRates($url)
{
    $response = reqGet($url);
    $decoded  = is_string($response) ? json_decode($response, true) : null;

    return is_array($decoded['rates'] ?? null) ? $decoded['rates'] : [];
}

function fetchRatesByCurrency($type = 'json', $currency = 'CNY')
{
    // $currency 来自请求参数，会拼进 URL 与缓存文件名，需严格校验
    $currency = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $currency));
    if (strlen($currency) !== 3) {
        return responseWithBaseRes([], '无效的货币代码', 400);
    }

    $base      = 'https://open.er-api.com/v6/latest/';
    $cachefile = "rates_{$currency}-" . date('Y-m-d') . '.json';

    // 备用源：rates 结构相同，但只有约 30 种欧洲央行参考汇率且不含基准货币本身，因此单独缓存 30 分钟，不占用当天的完整数据缓存
    $backupBase = 'https://allratestoday.com/api/compat/frankfurter/latest?base=';
    $backupFile = "rates_{$currency}-backup.json";
    $backupTips = '主数据源暂不可用，当前仅包含约 30 种欧洲央行参考汇率，来源: https://allratestoday.com';
    $message    = '';

    $data = cacheGet($cachefile);

    if (! is_array($data) || $data === []) {
        $data     = cacheGet($backupFile, []);
        $isBackup = $data !== [];

        if (! $isBackup) {
            $data = requestRates($base . $currency);
            if ($data !== []) {
                cacheSet($cachefile, $data);
            } else {
                $data     = requestRates($backupBase . $currency);
                $isBackup = true;
                if ($data === []) {
                    return responseWithBaseRes([], '汇率数据获取失败', 502);
                }
                $data = [$currency => 1] + $data;
                cacheSet($backupFile, $data, 1800);
            }
        }

        if ($isBackup) {
            $message = $backupTips;
        }
    }

    if ($type === 'json') {
        return responseWithBaseRes($data, $message);
    }

    $result = '';
    foreach ($data as $key => $value) {
        $result .= $key . ': ' . $value . "\n";
    }

    return $result;
}
