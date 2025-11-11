<?php
// /public/tools/img-proxy.php
$url = isset($_GET['url']) ? $_GET['url'] : '';
if (!$url) { http_response_code(400); exit('Missing url'); }
$allow = ['as1.ftcdn.net','as2.ftcdn.net','as3.ftcdn.net','stock.adobe.com'];
$host = parse_url($url, PHP_URL_HOST);
if (!$host || !in_array($host, $allow, true)) { http_response_code(403); exit('Forbidden host'); }

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_TIMEOUT => 20,
  CURLOPT_USERAGENT => 'MR24-ImgProxy/1.0',
  CURLOPT_HTTPHEADER => ['Accept: image/avif,image/webp,image/*,*/*;q=0.8','Referer:']
]);
$data = curl_exec($ch);
$ctype= curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if (!$data || $code>=400){ http_response_code(502); header('Content-Type:text/plain'); echo 'Proxy error'; exit; }
header('Content-Type: ' . ($ctype ?: 'image/jpeg'));
header('Cache-Control: public, max-age=86400');
echo $data;
