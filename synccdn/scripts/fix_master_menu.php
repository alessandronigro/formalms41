<?php
$file = '/var/www/formalms41/synccdn/templates/master.html';

if (!file_exists($file)) {
    die("File not found");
}

$content = file_get_contents($file);

// Cerco la fine di init12
// init12 finisce prima di "var trivGoToPage =" ? 
// Cerco l'ultima graffa di init12? È rischioso.
// Cerco una riga unica dentro init12 per appendere dopo.
// "setTimeout( 'trivUpdateTOC( \"a001_ud_1_argomento_1_section_1_<<number>>.html\", \"a001_ud_1_argomento_1_section_1_1.html\", 1 )', 500 )"
// È alla fine di init12.

$search = "setTimeout( 'trivUpdateTOC( \"a001_ud_1_argomento_1_section_1_<<number>>.html\", \"a001_ud_1_argomento_1_section_1_1.html\", 1 )', 500 )";
$codeToAdd = "\n\n  // FIX MENU COMPLETATI\n  var cmiStatusM = CMI_Completion_Status.getValue();\n  if (cmiStatusM == 'completed' || cmiStatusM == 'passed') {\n      var m = \"<div class='well well-lg'>Navigazione:<br>\";\n      for(var i=1; i<=totalpage; i++){\n          m += ' <button class=\"btn btn-primary btn-sm\" type=\"button\" onclick=\"Gotopage(' + i +','+ totalpage + ');\" >Slide ' + i + '</button>';\n      }\n      m +='</div>';\n      if(document.getElementById(\"menu\")) document.getElementById(\"menu\").innerHTML = m;\n  }\n";

if (strpos($content, "FIX MENU COMPLETATI") !== false) {
    echo "Fix menu già presente.\n";
} else {
    if (strpos($content, $search) !== false) {
        $content = str_replace($search, $search . $codeToAdd, $content);
        file_put_contents($file, $content);
        echo "Fix menu applicato!\n";
    } else {
        echo "Impossibile trovare il punto di inserimento in init12.\n";
        // fallback search (senza spazi precisi o quote)
        // ...
    }
}
