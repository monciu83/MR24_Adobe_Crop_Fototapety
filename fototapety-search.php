<?php
// /public/tools/fototapety-search.php
header('Content-Type: application/json; charset=utf-8');

$API_KEY   = '5655c43c2ec54968873eca14eba486e1';
$X_PRODUCT = 'MR24-Fototapety/1.0';

$q     = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit = isset($_GET['limit']) ? max(1, min(60, intval($_GET['limit']))) : 30;
$page  = isset($_GET['page']) ? max(0, intval($_GET['page'])) : 0;

$params = [
  'locale' => 'pl_PL',
  'search_parameters[words]' => $q,
  'search_parameters[filters][content_type:photo]' => 1,
  'search_parameters[limit]' => $limit,
  'search_parameters[page]'  => $page,
  'result_columns[]' => [
    'id','title','thumbnail_url','thumbnail_width','thumbnail_height',
    'comp_url','width','height','creator_name','content_type'
  ]
];

$query = [];
foreach ($params as $k => $v) {
  if (is_array($v)) { foreach ($v as $vv) $query[] = urlencode($k).'='.urlencode($vv); }
  else { $query[] = urlencode($k).'='.urlencode($v); }
}
$url = 'https://stock.adobe.io/Rest/Media/1/Search/Files?' . implode('&', $query);

$headers = [
  'x-api-key: ' . $API_KEY,
  'x-product: ' . $X_PRODUCT,
  'Accept: application/json'
];

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPHEADER => $headers,
  CURLOPT_TIMEOUT => 20
]);
$resp = curl_exec($ch);
$err  = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

http_response_code($code ?: 200);
echo $resp ?: json_encode(['files'=>[], 'error'=>$err ?: null], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
