<?php


if($_GET["database"]=='formazionein'){
	$username = "rbuser";
$password = "bargab";
	$hostname = "10.0.0.1"; 
}else{
	$username = "rbuser";
$password = "bargab";
	$hostname = "localhost"; 
}


//connection to the database
$dbhandle = mysqli_connect($hostname, $username, $password,$_GET["database"]) 
 or die("Unable to connect to MySQL");


//select a database to work with
//$selected = mysqli_select_db($_GET["database"],$dbhandle) 
  //or die("Could not select examples");



$tot_time = 0;
		$query_time = "select total_time from learning_scorm_tracking where idreference in (select idOrg from learning_organization where idCourse='". $_GET["idCourse"] . "' and objecttype='scormorg') and idUser='". $_GET["iduser"] . "' ";
		
		$res =  mysqli_query($dbhandle,$query_time);
	while ($row = mysqli_fetch_assoc($res)) {
		
									// scorm 2004
									$total_time = decodeSessionTime2($row['total_time']);
								
								if (strlen($total_time) < 11){
									$total_time="00:" . $total_time;
								}
									
								// scorm 1.2
								list($hours, $minutes, $seconds) = explode(':',$total_time);
								if (strlen($seconds)>2) list($seconds, $hundredths) = explode('.', $seconds);
								$time = $hours*3600 + $minutes*60 + $seconds;
		$tot_time +=$time;
	
	}
				$hours 		= (int)($tot_time/3600);
				$minutes 	= (int)(($tot_time%3600)/60);
				$seconds 	= (int)($tot_time%60);
				if($minutes < 10) $minutes = '0'.$minutes;
				if($seconds < 10) $seconds = '0'.$seconds;
				$tot_time = ( $hours != 0 ? $hours.'h ' : '' ).$minutes.'m ' . $seconds.'s ';
		
		
		mysqli_close($dbhandle);

		echo $tot_time;
		
		function decodeSessionTime2($stime) {
	$output = $stime;
	if (strpos($stime, 'P')!==false) {
		$re1 = preg_match ('/^P((\d*)Y)?((\d*)M)?((\d*)D)?(T((\d*)H)?((\d*)M)?((\d*)(\.(\d{1,2}))?S)?)?$/', $stime, $t1_s );
		if(!isset($t1_s[15]) || $t1_s[15] == '') $t1_s[15] = '00';
		if(!isset($t1_s[13]) || $t1_s[13] == '') $t1_s[13] = '00';
		if(!isset($t1_s[11]) || $t1_s[11] == '') $t1_s[11] = '00';
		if(!isset($t1_s[9]) || $t1_s[9] == '') $t1_s[9] = '0000';
		$output = ($t1_s[9]=='0000' || $t1_s[9] == '' ? '' : $t1_s[9].':')
			.sprintf("%'02s:%'02s.%'02s",  $t1_s[11], $t1_s[13], $t1_s[15]);
	}
	return $output;
}
		?>
