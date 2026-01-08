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

require_once \FormaLms\lib\Forma::inc(_lms_ . '/lib/lib.certificate.php');
require_once('nusoap/nusoap.php');
require_once('crypto.php');
class MycertificateLms extends Model
{
    protected $certificate;

    public $id_user;

    protected $aggrCertsArr;

    public function __construct($id_user)
    {
        $this->id_user = (int) $id_user;
        $this->certificate = new Certificate();
        parent::__construct();
    }



	
    public function loadMyCertificates($pagination = false, $count = false)
    {
        $startIndex = FormaLms\lib\Get::req('startIndex', DOTY_INT, 0);
        $results = FormaLms\lib\Get::req('results', DOTY_INT, FormaLms\lib\Get::sett('visuItem', 25));
        $sort = FormaLms\lib\Get::req('sort', DOTY_MIXED, 'on_date');
        $dir = FormaLms\lib\Get::req('dir', DOTY_MIXED, 'desc');

        $filter = ['id_user' => $this->id_user];
        $myCertificates = $this->certificate->getAssignment($filter, $pagination, $count);

        if ($count) {
            return $myCertificates;
        }

        $data = [];
        foreach ($myCertificates as $cert) {
            if ($this->certificate->certificateAvailableForUser($cert['id_certificate'], $cert['id_course'], $this->id_user)) {


                //a.nigro
                if (isset($cert['id_certificate'])) {
                    $id_cert = $cert['id_certificate'];
                }
				$pathattestato=$cert['pathattestato'];
                $evaso = $cert['evaso'];
				$evaso2=$cert['evaso2'];
                $id_course = $cert['id_course'];
				$iduser=$this->id_user;
               

               
                $_coll = '';
				
				
				
			

                switch ($_SERVER['SERVER_NAME']) {

                   
                    case "ifadmulticampus.formazioneintermediari.com":

                        break;
                   

                    default:
                        if ($id_course != 73 && $id_course != 85  ) {
	   if($pathattestato !=''){
							//$pathattestato=htmlspecialchars("https://" . $pathattestato, ENT_QUOTES, 'UTF-8');
							//$_coll .= "<a href='" . $pathattestato . "' class='ico-wt-sprite subs_pdf'  >  <span> Scarica attestato</span></a> ";
                            $jsCode = "(async () => { const res = await fetch('https://rbcms.formazioneintermediari.com/api/attestati/generate', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ iduser: " . $this->id_user . ", idcorso: " . $id_course . ", webdb: 'forma4' }), }); const j = await res.json(); if (j.success && j.file) window.open(j.file, '_blank'); })(); return false;";
                            $_coll .= "<a href='#' onclick=\"" . $jsCode . "\" class='ico-wt-sprite subs_pdf'  >  <span> Scarica attestato</span></a> ";
						}                           
						  // $_coll .= "<a target='blank' href='https://newservercms.formazioneintermediari.com/Ajaxadmin.aspx?op=getlasttest&lastname=&db=forma4&idst=" . $this->id_user . "&idcourse=" . $id_course . "&firstname=" . \FormaLms\lib\FormaUser::getCurrentUser()->getUserName() . "' class='ico-wt-sprite subs_pdf'  >  <span>Scarica Test finale</span></a> ";
                           // $_coll .= "<a target='blank' href='https://newservercms.formazioneintermediari.com/Ajaxadmin.aspx?op=gettime&db=forma4&iduser=" . $this->id_user . "&idcourse=" . $id_course . "&nome=" . \FormaLms\lib\FormaUser::getCurrentUser()->getUserName() . "' ' class='ico-wt-sprite subs_pdf'  >  <span>Scarica Report</span></a> ";


$apiBase = 'https://rbcms.formazioneintermediari.com/api/corsi';

$_coll .= "<a target=\"_blank\" href=\"{$apiBase}/getlasttest?db=forma4&iduser={$this->id_user}&idcourse={$id_course}&firstname=" . urlencode(\FormaLms\lib\FormaUser::getCurrentUser()->getUserName()) . "&lastname=\" class=\"ico-wt-sprite subs_pdf\"><span>Scarica Test finale</span></a> ";

$_coll .= "<a target=\"_blank\" href=\"{$apiBase}/gettime?db=forma4&iduser={$this->id_user}&idcourse={$id_course}&nome=" . urlencode(\FormaLms\lib\FormaUser::getCurrentUser()->getUserName()) . "&cognome=\" class=\"ico-wt-sprite subs_pdf\"><span>Scarica Report</span></a> ";


                        } else {
                            $_coll = "";
							
							
                        }

                }


                curl_setopt($ch, CURLOPT_SSLVERSION, 3);

                //differenza tra test e corso
                if ($id_cert == 4) {
                    $_value = '<a class="ico-wt-sprite subs_pdf" href="?r=mycertificate/'
                        . 'downloadCert&id_certificate=' . $cert['id_certificate'] . '&id_course=' . $cert['id_course'] . '" '
                        . ' title="' . Lang::t('_DOWNLOAD', 'certificate') . '"><span>Documento di fine test</span></a>';
                } else {
                    $_value = '<a class="ico-wt-sprite subs_pdf" href="?r=mycertificate/'
                        . 'downloadCert&id_certificate=' . $cert['id_certificate'] . '&id_course=' . $cert['id_course'] . '" '
                        . ' title="' . Lang::t('_DOWNLOAD', 'certificate') . '"><span>Documento di fine corso</span></a>';
                }







                $download = $_value . $_coll ;

               
              
				
				if($id_course!=73 && $id_course != 85){
                    $add1 = "window.open('?r=mycertificate/downloadCert&id_certificate=$id_cert&id_course=$id_course ');top.location.href='/appLms/models/getcertificate.php?iduser=$iduser&idcourse=$id_course';localtion.reload();";
                    $add1 = str_replace('"', "", $add1);				
					
				  

                    if ($id_cert == 4) {
                        $_value = '<a target"_blank" class="ico-wt-sprite subs_pdf" onclick="' . $add1 . ';location.reload();" href="#" ><span>Prendi visione del documento di fine test</span></a>';
                       
                    } else {

                        $_value = '<a target"_blank" class="ico-wt-sprite subs_pdf" onclick="' . $add1 . '" href="#" ><span>Prendi visione del documento di fine corso</span></a>';

                    }


                    $generate = $_value;
                } else {
					//top.location.href='/appLms/models/iscrivi.php?iduser=$iduser&idcourse=$id_course';
					$add2 = "window.open('?r=mycertificate/downloadCert&id_certificate=$id_cert&id_course=$id_course');";
                    $add2 = str_replace('"', "", $add2);				
					
                      $_value = '<a target"_blank" class="ico-wt-sprite subs_pdf" onclick="' . $add2 . '" href="#" ><span>Prendi visione del documento di fine corso</span></a>';

				
				 $generate = $_value;
				}



                switch ($cert['available_for_status']) {
                    case 3:
                        $year = substr($cert['date_end'], 0, 4);
                        break;
                    case 2:
                        $year = substr($cert['date_begin'], 0, 4);
                        break;
                    case 1:
                        $year = substr($cert['date_inscr'], 0, 4);
                        break;
                    default:
                        $year = $cert['date_complete'];
                }


                $year = substr($cert['date_inscr'], 0, 4);

                $date = date_create($cert['date_complete']);



                $row = array(
                    'year' => $year,
                    'code' => $cert['code'],
                    'course_name' => $cert['course_name'],

                    'date_complete' => date_format($date, 'd/m/Y'),
                    // 'preview' => isset($cert['on_date']) ? '' : $preview,
                    'download' => isset($cert['on_date']) ? $download : $generate,
                    'on_date' => $cert['on_date'],
                );

                $data[] = $row;
            } else {






            }
        }



        if ($order = isset($_REQUEST['order']) ? $_REQUEST['order'] : null) {
            $sort_index = $order[0]['column'];

            $fields = [
                'on_date',
                'code',
                'course_name',
               
                'date_complete',
                'preview',
                'download',
            ];

            $sort = in_array($sort_index, $fields) ? $fields[$sort_index] : $fields[0];
            $dir = $order[0]['dir'];
        }


        usort($data, function ($a, $b) use ($sort, $dir) {
            return $dir == 'desc' ? strcmp($b[$sort], $a[$sort]) : strcmp($a[$sort], $b[$sort]);
        });

        $data_to_display = [];
        for ($i = $startIndex; $i < ($startIndex + $results) && $i < count($data); ++$i) {
            $data_to_display[] = array_values($data[$i]);
        }

        return $data_to_display;
    }




