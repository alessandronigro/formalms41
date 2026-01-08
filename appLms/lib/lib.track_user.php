<?php

/*
 * FORMA - The E-Learning Suite
 *
 * Copyright (c) 2013-2023 (Forma)
 * https://www.formalms.org
 * License https://www.gnu.org/licenses/old-licenses/gpl-2.0.txt
 *
 * from docebo 4.0.5 CE 2008-2012 (c) docebo
 * License https://www.gnu.org/licenses/old-licenses/gpl-2.0.txt
 */

defined('IN_FORMA') or exit('Direct access is forbidden.');

/**
 * Class for tracking purpose.
 */
class TrackUser
{
    public static function createSessionCourseTrack()
    {
        $session = \FormaLms\lib\Session\SessionManager::getInstance()->getSession();
        if ($session->get('is_ghost', false) === true) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        //retriving last access to thecourse
        list($last_course_access) = sql_fetch_row(sql_query('
		SELECT UNIX_TIMESTAMP(MAX(lastTime)) 
		FROM ' . $GLOBALS['prefix_lms'] . "_tracksession 
		WHERE idCourse = '" . $session->get('idCourse') . "' AND idUser = '" . \FormaLms\lib\FormaUser::getCurrentUser()->getIdSt() . "'"));

        $session->set('lastCourseAccess', $last_course_access);
        $session->save();

        sql_query('UPDATE %lms_tracksession SET active = 0 WHERE idUser = ' . (int) \FormaLms\lib\FormaUser::getCurrentUser()->getIdSt() . ' and active = 1');

        sql_query("INSERT INTO %lms_tracksession 
		( idCourse, idUser, session_id, enterTime, lastTime, ip_address, active ) VALUES ( 
			'" . $session->get('idCourse') . "', 
			'" . \FormaLms\lib\FormaUser::getCurrentUser()->getIdSt() . "',
			'',
			'" . $now . "',
			'" . $now . "',
			'" . $_SERVER['REMOTE_ADDR'] . "',
			1 ) ");
        list($id) = sql_fetch_row(sql_query('SELECT LAST_INSERT_ID()'));
        if ($id) {
            $session->set('id_enter_course', $id);
            $session->save();
        }
    }

    public static function setActionTrack($id_user, $id_course, $mod_name, $mode)
    {
        $session = \FormaLms\lib\Session\SessionManager::getInstance()->getSession();

        if ($session->get('is_ghost', false) === true) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        sql_query('
		UPDATE ' . $GLOBALS['prefix_lms'] . "_tracksession 
		SET numOp = numOp+1, 
			lastFunction = '" . $mod_name . "', 
			lastOp = '" . $mode . "', 
			lastTime = '" . $now . "',
			ip_address = '" . $_SERVER['REMOTE_ADDR'] . "'
		WHERE idEnter = '" . $session->get('id_enter_course') . "' "
            . "AND idCourse = '" . $id_course . "' AND idUser = '" . $id_user . "'");

        if (FormaLms\lib\Get::sett('tracking') == 'on' && $session->get('levelCourse') != '2') {
            $query_track = "
			INSERT INTO %lms_trackingeneral
			( idUser, idEnter, idCourse, function, type, timeof, session_id, ip ) VALUES (
				'" . $id_user . "',
				'" . $session->get('id_enter_course') . "',
				'" . $id_course . "',
				'" . $mod_name . "',
				'" . $mode . "',
				'" . $now . "',
				'',
				'" . $_SERVER['REMOTE_ADDR'] . "' )";
            sql_query($query_track);
        }
    }

    public static function closeSessionCourseTrack()
    {
        $session = \FormaLms\lib\Session\SessionManager::getInstance()->getSession();

        TrackUser::setActionTrack(\FormaLms\lib\FormaUser::getCurrentUser()->getIdSt(), $session->get('idCourse'), '_COURSE_LIST', 'view');
    }

    public static function logoutSessionCourseTrack()
    {
        $session = \FormaLms\lib\Session\SessionManager::getInstance()->getSession();
        if ($session->get('idCourse')) {
            TrackUser::setActionTrack(\FormaLms\lib\FormaUser::getCurrentUser()->getIdSt(), $session->get('idCourse'), '_LOGOUT', 'view');
        }
    }

   function getUserTotalCourseTime($idst_user, $id_course){
		
		$tot_time = 0;
		$query_time = "
		SELECT SUM((UNIX_TIMESTAMP(lastTime) - UNIX_TIMESTAMP(enterTime)))
		FROM ".$GLOBALS['prefix_lms']."_tracksession 
		WHERE idCourse = '".$id_course."' AND idUser = '".$idst_user."'";
		$re = sql_query($query_time);
		if($re && sql_num_rows($re)) list($tot_time) = sql_fetch_row(sql_query($query_time));
		
		return $tot_time;
	}
	
	function getUserPreviousSessionCourseTime($idst_user, $id_course){
		
			
		$tot_time = 0;
		$query_time = "
		SELECT SUM((UNIX_TIMESTAMP(lastTime) - UNIX_TIMESTAMP(enterTime)))
		FROM ".$GLOBALS['prefix_lms']."_tracksession 
		WHERE idCourse = '".$id_course."' AND idUser = '".$idst_user."' "
				." AND idEnter <> '".$_SESSION['id_enter_course']."'";
		$re = sql_query($query_time);
		if($re && sql_num_rows($re)) list($tot_time) = sql_fetch_row($re);
		
		return $tot_time;
	}
	
	function getUserCurrentSessionCourseTime($id_course) {
		
			
		if(isset($_SESSION['id_enter_course'])) {
			
			$query_time = "
			SELECT UNIX_TIMESTAMP(enterTime)
			FROM ".$GLOBALS['prefix_lms']."_tracksession 
			WHERE idCourse = '".$id_course."' AND idUser = '".getLogUserId()."' 
				AND idEnter = '".$_SESSION['id_enter_course']."'";
			list($partial_time) = sql_fetch_row(sql_query($query_time));
			
			return time() - $partial_time;
		} else return false;
	}
	



//a.nigro


	function getisterminator($idreference){
		if(isset($_SESSION['is_ghost']) &&  $_SESSION['is_ghost'] === true) return 0;
		
		
			$query_time = "select isterminator,timeleft from learning_organization a join learning_course b on a.idcourse=b.idcourse where idorg=" . $idreference . " ";
		
		$res = sql_query($query_time);
	while ($row = mysqli_fetch_assoc($res)) {
		
									if(	$row['isterminator'] == 1)
										return $row['timeleft'] ;
		
	}	
	
	return -1;
	
	}
	
	
	
	function getUserPreviousSessionCourseTime2($idst_user, $id_course){
		
		if(isset($_SESSION['is_ghost']) &&  $_SESSION['is_ghost'] === true) return 0;
		
		$tot_time = 0;
		$query_time = "select total_time from learning_scorm_tracking where idreference in (select idOrg from learning_organization where idCourse='".$id_course."' and objecttype='scormorg') and idUser='".$idst_user."' ";
		
		$res = sql_query($query_time);
	while ($row = mysqli_fetch_assoc($res)) {
		
									// scorm 2004
									$total_time = 	TrackUser::decodeSessionTime2($row['total_time']);
								
								if (strlen($total_time) < 11){
									$total_time="00:" . $total_time;
								}
									
								// scorm 1.2
								list($hours, $minutes, $seconds) = explode(':',$total_time);
								if (strlen($seconds)>2) list($seconds, $hundredths) = explode('.', $seconds);
								$time = $hours*3600 + $minutes*60 + $seconds;
		$tot_time +=$time;
	}
		return $tot_time;
	}
	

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
//a.nigro end

    /**
     * @param int $id_course id of thecourse
     * @param int $gep_time  minute of last action
     *
     * @return int the number of user in the course in the gap of time (logged included)
     */
    public static function getWhoIsOnline($id_course, $gap_minute = 5)
    {
        $gap_time = date('Y-m-d H:i:s', time() - (60 * $gap_minute));
        $query_time = '
		SELECT COUNT(DISTINCT idUser)
		FROM ' . $GLOBALS['prefix_lms'] . "_tracksession 
		WHERE idCourse = '" . $id_course . "' AND active = 1 AND lastTime > '" . $gap_time . "'";
        list($who_is_online) = sql_fetch_row(sql_query($query_time));

        return $who_is_online;
    }

    /* the same as above, returning also the array of the idSt's of the users online */
    public static function getListWhoIsOnline($id_course, $gap_minute = 5)
    {
        $gap_time = date('Y-m-d H:i:s', time() - (60 * $gap_minute));
        $query_time = '
		SELECT DISTINCT idUser
		FROM ' . $GLOBALS['prefix_lms'] . "_tracksession 
		WHERE idCourse = '" . $id_course . "' AND active = 1 AND (lastTime) > '" . $gap_time . "'";

        $result = sql_query($query_time);
        $who_is_online_list = [];
        while ($row = sql_fetch_array($result)) {
            $who_is_online_list[] = $row['idUser'];
        }

        return $who_is_online_list;
    }

    public static function getLastAccessToCourse($id_user)
    {
        $session = \FormaLms\lib\Session\SessionManager::getInstance()->getSession();
        if ($session->get('is_ghost', false) === true) {
            return 0;
        }

        $last_access = [];
        $query_time = '
		SELECT idCourse, UNIX_TIMESTAMP(MAX(lastTime)) 
		FROM ' . $GLOBALS['prefix_lms'] . "_tracksession 
		WHERE idUser = '" . $id_user . "' 
		GROUP BY idCourse";
        $re_time = sql_query($query_time);
        while (list($id_c, $access) = sql_fetch_row($re_time)) {
            $last_access[$id_c] = $access;
        }

        return $last_access;
    }

    public static function checkSession($id_user)
    {
        $session = \FormaLms\lib\Session\SessionManager::getInstance()->getSession();

        if ($session->get('is_ghost', false) === true) {
            return true;
        }

        if ($session->get('id_enter_course')) {
            $query_time = '
			SELECT COUNT(*) 
			FROM ' . $GLOBALS['prefix_lms'] . "_tracksession 
			WHERE idUser = '" . $id_user . "' AND idEnter = '" . $session->get('id_enter_course') . "' "
                . ' AND active = 1';
            list($num_active) = sql_fetch_row(sql_query($query_time));

            return $num_active == 1;
        } else {
            return true;
        }
    }

    public static function resetUserSession($id_user)
    {
        sql_query("UPDATE %lms_tracksession  SET active = 0 WHERE idUser = '" . $id_user . "'");
    }
}
