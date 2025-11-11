<?php
// /public/tools/nip-lookup.php
// Proxy do API Ministerstwa Finansów (Biała Lista VAT) dla pobrania nazwy i adresu po NIP.
// Wejście: ?nip=XXXXXXXXXX&date=YYYY-MM-DD
// Wyjście: JSON { ok:true, name:"...", address:"..." } lub { ok:false, error:"..." }

header('Content-Type: application/json; charset=utf-8');

$nip  = isset($_GET['nip'])  ? preg_replace('/\D+/', '', $_GET['nip']) : '';
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

if(strlen($nip) !== 10){
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Invalid NIP']); exit;
}

$apiUrl = "https://wl-api.mf.gov.pl/api/search/nip/$nip?date=" . urlencode($date);

// request
$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_TIMEOUT => 15,
  CURLOPT_USERAGENT => 'MR24-NIP-Lookup/1.0',
  CURLOPT_HTTPHEADER => ['Accept: application/json']
]);
$res  = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if($err || !$res || $code >= 400){
  http_response_code(502);
  echo json_encode(['ok'=>false,'error'=>'MF API error']); exit;
}

$j = json_decode($res, true);
if(!$j || empty($j['result']) || empty($j['result']['subject'])){
  http_response_code(404);
  echo json_encode(['ok'=>false,'error'=>'Not found']); exit;
}

$sub = $j['result']['subject'];
$name = isset($sub['name']) ? $sub['name'] : '';

// Preferuj workingAddress, w przeciwnym wypadku residence albo registration
$addr = '';
foreach (['workingAddress','residenceAddress','registrationLegalAddress','registrationAddress'] as $k){
  if(!empty($sub[$k])){ $addr = $sub[$k]; break; }
}

echo json_encode(['ok'=>true,'name'=>$name,'address'=>$addr], JSON_UNESCAPED_UNICODE);
