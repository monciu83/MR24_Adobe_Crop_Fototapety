<?php
// /public/tools/fototapety-order.php
// Odbiera JSON z formularza i wysyła e-mail z zamówieniem + załącznik podglądu.

header('Content-Type: text/plain; charset=utf-8');

$TO = 'montazreklam24+kadrowanie@gmail.com'; // ← tu ustaw docelowy adres (możesz dodać kolejny po przecinku)
$FROM = 'no-reply@montazreklam24.pl';
$SUBJ = 'Zamówienie fototapety – montazreklam24.pl';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if(!$data){ http_response_code(400); echo 'Bad JSON'; exit; }

// Walidacja podstawowa
$req = ['name','email','phone','address','width_cm','height_cm','price_net','price_gross'];
foreach($req as $k){ if(!isset($data[$k]) || $data[$k]===''){ http_response_code(400); echo 'Missing '.$k; exit; } }

// Załącznik – preview_base64 data:image/...
$attachment = '';
$boundary = 'MR24-'.md5(uniqid('', true));
$headers  = "From: MR24 <$FROM>\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";

$body  = "--$boundary\r\n";
$body .= "Content-Type: text/plain; charset=utf-8\r\n\r\n";

$primerTxt = !empty($data['want_primer']) ? "TAK (+500 zł brutto)" : "NIE";

$txt = [];
$txt[] = "Nowe zamówienie fototapety:";
$txt[] = "Klient: {$data['name']}";
$txt[] = "E-mail: {$data['email']}";
$txt[] = "Telefon: {$data['phone']}";
$txt[] = "Adres montażu: {$data['address']}";
$txt[] = "Firma: ".(!empty($data['company']) ? $data['company'] : '-');
$txt[] = "NIP: ".(!empty($data['nip']) ? $data['nip'] : '-');
$txt[] = "";
$txt[] = "Wybrane zdjęcie: ".(!empty($data['selected_title']) ? $data['selected_title'] : '(brak tytułu)')";
$txt[] = "Wymiary: {$data['width_cm']} x {$data['height_cm']} cm";
$txt[] = "Orientacja kadru: {$data['orientation']}";
$txt[] = "Filtr: {$data['filter']}";
$txt[] = "Powierzchnia: ".number_format((float)$data['area_m2'], 2, ',', ' ')." m²";
$txt[] = "Gruntowanie ściany: {$primerTxt}";
$txt[] = "";
$txt[] = "Suma netto: ".number_format((float)$data['price_net'], 2, ',', ' ')." zł";
$txt[] = "VAT 23%: ".number_format(((float)$data['price_gross']/(1.23))*0.23, 2, ',', ' ')." zł";
$txt[] = "Suma brutto: ".number_format((float)$data['price_gross'], 2, ',', ' ')." zł";
$txt[] = "";
$txt[] = "Uwagi: ".(!empty($data['notes']) ? $data['notes'] : '-');

$body .= implode("\r\n", $txt) . "\r\n";

// dołącz załącznik jeśli jest
if(!empty($data['preview_base64']) && strpos($data['preview_base64'],'data:image/')===0){
  $body .= "--$boundary\r\n";
  $body .= "Content-Type: image/jpeg; name=\"podglad.jpg\"\r\n";
  $body .= "Content-Transfer-Encoding: base64\r\n";
  $body .= "Content-Disposition: attachment; filename=\"podglad.jpg\"\r\n\r\n";
  $base64 = preg_replace('#^data:image/[^;]+;base64,#', '', $data['preview_base64']);
  $body .= chunk_split($base64) . "\r\n";
}

$body .= "--$boundary--\r\n";

$ok = mail($TO, "=?UTF-8?B?".base64_encode($SUBJ)."?=", $body, $headers);

if($ok){
  echo "OK";
}else{
  http_response_code(500);
  echo "MAIL ERROR";
}
