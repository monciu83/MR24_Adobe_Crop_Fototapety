<?php
// /public/tools/test-adobe.php  — WERSJA POPRAWIONA (spłaszczone result_columns[])

$API_KEY   = '5655c43c2ec54968873eca14eba486e1';
$X_PRODUCT = 'MR24-Fototapety/1.0';

// Parametry zapytania
$params = [
  'locale' => 'pl_PL',
  'search_parameters[words]' => 'kwiaty',
  'search_parameters[filters][content_type:photo]' => 1,
  'search_parameters[limit]' => 3,
  'result_columns[]' => [
    'id','title','thumbnail_url','thumbnail_width','thumbnail_height',
    'comp_url','width','height','creator_name','content_type'
  ]
];

// SPŁASZCZENIE: result_columns[] musi wystąpić wiele razy w query
$query = [];
foreach ($params as $k => $v) {
  if (is_array($v)) {
    foreach ($v as $vv) {
      $query[] = urlencode($k) . '=' . urlencode($vv);
    }
  } else {
    $query[] = urlencode($k) . '=' . urlencode($v);
  }
}
$url = 'https://stock.adobe.io/Rest/Media/1/Search/Files?' . implode('&', $query);

// Nagłówki
$headers = [
  'x-api-key: ' . $API_KEY,
  'x-product: ' . $X_PRODUCT,
  'Accept: application/json'
];

// Call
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

// Output
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
  'status' => $code,
  'error'  => $err ?: null,
  'ok'     => ($code === 200),
  'sample' => json_decode($resp, true)
], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);

