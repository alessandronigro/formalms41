#!/bin/bash

# Script per correggere le modifiche a MycertificateLms.php in docebo2
FILE="/var/www/docebo2/appLms/models/MycertificateLms.php"

echo "Ripristino dal backup più recente..."
LATEST_BACKUP=$(ls -t /var/www/docebo2/appLms/models/MycertificateLms.php.backup_* 2>/dev/null | head -1)
if [ -n "$LATEST_BACKUP" ]; then
    cp "$LATEST_BACKUP" "$FILE"
    echo "File ripristinato da: $LATEST_BACKUP"
else
    echo "Nessun backup trovato, procedo con il file corrente"
fi

echo ""
echo "Creazione nuovo backup..."
cp "$FILE" "/var/www/docebo2/appLms/models/MycertificateLms.php.backup_final_$(date +%Y%m%d_%H%M%S)"

echo ""
echo "Applicazione modifiche complete..."

# Creo un file temporaneo con le modifiche
cat > /tmp/mycert_patch.txt << 'ENDPATCH'
86c86,93
< 	if ( $id_course   >= 271 && $id_course != 296 && $id_course != 414 && $id_course != 286 &&  $id_course != 373 &&  $id_course != 407   || $id_course == 271 || $id_course == 264){
---
> 	if ( $id_course   >= 271 && $id_course != 296 && $id_course != 414 && $id_course != 286 &&  $id_course != 373 &&  $id_course != 407   || $id_course == 271 || $id_course == 264){
> 	
> 	// MODIFICA 1: Scarica attestato - nuova API async fetch
> 	$jsCode = "(async () => { const res = await fetch('https://rbcms.formazioneintermediari.com/api/attestati/generate', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ iduser: " . Docebo::user()->getIdST() . ", idcorso: " . $id_course . ", webdb: 'newformazionein' }), }); const j = await res.json(); if (j.success && j.file) window.open(j.file, '_blank'); })(); return false;";
> 	$_coll .= "<a href='#' onclick=\"" . $jsCode . "\" class='ico-wt-sprite subs_pdf'  >  <span>Scarica attestato</span></a> ";
> 	
> 	// MODIFICA 2 e 3: Scarica Test finale e Scarica Report - nuove API
> 	$apiBase = 'https://rbcms.formazioneintermediari.com/api/corsi';
88,101d94
< 	
< 	
< 	
< 	$_coll .="<a href='#' class='ico-wt-sprite subs_pdf'  onclick='getcertificate(". Docebo::user()->getIdST() .",". $id_course . ");'>  <span>Scarica attestato</span></a> ";
< 	$_coll .="<a target='blank' href='https://rbweb.formazioneintermediari.com/Ajaxadmin.aspx?op=getlasttest&lastname=&db=newformazionein&idst=". Docebo::user()->getIdST() ."&idcourse=". $id_course . "&firstname="  . Docebo::user()->getUserName() . "' class='ico-wt-sprite subs_pdf'  >  <span>Scarica Test finale</span></a> ";
< 	if($id_course==378){
< 		$id_coursemod=373;
< 	}else if($id_course==408){
< 		$id_coursemod=407;
< 		}else if($id_course==429){
< 		$id_coursemod=428;
< 	}else{
< 			$id_coursemod=$id_course;
< 	}
< 	$_coll .="<a target='blank' href='https://rbweb.formazioneintermediari.com/Ajaxadmin.aspx?op=gettime&db=newformazionein&iduser=". Docebo::user()->getIdST() ."&idcourse=". $id_coursemod . "&nome="  . Docebo::user()->getUserName() . "' ' class='ico-wt-sprite subs_pdf'  >  <span>Scarica Report</span></a> ";
102a96,98
> 	$_coll .= "<a target=\"_blank\" href=\"{$apiBase}/getlasttest?db=newformazionein&iduser=" . Docebo::user()->getIdST() . "&idcourse={$id_course}&firstname=" . urlencode(Docebo::user()->getUserName()) . "&lastname=\" class=\"ico-wt-sprite subs_pdf\"><span>Scarica Test finale</span></a> ";
> 	
> 	$_coll .= "<a target=\"_blank\" href=\"{$apiBase}/gettime?db=newformazionein&iduser=" . Docebo::user()->getIdST() . "&idcourse={$id_course}&nome=" . urlencode(Docebo::user()->getUserName()) . "&cognome=\" class=\"ico-wt-sprite subs_pdf\"><span>Scarica Report</span></a> ";
ENDPATCH

# Uso un approccio diverso: riscrivo direttamente le righe interessate
# Estraggo le parti prima e dopo la sezione da modificare
head -n 85 "$FILE" > /tmp/mycert_new.php
cat >> /tmp/mycert_new.php << 'ENDCODE'
	if ( $id_course   >= 271 && $id_course != 296 && $id_course != 414 && $id_course != 286 &&  $id_course != 373 &&  $id_course != 407   || $id_course == 271 || $id_course == 264){
	
	// MODIFICA 1: Scarica attestato - nuova API async fetch
	$jsCode = "(async () => { const res = await fetch('https://rbcms.formazioneintermediari.com/api/attestati/generate', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ iduser: " . Docebo::user()->getIdST() . ", idcorso: " . $id_course . ", webdb: 'newformazionein' }), }); const j = await res.json(); if (j.success && j.file) window.open(j.file, '_blank'); })(); return false;";
	$_coll .= "<a href='#' onclick=\"" . $jsCode . "\" class='ico-wt-sprite subs_pdf'  >  <span>Scarica attestato</span></a> ";
	
	// MODIFICA 2 e 3: Scarica Test finale e Scarica Report - nuove API
	$apiBase = 'https://rbcms.formazioneintermediari.com/api/corsi';
	
	$_coll .= "<a target=\"_blank\" href=\"{$apiBase}/getlasttest?db=newformazionein&iduser=" . Docebo::user()->getIdST() . "&idcourse={$id_course}&firstname=" . urlencode(Docebo::user()->getUserName()) . "&lastname=\" class=\"ico-wt-sprite subs_pdf\"><span>Scarica Test finale</span></a> ";
	
	$_coll .= "<a target=\"_blank\" href=\"{$apiBase}/gettime?db=newformazionein&iduser=" . Docebo::user()->getIdST() . "&idcourse={$id_course}&nome=" . urlencode(Docebo::user()->getUserName()) . "&cognome=\" class=\"ico-wt-sprite subs_pdf\"><span>Scarica Report</span></a> ";
	
ENDCODE

# Aggiungo la parte dopo la riga 101
tail -n +102 "$FILE" >> /tmp/mycert_new.php

# Sostituisco il file originale
cp /tmp/mycert_new.php "$FILE"

echo "Modifiche completate!"
echo ""
echo "Verifica delle modifiche applicate:"
echo "===================================="
echo ""
echo "Righe 86-100 del file modificato:"
sed -n '86,100p' "$FILE"
echo ""
echo "===================================="
echo ""
echo "Backup salvato in: /var/www/docebo2/appLms/models/MycertificateLms.php.backup_final_*"
