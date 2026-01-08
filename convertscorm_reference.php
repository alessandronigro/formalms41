  <?php 
 


           
    if (isset($argc)) { 
$path=$argc[0];
}else{


}     
$path="/var/www/formalmscondominiale/files/appLms/scorm";     
    
                $scan_result = scandir($path);
               
           foreach($scan_result as $key => $value) {

                if ( is_dir( $path . DIRECTORY_SEPARATOR . $value ) && $value!= "." && $value!= ".." ) {
                        $destination =$path . DIRECTORY_SEPARATOR . $value;
                        $source = "SCORM1.3/filecopy";
               
                        copydir($source, $destination);

              
                    //   foreach (glob( $destination . "/media/*.mp4") as $filename) {
                    //        echo "$filename size " . filesize($filename) . "\n";
                    //  }
                  $num=0;
                    $num = count(glob($destination . "/media/*.mp4"));
                   $i=1;
                    do{
  echo $i . " di " . $num ."\n\r";
                    
                    if($i == $num){
                       
                           
                           $streamred = file_get_contents(dirname(__FILE__) . "/SCORM1.3/master.html");

                            
                          
                            $streamred = str_replace("<<number>>", $i,$streamred);
                            $streamred = str_replace( "<<numberprev>>", $i - 1,$streamred);
                            $streamred = str_replace("<<numbernext>>", "a001_ud_1_argomento_1_section_1_fine_modulo",$streamred );
                            $streamred = str_replace("<<totalpage>>", $num + 1,$streamred );
                            $streamred = str_replace( ",1,78,0,0,0,", ",1," . ($num + 3) .",0,0,0,",$streamred);
                            $streamred = str_replace("actionSetPos(78)", "actionSetPos(" .($i + 2) . ")",$streamred);

                            file_put_contents( $destination . "/a001_ud_1_argomento_1_section_1_" . $i . ".html", $streamred );
                      
                      

                         
                            $streamred = file_get_contents(dirname(__FILE__) . "/SCORM1.3/masterfinemodulo.html");

                          
                            $streamred = str_replace("<<number>>", ($num + 1),$streamred );
                            $streamred = str_replace("<<totalpage>>", ($num + 1),$streamred );
                            $streamred = str_replace( "<<numberprev>>", ($i - 1),$streamred);
                            $streamred = str_replace(",1,78,0,0,0,", ",1," . ($num + 3) . ",0,0,0,",$streamred );
                            $streamred = str_replace("actionSetPos(78)", "actionSetPos(" . ($i + 2) . ")",$streamred );
                         
                            file_put_contents( $destination . "/a001_ud_1_argomento_1_section_1_fine_modulo.html", $streamred);
                         
                    }else{

                                              
                             $streamred = file_get_contents(dirname(__FILE__) . "/SCORM1.3/master.html");

                            $streamred = str_replace( "<<number>>", $i,$streamred);
                            
                            If ($i == true){
                                $streamred = str_replace( "<<numberprev>>", $i,$streamred);
                            }else{
                                $streamred = str_replace( "<<numberprev>>", ($i - 1),$streamred);
                            }
                            $streamred = str_replace( "<<numbernext>>", "a001_ud_1_argomento_1_section_1_" . ($i + 1),$streamred);
                            $streamred = str_replace( "<<totalpage>>", $num + 1,$streamred);
                            $streamred = str_replace( ",1,78,0,0,0,", ",1," . ($num + 3) . ",0,0,0,",$streamred);
                            $streamred = str_replace( "actionSetPos(78)", "actionSetPos(" . ($i + 2) . ")",$streamred);
                            $menu = "";
                            for ($ind = 1; $ind <= $num; $ind++) {
                                if($ind <= $i){
                                    $menu .= "<a onclick='trivExitPage('a001_ud_1_argomento_1_section_1_" . $ind . ".html?p=' + document.title + ',false);' href='#' >Slide " . $ind . " </a>|";
                                }else{
                                   $menu .= "<a href='#' >Slide " . $ind . " </a>|";
                                }

                              }


                              
                              file_put_contents( $destination . "/a001_ud_1_argomento_1_section_1_" . $i . ".html",$streamred);
                            
                       
                          
                    }
                    
                $i++;
                }while($i<=$num);
                
                 echo $value . " Fine \n";

                  }
       
      
       
        }

        
function copydir($srcdir, $dstdir){
	if(!file_exists($dstdir)){
	mkdir($dstdir);
}
	$ds = opendir($srcdir);
	while($file = readdir($ds)){
		$path = $srcdir.'/'.$file;
		$dstpath = $dstdir.'/'.$file;

		if($file != '.' && $file != '..'){
			if(is_dir($path)){
				copydir($path, $dstpath);
			}else{
				copy($path, $dstpath);
			}
		}
	}

	closedir($ds); //关闭目录资源

}
    ?>
