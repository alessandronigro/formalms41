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

class LoLmsController extends LmsController
{
    public $name = 'lo';

    /** @var Services_JSON */
    protected $json;

    /**
     * @var LoLms
     */
    protected $model;

    protected $user_status;

    protected $idCourse;

    public function init()
    {
        checkPerm('view', false, 'organization');

        $this->model = new LoLms();
        $this->idCourse = $this->session->get('idCourse');

        $this->model->setTdb($this->idCourse);

        $this->json = new Services_JSON();
    }

    private function getFolders($idCourse, $idFolder = false)
    {
        $loData = array_values($this->model->getFolders($idCourse, $idFolder));
  
      $results = $this->formatLoData($loData);
        if (!empty($loData)) {
            $eventData = Events::trigger(sprintf('lms.course_lo_%s.folder_listing', $loData[0]['typeId']), ['teacher' => false, 'idCourse' => $idCourse, 'idFolder' => $idFolder, 'learningObjects' => $results]);
            $results = $eventData['learningObjects'];
        }

        return $results;
    }

    private function getCurrentState($idFolder = false)
    {
        return $this->model->getCurrentState($idFolder);
    }

    public function show()
    {

        if (\FormaLms\lib\Forma::errorsExists()) {
            UIFeedback::error(\FormaLms\lib\Forma::getFormattedErrors(true));
        }

        $this->render('show', [
            'data' => [
                'edit' => false,
                'title' => Lang::t('_ORGROOTNAME', 'storage'),
                'data' => [],//$this->getFolders($this->idCourse, false),
                'type' => 'organization',
            ],
        ]);
    }

    
	 /* a.nigro */

function getTimeVideo($idorg){
		
	
		
		
		
		$tot_time_secvideo = 0;
		$query_time = 	"select duration from (learning_scorm_package a join learning_scorm_organizations b on a.idscorm_package=b.idscorm_package) join learning_organization c on b.idscorm_organization=c.idResource where idorg='".$idorg . "'";
		
		$res = sql_query($query_time);
	while ($row = mysqli_fetch_assoc($res)) {
		
								
		$tot_time_secvideo +=$row['duration'];

				
				
				
				$hours1 		= (int)($tot_time_secvideo/3600);
				$minutes1 	= (int)(($tot_time_secvideo%3600)/60);
				$seconds1 	= (int)($tot_time_secvideo%60);
				if($minutes1 < 10) $minutes1 = '0'.$minutes1;
				if($seconds1 < 10) $seconds1 = '0'.$seconds1;
				$tot_time1 = ( $hours1 != 0 ? $hours1.'h ' : '' ).$minutes1.'m ' ;
				}
				return $tot_time1;
	
	}
	
	function getTimeVideoView($idorg,$iduser){
		
				
		
		$tot_time_secvideo = 0;
		$query_time = "select total_time from learning_scorm_tracking where idreference in (select idOrg from learning_organization where idReference='".$idorg."' and objecttype='scormorg') and idUser='".$iduser."' ";
		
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
		$tot_time_secvideo +=$time;

				
				
				
				$hours1 		= (int)($tot_time_secvideo/3600);
				$minutes1 	= (int)(($tot_time_secvideo%3600)/60);
				$seconds1 	= (int)($tot_time_secvideo%60);
				if($minutes1 < 10) $minutes1 = '0'.$minutes1;
				if($seconds1 < 10) $seconds1 = '0'.$seconds1;
				$tot_time1 = ( $hours1 != 0 ? $hours1.'h ' : '' ).$minutes1.'m ' .$seconds.'s ';
				
				
	}
	
	return $tot_time1;
	}

/* end a.nigro */
	
	private function formatLoData($loData)
    {
        $session = \FormaLms\lib\Session\SessionManager::getInstance()->getSession();

        $directPlayEnabled = (bool)$session->get('direct_play', false);
        $session->set('direct_play', false);
        $session->save();

        $results = [];
        foreach ($loData as $index => $lo) {
            $id = $lo['id'];

            $lo['image_type'] = LomanagerLmsController::getLearningObjectIcon($lo);
			
			
			if($lo['image_type']=='scormorg'){
				$view=$this->getTimeVideoView($lo['id'],\FormaLms\lib\FormaUser::getCurrentUser()->getIdst());
				if(!($view!=''))
					$view='0 m';
				    $out =' <span class="TreeItem" style="color:green"> -  visualizzati ' . $view . ' </span> di <span style="color:orange"> ' . $this->getTimeVideo($lo['id'])  ;                                              
$lo['title']=$lo['title'] . ' ' . $out .'<br> ';
			}
			
			
            $lo['actions'] = [];
            $lo['visible_actions'] = [];
            if (!$lo['is_folder']) {
                if ($directPlayEnabled && $lo['autoplay']) {
                    $lo['directPlay'] = $directPlayEnabled;
                    $directPlayEnabled = false;
                }

if($lo['image_type']=='item'){
$content="javascript:window.open('index.php?modname=organization&op=custom_playitem&id_item=$id');location.reload();";
}else{
	$content="index.php?modname=organization&op=custom_playitem&id_item=$id";
}

                $lo['actions'][] = [
                    'name' => 'play',
                    'active' => true,
                    'type' => 'link',
                    'content' => $content,
					
                    'showIcon' => false,
                    'icon' => 'icon-play',
                    'label' => 'Play',
                    'directPlay' => $lo['directPlay'],
                ];
                if (array_key_exists('track_detail', $lo) && $lo['track_detail']) {

                    $lo['visible_actions'][] = [
                        'name' => 'tracking',
                        'active' => true,
                        'type' => 'link',
                        'content' => 'index.php?modname=organization&amp;op=track_details&amp;type=' . $lo['track_detail']['type'] . '&amp;id_user=' . $lo['track_detail']['is_user'] . '&amp;id_org=' . $lo['track_detail']['id_org'] . '"',
                        'showIcon' => false,
                        'icon' => 'icon-chart',
                        'label' => 'Tracking',
                        'directPlay' => $lo['directPlay'],
                    ];
                }
            }
            $results[] = $lo;
        }

        return $results;
    }

    public function get()
    {
        $id = FormaLms\lib\Get::req('id', DOTY_INT, 0);
        $responseData = [];
        $responseData['data'] = $this->getFolders($this->idCourse, $id);
        $responseData['currentState'] = serialize([$this->getCurrentState(0)]);
        echo $this->json->encode($responseData);
        exit;
    }

    public function getFolderTree()
    {
        $responseData = [];
        $responseData['data'] = $this->model->getFolderTree();
        echo $this->json->encode($responseData);
        exit;
    }
}