    public function countMyCertificates()
    {
        $filter = ['id_user' => $this->id_user];

        return $this->certificate->countAssignment($filter);
    }

    /**
     * In this funct. we need to select all the aggr. certs that has been released or not.
     * The cert. has been released -> there's an entry in the aggr. certs. assignment with the user and id cert.
     *
     * From the user, get all assoc. -> from all assoc, get ids of cert. distinct
     * from the id cert., get all courses and see if they are completed
     *
     *
     * Return an array of all certs available
     */
    public function getMyMetaCertificates()
    {
        $q = "SELECT 
                c.id_certificate, 
                aca.idAssociation, 
                c.code, 
                c.name, 
                IF(aca.on_date IS NOT NULL, DATE_FORMAT(aca.on_date,'%Y/%m/%d'), '') as 'on_date',
                aca.cert_file, 
                '' as 'course_name', 
                cp.path_name
            FROM %lms_certificate AS c
            INNER JOIN %lms_aggregated_cert_assign aca ON c.id_certificate = aca.idCertificate
            INNER JOIN %lms_aggregated_cert_coursepath acc ON aca.idAssociation = acc.idAssociation AND acc.idUser = acc.idUser
            INNER JOIN %lms_coursepath cp ON acc.idCoursePath = cp.id_path
            WHERE aca.idUser = " . (int) $this->id_user;

        $rs = sql_query($q);
        $currentIdCert = 0;
        $index = 0;
        $arrAggregatedCerts = [];
        foreach ($rs as $row) {
            if ($currentIdCert !== $row['id_certificate']) {
                $arrAggregatedCerts[$index] = $row;
                ++$index;
            } else {
                $arrAggregatedCerts[$index - 1]['path_name'] = $arrAggregatedCerts[$index - 1]['path_name'] . ' | ' . $row['path_name'];
            }
            $currentIdCert = $row['id_certificate'];
        }

        $q = "SELECT 
                cu.idUser > 0 AS completed,
                c.id_certificate, 
                aca.idAssociation, 
                c.code, 
                c.name, 
                IF(aca.on_date IS NOT NULL, DATE_FORMAT(aca.on_date,'%Y/%m/%d'), '') as 'on_date',
                aca.cert_file, 
                cc.name as 'course_name', 
                '' as 'path_name'
            FROM %lms_certificate AS c
            INNER JOIN %lms_aggregated_cert_assign aca ON c.id_certificate = aca.idCertificate
            INNER JOIN %lms_aggregated_cert_course acc ON aca.idAssociation = acc.idAssociation
            INNER JOIN %lms_course cc ON acc.idCourse = cc.idCourse AND acc.idUser = aca.idUser
            LEFT JOIN %lms_courseuser cu ON cu.idCourse = acc.idCourse AND cu.idUser = acc.idUser AND cu.status = 2 AND cu.date_complete IS NOT NULL
            WHERE aca.idUser = " . (int) $this->id_user . ' ORDER BY completed, c.id_certificate ASC';
        $rs = sql_query($q);
        $currentIdCert = 0;
        foreach ($rs as $row) {
            if (!$row['completed'] && empty($row['cert_file'])) {
                continue;
            }
            if ($currentIdCert != $row['id_certificate']) {
                $arrAggregatedCerts[$index] = $row;
                ++$index;
            } else {
                $arrAggregatedCerts[$index - 1]['course_name'] = $arrAggregatedCerts[$index - 1]['course_name'] . ' | ' . $row['course_name'];
            }
            $currentIdCert = $row['id_certificate'];
        }

        return $arrAggregatedCerts;
    }

    public function countAggrCertsToRelease()
    {
        $r = sql_fetch_row(
            sql_query('SELECT count(*) as tot from %lms_aggregated_cert_assign where idUser =' . $this->id_user . ' AND cert_file = \'\'')
        );

        return $r[0];
    }

    public function countMyMetaCertificates()
    {
        $r = sql_fetch_row(sql_query('SELECT count(*) as tot from %lms_aggregated_cert_assign where idUser =' . $this->id_user));

        return $r[0];
    }

    public function countMyMetaCertsReleased()
    {
        $r = sql_fetch_row(
            sql_query('SELECT count(*) as tot from %lms_aggregated_cert_assign where idUser =' . $this->id_user . ' AND cert_file <> \'\'')
        );

        return $r[0];
    }
	
	
	


}