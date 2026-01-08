<?php 

require_once('nusoap/nusoap.php');

$iduser = $_GET['iduser'];
$idcourse= $_GET['idcourse'];




		
$username = "rbuser";
$password = "bargab";
$hostname = "127.0.0.1"; 
$flag=false;

$con = mysqli_connect("localhost",$username,$password,"forma4" );
if (!$con)
  {
  die('Could not connect: ' . mysql_error());
  }
        $query = "
		SELECT id_user, user_entry
		FROM core_field_userentry
		WHERE id_user=" .  $iduser . " and  id_common = 25 and user_entry like '%covisian%'";
       	$res =  mysqli_query($con,$query);
		
	while ($row = mysqli_fetch_assoc($res)) {
		$flag=true;
    }
	

	


if($idcourse == 73 and  $flag){
	
	$url = 'http://rbweb.formazioneintermediari.com/Service1.asmx?wsdl';			
				$client = new nusoap_client($url, 'wsdl', $proxyhost, $proxyport, $proxyusername, $proxypassword);
				$param = array('idst' => $iduser, 'idcorso' => '74', 'status' => '0','host' => '4.232.138.184','db' => 'forma4');
				$result =  $client->call('IscriviaCorsoByiduser', array('parameters' => $param), '', '', false, true);
	
			}
			
			header('Location: https://' . $_SERVER['SERVER_NAME']	. '/appLms/index.php?r=lms/mycertificate/show&sop=unregistercourse');
	?>
