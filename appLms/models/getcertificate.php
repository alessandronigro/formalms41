<?php
// Get and validate parameters
$iduser = isset($_GET['iduser']) ? (int)$_GET['iduser'] : 0;
$idcourse = isset($_GET['idcourse']) ? (int)$_GET['idcourse'] : 0;

// Validate parameters
if ($iduser <= 0 || $idcourse <= 0) {
    header('HTTP/1.0 400 Bad Request');
    die('Invalid parameters.');
}

require_once('./nusoap/nusoap.php');
require_once('crypto.php');
/*
$url = 'https://rbweb.formazioneintermediari.com/getattestati.asmx?wsdl';			
$client = new nusoap_client($url, 'wsdl', $proxyhost, $proxyport, $proxyusername, $proxypassword);
$param = array('iduser' => $iduser, 'idcorso' => $idcourse,'webdb'=>'forma4','webhost'=>'ifad.formazioneintermediari.com');
$result =  $client->call('getcertificate', array('parameters' => $param), '', '', false, true);


*/

$apiUrl = 'https://rbcms.formazioneintermediari.com/api/certificati/sendcertificate';

$payload = [
    'iduser' => $iduser,   // idst
    'idcorso' => $idcourse,
    'webdb'  => 'forma4',  // o il DB corretto
];

$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => json_encode($payload),
]);

$response = curl_exec($ch);
if ($response === false) {
    throw new RuntimeException('Errore cURL: ' . curl_error($ch));
}
curl_close($ch);

$result = json_decode($response, true);
// Se $result['success'] è true, l’invio è avvenuto. In $result['allegati'] trovi i path dei PDF generati.



header('Location: https://' . $_SERVER['SERVER_NAME']	. '/appLms/index.php?r=lms/mycertificate/show&sop=unregistercourse');

?>
