<?php
define("IN_DOCEBO", true);
define("_deeppath_", '');
require(dirname(__FILE__).'/base.php');



$username = "docebo";
$password = "*Giuseppe78";
$hostname = "localhost"; 

//connection to the database
$dbhandle = mysql_connect($hostname, $username, $password) 
 or die("Unable to connect to MySQL");

switch($_SERVER['SERVER_NAME'] ) {
case "simplybiz.formazioneintermediari.com":
$database="simplybiz";
break;
default:
$database="formazionein";
}


//select a database to work with
$selected = mysql_select_db($database,$dbhandle) 
  or die("Could not select examples");



$isnew= 0;
		$query_time = "select isnew from learning_courseuser where idCourse='". $_SESSION['idCourse'] . "' and objecttype='scormorg') and idUser='". $_SESSION['idUser'] . "' ";
		
		$res =  mysql_query($query_time);
	while ($row = mysql_fetch_assoc($res)) {
		
									// scorm 2004
									$isnew=$row['isnew'];
								
							
	
	}
				
		mysql_close($dbhandle);

		echo Docebo::user()->getIdSt();;
		
	
		?>