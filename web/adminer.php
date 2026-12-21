<?php
/** Adminer - Compact database management
* @link https://www.adminer.org/
* @author Jakub Vrana, https://www.vrana.cz/
* @copyright 2007 Jakub Vrana
* @license https://www.apache.org/licenses/LICENSE-2.0 Apache License, Version 2.0
* @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License, version 2 (one or other)
* @version 6.3.3
*/namespace
Adminer;
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/auth_user.php';

if (!isset($_SESSION['admin'])){
    http_response_code(401);
    header('Location: /');
    exit;
}
if(isset($_GET["status"]))$_GET["variables"]=$_GET["status"];if(isset($_GET["import"]))$_GET["sql"]=$_GET["import"];const
VERSION="6.3.3";error_reporting(24575);set_error_handler(function($dd,$gd){return!!preg_match('~^Undefined (array key|offset|index)~',$gd);},E_WARNING|E_NOTICE);if(!preg_match('~^(unsafe_raw)?$~',ini_get("filter.default"))||ini_get("filter.default_flags")){foreach(['_GET','_POST','_COOKIE','_SERVER']as$X){$im=filter_input_array(constant("INPUT$X"),FILTER_UNSAFE_RAW);if($im)$$X=$im;}}$_COOKIE=array_filter($_COOKIE,'is_scalar');if(function_exists("mb_internal_encoding"))mb_internal_encoding("8bit");function
connection($Cb=null){return($Cb?:Db::$instance);}function
adminer(){return
Adminer::$instance;}function
driver(){return
Driver::$instance;}function
connect(){$Qb=adminer()->credentials();$I=Driver::connect($Qb[0],$Qb[1],$Qb[2]);return(is_object($I)?$I:null);}function
idf_unescape($s){if(!preg_match('~^[`\'"[]~',$s))return$s;$Mf=substr($s,-1);return
str_replace($Mf.$Mf,$Mf,substr($s,1,-1));}function
q($Q){return
connection()->quote($Q);}function
idx($za,$v,$h=null){return($za&&array_key_exists($v,$za)?$za[$v]:$h);}function
number($X){return
preg_replace('~[^0-9]+~','',$X);}function
int_type(){return'(tiny|small|medium|big)?int(eger|\d)?';}function
number_type(){return'(^('.int_type().'|decimal|numeric|number|real|(binary_|half_|scaled_)?float\d?|(binary_)?double( precision)?|(small)?money)$)';}function
text_type(){return'char|text'.(JUSH=="sql"?'|enum|set':'');}function
geometry_type(){return'^(geom|(multi)?(point|linestring|polygon))[a-z]*$';}function
is_user_type($U){return
in_array($U,idx(driver()->structuredTypes(),'User types',[]));}function
full_type_sql(array$j){$U=$j["type"];return(is_user_type($U)?idf_escape($U).substr($j["full_type"],strlen($U)):$j["full_type"]);}function
is_searchable(array$j,array$X){if(!isset($j["privileges"]["where"]))return
false;if(preg_match('~NULL$~',$X["op"]))return
true;$U=$j["type"];$Uj=$X["val"];$Pa='binary$|bytea|raw|image|bfile|^vector$'.(JUSH=="mssql"?'|^timestamp$':'|^bit').(JUSH=="oracle"?'|^blob|^long|rowid':'');if(preg_match("~$Pa~",$U))return
false;if(JUSH=="pgsql"&&!preg_match('~'.text_type().'~',$U)){$mh="CAST(NULL AS $U)";if(driver()->convertSearch($mh,$X,$j)==$mh){if($X["op"]=="SQL")return
false;static$Wj=[];$G="SELECT ".adminer()->selectSearchCondition($mh,$X["op"]?:"IN",$Uj);if(!isset($Wj[$G]))$Wj[$G]=!!connection()->query($G);return$Wj[$G];}}if(preg_match(number_type(),$U)){$oh='-?\d+(\.\d+)?';$Pg='';if(preg_match('~IN$~',$X["op"])){$Uj=preg_replace('~^\s*\(\s*(.*?)\s*\)\s*$~s','\1',$Uj);$Pg="( *, *$oh)*";}elseif($X["op"]=="BETWEEN")$Pg="\\s+AND\\s+$oh";return
preg_match('~^'.$oh.$Pg.'$~i',$Uj);}if(preg_match('~^(small)?date|^timestamp~',$U))return
preg_match('~^\d+-\d+-\d+~',$Uj);if(preg_match('~^time~',$U))return
preg_match('~^\d+:\d+~',$Uj);if(preg_match('~^bool~',$U)||(JUSH=="mssql"&&$U=="bit"))return
preg_match('~^(t|f|true|false|[01])$~i',$Uj);return
true;}function
bracket_escape($s,$Ia=false){static$Ql=[':'=>':1',']'=>':2','['=>':3','"'=>':4','='=>':5'];return
strtr($s,($Ia?array_flip($Ql):$Ql));}function
url_escape($Q){static$Ql=[];if(!$Ql){$Ql=[' '=>'+'];foreach(str_split("\"'<>#%&+=?".ini_get("arg_separator.input"))as$db)$Ql[$db]=sprintf('%%%02X',ord($db));for($q=0;$q<256;$q++){if($q<32||$q>126)$Ql[chr($q)]=sprintf('%%%02X',$q);}}return
strtr((string)$Q,$Ql);}function
min_version($Hm,$hg="",$Cb=null){$Cb=connection($Cb);$mk=$Cb->server_info;if($hg&&preg_match('~([\d.]+)-MariaDB~',$mk,$_)){$mk=$_[1];$Hm=$hg;}return$Hm&&version_compare($mk,$Hm)>=0;}function
charset(Db$e){return(min_version("5.5.3",0,$e)?"utf8mb4":"utf8");}function
ini_set($Jh,$Y){return(function_exists('ini_set')?\ini_set($Jh,$Y):false);}function
ini_bool($df){$X=ini_get($df);return(preg_match('~^(on|true|yes)$~i',$X)||(int)$X);}function
ini_bytes($df){$X=ini_get($df);switch(strtolower(substr($X,-1))){case'g':$X=(int)$X*1024;case'm':$X=(int)$X*1024;case'k':$X=(int)$X*1024;}return$X;}function
max_input_vars($J,$Yh){$kg=(int)ini_get("max_input_vars");return($kg?(int)floor(($kg-$Yh)/$J):0);}function
max_input_vars_error(){$df="max_input_vars";return
sprintf('Maximum number of allowed fields exceeded. Please increase %s.',"<b>$df = ".ini_get($df)."</b>");}function
sid(){static$I;if($I===null)$I=(SID&&!($_COOKIE&&ini_bool("session.use_cookies")));return$I;}function
set_password($Gm,$N,$V,$E){if(is_string($E)&&!$_COOKIE["adminer_key"]){$gi=session_get_cookie_params();$_COOKIE["adminer_key"]=rand_string();cookie("adminer_key",$_COOKIE["adminer_key"],$gi["lifetime"]);}$_SESSION["pwds"][$Gm][$N][$V]=(is_string($E)?[encrypt_string($E,$_COOKIE["adminer_key"])]:$E);}function
get_password(){$I=get_session("pwds");if(is_array($I))$I=($_COOKIE["adminer_key"]?decrypt_string($I[0],$_COOKIE["adminer_key"]):false);return$I;}function
get_val($G,$j=0,$Bb=null){$Bb=connection($Bb);$H=$Bb->query($G);if(!is_object($H))return
false;$J=$H->fetch_row();return($J?$J[$j]:false);}function
get_vals($G,$c=0){$I=[];$H=connection()->query($G);if(is_object($H)){while($J=$H->fetch_row())$I[]=$J[$c];}return$I;}function
get_key_vals($G,$Cb=null,$qk=true){$Cb=connection($Cb);$I=[];$H=$Cb->query($G);if(is_object($H)){while($J=$H->fetch_row()){if($qk)$I[$J[0]]=$J[1];else$I[]=$J[0];}}return$I;}function
get_rows($G,$Cb=null,$i="<p class='error'>"){$Bb=connection($Cb);$I=[];$H=$Bb->query($G);if(is_object($H)){while($J=$H->fetch_assoc())$I[]=$J;}elseif(!$H&&!$Cb&&$i&&(defined('Adminer\PAGE_HEADER')||$i=="-- "))echo$i.adminer()->error()."\n";return$I;}function
unique_array($J,array$u){foreach($u
as$t){if(preg_match("~^(PRIMARY|UNIQUE)$~",$t["type"])&&!$t["partial"]&&!$t["invalid"]){$I=[];foreach($t["columns"]as$v){if(!isset($J[$v]))continue
2;$I[$v]=$J[$v];}return$I;}}}function
where_function($be,$c,array$j){if($be=="md5")return
driver()->md5($c,$j)?:$c;return(in_array($be,driver()->functions)||in_array($be,driver()->grouping)?apply_sql_function($be,$c):$c);}function
where(array$Z,array$k=[]){$I=[];foreach((array)$Z["where"]as$v=>$X){$v=bracket_escape($v,true);$c=idf_escape($v);$j=idx($k,$v,[]);$Dd=$j["type"];$qf=$j&&(is_blob($j)||preg_match('~binary~',$Dd));$I[]=$c.($qf&&!is_utf8($X)?" = ".driver()->quoteBinary($X):(JUSH=="sql"&&$Dd=="json"?" = CAST(".q($X)." AS JSON)":(JUSH=="pgsql"&&preg_match('~^jsonb?$~',$j["full_type"])?"::jsonb = ".q($X)."::jsonb":(JUSH=="pgsql"&&preg_match('~\.~',$Dd)?"::text = ".q($X):(JUSH=="sql"&&is_numeric($X)&&preg_match('~\.~',$X)?" LIKE ".q($X):(JUSH=="mssql"&&!preg_match('~datetime|^timestamp$~',$Dd)?" LIKE ".q(preg_replace('~[_%[]~','[\0]',$X)):" = ".unconvert_field($j,q($X))))))));if(JUSH=="sql"&&preg_match('~char|text~',$Dd)&&preg_match("~[^ -@]~",$X))$I[]="$c = ".q($X)." COLLATE ".charset(connection())."_bin";}foreach((array)$Z["null"]as$v)$I[]=idf_escape($v)." IS NULL";foreach((array)$Z["col"]as$q=>$qb){$X=idx($Z["val"],$q);$I[]=where_function(idx($Z["fun"],$q),idf_escape($qb),idx($k,$qb,[])).($X!==null?" = ".q($X):" IS NULL");}return
implode(" AND ",$I);}function
where_columns(array$k){$I=[];foreach((array)$_GET["null"]as$v)$I[$v]=true;foreach(array_keys((array)$_GET["where"])as$v)$I[bracket_escape($v,true)]=true;foreach((array)$_GET["col"]as$qb)$I[$qb]=true;return
array_intersect_key($I,$k);}function
where_check($X,array$k=[]){parse_str($X,$gb);return
where($gb,$k);}function
where_link($q,$c,$Y,$Gh="="){$Dh=($Y!==null?$Gh:"IS NULL");return"&where[$q][col]=".url_escape($c).($Dh!=first(adminer()->operators())?"&where[$q][op]=".url_escape($Dh):"")."&where[$q][val]=".url_escape($Y);}function
convert_fields(array$d,array$k,array$M=[]){$I="";foreach($d
as$v=>$X){if($M&&!in_array(idf_escape($v),$M))continue;$_a=convert_field($k[$v]);if($_a)$I
.=", $_a AS ".idf_escape($v);}return$I;}function
cookie_path(){return
strtr(preg_replace('~\?.*~','',$_SERVER["REQUEST_URI"]),[";"=>"%3B",","=>"%2C"]);}function
cookie($A,$Y,$Wf=2592000){header("Set-Cookie: $A=".rawurlencode($Y).($Wf?"; expires=".gmdate("D, d M Y H:i:s",time()+$Wf)." GMT":"")."; path=".cookie_path().(HTTPS?"; secure":"").($A=="adminer_import"?"":"; HttpOnly")."; SameSite=lax",false);}function
php_error_text($i){return(ini_bool("html_errors")?html_entity_decode(strip_tags($i)):$i);}function
php_errors($Ya){$fd=[];set_error_handler(function($dd,$i)use(&$fd){$fd[]=preg_replace('~^\w+\([^)]*\)( \[[^]]*])?:\s*~','',php_error_text($i));return
true;},E_WARNING|E_NOTICE);$Ya();restore_error_handler();return$fd;}function
get_url($rm,$Hb){$fd=php_errors(function()use($rm,$Hb,&$I,&$ye){$http_response_header=null;$I=file_get_contents($rm,false,$Hb);$ye=(function_exists('http_get_last_response_headers')?http_get_last_response_headers():$http_response_header);});return[$I,(preg_match('~^HTTP/[\d.]+ (\d+)~',idx($ye,0,''),$_)?$_[1]:''),(array)$ye,($I===false?implode("\n",$fd):''),];}function
json_decode_exact($yf){$yf=str_replace(['\\\\','\\"'],['\\u005c','\\u0022'],$yf);$yf=preg_replace('~"(\\\\u0001[^"]*+")|"[^"]*+"(*SKIP)(*FAIL)~','"\\\\u0001$1',$yf);return
json_decode(preg_replace('~"[^"]*+"(*SKIP)(*FAIL)|-?\d[-+.\deE]*+~','"\\\\u0001$0"',$yf));}function
json_scalar($X){return(is_string($X)&&substr($X,0,1)=="\1"?substr($X,1):$X);}function
json_encode_exact($X,$Md=0){$yf=str_replace(['\\\\','\\"'],["\2","\3"],json_encode($X,$Md));$yf=preg_replace('~"\\\\u0001(-?\d[^"\\\\]*)"|(")\\\\u0001(\\\\u0001[^"]*+")|"[^"]*+"(*SKIP)(*FAIL)~','$1$2$3',$yf);return
str_replace(["\2","\3"],['\\\\','\\"'],$yf);}function
get_settings($Kb){parse_str($_COOKIE[$Kb],$rk);return$rk;}function
get_setting($v,$Kb="adminer_settings",$h=null){return
idx(get_settings($Kb),$v,$h);}function
save_settings(array$rk,$Kb="adminer_settings"){$Y=http_build_query($rk+get_settings($Kb));cookie($Kb,$Y);$_COOKIE[$Kb]=$Y;}function
restart_session(){if(!ini_bool("session.use_cookies")&&session_status()==PHP_SESSION_NONE)session_start();}function
stop_session($Pd=false){$um=ini_bool("session.use_cookies");if(!$um||$Pd){session_write_close();if($um&&ini_set("session.use_cookies",'0')===false)session_start();}}function&get_session($v){return$_SESSION[$v][DRIVER][SERVER][$_GET["username"]];}function
set_session($v,$X){$_SESSION[$v][DRIVER][SERVER][$_GET["username"]]=$X;}function
auth_url($Gm,$N,$V,$g=null){$qm=remove_from_uri(implode("|",array_keys(SqlDriver::$drivers))."|username|ext|".($g!==null?"db|":"").($Gm=='mssql'||$Gm=='pgsql'?"":"ns|").session_name());preg_match('~([^?]*)\??(.*)~',$qm,$_);return"$_[1]?".(sid()?SID."&":"").($_GET["ext"]?"ext=".url_escape($_GET["ext"])."&":"").($Gm!="server"||$N!=""?url_escape($Gm)."=".url_escape($N)."&":"")."username=".url_escape($V).($g!=""?"&db=".url_escape($g):"").($_[2]?"&$_[2]":"");}function
is_ajax(){return($_SERVER["HTTP_X_REQUESTED_WITH"]=="XMLHttpRequest");}function
redirect($z,$_g=null,$P=303){if($_g!==null){restart_session();$_SESSION["messages"][preg_replace('~^[^?]*~','',($z!==null?$z:$_SERVER["REQUEST_URI"]))][]=$_g;}if($z!==null){if($z=="")$z=".";header("Location: $z",true,$P);exit;}}function
query_redirect($G,$z,$_g,$kj=true,$nd=true,$yd=false,$Dl=""){if($nd){$Nk=microtime(true);$yd=!connection()->query($G);$Dl=format_time($Nk);}$Dk=($G?adminer()->messageQuery($G,$Dl,$yd):"");if($yd){adminer()->error
.=adminer()->error().$Dk.script("messagesPrint();")."<br>";return
false;}if($kj)redirect($z,$_g.$Dk);return
true;}class
Queries{static$queries=[];static$start=0;}function
remember_query($G){if(!Queries::$start)Queries::$start=microtime(true);Queries::$queries[]=(driver()->delimiter!=';'?$G:(preg_match('~;$~',$G)?"DELIMITER ;;\n$G;\nDELIMITER ":$G).";");}function
queries($G){remember_query($G);return
connection()->query($G);}function
apply_queries($G,array$T,$hd='Adminer\table'){foreach($T
as$R){if(!queries("$G ".$hd($R)))return
false;}return
true;}function
queries_redirect($z,$_g,$kj){$bj=implode("\n",Queries::$queries);$Dl=format_time(Queries::$start);return
query_redirect($bj,$z,$_g,$kj,false,!$kj,$Dl);}function
format_time($Nk){return
sprintf('%.3f s',max(0,microtime(true)-$Nk));}function
relative_uri($qm=''){return
preg_replace_callback('~^[^?]*~',function($_){return
str_replace(":","%3A",$_[0]);},preg_replace('~^[^?]*/([^?]*)~','\1',($qm?:$_SERVER["REQUEST_URI"])));}function
remove_from_uri($ei=""){return
substr(preg_replace("~(?<=[?&])($ei".(SID?"":"|".session_name()).")=[^&]*&~",'',relative_uri()."&"),0,-1);}function
get_files($A,$fc=false){$Fd=$_FILES[$A];if(!$Fd)return
null;foreach($Fd
as$v=>$X)$Fd[$v]=(array)$X;$I=[];foreach($Fd["error"]as$v=>$i){if($i)return$i;$l=$Fd["name"][$v];$Ll=$Fd["tmp_name"][$v];$Fb=file_get_contents($fc&&preg_match('~\.gz$~',$l)?"compress.zlib://$Ll":$Ll);if($fc){$Nk=substr($Fb,0,3);if(function_exists("iconv")&&preg_match("~^\xFE\xFF|^\xFF\xFE~",$Nk))$Fb=iconv("utf-16","utf-8",$Fb);elseif($Nk=="\xEF\xBB\xBF")$Fb=substr($Fb,3);}$I[]=[$l,$Fb];}return$I;}function
get_file($v,$fc=false,$nc=""){$Id=get_files($v,$fc);if(!is_array($Id))return$Id;$I='';foreach($Id
as$Fd){$Fb=$Fd[1];$I
.=$Fb;if($nc)$I
.=(preg_match("($nc\\s*\$)",$Fb)?"":$nc)."\n\n";}return$I;}function
upload_error($i){$sg=($i==UPLOAD_ERR_INI_SIZE?ini_get("upload_max_filesize"):0);return($i?'Unable to upload a file.'.($sg?" ".sprintf('Maximum allowed file size is %sB.',$sg):""):'File does not exist.');}function
is_utf8($X){return(preg_match('~~u',$X)&&!preg_match('~[\0-\x8\xB\xC\xE-\x1F]~',$X));}function
utf8_length($X){return
strlen(preg_replace('~[\x80-\xBF]~','',$X));}function
format_number($X){preg_match('~^#+([^#0]+)(?:(#+)\1)?(#*0)$~u','#,##0',$_);$vk=strlen($_[3]);$I=number_format($X,0,".","");$I=preg_replace('~\B(?=(\d{'.(strlen($_[2])?:$vk).'})*\d{'.$vk.'}$)~',$_[1],$I);return
strtr($I,preg_split('~~u','0123456789',-1,PREG_SPLIT_NO_EMPTY));}function
format_status(array$S,$v){$X=idx($S,$v,'?');if(!is_numeric($X))return
h($X);if($X<0)return'?';$wa=($v=="Rows"&&(JUSH=="sqlite"||$S["Engine"]==(JUSH=="pgsql"?"table":"InnoDB")));$X=in_array($v,["Data_length","Index_length","Data_free"])?adminer()->formatSizeValue($X):format_number($X);return($wa?"~ ":"").$X;}function
friendly_url($X){return
preg_replace('~\W~i','-',$X);}function
table_status1($R,$zd=false){$I=table_status($R,$zd);return($I?reset($I):["Name"=>$R]);}function
column_foreign_keys($R){$I=[];foreach(adminer()->foreignKeys($R)as$m){foreach($m["source"]as$X)$I[$X][]=$m;}return$I;}function
fields_from_edit(){$I=[];foreach((array)$_POST["field_keys"]as$v=>$X){if($X!=""){$X=bracket_escape($X);$_POST["function"][$X]=$_POST["field_funs"][$v];$_POST["fields"][$X]=$_POST["field_vals"][$v];}}foreach((array)$_POST["fields"]as$v=>$X){$A=bracket_escape($v,true);$I[$A]=["field"=>$A,"full_type"=>"","type"=>"","privileges"=>["insert"=>1,"update"=>1,"where"=>1,"order"=>1],"null"=>true,"auto_increment"=>($A==driver()->primary),];}return$I;}function
dump_headers($Me,$Sg=false){$I=adminer()->dumpHeaders($Me,$Sg);$ai=$_POST["output"];if($ai!="text"||$I=="tar"){$_b=($ai!="text"&&$ai!="file"&&preg_match('~^[0-9a-z]+$~',$ai)?".$ai":"");header("Content-Disposition: attachment; filename=".adminer()->dumpFilename($Me).".$I$_b");}session_write_close();if(!ob_get_level())ob_start(null,4096);ob_flush();flush();return$I;}function
dump_csv(array$J){$Yl=$_POST["format"]=="tsv";foreach($J
as$v=>$X){if(preg_match('~["\n]|^0[^.]|\.\d*0$|'.($Yl?'\t':'[,;]|^$').'~',$X))$J[$v]='"'.str_replace('"','""',$X).'"';}echo
implode(($_POST["format"]=="csv"?",":($Yl?"\t":";")),$J)."\r\n";}function
parse_csv($Tb,$gk){$I=[];preg_match_all('~(?>"[^"]*"|[^"\r\n]+)+~',$Tb,$ig);foreach($ig[0]as$J){preg_match_all("~((?>\"[^\"]*\")+|[^$gk]*)$gk~",$J.$gk,$jg);$I[]=$jg[1];}return$I;}function
csv_value($X){return(preg_match('~^".*"$~s',$X)?idf_unescape($X):$X);}function
apply_sql_function($o,$c){return($o?($o=="unixepoch"?"DATETIME($c, '$o')":($o=="count distinct"?"COUNT(DISTINCT ":strtoupper("$o("))."$c)"):$c);}function
get_temp_dir(){return
ini_get("upload_tmp_dir")?:sys_get_temp_dir();}function
file_open_lock($l){if(is_link($l))return;$n=@fopen($l,"c+");if(!$n)return;@chmod($l,0660);if(!flock($n,LOCK_EX)){fclose($n);return;}return$n;}function
file_write_unlock($n,$Xb){rewind($n);fwrite($n,$Xb);ftruncate($n,strlen($Xb));file_unlock($n);}function
file_unlock($n){flock($n,LOCK_UN);fclose($n);}function
first(array$za){return
reset($za);}function
password_file($Nb){$l=get_temp_dir()."/adminer.key";if(!$Nb&&!file_exists($l))return'';$n=file_open_lock($l);if(!$n)return'';$I=stream_get_contents($n);if(!$I){$I=rand_string();file_write_unlock($n,$I);}else
file_unlock($n);return$I;}function
rand_string(){return(function_exists('random_bytes')?bin2hex(random_bytes(16)):md5(uniqid(strval(mt_rand()),true)));}function
select_value($X,$y,array$j,$Bl,array$yi=[]){if(is_array($X)){$I="";if(array_filter($X,'is_array')==array_values($X)){$Cf=[];foreach($X
as$W)$Cf+=array_fill_keys(array_keys($W),null);foreach(array_keys($Cf)as$Af)$I
.="<th>".h($Af);foreach($X
as$W){$I
.="<tr>";foreach(array_merge($Cf,$W)as$Am)$I
.="<td>".select_value($Am,$y,$j,$Bl,$yi);}}else{foreach($X
as$Af=>$W)$I
.="<tr>".($X!=array_values($X)?"<th>".h($Af):"")."<td>".select_value($W,$y,$j,$Bl,$yi);}return"<table>$I</table>";}if(!$y)$y=adminer()->selectLink($X,$j);if($y===null){if(is_mail($X))$y="mailto:$X";if(is_url($X))$y=$X;}$X=driver()->value($X,$j);$I=adminer()->editVal($X,$j);if($I!==null){if(!is_utf8($I))$I="\0";elseif($Bl!=""&&is_shortable($j))$I=shorten_utf8($I,max(0,+$Bl),"",$yi);else$I=highlight_matches($I,$yi);}return
adminer()->selectVal($I,$y,$j,$X);}function
is_blob(array$j){return
preg_match('~blob|bytea|raw|file'.(JUSH=="mssql"?'|binary|image':'').'~',$j["type"])&&!in_array($j["type"],idx(driver()->structuredTypes(),'User types',[]));}function
is_identity_always(array$j){return$j["auto_increment"]&&(JUSH=="mssql"||$j["default"]=="GENERATED ALWAYS AS IDENTITY");}function
is_mail($Sc){$Ba='[-a-z0-9!#$%&\'*+/=?^_`{|}~]';$Ec='[a-z0-9]([-a-z0-9]{0,61}[a-z0-9])';$xi="$Ba+(\\.$Ba+)*@($Ec?\\.)+$Ec";return
is_string($Sc)&&preg_match("(^$xi(,\\s*$xi)*\$)i",$Sc);}function
is_url($Q){$Ec='[a-z0-9]([-a-z0-9]{0,61}[a-z0-9])';return
preg_match("~^((https?):)?//($Ec?\\.)+$Ec(:\\d+)?(/\\S*)?(\\?\\S*)?(#\\S*)?\$~iD",$Q);}function
is_ipv6($ia){$p='[\da-f]{1,4}';$pf='\d{1,3}(\.\d{1,3}){3}';return
preg_match("~^(($p:){7}$p|($p:){6}$pf|(($p:)*$p)?::(($p:)*($p|$pf))?)$~iD",$ia);}function
is_shortable(array$j){return!preg_match('~'.number_type().'|date|time|year~',$j["type"]);}function
url_host($He){return(strpos($He,":")!==false?"[$He]":$He);}function
server_parts(array$ri){return["scheme"=>(string)$ri["scheme"],"host"=>(string)$ri["host"],"port"=>(string)$ri["port"],"socket"=>(string)$ri["socket"],"path"=>(string)$ri["path"],];}function
parse_server($N){if($N=="")return
server_parts([]);if($N[0]==":"&&!is_ipv6($N)){$yj=substr($N,1);if(preg_match('~^\d+$~D',$yj))return
server_parts(["port"=>$yj]);return(preg_match('~^/[-\w.:/]*$~D',$yj)?server_parts(["socket"=>$yj]):null);}$Sj="";if(preg_match('~^([-+.\w]+)://~',$N,$_)){$Sj=strtolower($_[1]);$N=substr($N,strlen($_[0]));}if(preg_match('~^\[(.+)](:(\d+))?(/[-\w./]*)?$~D',$N,$_))return(is_ipv6($_[1])?server_parts(["scheme"=>$Sj,"host"=>$_[1],"port"=>$_[3],"path"=>$_[4]]):null);if(is_ipv6($N))return
server_parts(["scheme"=>$Sj,"host"=>$N]);if(preg_match('~^(/[-\w./]*)(:(\d+))?$~D',$N,$_))return
server_parts(["scheme"=>$Sj,"host"=>$_[1],"port"=>$_[3]]);return(preg_match('~^([-\w.]*)(:(\d+))?(/[-\w./]*)?$~D',$N,$_)?server_parts(["scheme"=>$Sj,"host"=>$_[1],"port"=>$_[3],"path"=>$_[4]]):null);}function
count_rows($R,array$Z,$rf,array$p){$G=" FROM ".table($R).($Z?" WHERE ".implode(" AND ",$Z):"");return($rf&&(JUSH=="sql"||count($p)==1)?"SELECT COUNT(DISTINCT ".implode(", ",$p).")$G":"SELECT COUNT(*)".($rf?" FROM (SELECT 1$G GROUP BY ".implode(", ",$p).") x":$G));}function
slow_query($G){$wk=driver()->slowQuery($G,adminer()->queryTimeout());ob_flush();flush();return@get_key_vals(($wk?:$G),null,false);}function
get_token(){$hj=rand_string();return
bin2hex($hj^"$_SESSION[token]").":$hj";}function
verify_token(){list($Ml,$hj)=explode(":",$_POST["token"]);$Xj=$_SESSION["token"];return
is_string($Xj)&&strlen($hj)==strlen($Xj)&&bin2hex($hj^$Xj)===$Ml&&in_array($_SERVER["HTTP_SEC_FETCH_SITE"],["","same-origin"]);}function
compress_alphabet(){return
strtr(implode(range('"','~')),"'\\","!\n");}function
decompress_string($Q,$tc=""){$sa=array_flip(str_split(compress_alphabet()));$w=strlen($Q);$Cm=($w?13*($w-1)/2-$sa[$Q[0]]:0);$Pa="";$yj=0;$zj=0;for($q=1;$q<$w;$q+=2){$yj=($yj<<13)+$sa[$Q[$q]]*93+$sa[$Q[$q+1]];$zj+=13;while($zj>=8&&$Cm>=8){$zj-=8;$Cm-=8;$Pa
.=chr($yj>>$zj);$yj&=(1<<$zj)-1;}}if($Pa=="")return"";if($tc!=""&&function_exists('inflate_init'))return
inflate_add(inflate_init(ZLIB_ENCODING_RAW,['dictionary'=>$tc]),$Pa,ZLIB_FINISH);return($tc==""&&function_exists('gzinflate')?gzinflate($Pa):inflate($Pa,$tc));}function
inflate($Pa,$tc=""){$Tf=[3,4,5,6,7,8,9,10,11,13,15,17,19,23,27,31,35,43,51,59,67,83,99,115,131,163,195,227,258];$Uf=[0,0,0,0,0,0,0,0,1,1,1,1,2,2,2,2,3,3,3,3,4,4,4,4,5,5,5,5,0];$xc=[1,2,3,4,5,7,9,13,17,25,33,49,65,97,129,193,257,385,513,769,1025,1537,2049,3073,4097,6145,8193,12289,16385,24577];$zc=[0,0,0,0,1,1,2,2,3,3,4,4,5,5,6,6,7,7,8,8,9,9,10,10,11,11,12,12,13,13];$I=$tc;$F=0;do{$Kd=inflate_bits($Pa,$F,1);$U=inflate_bits($Pa,$F,2);if(!$U){$F=($F+7)&~7;$w=inflate_bits($Pa,$F,16);$F+=16;$I
.=substr($Pa,$F>>3,$w);$F+=$w<<3;}else{if($U==1){$cg=array_merge(array_fill(0,144,8),array_fill(0,112,9),array_fill(0,24,7),array_fill(0,8,8));$_c=array_fill(0,30,5);}else{$bg=inflate_bits($Pa,$F,5)+257;$yc=inflate_bits($Pa,$F,5)+1;$C=[16,17,18,0,8,7,9,6,10,5,11,4,12,3,13,2,14,1,15];$Gg=array_fill(0,19,0);$Fg=inflate_bits($Pa,$F,4)+4;for($q=0;$q<$Fg;$q++)$Gg[$C[$q]]=inflate_bits($Pa,$F,3);$Hg=inflate_table($Gg);$Vf=[];while(count($Vf)<$bg+$yc){$cl=inflate_symbol($Pa,$F,$Hg);if($cl==16)$Vf=array_merge($Vf,array_fill(0,inflate_bits($Pa,$F,2)+3,end($Vf)));elseif($cl==17)$Vf=array_merge($Vf,array_fill(0,inflate_bits($Pa,$F,3)+3,0));elseif($cl==18)$Vf=array_merge($Vf,array_fill(0,inflate_bits($Pa,$F,7)+11,0));else$Vf[]=$cl;}$cg=array_slice($Vf,0,$bg);$_c=array_slice($Vf,$bg);}$dg=inflate_table($cg);$Bc=inflate_table($_c);while(($cl=inflate_symbol($Pa,$F,$dg))!=256){if($cl<256)$I
.=chr($cl);else{$w=$Tf[$cl-257]+inflate_bits($Pa,$F,$Uf[$cl-257]);$Ac=inflate_symbol($Pa,$F,$Bc);$vh=strlen($I)-$xc[$Ac]-inflate_bits($Pa,$F,$zc[$Ac]);for($q=0;$q<$w;$q++)$I
.=$I[$vh+$q];}}}}while(!$Kd);return($tc==""?$I:substr($I,strlen($tc)));}function
inflate_bits($Pa,&$F,$Mb){$I=0;for($q=0;$q<$Mb;$q++){$I+=((ord($Pa[$F>>3])>>($F&7))&1)<<$q;$F++;}return$I;}function
inflate_table(array$Vf){$R=[];$pb=0;for($Qa=1;$Qa<=max($Vf);$Qa++){foreach($Vf
as$cl=>$w){if($w==$Qa){$R[$Qa][$pb]=$cl;$pb++;}}$pb<<=1;}return$R;}function
inflate_symbol($Pa,&$F,array$R){$pb=0;$Qa=0;do{$pb=($pb<<1)+inflate_bits($Pa,$F,1);$Qa++;}while(!isset($R[$Qa][$pb]));return$R[$Qa][$pb];}function
script($Ak,$Pl="\n"){return"<script".nonce().">$Ak</script>$Pl";}function
script_src($rm,$jc=false){return"<script src='".h($rm)."'".nonce().($jc?" defer":"")."></script>\n";}function
nonce(){return' nonce="'.get_nonce().'"';}function
on($id,$pe,$xa=null){$ya=[];foreach(array_slice(func_get_args(),2)as$X)$ya[]=json_encode($X,JSON_UNESCAPED_UNICODE);return" data-on$id='".str_replace(['&','<',"'"],['&amp;','&lt;','&#039;'],"$pe(".implode(", ",$ya).")")."'";}function
input_hidden($A,$Y=""){return"<input type='hidden' name='".h($A)."' value='".h($Y)."'>\n";}function
input_token(){return
input_hidden("token",get_token());}function
target_blank(){return' target="_blank" rel="noreferrer noopener"';}function
h($Q){return
str_replace(['&','<','"',"'","\0"],['&amp;','&lt;','&quot;','&#039;','&#0;'],$Q);}function
nl_br($Q){return
str_replace("\n","<br>",$Q);}function
checkbox($A,$Y,$ib,$Ef="",$b="",$ob="",$Jf=""){$I="<input type='checkbox' name='".h($A)."' value='".h($Y)."'".($ib?" checked":"").($Ef==""&&$ob?" class='$ob'":"").($Jf?" aria-labelledby='$Jf'":"").$b.">";return($Ef!=""?"<label".($ob?" class='$ob'":"").">$I".h($Ef)."</label>":$I);}function
optionlist($B,$dk=null,$vm=false){$I="";foreach($B
as$Af=>$W){$Mh=[$Af=>$W];if(is_array($W)){$I
.='<optgroup label="'.h($Af).'">';$Mh=$W;}foreach($Mh
as$v=>$X)$I
.='<option'.($vm||is_string($v)?' value="'.h($v).'"':'').($dk!==null&&($vm||is_string($v)?(string)$v:$X)===$dk?' selected':'').'>'.h($X);if(is_array($W))$I
.='</optgroup>';}return$I;}function
group_system(array$ah,$Rj=false){$I=[];$dl=[];foreach($ah
as$A){if($Rj?driver()->isSystem(DB,$A):driver()->isSystem($A))$dl[]=$A;else$I[]=$A;}if($dl)$I[sprintf('System%s','')]=$dl;return$I;}function
html_select($A,array$B,$Y="",$b="",$Jf=""){static$Ef=0;$Hf="";if(!$Jf&&substr($B[""],0,1)=="("){$Ef++;$Jf="label-$Ef";$Hf="<option value='' id='$Jf'>".h($B[""]);unset($B[""]);}return"<select name='".h($A)."'".($Jf?" aria-labelledby='$Jf'":"")."$b>".$Hf.optionlist($B,$Y)."</select>";}function
html_radios($A,array$B,$Y="",$gk=""){$I="";foreach($B
as$v=>$X)$I
.="<label><input type='radio' name='".h($A)."' value='".h($v)."'".($v==$Y?" checked":"").">".h($X)."</label>$gk";return$I;}function
confirm($_g=""){return
on('click','confirmClick',$_g?:'Are you sure?');}function
print_fieldset($r,$Sf,$Km=false){echo"<fieldset><legend id='legend-$r'>","<a href='#fieldset-$r' class='toggle'>$Sf</a>","</legend>","<div id='fieldset-$r'".($Km?"":" class='hidden'").">\n";}function
bold($Ra,$ob=""){return($Ra?" class='active $ob'":($ob?" class='$ob'":""));}function
js_escape($Q){return
str_replace("<","\\x3C",addcslashes($Q,"\r\n'\\"));}function
js_escape_re($Q){return
addcslashes(preg_quote($Q,"/"),"\r\n");}function
pagination_href($D){return
remove_from_uri("page|next").($D?"&page=$D".($_GET["next"]!=""?"&next=".url_escape($_GET["next"]):""):"");}function
pagination($D,$Ub){return" ".($D==$Ub?($D?"<b>".($D+1)."</b>":$D+1):'<a href="'.h(pagination_href($D)).'">'.($D+1)."</a>");}function
hidden_fields(array$Wi,array$Qe=[],$Ni=''){$I=false;foreach($Wi
as$v=>$X){if(!in_array($v,$Qe)){if(is_array($X))hidden_fields($X,[],$v);else{$I=true;echo
input_hidden(($Ni?$Ni."[$v]":$v),$X);}}}return$I;}function
hidden_fields_get(){echo(sid()?input_hidden(session_name(),session_id()):''),($_GET["ext"]?input_hidden("ext",$_GET["ext"]):""),(isset($_GET[DRIVER])?input_hidden(DRIVER,SERVER):""),input_hidden("username",$_GET["username"]);}function
on_upload_progress(&$pm){$pm=(ini_bool("session.upload_progress.enabled")&&ini_get("session.upload_progress.name")?rand_string():"");return($pm?on('submit','uploadProgress',ME."upload=$pm",SESSION_NAME."=$pm"):"");}function
file_input($b,$yj=""){$mg="max_file_uploads";$ng=ini_get($mg);$sg="upload_max_filesize";$tg=ini_bytes($sg);$Ji=ini_bytes("post_max_size");if($Ji&&$Ji<$tg){$sg="post_max_size";$tg=$Ji;}$ug=ini_get($sg);return(ini_bool("file_uploads")?"<input type='file'$b".on('change','fileChange',(int)$ng,sprintf('Increase %s.',"$mg = $ng"),$tg,sprintf('Increase %s.',"$sg = $ug")).">$yj":'File uploads are disabled.');}function
enum_input($U,$b,array$j,$Y,$Vc=""){preg_match_all("~".driver()->enumLength."~",$j["length"],$ig);$Ni=($j["type"]=="enum"?"val-":"");$ib=(is_array($Y)?in_array("null",$Y):$Y===null);$I=($j["null"]&&$Ni?"<label><input type='$U'$b value='null'".($ib?" checked":"")."><i>$Vc</i></label>":"");foreach($ig[0]as$X){$X=stripcslashes(idf_unescape($X));$ib=(is_array($Y)?in_array($Ni.$X,$Y):$Y===$X);$I
.=" <label><input type='$U'$b value='".h($Ni.$X)."'".($ib?' checked':'').'>'.h(adminer()->editVal($X,$j)).'</label>';}return$I;}function
input(array$j,$Y,$o,$Ga=false,$mm=false,$Jf=""){$A=h(bracket_escape($j["field"]));echo"<td class='function'>";$cd=driver()->enumLength($j);if($cd){$j["type"]="enum";$j["length"]=$cd;}$B=($j["type"]=="enum"||$j["type"]=="set");if(is_array($Y)&&!$o&&!$B)$o="json";$yf=($o=="json"||preg_match('~^jsonb?$~',$j["full_type"]));if($yf&&$Y!=''&&(JUSH!="pgsql"||$j["type"]!="json")&&(is_array($Y)||!$_POST["save"])){$Md=JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE;$Y=(is_array($Y)?json_encode($Y,$Md):json_encode_exact(json_decode_exact($Y),$Md));}$xj=($mm&&is_identity_always($j));if($xj&&!$_POST["save"])$o=null;$ce=(isset($_GET["select"])||$xj?["orig"=>'original']:[])+adminer()->editFunctions($j);$b=" name='fields[$A]".($B?"[]":"")."'".($Ga?" autofocus":"");$If=($Jf?" aria-labelledby='$Jf'":"");if(!$B)$b
.=$If;echo
driver()->unconvertFunction($j)." ";$R=$_GET["edit"]?:$_GET["select"];if($j["type"]=="enum")echo
h($ce[""])."<td>".adminer()->editInput($R,$j,$b,$Y);else{$re=(in_array($o,$ce)||isset($ce[$o]));$Ld=0;foreach($ce
as$v=>$X){if($v===""||!$X)break;$Ld++;}echo(count($ce)>1?"<select name='function[$A]'$If".on('change','functionChange').on_help_value('^SQL$').">".optionlist($ce,$o===null||$re?$o:"")."</select>":h(reset($ce)))."<td".($Ld&&count($ce)>1?on('input','skipOriginal',$Ld):"").">";$ff=adminer()->editInput($R,$j,$b,$Y);if($ff!="")echo$ff;elseif(preg_match('~bool~',$j["type"]))echo"<input type='hidden'$b value='0'>"."<input type='checkbox'".(preg_match('~^(1|t|true|y|yes|on)$~i',$Y)?" checked":"")."$b value='1'>";elseif($j["type"]=="set")echo
enum_input("checkbox",$b,$j,(is_string($Y)?explode(",",$Y):$Y));elseif(is_blob($j)&&ini_bool("file_uploads"))echo"<input type='file' name='fields-$A'$If>";elseif($yf)echo"<textarea$b cols='50' rows='12' class='jush-json'>\n".h($Y).'</textarea>';elseif(($_l=preg_match('~text|lob|memo~i',$j["type"]))||preg_match("~\n~",$Y)){if($_l&&JUSH!="sqlite")$b
.=" cols='50' rows='12'";else{$K=min(12,substr_count($Y,"\n")+1);$b
.=" cols='30' rows='$K'";}echo"<textarea$b>\n".h($Y).'</textarea>';}else{$cm=driver()->types();$am=$cm[$j["type"]];$za=preg_match('~\[]~',$j["full_type"]);if($za)$vg=0;elseif(preg_match('~date|time|year~',$j["type"])){$Mi=($j["length"]==""&&JUSH=="pgsql"?6:$j["length"]);$Wd=(preg_match('~time~',$j["type"])&&preg_match('~^[1-9]\d*$~',$Mi)?$Mi+1:0);$vg=($am?$am+$Wd:0);}elseif(!preg_match('~int|vector~',$j["type"])&&preg_match('~^(\d+)(,(\d+))?$~',$j["length"],$_))$vg=(preg_match("~binary~",$j["type"])?2:1)*$_[1]+($_[3]?1:0)+($_[2]&&!$j["unsigned"]?1:0);else$vg=($am?$am+($j["unsigned"]?0:1):0);echo"<input".((!$re||$o==="")&&preg_match('~^'.int_type().'$~',$j["type"])&&!$za?" type='number'":"")." value='".h($Y)."'".($vg?" data-maxlength='$vg'":"").(preg_match('~char|binary~',$j["type"])&&$vg>20?" size='".($vg>99?60:40)."'":"")."$b>";}echo
adminer()->editHint($R,$j,$Y),(count($ce)>1?script("fire(qs('select', qsl('td').previousSibling), 'change');",""):"");}}function
process_input(array$j){$s=bracket_escape($j["field"]);$o=idx($_POST["function"],$s);if($o=="orig")return(preg_match('~^CURRENT_TIMESTAMP~i',$j["on_update"])?idf_escape($j["field"]):false);if($o=="NULL")return"NULL";if(is_blob($j)&&ini_bool("file_uploads")){$Fd=get_file("fields-$s");if(!is_string($Fd))return
false;return(JUSH=="sql"?"_binary".q($Fd):driver()->quoteBinary($Fd));}$Y=idx($_POST["fields"],$s);if($Y===null){if(!isset($_FILES["fields"]["name"][$s]))return
false;$Y="";}if($j["type"]=="enum"||driver()->enumLength($j)){$Y=idx($Y,0);if($Y=="orig"||!$Y)return
false;if($Y=="null")return"NULL";$Y=substr($Y,4);}if($j["auto_increment"]&&$Y=="")return
null;if($j["type"]=="set")$Y=implode(",",(array)$Y);if($o=="json"){$Y=json_decode($Y);if(!is_array($Y)&&!is_object($Y))return
false;return$Y;}return
adminer()->processInput($j,$Y,$o);}function
jump_input(){$Kf=['select'=>'select','insert'=>'insert','search'=>(support("table")?'Search data in tables':''),'schema'=>'Schema','database'=>'Database',];$I="<span id='jump'><input type='search' form='jump-form' name='filter' value='".h($_GET["filter"])."'"." placeholder='".'Search'."' aria-label='".'Search'."' autocomplete='off' autocapitalize='off'"." role='combobox' aria-expanded='false' aria-autocomplete='list' aria-controls='jump-list'".on('input','jumpInput').on('keydown','jumpKeydown');foreach($Kf
as$v=>$X)$I
.=($X!=""?" data-$v='".h($X)."'":"");return"$I><input type='submit' form='jump-form' value='".'Search'."' class='hidden'></span> ";}function
search_tables($G,$Dh=""){$_GET["where"]=[["op"=>$Dh,"val"=>$G]];$fk="<ul>\n";foreach(table_status('',true)as$R=>$S){$A=adminer()->tableName($S);if(isset($S["Engine"])&&$A!=""&&(!$_POST["tables"]||in_array($R,$_POST["tables"]))){$H=connection()->query("SELECT".limit("1 FROM ".table($R)," WHERE ".implode(" AND ",adminer()->selectSearchProcess(fields($R),[],$S)),1));if(!$H||$H->fetch_row()){$Si="<a href='".h(ME."select=".url_escape($R)."&where[0][op]=".url_escape($_GET["where"][0]["op"])."&where[0][val]=".url_escape($_GET["where"][0]["val"]))."'>$A</a>";echo"$fk<li>".($H?$Si:"<p class='error'>$Si: ".adminer()->error())."\n";$fk="";}}}echo($fk?"<p class='message'>".'No tables.':"</ul>")."\n";}function
on_help($_l,$uk=0){return
on('mouseover','helpMouseover',$_l,$uk).on('mouseout','helpMouseout');}function
on_help_value($rj="",$wj=""){return
on('mouseover','helpValueMouseover',$rj,$wj).on('mouseout','helpMouseout');}function
edit_form($R,array$k,$J,$mm,$i='',$G='',$Dl=''){$jl=adminer()->tableName(table_status1($R,true));page_header(($mm?'Edit':'Insert'),$i,["select"=>[$R,$jl]],$jl);adminer()->editRowPrint($R,$k,$J,$mm,$G,$Dl);if($J===false){echo"<p class='error'>".'No rows.'."\n";return;}echo"<form method='post' enctype='multipart/form-data' id='form'>\n";$Qc=false;$Qm=($mm&&!isset($_GET["select"])?where_columns($k):[]);$Ib=(count($Qm)!=count($k));if(!$Ib)$Qm=[];if(!$k)echo"<p class='error'>".'You have no privileges to update this table.'."\n";else{echo"<table class='layout nowrap'".on('keydown','editingKeydown').">\n";$Ga=!$_POST;$q=0;foreach($k
as$A=>$j){$Ef="label-field-".($q++);echo"<tr".($Qm[$A]?on('change','whereChange'):"")."><th id='$Ef'>".adminer()->fieldName($j);$h=idx($_GET["set"],bracket_escape($A));if($h===null){$h=$j["default"];if($j["type"]=="bit"&&preg_match("~^b'([01]*)'\$~",$h,$tj))$h=$tj[1];if(JUSH=="sql"&&preg_match('~binary~',$j["type"]))$h=bin2hex($h);}$Y=($J!==null?($j["type"]=="set"&&is_array($J[$A])?implode(",",$J[$A]):(is_bool($J[$A])?+$J[$A]:$J[$A])):(!$mm&&$j["auto_increment"]?"":(isset($_GET["select"])?false:$h)));if(!$_POST["save"]&&is_string($Y))$Y=adminer()->editVal($Y,$j);if(($mm&&!isset($j["privileges"]["update"]))||$j["generated"])echo"<td class='function'><td>".($J===null&&$j["generated"]&&is_string($Y)?"<code class='sql jush-".JUSH."'>".h($Y)."</code>":select_value($Y,'',$j,null));else{$Qc=true;$o=($_POST["save"]?idx($_POST["function"],bracket_escape($A),""):($mm&&preg_match('~^CURRENT_TIMESTAMP~i',$j["on_update"])?"now":($Y===false?null:($Y!==null?'':'NULL'))));if(!$_POST&&!$mm&&$Y==$j["default"]&&($j["default_sql"]||preg_match('~^[\w.]+\(~',$Y)))$o="SQL";if(preg_match("~time~",$j["type"])&&preg_match('~^CURRENT_TIMESTAMP~i',$Y)){$Y="";$o=(in_array("now",adminer()->editFunctions($j))?"now":"current_timestamp");}if(preg_match("~date~",$j["type"])&&preg_match('~^CURRENT_DATE~i',$Y)){$Y="";$o=(in_array("now",adminer()->editFunctions($j))?"now":"current_date");}if($j["type"]=="uuid"&&$Y=="uuid()"){$Y="";$o="uuid";}if($Ga!==false)$Ga=($j["auto_increment"]||$o=="now"||$o=="uuid"?null:true);input($j,$Y,$o,$Ga,$mm,$Ef);if($Ga)$Ga=false;}}if(driver()->primary!=""&&!fields($R))echo"<tr>"."<th><input name='field_keys[]'".on('input','fieldChange').">"."<td class='function'>".html_select("field_funs[]",adminer()->editFunctions(["null"=>isset($_GET["select"])]))."<td><input name='field_vals[]'>";echo"</table>\n";}echo"<p>\n";if($Qc){echo"<input type='submit' value='".'Save'."'>\n";if(!isset($_GET["select"])&&$Ib){$uc=($Qm&&($i!=""||adminer()->error!="")?" disabled":"");echo"<input type='submit' name='insert' value='".($mm?'Save and continue editing':'Save and insert next')."' title='Ctrl+Shift+Enter'$uc".($mm?on('click','ajaxForm','Saving…'):"").">\n";}}echo($mm?"<input type='submit' name='delete' value='".'Delete'."'".confirm().">\n":"");if(isset($_GET["select"]))hidden_fields(["check"=>(array)$_POST["check"],"clone"=>$_POST["clone"],"all"=>$_POST["all"]]);echo
input_hidden("referer",(isset($_POST["referer"])?$_POST["referer"]:$_SERVER["HTTP_REFERER"])),input_hidden("save",1),input_token(),"</form>\n";}function
repeat_pattern($xi,$w){return
str_repeat("$xi{0,65535}",$w/65535)."$xi{0,".($w%65535)."}";}function
shorten_utf8($Q,$w=80,$Xk="",array$yi=[]){if(!preg_match("(^(".repeat_pattern("[\t\r\n -\x{10FFFF}]",$w).")($)?)u",$Q,$_))preg_match("(^(".repeat_pattern("[\t\r\n -~]",$w).")($)?)",$Q,$_);$w=strlen(isset($_[2])?$_[1]:preg_replace('~\n[^\n]*\z~',"\n",$_[1]));return
highlight_matches($Q,$yi,$w).$Xk.(isset($_[2])?"":"<i>…</i>");}function
highlight_matches($Q,array$yi,$w=null){if($w===null)$w=strlen($Q);$I="";$F=0;if($yi&&@preg_match_all("((?|".implode("|",$yi)."))su",$Q,$ig,PREG_OFFSET_CAPTURE)){foreach($ig[0]as$_){list($_l,$Nk)=$_;if($_l!=""&&$Nk<$w){$Xc=min($Nk+strlen($_l),$w);$I
.=h(substr($Q,$F,$Nk-$F))."<mark>".h(substr($Q,$Nk,$Xc-$Nk))."</mark>";$F=$Xc;}}}return$I.h(substr($Q,$F,$w-$F));}function
icon($Ke,$A,$Je,$Gl,$b=""){return"<button ".($A?"type='submit' name='$A'":"draggable='true' tabindex='-1'")." title='".h($Gl)."' class='icon icon-$Ke".($A?"":" jsonly")."'$b><span>$Je</span></button>";}function
copy_icon(){$Lb='Copy';return"<a href='' class='jsonly icon-copy' title='$Lb'><span>$Lb</span></a>";}if(isset($_GET["file"])){if($_SERVER["HTTP_IF_MODIFIED_SINCE"]){header("HTTP/1.1 304 Not Modified");exit;}header("Expires: ".gmdate("D, d M Y H:i:s",time()+365*24*60*60)." GMT");header("Last-Modified: ".gmdate("D, d M Y H:i:s")." GMT");header("Cache-Control: immutable");ini_set("zlib.output_compression",'1');if($_GET["file"]=="default.css"){header("Content-Type: text/css; charset=utf-8");echo
decompress_string(')c(GViDWPFloQuDeeQUO^DgIF+y?4O<cX<jDcJA*[iuQ/YeF96jOuG0x[iu&n>{/Lt(peel""twnUSV4BjfRQHIaBSj#}4}^YKK<$BQMFP!+g0;Oaei]~TuoHWgJWsnlo=Q<zp
uKaG7hs1<!+Oi==O^}->/9Ea]~3synPV<Bm<c_L,Wm<:hI3>D]aslZ$SmG>H4Jg&]_G3uM_JP:Uxi;FAxIn_^J<D92mCE[jOq`wQHqqX[abvndl6
BuYT?K{gCgwCMO.[Bh>G.8O8j4cIh5,JaCXgWkoIQ!Xe%"4xCJ:#SsY.cQ)wF)[oAV@<X0jd2+]KMoD[>B4-v8{,,5LHUM34%n.ryR|:FR{0:aICtMI@=)$E^(E*:+o^~E%/JJVY<6`t<36)7mKyhI2:4Q%)Fo6^*oXn"r:NoSCF7=8WtpI91EqD&q]%mr`%zJG0Us@Lmi0lzD?Jm_.!%96.
05-6$9gJ5ax@d2@W#%4dOJ)dKrIhH<fII!d{G[[I[ajMju&sY5,h-_prPbj1%#EWXF1Gq.K+lD:sy4U_,<r&5^8e0eNI+ZclG?lfYe9UG!7:$;LSenK}0zA}Hr"r6Hk&7{RDK%2"Lqg8d<iC84Z1HzadoTQIv^Nm637v.T[>ekSylqlA2,Sd0UOW[GOnj]?I(rr3D?<fp#f77<J++3-&%V.~ZnmNJH[y]`-^0uG@G4iId}ogQQE
<?w%giV}f@vlXb
MvCbX8f:=d3Ax]qKEp-m^PAQ60knO9)+,(K`(k_*pRZtYK2oEe>T<T19
8/KE0QRqMQ2Zi{y|s_*Z*3nf*SKkX~pV^ZNE&eF+E=*;AA"3>99[b}$CN/W3C*?dXP.!6E:7&
8DN`6p1]rtfE4<_
f(P[Ux2ry0nf<PY]XTU^Ll=8vSj8kmWn;8oo8dfJYdbKvrr6d%L0F6vmh%?=RDtJ>od.Kf_;-K&lem4.[s6-U8?_qZ!30>e
#,<5F60=.DmmVj*!6Y,vLqPc2443S*-I32v==XWfqK[TF2if,l72YBe~P:GUq|
X/rlx#"KguG#c7PC`orer$85!$5Tj8oa_"6XJgGlS7}9bUBF
:+9e"$IUt8G/YUY$<R%(D.F*RHQ:R>7?7T
:;`qB5t:65dN2oNk|;n3M^iUQN&@e-?9zZ?.b`%JIj8_J)
`cMhjz
][wofYiC
gdGrH?eQrkjyw-N|Be##pH#<Lc>6W5y#!tpHi439wyIApL)uX2<QNy,BPQ4}75%o0I.;0i;.J%(pu9KQ^{&h)*yu9S-q@n7`rr$s$qf78+R|D,B"/R"Sd})z=(Ed>Q,IpF&r#&g"P}1G<Cq&*"[f?fU85I0e::"@.fa;1W7q(QoXN">i)rx,jnB>]4-}`5EFEN4C2Z&IW"dxGF(]u[$EwudHf#X>!zsbDN31mN7/?E[{/U:1;Zw/e{YysExxYZM6eH,KIC1x72,.aQ"rHSs99nJ%d
Nf7^n6N:mxZXNKlGB4T*hRa*>nL-ZO^pl/$W=|^uQr`Pd"B;
5Ztg*$}E[pbUg5NY@=se`iV;,T0NVF7p,3`HFXRCH"j%tYQJFf~)h-uKw4BIUbI,&<}AFHP4ApY.r;;
0m?fQ4<mpL)wya|rpAEHX6"EK.xg.u:X]QZ:I>Q:_e*oVAtEIG8Tw]6#ura,4q,yjoUK{2x2Q<s8V!8YX_QZgJJVf!wdV]qWh?6^^48=msu1g(B%jO@Dv/krFZ<gQ(h$6BBa%/]=1Os^zfTZMn684",4rZmBm6f-)1Q!p%D6-azWWSqrT0PgSB90R<.2nK~x
@oln1hq7O+Aq%HS^!j31w6P.*!P1Fuez2Hg2F7[wTUAMI[!7daU^NVgGj,(*sud9I%PQ:?as)ZeRjm"7P!3F7)7cfrnHqB]TUQn&*~?yBd/f*H:J]~6,#9nu3646kl/VY2-F"pVVvb/4Lp@yY>^%1i#[
R#?q]:E,DDTcKxEsah{FO5ql6##D.^U
9lP7cB+#dtG9=_ce&gubW4L;gi_v{,[Bu/ze2=6C3f0v;.gnQ+=Cqy>Wu7aS3m`=/9eotIE"WigNR6W[xiMjqP#7g)xry3KMzUQILw~5o"/"fVz]8&i4~"H@}!v^cIlk>nf(j00GV!c%w0u3N[XQ
4FCk-&%,qxg03ekJnCA/fJ*AGxq_6O8@)];9={1=b&UTTX$uBrk%#QoM:r&huE`/FzQL%NbKRzbMiAQN1Ty)!IWWFXDRh#D$91F4
aj>R#u`<W4t1Gle.GCy3hYOE$`:H]m4pBN@#9c?>~nU
@7-Ts2bRIB}*[NjBCVhMH5h.+HLiA,7hUq{H!:=di6gt-W.qJ_sHC5xy5P%LOiv>bQJ<Z?HnK;:0#8c.~brLL`#,5i"u]n~o<#llm)#vxUI2%yZZJhA<;wp.UB3bs3?6)>2ZI%qQndQ
T]5gzW2-n?gm@"p)H<w^@Fw?@2[KO<H@NPr9x6J2WkpFe#_:`sS;
GXbLGn+r)`Eo4ey<#;J%XTCwn0,>=p[>U_a"J;kW/pDY/_x_#)w-v7s`C$?Nlw!-H=ZqKs
`:vt@c?@J.4:qc5ZZgXGjTRuV45fbr?[%$Hvf$MkWC>ULwvjWX1Z9?~XGV,[XDs?o?GgmHN0_X
L^]0=@$D;[IS8u/J_#n,0"_GG[WS3rWgE=3dmk`L<$?
THTnl7Rf#X9pU5%{6FM8t
I"gBZqYQyz!f`0z#-o%5vUX*dsG.A]a_0M%"K9)Qw#e
mHtqBU79kPRdi|e-EZp{H|_&7)/
N_I.m5%,Z0o/OGXvnRm#[x6ekMvnjMM3UUP!TBn1O![*hz>"Kr1]&D
W
Z5$v%dUWG=7$;-<ECt^3+%DW=XK:
1"K0qn_2.@)LiPG_n[^PVQqCWQ`==P0+jkvK@1KknKh.ZwoeA6
~eznxnCbm?Mwo.#,*,qM37xV/pIbYBwnSQXS>oWa5xkV+W
xb92pkfK,yb9[PvzK|@1rjy2R(.Y;"x"^5:&T*TqJDr%=@qh_:UzXhcD!0WGGXZ;yEhiFKUTJ*Kk8#wWEi"Mc@aVQY;h8#n~=O$i2A6b^-g0Z?)E$qWnlMSRpkmM(mVM`cp&LSsrxAssM"o(_.&{uj1Xcp2GCsT},D0p+JVt$a2<WI
fmg7|`7/[LodN6i,FG
Q_??cJuY,CbYEVVtJx:2vlAyr)N!P)bs2PMq/jUtW.SQ5z$axfc5c)RwY&R"IqTc+FbU55Jy>*y>j
qeskK>9ywq93J2i_3{+-9H6gB(dNv:C0"!b`d2,:^XdZ[jbQ(O%~EIXlv<xqlWr2DgXucm1h/pDKu_2]8c(m!>O;3g7EaWUfEM;VJGF~86X%DB>~Kmc16H]prlDLk?X##s*OJpy/^M2(Ft=+=]M~rEWLI/(Ed`d-,gNPb3UZ#r[_MiN@I0qisyAblwd1>p(*@od#I^OxQMysaxAt^Pw2;txV)Vh}oeAll&+33dRQBmh/vH(B@rt.Lo!(^Tct`z?^C~9Q&xn2/KRZ"rh+?]s,QS>XrDPIDS)Pp?5U!K1]qjZ_7tadl)(w-8F~->nbf>=;
T*5>HOv^S*De*8<5mnd9QO})f+}L(vmCc7r2=r[wa[~;NWpr<ZYgB"O[n_H!b<Fx_N6Y^nT
1D++zt@cqt%Fpi8ok7zmFDkhpZGATQv]O##sDJ>P|&)lX6(1p5iU]AbU25gPwQ9hCX$xu7sVPdrG5@|CG*]*d7fsUy|tXV3Z<o_QFu#l=vfIBEIl,MWlNkGc%kS1NI$!>tP`r)/jwQJ0Mmz+t$uy#lFKoS>fV88!HKxp+=qR<(6ZyH>m|pRmAw,a&Z"aE6pVz/fW0DEr0qr$$sEB1i_k15[L9S>/iAS]NV-74b>Xd+.gv>>0qF6Yx6[g2_A9b;fX5Hm,Jojgkw0"rWp9iC`l<1h+z
QY"cvdCodF)?W,7v|ce>a,9:1y&E*f*$SqJE&Pm?nZQ%D#xo8SXyNj#ke]eN}tE3|AyB9K-+DA><h1(jZps!qH-wO+@ABI?jd/*<J_B,@<HcsUx56fADck+,(Ft.`h
0J1^GL;Yws*)pU`J
Y^N&##tKUjZ9}WYO~q-a*4=misg7^qV_sdlZ{,I_Kj]urbQktoM^6`BH@LttF!>Rtl)FqHveX!0T^[#A7nsg58]a:;>Iiiu+{[OQG5z9Wy_-{!3jE4(.Jl"yh/N>6bi1`xO0dK00KndG4-+IOC9-i
MtAK{J_F]^-[_K5f}*#W8s">W:?;y3u8+SZ65SeUq:K8>5EuOf6,LB,AZ/TF.7wF%E8refF-oEV/x]Uu%,[9MaYdbpKG_;BeQUW?Gd4Z:Qljb*A00N`(zi:9#0M/0sj2rAKk0W*/I$q7+RSe{:"yrN0S8:{YiJ!5KuSIqBcB(_f$YnJAoqCJHy@s#%m(6UjP3oO;K$?WZN;.eN@"suLeyu7Om:3I>rG/!Bvka;56`hT*ktV*xWXZ<H$eqt$j`ovPRn,.pNza>1#/Du5#nhVUr2h8dG-TUlGF(7[Y/TuNOA,^g4edCldg.MkqwVfB%]WD~e#+h#rwG"md(2yx<,+rk*TmtNIjfE8Lu)oyywJ.BR(b#Xdc?gTHmG":|eN@RD+AX]HhoQ"q[n#vLpg?jy>`s<Wcl.d3>PALYJ[tSZXhc?|?N=S^J0^RlZf8K:f?mFSc"n0lm`w>DN@;:rG0=["rzTT(Opk?6O}HNEYcgTP@hR=>TsK;<f]Te*nCqKRpTo2VpIOSI!+6W>k)7$5v%:#vXS^=M(qJYFR+j82YKu5YaZI*{Xz1IB^:M@=IHv
yl#HhmP|9;sbiw[b+z&^Jcx!C"(|$PL:y5eIHy(GVXQjsRN+z"WT;ln$,`qmvT
G"r@)>o7}#E');}elseif($_GET["file"]=="dark.css"){header("Content-Type: text/css; charset=utf-8");echo
decompress_string('#OsbOb3V?!K0U*,j#-4P2Bz+35Y(O]|GIGFDsyf"RV_CWG&(<hG7poe1|](vZ=6gKb*-e*bfu`XNvNZUFTxP<kqOjr%%43Ge]*BE&fsS#$XGQs=jy?$Jqw)[=$pZs!#`BwhTS`Hx]c/
gWB0SBBXi)^FyF(MQLF,

CntAU.ADCkT^/<4hx@Sg^
Q:{DP1JO0$3OTgwkiNq>)k;xr&Qh*bS(@Bze[?PjZu!*h&UmI7<lxWc9)SaQvxR#;%$<pQAd+6,HWq@]vu3^lY1Y-Ns9y3L5H!=QP`I(rW5Hmx2spr4^XPbOa]@XKH,y^@Lq?=.-z7}qzeIF=B7yM-[7f*y?wDLK<WkFEA"t,#vW6>r<#Kf"]LY,kcXWxcX43
Ass`W9ARbvKD)]-@s[:$!rwYav_$?oR*(xrD_R;EA_gOpnVg]m(S7@|g#&qK8`wv8>Ve+uJAe<BCTZ=x251_N$KrVP!Q@9e&?&z={f4CNVgErN_i?URd=Xht|Qr-%P%uCSWYu<D86`]A3;1;d$x"Gm))J17Q
ZpWmu{G[:S:^$855HJcKZKE;S1-dlyr~:<jt
vN|yIqN`"?)$N>~l|SM3|;g7*iHMqkDXK,u=-Hto:2;IM[pN!44bS5#B},0<$3}je*,c@B7eav8x71@N{#iT(Z;#k)kUdlPj<1JMoyDm5@QZU5N:f5nPG96r~P]]M=:)mv=gMBhrpK&S2geLF@mf&uke2lkXlf8RiG~[JJkKov&yU$W
^-NPh_0Dd/,;3Lh5Xqqi+oH&|*hdQ%wk_U3(QJAG!:|Lxc<M4!tXBPGbzHyeN$$4U![h!BOH|/uZL0S@0?`M=qbV;Bk,}@3+n@Eq"FY;GKX`tx."s9E7uY,[6Rh;.v
(<8kBLH"Ke-/4^wv
dI2k`b#;@i+L}<oMML3kc
T*|N]?c(A]J!zj7Z6v?+[v"xR^qVr&HXOk_>=2=n10?w,o5J{Y;tk.Fnt^[!s$xmrAHN.V+S6?wVou8,Nt:OJ3#T6');}elseif($_GET["file"]=="functions.js"){header("Content-Type: text/javascript; charset=utf-8");echo
decompress_string('.`KbOf{ZE1pK,o>-X]@k)$0L%iC"=R=Cn,_I(T,TOWm/15^<RWM%w"/K#t8pN!DGuXVym#Ad93,vty{UhAZa!G{,FM/-h`!]|b.]HUN3KF`WFLJ](Vws]k|G;f:ri
qw:a`?B_AqM
U*S_&?gH1:J`O<fAL?It1UF57]
6w#(v}E!c9F"59aJfLN
sX#Jw7&=
oe
G[KYvIZ}Pf@o=_"-xkQ|Uobyy;M*,
+oMyv!KSQhl;67=WyTYUQ}_NM1pD3x"
]/pjWEiohMD~[F_a^oM/*Ke*qUnf
t%kdn67o{#xBnkEj2YDWcIJG%UNiI;"e#CZF2qFq0$Q3e0AC5sQ:DY>ws
UP$n^5SK1Hn3K:T[1[`]JPZq.0He;-8.quj/8=!<Ri,@[1C#!5le.x`V#UgYTTVHj"Fl:#?K=pZS3InUE,zVOuZDX.|uZV:Ansz]G[7>bq7$Tr
L4!+<2biPW
S?KiAGcUABOm+)ab}j60>rN
|ldqtQ(JHq;j`e5@0bIn]nmeqAT^~A5:s8W1eBFU^HuW:eZk*gLx4=.<m6%*EBQ;N;JydXKWGK{Bao"V9KwxQMrJmw/uE_GXkjgcD7|Bz$![Q6.18-}1#Vy^ie|RPH,DRKVcYtt(|_D/g!G(Q%o"W^L<nOt[pe@y&FP5Sd9+VT@<`$d]Snj
v4}q+%M%BqQr4X~7Q%TRmYNohL7@Xg!TdfVWDf<x;&>vhX&%i)3cNZs(d,}!{_hgC^6/WQ)B6O6*(`,Ax8w22f|Yb(tB};K/nk@sGtxU?*uNhOP/YHWtRUWd|Q3Z}bhrWc^#=54Y@kGFS
sMZ@e$If8U^F@3hA4WaX$Fem&w7#jD~MbXfE6DaZy4cV
`]#r_YGgtyM/!ecgs|/B!:T"%7fWe.yMnW72Rh[%rC"RJQe~P//
LJ8.#6wpwfAO7rv0x0,uPK?K^[)?<86C;evKP7BbJq/hBGe6C$?1%$A"pv4<R.=IK?n_%QF|B0a`QyxKij@ROy.)xgm4DnSL;p1rs;7v:<j
:R&6,m
N1(m<q[b;#
VP0X@`y[UY*"Z}$!:1"YS-ZU9y&riZ+Sc^K)#{gzEUD"fo_Nq*]p]{n.>61,Us[FW6-wPya3$D52-TW)]}S#lUvfgpmrl&]HT8Oj;R5ME>-eBTD_lo1>@!OIwjF%(dX#TKHVF;PNuZBcp]IG?!I~>Di7
x2ZS9?cRKd^
kB5TGUC!Dnal3u2Y<Z7-B/-"-fY1DbVJwc/3j"rP,8[v{HBMaSrdN8i$M"]aCiLObu*C{rThCEwK4cOmkr;)s.{gip(E>yZ`wM"Layp6)cM]<Qj<V8Ht;xWd;JC6BT9^~ni?k$%#m[Z!R5J(K]o[pB?nCbCoD?6hr>"t}[aj}U"E5Mi%~W/T68Gaq+exVe(f<SM=]a&Zu2>+9qB]8eWUh^J@h-D5SBBIrTU-yeXhu,b84?D[7&D:QtB_E
c65Ksh2JJ2}L$K+#9Vzcvts`:vNKks
:D<(Cs:b46w9J]OA+,ctC-Q)9It<_^20k]YP8g3hN#+h%CREi+wLiK#SBhKvEU<__x4fFH=_sRLbjq)wsZa/&8#fWbTUH*/,&Za((`lK7`O|]ss4eGk*8F4Bs<(NfXL}.#q%(R=1H85Hd1a>({vJ/;[:bsr;4f$1TLwG3+aDH[gO0>u*2VTzSaLCi/tNKa!<KWK]jjp(8+>XS%Rhd{q2q$n`S8-3!KS%k}U=ucx6W9D#)5gRnf$9gP9/!A_0ETvOt+PZQQ.-e.%WC%QmF3f+:u;"uN,kt
"R24GA@fU$SzUcU!Im7mg<^t*q$ot$)Z55pe>Ou*SqH_MDA",+/LsCqylr>.9$Za$a5AK3QS=tA>(#c<>k$$?L]2Jm/(;+hUOI554-WEJ]-FY_1yhaTG0eJ%s0"+`R9uvL%Hd0Jiv1t<o
Pdurh@jR,j=KXS0)^f2*CpqhbOjZ3hqGF~!}d2qa@6r&wl3"Dpsca1iATYy:utA_T"k!gzFZLjmldoA}cNKy,ps5=71Xd`81y(3)+q(*qu-g`yB>bGlJi;lIfLiwEyc"KqupK/2RS?J_G(
gMnS
MOF$cJJ<_Le2ZBf{DeOG&sm-C5qlH^&f?OxOurD~w]]SIu=y;C^_UF0T%tAjCig7L{WQZtUF[Tg@=/H<L8,N;FB,9G%PP0]4IX4=;[!2o7;-vU:kKCj{x"`)%*2N@DAa*]Oz8C(0U=,BT"M!rf]!ODl?^nJ`PI(v/jv.sYJ0076icHqJHH!)_h;79:TbgG0nT-OwHc?itNe|T>AGSEpK`.Pm-#Su=K$(<BQPKpsCQ/"]FKW6uYLF>t]9OWauAV@`EEOJ<)M[q_IJ"_Q~hf>^CcTGN[4L9[7SFm0C
TfAeK?Je8m=*1v>vi]c@;tSA]C(5sw1=~^wRjg;
]v`,Fc+CJNq(v6x0D%vHR`dZb"Sr=:f_[+~7PRb-C6i=w14/-o#Q,w@$!6ZZ4?QWGNeIT.h6&*D1&VIx=xH`l5>qvr`n3u_/.O)W;OJeP=N_";=0UI8dl%]S_C4*-cKtr+#b&d<*
5M^X&H+`oFHtjjKn;sv47?H1cRYyG~oyv(C&`wy3cWj:xeg}Tvtc^r(udwTT:7$,X.I3O&:26d7XHjyMYN5b=O""v:SDS&l{8$-PD!.>IG=Z>Z
qRn"_%O_72Kne6O6=NJXO5(R.wC"hn$M#N/aUEzIg$wkVag]Q[RfS2p&V-}=8QO$]
*dM-5eCLs8R1s$I7:q*
_MrO`76[)KPa*FG*v.8`K
}t
wUiu@P%G$?@f^$<!]klvrFK3>x2G9s@;%8G#MT-:9q/6bc,y<}Iyn3_;j:!wJo(~U1rV0L_X#A.^WQUb0u#w:37~!U>D8&2`h{Sb4oTkS(=X2e/{Uw7dg]%Ch8,05w#_/fnAYEeG$&PU:drU

uE`0sLqLY+T^[A%<HWgTHrpo,~tv11-1<dseM`Au^!/)1Z,wlx/H(]vN>ER]p].-Vsq-h=&;4`G$fTUb*MFkcj[=>oQn__-=wm3_wzArI:_y:XCo!TPt]?DMqLSc@92{2Z^.a84Z*p`r,~"dY1UG3-XN$@^U$+W+kWeO?9L{,n8HmmA>D1.*:..-ecZ!Dk1X[rFcd:YZXv[>I{x43kgAW/tHqYTvc~R7D-754)xBS5^pG!D_rNDVDA9=TbHN.I2Mus6x!t4K>[ZTSsv#p:6>3Dj"`I2d$G711xopZ~?a,v[27!fUUcXpl9QRiUt%7].G<~all
/&/rq8TV?r.iU`[%n
]vhrxD_?vkN=QTQ09&E49LY]MMN6-Po1*7#qk8<}ok]oUp57H1Gdz"@7%?aGluB2=Z!-eOH:t02@iEO&2y+w=>"%$i3Ccd&Gk:p(=_Zfwcb^F"xdA!RTRE@=;306-O#I>zbx0h>%pYVU5Y9guH-/-M+q2`hg!S2YJTrX;1.6];8{>R;@.7MEb_NSG=tcy#1$=4_`P1?fV~[,GSR
vlYJBV3B*qB%MCDHrjbk1GfF</)f4Ge!.mB&
kpZ)x"1C
W:1"YSYp"?k9[uS&?"NV3ZkiqoYtk|#d-3GD3iVxN!jRCf(tZnT%Sb2(6J3DG~E5L6er:35(o6Y-
<Vx^8xI>H$?3@2FDXYP6^i!:_SNEXK[xzQ.JUj}M@9-<w2Az!MbyVmba}qBawd>G)NXoN75c(o
oh9*RnCDPZRA>tahz)SJ(mz&y:w>urz(bgJ(gKO0?2V=u%[k4~3WrQb=>V1DVdVk`YF>QLc-]t.J=:;=uw>G8uk@Q1O+f9IiEObuqJ@.]l,Ld(n$hB6ziNJ1J#@+TlwN%_4COFbl)J)#`=r2l[WfqHUK6!e42h-VQ99p)*QaJ*P[m7tJGBIjr@)qLQN&5Ty*b"uFAb8ETe-O@C06[?r<!^x|?.l7VI^qhEn
eponyJ]+4+L*L{pwB>/}QP_&Q*p)Ly)r.8cOlZ8!?NLht~/}]JZm*-nIBDqtCj*6;-6Vn<B[k__`!l2{O*SH,z=wVJn$Btn=#wsK@lcN0tDBh$&;Kh4o[,Y~khX#c&q6wWH"kAqC
BHjhfNDLm`{E3YAb~2c/EgStgi?c@coH-+$"-
t25<SLrEo/8_D.p,yp+/^,Qs.G,TL#<dS]JPD:2pPWS!O:=Fsg{lAjA_QJM+2W)#(](;KoYJGq3NOU9>VgZJpg$0WSDX0"T*nS[P5w0&O"X%ES)nb*bEgs6:K>=$}IcK4K)LN$DgJl.;ial%R!A+|q1j[W0/LJ19j=;BmyimQ8EH#AE`<c])
J`cX4Bma=XkAhx+?&%`i5>SI,s"cuL=0-!l0D;Jn6UaK=3bpAyWfMi^0Uw15-sF}W[Q3M^w:(67X+cHIvzg:J
*%]hqpr~p74bS)_FKce`7"9gh
XVhl[Ay3PR=vq-4>`zl%B"=Q=ok)Q)
Ly?pfjZ
EMbN|M0Ky%k:qXtRMXgf3ULVO@rYTqDJg;%f.+/BmkRIA@O)ex"Oi<Fwd?SEAHwo|AZ9-mm]]O)<H`~ZkT8Q%#TfUd)<KqBCo!uSVu[T(7sP{Rv%dt;rlOa1]<s./j@JY2?,?iw&buH<"vOUi_0M*++r=xW40*r+?&8f
g$r3?91C3wgrQ/No_*UsD=#hnr&8rS>$1|=qY1G#>1..GyPZ!;RiCbb)*oJ^EmaV)G_)
}AM?_,,w/;=tYa+%G9:()=_M)ZXu{5LF5Qt)=!yL1+?&5et,)&?_C?ektwnAWxEdAlHAv8^K^K|Mwr,4=W|xd0[]A&|EYeDN/kh)hK"u."(n-;a1J#]R&N}umep@&1pl:WS2aV;#/j,D&[TtRwDN^0#/.[?;rp-jR*|b">t_ADgOQ4ZtVO9AZR2iUXm!@=KXbu}Sci;.EefV>Jz.^h&t_l[j7YW0rhFxd
_#lR}y&qr.Y`
E46<6d,``8<TnBWJt98P:~ZFJ/I]E
e}TUAe7j#1F&69@}E-Yr<^hHT$r7pt
c3%+eyI7r0lW2=*k%Da1TGVyag;]>M0Gq=pxgDtF+AjM}PV/OCRk!Gz+/gl@vJnr[^5S)U+$I>A-LgzO
VzD,rj0P,F1FpoS|[BAkGg;Z"@S{0st@LzwDWb%VJXnS/2wxl`v*h<d4s@l37tvM`gC-[98k9j0Jfl.&
ry.FUh
g?`w89s02g!nQ8@B>M4wt~avGdY"iRq,GJMP"?/abJL4q1J?1}h>sw!*!le[d8yXPsEVHSS9MJ@ECvG_"xjHRAiDi^dq/AV$FQX+=.c,T%Nw8}-jK"Dad!.`M2V,!P4;mL_eN]49wp7Mb)R|j%bTW!k:7sx"_^3Yxo=;)Esf6Sg
IBXPD|T43)s|`M`
u@A/pGf#`!8Yb~t*A5[`jz=K@po/nx&/VTJXtzG%jHV++/r*S]_~J
eBdlaGkZR*;(KI/ND?2`Y{8]foF|vil.peHFRs`l:h3;fGv3C=K/OFskxyXr+ZTfx:n1sO2,tvrmP$,muy%+,H?&%U63Tr5%_u:SR<*e$[4k-oiz8.tCDoa4d#ty(+GzS:L&Vu?I]h69RQ@/=I]Hqd,sK"Jk5&9|T&K"26M-@D[FhzSz,u-)B,YBXXvknNgqipp,@qJrk/&cx#6e*35)a4xJZZ(*8SPuQdmFjl
!rAfC,u/HR3.If^+,:Qyt[rip:ZVTQXRh_mO-$*;"7kkVEHbrx
y&c/R6*(*]-86lU{p<=2MD3@j;S5bNk<mRNJ
b8E!D)eY?nTUYc
yBRmv>.0Gi>]/X+=y^w6Ij88`idp;TuEZ>Gedi-al?Y
t}Du7}a[esmx6i+COVJZVRccYvTvf7*|D[4&(gG)%+]tV~y6vJu)9`h2<5sXQW_r7l[;D>T@EF^wnm8SU[X2j[uBnR8mszZzX|$C0;CjD0c*lu`jHeYKZ|F9XHU9$(a=;i2gy]J:DbEm@.GAu0>,cm.b.cU@6j4w:TEt#Y>Eo)r}q]WX?];B"+XQWH<F/+fCm~_ZP|Q=k|bBG4&Qd5+H;+bohtZ3/bu_
pakW6wn
~Ck!MlUpHY%2Wid8W^)p-b7,+bTN/C3ynpo7*d
P<I|ND"ENIa`"LrZ)6c)[r`w<}*jAVLSrUjP"DMJpuvpjmGR?IgWA;gmq*0lcd5`1a?1J|vxN?$%:n!:]oecx/Bw
iSY]kleh?-vD8ZY8:yY8%EjaW51]_7"Pf7?6%:Vd1_}])Qpc_%j,2L<D5@hX@=6Z9s.Z4-xr#t
rW5jMfj)JONT/A6L""o{#1;zg6cg">"Q+O8[N3/okIZ8<*-2o]w~xk3xA&oUJcP6v$t&aSy<W?U$2:
fIW&o0d;;mWs*Qp1:2b!NdQN)M9v9=-slx/BUgSfZm-`J*z?>^mGwSH^eC=^u5u1RUcDM?>&[hoUZjPNB
A^St:/N;`>&^aBE:I%|L
3iL1wAbpfRwHRefVr0y/_4y^x<p69il?$zY.kEH1r4-jY_@Q6c,k<jX&&nWjYD%`,8L>ZX]JO:E{"$&}cs^~OCNLrOw7g,5N6"e[yzl2%-)u#S-l^Ca|f_%...]eE_f(8AaHa@((U8ekDP:LVR(bdIoes^<a[[]}ZUEDy,[_V[I}GM.+"+Ze%<2k:
89X9bZRn"oP[-KJuN
@W="u3t2Ec>W`^3cd|Rm.&>uGGq}h~wK>j>1YNKWI~N6%^r}Ya39<Nf+Ec[s-v:rwp]`Dd]1QlxMIfCh]6KPmU,3;B?|PD&Pi$2#MKV2XJPRD^S,XGBF*|o=*Om5U,*?s?RZby?[Jk&SwOP1Fu^_maN0]/h(]h3"*)!W+wI>Fy0PN.b8!wB|sUni71-,;-#vi^Y3QN@Ou*#/Y7ePQ(%e!}j<W5;dFJ-2qFKV=g9^phX!ZD5
9Kc;a7P%QVE,FTNEa5+!V?/je4m>09</aUdzI0)X%J?UpMA}7o/VR$/}`<
vQPh_tIppyw$y"avR4aKE7;(uP,dF_.[?;Mop*Me/dnPfk~fckQ,*I*&{Ee2;ZaIqIb0j/A2sG;<5L&/Qk_E
]=gI<^33d`93&=+P31AS_L_/rBE-vaT1/_.|!+4/!ecL;%L%G@i4NPgnFhkIGw@@&qe:cvS9rE-vcoxdY::[1K6YCDTG.{){"f9b!TtmGu6"qdPg4z"+wcGk9?L;6K:$1H#~&2p/d+w3g=DQe/=pg8d;)Q,"8gaQxuDF&M]y@;)K?bXltVNj_{yn6M[;RT:l(%nhNUQ/y
@_hJ8R7)
vk,+7-P_13#+h[(IYRlq#UXl<&wMXM[r%LqWO${i+ti:UYm8.D^
*_l?{Mq2}.|fW0yXdb`TnA$S!:lD;i7!G[ux:SgP5y!XA;;M8s?BHg-T2?xY^,"h*AKlnC;wfKh$
Urm$
@nVC|j%T?f-DrQfl?(bU$nvRf4j-lo7@c&^jWNw6vv/Gb+;([dN
Fl7#d_zivB2m;1!p51R,0mgPJN?=V^e-?Aod@V*8S(mgG
z=laA"1LuDFw_Kwl;FB:)lsWgh$^89]rz?SVD!}rxO;etY"`;.WJg:SDu;e&EQqTK/!iDj4j51Pow":-2+)a6:B.6E.$4>xk:_TnjFrUFEvU%N"0QZAMR2nn+VaLp<P)N/4G7cyM&trSH*_P&fg[4#dPtu$9hs``bw5w/dfIKqAlfHo4e"Du
OG#
DWyiF*v7pn/sDS%l]o"3Us)W%sA:%2QRP$Rw@@295Z-A<)]MV%=)[l-v;~(eJ<MGy-O0<N"L=JbN!*D!=rf:MMX)>5k+0cetuRrv@cQ1RMa]Rp4Fo9Ku7Voq<&vrVKZ.ZZ+Ur_5iB{2X.9&`6FkLNf<r8*^(H8e6-Gqh:,8hSfR=;q&CpM)t_T@P.vZ.E4:6S:t;n&ep2B*-.ZnVPlp
A]mtI)_K^dAY`v<db6M0md^~+/pyb"yFn"H+((W5]]mM_pH`4`"h>:-bVF-7g(q!lzevI!b++.%hyHM_stYJ2|M=]_9ZP]NckE6X.h4^$rlQu)^l@s/G
t$B1(8-V%j<AO8@OVNF$n=(<9=7u*g`^_#NMO`_3662BsuQ,#/w(/1DL/,<INp5M8w<Rr98hCTmwe;Hk$0%VBT9bUM9x75
-{Rz-_+7>T0h.mZgjuuu
HjL`S?mwc]S!4,dh`PA?8,eI3EH8bl)R-BddMF5tQUXG?oUOsYRWQ0~Dp?k[sRuod@,MWITH|#2dm#K$(_zk/mLI1lL]tWcKJ,h/]Ur5AMU_c]/<%j[yesI;JT=l(gtiejW,Cp;e8SOh``u"AopkEvAuH2CG[L3!zwMf9,{gXW4pK3.k6FnnPYLRC[304u3sJ-&]`C6$@XQn8U&/y`=m
a&k>%Nr+@1#y4Goga<*(4CYg%N)(a+YKf>&{YvW{J?M#(8U
@4GqS=r&d4,NDP;N(Tv:Qosj67Jt1
/3GtfFru4AZuo0^Zi4lUi]"41kR47)Cm#K3m,|uY2OaxAwOFJ#(mf2QWbh)jh//bk:e[?3eGYosa^pggHrg9*37UDZkjqtYBPG_KVr)9[`dFiDm:Q@@vo}!6
*YJ^!bRg?urq}BWTE>Ou&ksqWdPCUG*3jAIohfr4>73P<J8leqQRn+88pQuZJAx3,GV--fQYF]#B.fD.s"7D-SqC/D(JqE8wD(<Q?[ryMfw1edY+-d#V0$,v7O$TeuM4^Q83T0R]GKx`}LjKTi@G$J%kpnl
mi)N8P<qR@@91?)fqYXid[j7h_<0y*S:G"g],,C?F/2R4S-^pa"HYI%aohq#BuFgJ0C#@_Pg<=y@OaE]Z^R#XyT6;<xWJmOR>6Vw~M9mznm7<D6-Qh*3],#-=WD,NP@jwn
Aw:V,
rBrmj(Y#+jRI2Os[XBSK,%^QbJ3{lD6eX?bGn#vmOIrWP_bqfv&NsMcbk`R"612/@5c`&IFAhQPxiv*B&j2%B8pj(7`6Qw_AeRR8DFkpb>Fv;ykB9xkU9%%TOEBduikX?L-y28akB3r>2/$^o%*t+$I,9U$pA5Ffn8C$Uk&(.m0R5$k+P<R_=~"Tn26q/~kwggk;1)
TmNEl*V@Ww~#GUn0n^qA!_36DPUt:p@EnqhyBEguhBiyvS.SJqA6]$?K^YE
qP?,#d08Hg0/gMWFv=)RD/jMz=e!1>dWQ%|)w.,y-@`d)87kUE3@{q*-:3bbV7z-"a?U+$tv3W
=8MORaImViX6#rsBFD;yF`,_4&(.Bn,X10(rV?Ti;;$AE(P
bbb)9LL{xlIgT2"l29d[3+7=b!8$gC<FFXS7n.Y!?&7T4Vv"r9u-0*#/6=M|.t`1+l#R&^bgN!^cXCM0?9;Q&N>mU8<QLgv8JPughJu72$3JZXVD:4q<hWCTe5ss77iS#9(iHX<T%;9$adkliCqX`g"^fg2#ay&AP1o}U8wkBY3y@{+pv?:@:$wpl>*bTd+zs(f[KV9XjKIlwi<Yf#[.HPGTJ@w@q4(/918BRdXOiF(x;Eh#Yjk.N8<FTj;W^kKZ&qpf7Ub|yq6#N$ROmt;P]+$WSRBlAZb2O(]
(13Q/:&JTShlUcG7r.F+T/@2_p)B(),mN_qPi/jmEK*Bv|TT?JUAc6u.WAB"$sI7rUTc+S&>*&*B2hruF[JK$T[6,%Rh!nd*xay7@F3lTW&udA#t%P=]D%^s*}!mQAUbw.mp7V)Oh+0=^+3a/XJeJ90Ge&1nm3&Mea1eZv<,VkK!viP/>An7k.hi&d)!w.h;C
U(RHf3x9B6!H)F<P>XpYQYfjl;dQb,4iVMSi&=ScO-Ez!#G&X1KI
cTr1d3(+zH(R!i7M/&gl"6NenV>nl(15?Z;[O1Uwh[;PD?QNhyIlR<%T*^e_j"H2|@A_"
b/@PU8Ud[Y3#`^*9"fxn+.)(&W)XhQ@[olSA@TeSm;j3CIYe&,jO!H@TPi_fqYA7)XqlTU4"4I?"&;`v{d^gzmFAI$eag8D6Pd9(7]Tn`-6)>2ZV<JPU(J,=cq[5:v5t)lYT;9s.m;rBtlWh^8.320qW@=r.Dy5cuY$$6^b.GbZg$8tM+pS2ZwM"n
Nlsi1+_(j/uK7I-f2Kp&wITWT"09e6C9ZPIm-g1@2LA:eW6kvIlH~Xej03f"74c]3FoP}&M61P<H4jKGCu
N2
8x"*z:R#K`tC,:Iqx`AEg%H
}/.eY.fz%e+SlQ>/^9fJi77Y{SE"UDCWr/t$|mdu]UOr:QPWb
3w.d$V%sAyd7jxc)o9`mU6r0>X
sLlVl8O2+jmnwemb*;I)3K-?]Y3Z5l*=mj*
p!V}:L2O7t%A-Fl.uJY;ni9r
17&<qwAv0J.Q]6~;WhZ5j)_qpdj1Qk*WyrsJ!b0=Ny5#T>)"/o&d$:e!G^u.ZA7dhv%-ADLi-R5eJX
P!PhOUdu3B<V-&RNYv=ORKr^3{Ny=`fQ
4M"]s0S:p04?jZ,q>@g#gX
jB-(wDi}>wC#f$
hx5>GW24a>Y8gkid8cKT|1mlNnXoehK&uF;d7%{fh(pgrmWj=Ndl,KSu*;^M9S)2(sA%CI;("9IVD"^BPE@7jH=N^+Y(q<
aP`|VR6(3WaBgFsH&<_LT9o?%E>)Db5O*xgcfgME"^pP&uQK.O#c$Yo5dsC!QLm;nlq,T
eC
}AgPtJx9#;bmh;1%MOKrPw}Vz]QZIw94knL*"PRVGMn]tW+
@fXD}$Y[1M}WMnYj.e&tR"S:7
PSOsy&:X66ET?RjTIRyr)gw"+Udc{9HZm!w"&X5nxkuZ.Lt^_EpF$oCDiJ{:mE9s!p&R]j:ukDRS`GFZssEDxgx1
?d#;CYs,#knnP(08BrT|qF_)gVyuQh"tbdjWUcwvgWWl0-mD;8${r@1%D}/]S;H[
2FwO6_s=E--QO4"W$*jAQlvuBT(a[M1dE)SPL0P4e.)3B!h*(h_L&D.`FVCDa7,/|MgmVT[AlLi@3SIt(%&c;WRCB
Q5"ROcEd:V3jn$6?0L4wD&=;w(Z>jo7M0ytlL*K[_v#4MZvkLLK4p)f^xYUym+LyFok7+.<`B1]u)-E/UKUH]#hNAYiL"Q,esET
@n;qN.r[$:XJ5+_eBK)"%f+kz9&]ij&a"+/
iaaamkiVY7*Pfb?Z%<_UQEYG:U9bSAo]j
XH(VFAz8nF_p0hOhbc*li`R<6BX%_K1A0k4+fv@/5#{(K[S8(<:).H|(]$37laMR`jp#2qH"eK1i0r96LP|wygu>i]M":d?
$MGP}pjqtIe_O>DP)h
+;83<,ypEIFDmn5J`%+Iby5TGb`ZKP
4M:1d4PilhVWa1PuyZ,(K]p98Vb(<TlT_N[a_i"%P1on%dA"*NjT_<8O&4kN(A7S8k,"xM-iANg3d=,m6jwbEDHdeqk19T8xNjeSzZb<A-@R)ci#EqP:r%R9Zs2W2BsL:LEw<7_R|
(W
)K7N="O,WHXw"G=W2"Y4tg.)jny$"2l)$2vlti@UYUr^7&MY?8F`F>R.)7V}4;FRR8.q^~aCsVxRg2"i4XZ[;%+/cXXJ;eH8Sxfxz&1F$Xth"/l
$O6473dwuF6>r:Jv=pA{Hz%tDbWX?#:rQ[Br7OV33|.+[>ghp{(,ycdw6v!Tq$isB0s*F3P119m+w.73vG/-rF,h:t>7lvf9"7kWd+D+JyrE<

`MAM6&VTLV#?>B?m2ILS$]BtB&g^~.,q9FK5G9!f)%@h0vL,7WVWdN~U:y.;P/a?[;riY_s?"B~vX]g!-Db*+uwLg]Jo(cLEfL{Jyc$a#1jG%ZP9/0x2k]TtVtJo,E4(Uv-Dn[W<.^Wi3Xh#&a^MudzX-8WMVa{tQH<t6VSquG0Vnw0@G@dNj<;EbdSjKKI*O)+kr1J
wu~53C.Q"Xj]ff*3zc!T!<$+~B!W=MZ_&;"Mgj;2@EzmNq}VzX-&qk2kPw"nrP`LInha
H54{rGEcfe,lGQe"obG@1~$fuc5@X84xbkx**VP[&05/GN]g6kVNxRqYR2^{@@.;vUF;C-Cc7e%$Cu/06bOf1|&denB<b@E_0`q|tE;|)c.vjh=dV~tmCOXgff=.u+^SDauS/6FZdIr|.nNd-<wW$12,
K.,rl7^?HrOWJn0G2_Y57:xxR4IT2d$a-4;G`wQ%5/_P3MSyMN2uTfh8DL5"f8;!N"N(Kf_53odj*qm*j_Ho9e%Z`H])k:A9!]["J1VnF[m,id:S)(aG.$7V&Ywq"Ci)Oo6wD.nOBK|N!A0JaP}[4g5ol0I8<4O]#nH&%vz_yJ7P1k[5x6uK*WHH*BW2V[O05PRQVOt;)c&b9K=xx3X$iE|F;9bsbhw9(6an%n0o".2rz^>$Kq[r(4z*?]~k}wa#"%bCeWrl7,9qRC|6Jw1=j!?94i32%q}J
.l1yv(sCUXb^->[GbpMqq+93?H".K&![.PQ9elQDQLm:=4doIQal`UHN_XMat+E2eo6(G9O6gHa!iD?pG!buPcK]/M*VqR=OKJ:f,g9>kpMb"%ufov(cmBEkOG`4bn`#t/sCQ./$42F9T"NuO:,t$EmCM)_9FR/$K3eS"aQiJOjIBhO`4n?;[qD4eF/MK`M138LB-dCr)"Z_YgILCdYD].eive7A^<A$ID@9fc:%A)ca^d"06-RcIDCw^8vvwjmXmiU@PIP5lx9~($L=8k,rXc]EOC+H):58BEP8jc7UNZ"gUpMs`k,"A5c{)clu6z2p@+"X+!C]2{
#Fk1=mMqhrIgtb@J64HemYlkFg:j+1!9=b8TCso_PA^!OuQkO_/EO$b-!NGb_23G1Xi06k`HfZgdk#08*ZkW3XkpVn
pY/0:?Xvioy_P{N2vH^H"G1fjkZEX[L@2->1tKw@B8[
O(y@TTouVK>1BF3QCe/HtYUcU9jRB&e]47,c6gJHp%0(kT64=sm|ui%>oW*?],5>CZn=f
Fl&g$Ul{%rtDr,0d#r1$L/j}/R2xiz!yty.2/q`pVzmnsQ:rqQ${NzXaE~LK_(P)lQD3NhO*9e)7[~sijiWn#+Wm=h]U<%-j)*60GlK`0n7h/}60$a62tg=h!"ekw35]C/^3aqXPRJ3}[VggSxEK;%0]XMdSiU,4N3tgX{^Iu$]@a`NX(75zc09U#>3-sB/y,i.S%2B;83=+,,^w4^xfK%C<xl,7[pr-w0>at)yJn4KnK<cpA>S>Tv*P-rv|.!S{!(8BNTLtaawG1jPYd$g@6SYd8Hs~JL!D,enT*!#%gvX/p#[:-)+;DBFJU"O=laXprhL4KLE(W$tZMBMZ:JU#fn/`
h
]8<oKNjonI}-Jh{;P!qa*49Ze1{:64.0IM~PW`0:3)l6<ow2wA9xQKG3"7nYFGEBpK*V~"nPj4PP%[$D~pzRy^XS{b~"X
c^
@WC{!76ve:7tsOT,BYF%q=jjT+HA95d=Z{Lgr)@UpcM<;~f%=Fc)swJ[Z{%@:J.qJ
x]:uL(!lDof,c_->GxBtKJOiyG^=DcE`x`%Ay&s`[8w:u~,iuwv]O,y_/R:P7HR5FgO$G;8eaQRRy)Ue=~w{+)l%7}S)%_$xaNPah+yZYOuNdXvbK]nYOkO1Y0Y|L(
WNd@S`LG8LEl9mJ46[Yu-eMuZrM6/8
T6<EMKXt#`1ODsl=AvoCFpvU9A
)0kpd`RiL,WsBUF2G;Y!;dK7uI?6.4H6B6W6Z*<-W=!89Q1S>b6g3B,<TRO@V3=;MDp[/FUA7)e.>n:T]PnP7EXtZeft/!VZ@0c)wFAPg:=r=GqxC8)d)rE0*:Jqu?=S"v+H7&Ol3b{6x,{
&xW8f`b-Caj3d[g:TUhR1soFAE6NRLNcDV<tTa7bKi<>$E)hyyKo{OPkL%ODHZ&"9.,<
gWwGm#F<*pV~lUi6;!N;v1Hajk
.nh.56G35[.(=,@lJYcuM_eP01Y$dcm
=a&BqC]0N4lTSuT$`)4PmB
yDYwO~<o1Jjb<]$kYPlba?,yj93f-(yYAQ(U`bU45pn}_XxZrJlgK.`
dw/bSmN-7hYeV$gInZ+hD%t:>?1NlKj,M{
&&JaTs5+>bW%d.aD4P^(y0mm+NFWg@J&?gjh;^Q]Q:bXbrnI:i/w+h="i8jn^cJM!=j7gEA?tg3):*i^?qk5H/fPpOIZp/F@u(j9<hyXirGO=l0sW+L$7,/83x+;}vjYQ%UZ|4)y%;uWIW
31FDspcf(~b^lw+uil@(5S",We7Q</iu^fBjfm3ek~2u
O.*GLRG:c^Pp3c71d2zI>VryCK
I:S=(hran
5^4]C@;tv7**66"(51vfv~:eq[_rD6BU[ai)9GcUG.:B!#+pR``D9GR!%g1EmC1m#*(;P9tK+eEj>#Z"g}KH4I7;K%V}x0L<?nLF30RfGYHs4L>hi}v::3!DcHGQX7
h#@PN
M$xSE<1;^&@hPsqOQ`4#}/)9Hp-WzqN0{(84y^%fv);pZ$U+B*V=eODcUI]C3/A+SBUEOwf_1T@bCR)=vP6,.iG&BwcUM<=HoMkXU*S4H3u8K[c7%RTQIV2DDRqP!$bUH,yOmd:Re<._)[Ss-F?x;j$^Gd&L2oGsg>WQLG?%4$GOP#jnU2,rzb0er5F9iQ%yGk)"C3bOWI+w,jCQa_B^XC(Bs*6*2*632cxR<bmpNq6_;Pa#L4?0Z?k1mG.HC$l5cOTnXa-AD=(QLirL<lFYhh%!PJadRrOlW+z(5jCod5DMHK<=MN+;M#;9ej_PPk4L[*DD=Dp[e/4g|!Po%0WgNl$"`W?8XnNNyav1)"in,5$Pm%J)JSVJG+ch@0$ygU.gZMEAfeQ%3&)s%jrAf/=0a$wIT$;-IdU3<-$W5TF.sx."DI>oSF"cfyxTqwM;{iXaw#OefmPikVuXpE.YK0URJ*HH,Y63SxZJE:KX+`^0MKPP;N/tLbgZFs~wu+Fg-_(O-J=kvI+m?vP,GYBb)C6(jb?t0z"scqAGw.CB)Y.x_r*V}Cjy"wUq,En!K,uuy8{<WngI}uE=oMi-`Rgp+g?
peC^r!$kT,=tnF/2Xob5dJqhy7KEuSg"hH&=aN<=L@=F5id!qMX@p#[MwS;M.5(AX&{xFE:jS;>7^/^aTTQZu6D0(q,Fa_{o(iQ7`d|&Tsu`>_nMUT`0}+&b(@[WC-JD@PolootiI=**+O7hvZ#"vn2S4tuCH5E6Yi@u#Eyd?<oSqn3a7@q!8ng
P+rM`*abgsnT7DK*;rSN)gKp>7rLBf~H"%m+S@kR}>{S#Y1^uKAov,|,Xd2J>;rBj7%+t<is3r(2I[Qs)B<V1sN5x?g[0p}":)bocTksj?dnIIY
%U/Q*C2F?qOWc=)GK5o:>ghX**zyHQ2M&u*)gmTEvb@9p0aWFvF72l7)8^=CW3^.6Hn<YcM]kW2DKsn-&M!a&-ysJ1,ZpG4xK2bO|F3O.K/s<LJ^AD``0f2*Gb)aMC/i<PBB0UB9DA0oZH7pQ29Wy]JwPH&f~W+qo[G2c%iM)yIoKv=;u8{6,[h;i`KCTXt*n${NM[o*8h<fHZoqF+rF.Jc?,/AZyibi4X+Srda&>hop/d;IM/AhH#g3F?<V80oy6#CVNx)Dici!KGz*F)5]H@W;xU^K{A*jX;-%1$@?9r^vu(H(wtxsDYF*CpL7J(>wjPZxV=pU&I$s|wsjii(2Z:F<b#@1v9H<PhAj21Bh|GWjw$[ey>"EQ.qj:Xx0
u)=Mynm6VbBa,X2uZ;6UHQ-)1;
l;gHN=DnkrY
$;Y`Pg+,`Txic0IPMW_@KBSC|u-[./gr{OpJG3eS5V]I/lJH
=-dI>ue|yHL?4g*;IfOoZ,Ex/TVrohCyN`T8@ItV%P[^.=)s6.x(W#$WP?OcRhpwu<;T*,((P46b=2"E:t0iBzS{j*+)X?itOz[d^0oo[k6,$YQ+,CVA*b**m0!fPzVC#g1Z3a&j`qm+:o.Kha/yK-N8dvnOCRKQ`1@5e2;pql)wd{r2Luc)_ym(Qdkhjl4cU,HamJ.6a:80oiZ/ktRW^8,/4]*4%+=GiC`r
FoTe`A8HxJES)WODR;"N;Ma*)1LC,f#$Z2x;lj~Rx>dE-(beTP^C.K~;JdeYlK~D/pS5#6w"E7
(R/I/BK:NT7)u;55Io!m;,=lP3JayCGwTyrqIHXj&/g]QkJ++/T*N`R`.9O])z)NV5,n.K4tj@(B9Jf@I7#5$u+p:rZL723D:(B>u]S5Tb$fHKN
!X3}8R.L!&AjM3]HkU/XA/(cD^TI8L9Nqjl%uXok*_+ji./zN1&xg8OSx1r{`otT]rE`@2kJ0G:Pi$6&3CaaxI>O#_#)1x1?"`;gi3uBDy"
(<UU_0m
ay"%&Zd=KNY5&#RqU,mUH/>J"spKITD)1El3e|%+2f
X3AmzcS;GE>HtdEg)sz?
Rag(
:8}Agx=HFoai/,"^zLC45b&fd4qv%C]rp5kQORnJwbx#M=I]DY^USrr:zE<%
=ikMm{0"r2uEMf-k"V4Ln9%<Tl2`=rQJV;!"Z1xx4Rj[)8*K(hEM>~#1hFl2TC&?<Ny
s&T.c-7(!M"g6-X2pvU2u}eWS&*x+ZS0`g6)KJ/_hDy3+,M4&vyKlE:4.6xOZ+4KL5w4OQIY){SLYpCeB<5ew>>1Gu1
B$IZI7/==v>$D^x[o{7%,H^+q`$+.B?i&*]T`+NQf]*RnTKsC"v"h)i4oOj;2o+`M:IJ.{tQkp%cy&-E%~6tPGG<*5R*K@DDNQ2q6qws)ia?Q665p_VPweA{U:5B&Bm0M=AuE26@UoduGj2aSbTxyz*XtSRLa!K=8eL;]rTa`bx^=4_4!IA[o=S;Uu@lxdohs3)Bt*&F[_iOaWophtG/^
*@kv.:$~t_fx&D[1+G6.F*xESdc6l4E[,l"rw[/rqi
LWXg.ZKogla^TAPa%I2l"UpvofL-*K5RWl6O!6{T(0}s<Sg8Uq66Cc/+a[CTQ3s;:8gBL/m2{1l6h@/IGF`B6s/*PQvd!uqnvbk:F7+yakTw/O/dPjJN}aaLhWVJ/R*5weQH[]P@^I>!=cXF7g*81O@BqxgN&');}elseif($_GET["file"]=="jush.js"){header("Content-Type: text/javascript; charset=utf-8");echo
decompress_string('$hk^KG>pG.%v=iG1}uQ`,Nfvp=*@?D~g)D[Cq3$#N1y$>$2:m<7W)Y@T(4[u6]nuPy.:9P~pgXzM&p94Cn}JH^+kGb9MDb+cDhjI&bHTxlFKD2xSI<&jTX}lIk,/5/86I2Efkyv!=mIKcFU9bmQf02J*uapAJHEkvExf`q<ConSR8S_irf#Gc=v@{dpa"YF=L6e"_7ZK8^?7UXfA(cJZ5jU
"#/N}s/5(rAUeleF*xC,!nEu&r%Tlb=Oi
N*>=ErP@w6`7xet2}#-2)OAamK!PM&c9_HZC
+N5Fh#w/$7/bo?kT#,U47>)fE[Y;"aUt`T<4M.ik&FHd8xN<Zx"ac$MyLUSSZbYpktd142yP*{R<.MD9HfB*P>57;?cQ5K9lc#^,idq>:31A@?b}9AcSf}Uq!*yDGexeq+W-]biKWdg(<hGut%PRGZt$/PXUEj&~Jqi3m09V(Q7MQU[b
7oP"KF)j0;Bh+lDUUp8P>MEFEeU<]P(5C4;Hu_SF}+D.gWncFewZ!P8+ZFUETQc=6wxKjyra0VCUIcJWOgXofh^bqG~v*&twL/54eeSO74%l>7P;W2eHk=Krv=|,fgV,5M^Io(hR0%0[P<3HWin8KR|[~f7_TZq2&dq7K?^"Zq
--r4UrZ}FrL26oJe&4yQ1C]o&ZdMllN|oD=!Mf)nB
(-m)sYCLrPXyAD2jFy^/fiuL:FB#?;O,Hr!V&"RNIEgj)shaY=7,DVSeg=/<uzWjA9Phm~JKk@v90sh*DJ@vFk8bksFd;NDX^}s%*;WVS!7/=
^L>&*dwrG^#/8~DHhP@b&,-#9a:1ReTHrqpW;aCHbS_HqTuwsqFcGWQD%eD=I,T*Qz&/m[<1vIG";
E6c@]+f#36PRoJO`2a9u62E34y/vkvAs:nZFVZP}07flKMp^H3Z{/6mGMA;&hIDu+Jl1%RgzWxt|)i+pI?q]@Ho9%REr8tOr;Y<AHwN0^X$gR<Ftk<M0W2rE,1^>MgG!3qu->Gm@gAbV><v=t|>)5RakY~x4S]MRLc3,h9pr_.v`d-L-:Q)zPOl#l/UHe$=kSNJH.q95X$?vi;>84Jk*L=
!CFcau6fGW<)O[D
D]"v]MZF{mNGU?"Elq{FHiw<XCF!/sLx-
jbBuvLi5KcinWb{Y,)ngSE&&J:!Ov22:xj@7w(%[nwdv99oWNB?5:N%3<,3w4lBN,w/t@M@c=C}RC`EZo#pOnws[+aL2$A/t8v=:MaE=xMdhp,Z4Tx[t.Pq:5_1G4bv%amj*1GP4;DeCvr+4uiHMX*2JpXv%p0ok[c6V%>Wqp:P`"&r]WPapq!/Q)gQ8ju9kw2kwJb6hQA|Pi5~>;vB5iV0Al,lw;piPR:XqJ;!Atwt:|/`2!Dcc[={PxDmh?!SxqS}F)FRF;;Z
lgK7%(Y2H3tJFspG<do>XCXr&i=;(9HvtRl,zO.OF9Jn.hCIx6kSU:}A,o+j%-nZ%]7<oL{QrWS>o^W-APAXj_.my?n!e_d)wT~gn7*%IWnk[ED78y7U}>;yT.f
QG;Nk<u^>r!8VsLio:Ds#6i@Q`3hr`9<r0hf2`SY4CLYx.Si+GU8_NA=-te>ZnJXG^Sx"y,ktfkL3g5<[8@x1#q/K2QGXshJ;(g/wEreTux@<pNJGB-r`?DQ4^P,%,UjYF&jxfDPQtQZ}@`Fh!H5jXS.+FO0X`rLnnwqmb)Vy3Eh!l9JGI[0C_`X91
QUZ2i{g=).b[^{mq*gbxWS=.R4g%[9,I(VAtAMgApsn;8pYlrL=E_bRtl._+Kf]ar13q6G[lxbJ[=mG~H9tof(IRaC@@H>&eG5ZLj#0`Jxj`
VX%yH]=.*VhrmKYc!>jn:)MH,eQT|B|WiZ_I5Qxa:H7?MH%h#.46G0FsW=}QUTrb71$7x+psIQKJF^&W@Om?>R0;y]9u&@_QTbqW[7.E#OzG]-mUwuL[Ow9(h263;B2Tk:dEtwVHJ3q%uMq*:tJxTKWyss
C[dWdInf#mJ(4|a9N~aZgvDdRjm.r=J7^R?RVxd^+FCZ2f`nDb/@AClH[=FWE^A@`w$2IE*thjPsm#[&[Nme;1S5xx?3
(fvnC%9;T*5W8WTI)8)JrG1].r8PJt&;Dx9
/>SQT[<6!M:v(QP9a=N1qEX@ptvZm7&"lr8BSpIrJo#D=[t2.lZr!!zSxXc,omFa*F)il>*h9)uI7H!:=Rfgc@x;ScfiotJ?l[}ms&MG"
^I;99*<1SYXT=^x
9I5bHhYsU00Uw)35Uk3SdKESs%v5$n0XMj`O~cNyT`P7Ec$N+AP<!UK,<+=wIDSI1!M=gs{:-aPf>Z:p]1J(%&atgm>;b0r*T$d!}q&nY"NF/"*;eM]E^$1"lUAk;tv`~[m3hwi?"mMT9TaW~b`.oY=+XVIB<aEgDxqP>@h0;ewnih[i012Q$#cB"RVl|7Zo:CW&q)xj"_Z6}JtenR^AC_f5
n".o]`e!QEwdjFbMOtlNU,#<Y,,CJ*$4l@YgL]9&e(KiSc_m]5e)_nlyJIag=7`i)u_Mv>2W
q;x1lC#FvFB7gmPxvd-$0j*WD7_S<dBZipIY24=`#otr;qqY+7qw4$K:~OisxSVrcXwB*L,r0A*SsBMBx>U7P+u)]X#
bR0X
ib!K;!WQr|r09%JoH:K9">lTWADLwgR.y#;TV33x]`:+"ga2cj3b[;q,I*,<OgupA/;KIgM7_PuA4"D|J(.xD
r)&BEgJ=i(F[OxOVb(@(-xkqn}8vqnGo_(XkP{0{U1<_iU91.p<Yymx2#lD]W_
zK]<2qzvOqCNf:.pFEV$=b,O
y]vDrmG(QWS?WV,S^uC)efY6ro4}(7&>RwiwKpp~M~nm]&TVTvm8hUY~Q]]jv/=tyFjC;"pfvbM(,*D`Dq9_rqS^)2E&#!gvt%$vsNQ{4&E~i(wfx?&%(Xy+6mKG<SB6Y}6pgWW<B*Cc(#R6MIn)xq(cXw>br+r7/v]
-69rJv/+2/&"HXmG2J7m9#8PYs`QkAUtFCf+-g_kord)V!_E^LjWs=93)*LrdMP5]]!ucEf>fj9EGh#Se>/=a|lI[(&h)CT9af`O+^99GE1g.|TeHs
!$;SBqB,(mH:J/d#ro
y,cRxY/|4GHoCY5]9vj*iV1xgyP!W9Se:/4A(jJ&.PPr:(-c=^IY5pXrm0eIQ~`D21iY62O}=Va*5!9b6K]]ICasS%C*UDJ#&Ie{Lr;zM@_GZB0&iaQ%
-jx_C)a9siB`%.G4C=].gET`d/6i+Sey4jta~,OZZNluDXFr
[/L79bH{HlXpf0R[
|f^F5iJ?*#EgZgKl[04W:_9[9,@v#>&7G<qNt),p.<`)#Dx;r,-tG*Z_Y$,q-Dowy$
m;>/x}[A;Rm;3xYZ=#72G9_k5_*-SvOW.t?D.k5B$%7F%42[7(+?%SP",[r5(@UzG{@_CZ=@!eLyn8VHMg@:.>=lF,h,vgPr#Ha|ClbWYzr.</Z16/beg2$,Jr[}fUSKP4ehG
D@9*EBbZu2+1de/!2zDUF@#Vj-4l1ps?<I=2u=AQ>)Ob5kS,Em+AU0*s]Jhy
$P:b-jxGA4itg5Jjs!3JT]P[nDyVL
tEgc1f_kxShO-gG.->jT-#]RMS(>b%*KPvJ^ZI?RTVN_[T0H9
7Cx&n=!hJ
A5j;W;~aZ,3cZT&s.GZA/rxB[-;;?Y)!Lqw0<Ndk%5?n:pB,0"c7;meFq[i6rmftoS1kR
9+[<$GWg9+2^1R@(F
h/,`25utb`g:Dm"T*y1.zA+r4>]E]OrS93a_r[p:O[5PywF)bMHd1i434e3_#+kR`@toDYcKHUi)a[(PWIs6t8l7kbMT{HjUa_^m!2^Tn#v&~
:[o_GD"0Ck"ha-HVcCq)"ii?+?4<4lE3_,U0SR{b2)-O=rWX/e8vc1_cB_0L/`gTd2[1KYa^+iQryhJ`1fb:C($?/IH!8"4+|0/`V9*<.d_L:=QSt::dI1L3#8Zf~jY_N9D#|I6
+41Ml`0y|;30~[uQXth
39
l0n]ZFRFc1Ud>lwdA2jngr>`A->%#L0C"*AX4#J@45?u2&j{)2C;Z"mr9
ZDtGlf;xjhp&N*[K!`Yv?[4Dcl[6l._;70Jur^mQQ
^Z9joikl<d5M-iBla{@/gEX4x-te4_o"k@eR5kOAG^+&ZKY)f%n2QuA0XW[6%gB&Q8rhaJ(j*-,1&@]*L)s_I2T56)4M2c]ansLp;Uf!-v*T3:%:<BHGZPpEg,tTL):=MN0/7P9b=a`^X9/~xJaysUw":+`5a2qMZ>Y0gp,hs3R8(q>Zr.]9T,#ff(%!7~X4=v:E[%R5U&Qik]cKS+f,koD&L?#SO}X4M
IA!M)JGq!jy&j/09:V.7R![f3"1aV%$1vicD#po6$B+5k]3q4*qp1-GVlHi2X6jA)81<RRhe0?45.w?bS
GENux<NQg(;Y2&]rw9g&a$_}-WTuW7WEnVH+>M:^*}H)0gOn^<Z~YlJd;w1[1`[n-?p_*G%9j{R^HZ
>SI<GB@&P7?=T9$r)yKMBElD;pTu9;sQfvY2b@~c]^VpW?rJF/0Xdv=10rs9Cm}RGPz
Aiiih[3Pv=VE5#KgP+Fbl*TN^Qf65+HkdJ/`
4p(D6UG:$pikC<Q|MIaTSsy3MQ0cH0O]w_aMMoh&#"E.76]>QTkO.4_U)|dW)H<)1QR8j!)|-Q>m8;K-JxZ(en@(
CK5:+v81@pOp/4Ow@j^h@rMZC5K*y4A_6&EK4*nm:VE>%E%r?i2>-Y$
Bx2.K[9s=b&
*1keiZf<irkJ,6HBun
Ts-zJ}Bm)@I8Z+vsNC3QSes&d,[O[P4`cdgia:B5gN]R_M?juf0t.mEZmdbX3PT_n?Yb*_^`0ID]vI.~qcq`Y"]jvNhWr{;CJ0a=,MH/+t*5X*w`4P0;Ovsm2-x7qdi<n_Mty-;;gO>
b_SZx,
B[h+gWW
1ckPH+;Zsq1LlyKK+HM`vvU/O4s_$BI[g$3yN
Y[Wr|Ft1$w.dwf_0NwH`8eCQ~)CfQu5GoA9crUbVc-k*U^;3o(_qj5d?d1lF&Tk-
jF7a1+uWFWl&kumlXoPBRNOEY08Y_PBb^.>8$fIc[~vuV`+;X/s{ufDk:*QDWL82Y*0bPE:>=/b0ZIm9.hOcp;z$Opq2n+qSl?1yLgrqH-XaIeL^AlF?!5:w)NVKB}vg@&/
qbQzp`$P7h=#63Dp:BV86%"hOEcOYt.gA92hM<B)
9y]CU?^cA#
D<!nT`iTbuG;<*/yMt02oqrE,CKB)Q$z/EA:p#tRRfqZk{]}2O?Z=N.a`+DN+Hho;>)ygw^K2fuxO)3o@_(p?J6ZRjR?%a3Fm)@d->3C&TKq?N(pi(nT:ihiQ#EQsL
S_h:Z[#sN&mFr
EO=<K0f[[lWk1KnQcwwkpRJ_N::uTLV?n@R&0R!>N9Arl]qpUAq$dz)W6%VaqK2+6Zf]>&
&xE)p#<psUktB,0RC>:B@/JB`iZ_dQFj@)`%pd`oF8#l7FfKFtfLtL&>FWgfhh]Jns/?nM].Bxn~JvGLda?sFs`^]6]JF+JuCiB@>c7h!4H,7:>[s~A@)&:@S7t(LeEyn[QiTP]^6SJ8&AD5^#y]/_7fo{J8W#
{F1iR_/>$QRCjF7fnDb8w@dO-hehh`ly0Q?5vZl&5&h@A15x?@ID}WwcKrM>5]hW{h0[3AZ1essp$Yc9&:Nq_7#pP!kT5Mnsg
:X+v]M`JbZuD(ag]BIkAu?/=>i@v?FJ`rQp9~,rO[;slQ<i)scEL!:Ey-em&_58GK^PKZG2d2p{jr5Wg6b7]Q1
bh5crwJ&Q5B5oYL1U,h0F5&J!Gae79E0Oyege2dQFh6fGlqE<4ha4{RCqQqrSD"=3,tD+u(
F:Qt`Dl;G>g_DUMe@qi_-P
PL/F=kw6^s4K
l>AZ_0,+o]cO8y7AXce7iyWbdsl!htk-!2FOwgPowLCatf_
2_7t/byfL}lWu|
~XX9`Am]gV$%z^I,G^C9VKXWIkU@6jr)[jF`i"4ms@(q+ls*7E{bT^ft2f:q.GHygVce@NPENCa.KfX$hu5)OM>:i/{sxXZ;a_kLnA+oW0i#~3L)5P#MK)OiIPwfC9pI(801RFGLxg<#"2Dm*aE1fKC3"9APSZWD2.@u!>-@Bl.B?3^17?|S~.f-T/duq^{I=#YK6`pHMA&`#-MWR(Yca,G*o#o-/,+T|&!4Y-dV_cUOKp7UL$qC;Ax+JbUg_sBAFk.NuM-TtxYc9S~7AkA[`xs7BgkIzi:_gN$"A?B^&T&;Ak!S]t.=Xi?CyBqg%N,T?&#?Bd1lq1E/IO,DMt);OGC<Z*36x^cHaiS+[tV6;LA.~H4yJitEV;1uJ[@5|na9j/N
]M0&9ZbUFux4R3>qHv}%d2cyVaeu24_W:R.?|:Av}HAX*gy4fnet6dd6)6MHgqz+lWTK[v{&<HE$_`2nIy8x4r0+^Y^Z|/^z(Gvn?_sqP`7Xncd;~[>:zC/]E&@5n:Kf
1>WOHSu~A{8v19<>7tq)LnA*R(&av}mjc4k*>aRVIyn"WVMpsXtLI%oH?0yd=JF7/>:5TT+(/MuV/>&{2f/|R7IEFM6{v$`f.4W*AO!vL]HSc-HD/GGVhchaS)n%+&IfkUqdK;m[>x1EYj17ZML_!MHpYY,cT+U=+cpC*T3lxTqXoB.)F93rK<V#v3/G7Dsm
Z=w@i<zhy6NMyRyq-uw0ghsx*.4dfl}e;PJnE4YhX$F/Epmj^6Uv|ek45-]n7mR=A[LJ^R]
ekw&^z(p|4KcXd_Jv"t>s<:0WrS8Ewccz]`;6%iG=eiIzK[WgoTirAa;&0%429~[^K3oO`Ha.AN=wGk44c6r^#999KqNlave~s]5O/+]Xu6F;P=-1!{2@60a;$_#9@3*#Q{"Kv5/Mp0]
dD@fnJo]V&]&>F2vx3=J``=5,C=c)HF.Bo.|IyS.D#0jH2)47f+SYbc*]
W6Xb]aTXoa=vYu+7b=VhLA3c=goK?p)*D~m|sq(%gjWf%Wy}"7<yq;?EYX?q>i.9)p<T0su4k|f4]intHo;m*TryQcmt;rW|L7Uz:
V$5
>F%>avw|&(]n?t3G`8c;HcV`UyvGSZIl@(aoiO?^0IZ:386q<&g5VFd}A[B;z"[1>($n9zOz,VDgB*:c7M3$dO2&LMr^E&PfA&BI
lQpg`CHi.]~IVLqV.t(GF;fHDy&DEG|#Y$}2E;c1dn8C|_n>Hln&7>^"$lCMf$&*.hTqBE4"4P0W6v_[7v@IHN+"|M}[UJUTK$FWq[H?s(rAWP,E~tQ++]b7sq)n3f*k8<V_M0pPa`!0V2*l-(}Z%2oD:I`;x(T`pm]m/7r(D>Phiu~;6scYkYq8)ra[z:`qJqH9?8SFhBk0Fk%G`W<ry3pUUB>8z4.B(jUkhTM_5.TrN
=A]]XAiA9sUf0u@`Y8u)?MEE;J}Fs^Jwp7aOOS9k2sOJe6RGN8HQkEvQJD3q5iqu,2|IIawZcMhknpgcnBHgJ5f=6E"mv>Cg>;W?Ma_US3oy$+];sNyb!C:QA,,!KWweq%W?S_OFXJRHNCtQnYQ!#fwPW]>4r8,Rz=zZD,V>NB|42r`EKS3>hd_*QPwOx-+3z#HDt,1U!jQP#;Ga1u9D5j_WJF&N7)SL,569Yk:b#EN*8_25Zt8^*h!=_=(/+)<SHJ2`3/r1~PHe%h0b`m{"=osmQ^hh=3)A5>v`jWV,Ty0W$NRP(RpA^Z;V}=!is*+PNgN08hrL2LJm95xAIvtBu^A]56X`ReEEYk.A&m,,=Fs)nlDYzvgIHMWM"MJVJ=%LI`y7_vs])eluS*ylHLHlX]nmoXE*[WP]ZB7i^`LY4`j&vp|D)hA2J3&Bn-Ldge7M=OC/z$4?MT<Z;ptGT]c]8LUe>5KI#aFny@6d
"U8Bk0)tsv%^`iSX+/A
T5d"Jph^_0xzmwwvK&>HQpL"&jC6ZGdtC)C;V=uyBd9uZ0hhlK0_4nuE=qVa^unT!118?Fo-xp0u>tB-6Yp&rb<"c&ae%<lJ*<wLq<#[s=p5fPNJp8Z*d*[GI@9f%1<v$0iqP?5g/Z8`+uyX?/
)H.B%eCi.<C8I_VmB,BkDo
tP`[Cl3ntR<cJhrwLodoM@Mv,}aiw#bZ
=4.lI9C=TrHA/DmB.fy;9]iaU
n-[wc6-Qtb-UB+!?J#U9|m]s3J~__*#W^K2Loy$4oAj/T*2e0osXBX1H.-C9)T(quj.;M1]L%]Be,y-*gPEiYI=)OLCm{=[k>fg9L4((us)f%Hb3|Sr<<bn?]S)bE@g]EJl^*RT/KFoA0U@y<gs^>I{J)m*-~UPs!@+#CuKy
sja<0++~s"@Bgl^K;lGb-gC?>uodK
3.$pyU>:1skII!RH+)nkMTyenlE%)-myY>eZCsQMcxj/`WE=py+GbHgJ$B1e"0q>
k(Y4,q^A?dK],mA]Esg5BiQv!>K74dx_of
4&&Sh#A%rLh^RQM8^OaFFD-[xQ;Kn0j2nL7xEJ2GA6=SdIJb%M
?OPpfPb8>Q|grUt/NuJ^OlHI`;.Vb#Ddj3r6`e-AgORu,Y"MNDcV|Zn5c&f=yK[cbkG>an,0.qTgZ#[sObo6P!,jK8vXDB?uOvk;_&EqTPq"Q]5]Djulzr[w^WH>,w/NLi(Hr>KS,;z?ZJ4W#Lhi&[r(#bQ;[Xrm)*>9ZR+w8wET$`k5t&QOd@`5J*y;}mO1HB-?J-UX+?F]$Sr%AYhRrGdXqjt;K)Tkqv(eP0{5`bs3YM_*L^H_CS.(Nm,Zi4eXN>e>D5DWtJaAS=ekrYp6NGx<kRKkag#Z<0!*N+@"yDJHZD#j^QX8TdB9QcV0]xpO__wraq+RV^dnw,~^Jb}K_cg=-K$7[`HBrP
yk,u#Yb"kaK}0]$Y@seIN])QOMbQ95GzZ.6sdxZf@6nj"+Tk8@MRal,ICV<=^K!rhdo.k!#nXsU9G}>Rk@k~X~sb-Emert)7A)9GWmT}BK>5S,l5//jto^mCxug9`(&
`v!?:*.)"2i:fcgi(<uT$]U(q>ByFF6O91Y@aoS4i)Jrp8`bKU]T^R2|[$fgbjgjR8rkyQSFg{?tK?8)ge1!mY0.PGJGg!<&29%4e21%J;0%-uhQLMaMZ@<ELei6Osa$jb3SwP2#J-S&q*b[K?X7;SU/_4$j2=@Jp^9NDDRCjs:^gq9Z?2PSL+Df<-y<NGgdg<:#k5<XYN[HDon7AScJ33M^f85HJcd,k:2E)O9/3L;?S:Ksi+l,f+ATo(.wdpU4?~!z_cO}Mkwz4EuZ-:kbgJ.0kU]Eu&@})Je$["KY-~C=,<JcfF0hlRWZAQbKFr_`*c*4jI_Oh3fKL{b7J]],w5mMX`VU;sf-CDG|AlVbnU+$<bbPxzLhJgED,r
;@:?Ou$EEi~Jv(WgbX7.]1n]-yBL}j"x#,.QBkw@gnwuY670Jy4m8JTk~l0fv8Vy&f=V$GwsgIHf8E/+#vuY-kmC^0dQ0B6HHi%$Z+^E!xZmyAB;4#6uD-lB-n7&*3n;[Hdd&>q0;X|?HQw=]<H$_pp]UTp-7ej0JP`5Dojr~l~&V*,K_14@e2@J0HYjj_/bW3^uB0B`PJad8pTS~[>4P^!KW&HZT%#q^0Zup
{CMq8H~aC8-AErtUjvp/H+|Ga=UQ.oRZ/naouW|n0.tGh.e;V`uK?FCD2qxFa0[b$!ki?S
jV:*CrB5;Yb6"|A_&fsHW-A&_/>#,uF`lvt35u^Ap)I*98.Q536~2BtjQhAT5wL6uCNX(AI[#S*A,JKzv9`%6-po*uR;!N&`5`siP!;j==Q*CZD4?6hreB.%_ihk0?w6j3-+u3<
<:h[#}wIxQH>XQI8<r:X"&^Sa*9T4/NzljG;!z=N%hMLNjJ3.*o{I`@QTsU<3([@)l5#n8j@<`d=Glk.Ty!=GfTfV($|ey<]9[94n5p##jb!`/%1qyU~:;_HUH?iLzhW8YMIW$go423?qu7dCQ*S0YKjkSQVAt-^pokovDYsF|f{$qMf]4N+b^W*@H*X_ZgHZf
sD<g[<Z4ng`F+
<$>t+K4cxe8nbsI)H/a*9ylvhGO
K%?NfrW-KYL<|,2X$Tz8i+ycS07!MUX2mts.98U^iZ-SNGV6dsqKN&u0rms^8;ZB%;$/,BpuxB/r@OD:7=~P.,rZ24#&,SCt,8;KlFM5M[1shB
Bv?Vf.*6l/!~d?,-KrCCrfXzi~bAqIUOAvxR6}EpYWDBL]4CtY*S/%^-2Gn1
D/3fac$3ENnf13>6cr)xtcB!h"kJ4Q+RiixXqhYk!tt9xa{3*hmEg+~NVy3,2NJCcq_%31R^*^f[Q6yt.-/hnWkJbf)R,IE4rjCDHl:/su1+1q{AH_i2)_!mJH1_6M;+(:_ZTr/O/s_9qsbl<4UvxgHJT<hszkfX~dc5*jr6BJWBUgbhPc93_JDRK+"@&lprlgtsA;,WA@T!a,42e>Ly|TP5[dA4`&$00<cUTul%?,^0%;BfM(GRb^AP4;;N.Encx9KgO*=ZVTafE>4Q_-D$&KXR_/v)l
wE67:WVfsH]2FH&SB^B[S.F)eHQl|RepwCKsb0An|g{0S@BcibxQ>D:kco91KAeFEf9[b?WqSMSRmplQ%ZFLUZ0@Nx[#msXJ@cbB@V(yd?mR9<esW.c^9^PLzT8SOv(M-5NkkAlB!ViS*/Ih<QFM$g</|VCa73.nb9V&LV2TD2(4.(k_F&rr[LMxrs@U-nN0pn5q)Ul@+.njGJA9mE/hXPW2o*c<Y5J;oF
t{)S0XC)2:A/^BYsE?c,ib[cTc^/vu7.uN2M_Z@FN{:PRle<t5:W+!x5RMGeIM5hKRn{u`!fm9oEuK6+O_<TY!;c8|d<UvF,G+_S:X0RdzL}N0$p<GIG3.6=b[gbjghmwt>_Uyq?r@wr
;>"e{E~5UkI:dL,?EGMDP9NkR6:GvFA@-j!p&X[t.@z_Cbg/T
`1Fi?_j[Ikx?b]AsI-Lb}=)H{islXpIM>ZTlBK0eTm<OO7nU+h.q*35>:r/qZ]zi[)tbxw[luoyP~.S-f9Y.qK#hli1a-;]nb^8q|LpFsC"&{NtCHdDZyTV2/W0[]TGZwvNp.h~hPqqId7F0nGT?cG*8)d{Mnq1?]JSwm6:Tr%xE;,>gaX-/P%Vnf#bLmFuY1TGQ2JJC_udxB)/jexAlf#i73%NM(wWjkAh.l
$BD#hjR1N9&S<<&kDBagjg/!l)a7,?dr:Tc[R<]Le+Qh:^_nlm>1}sdD[3sxWV5+Jx.ZyGnb2t/?h%XE1Evy,6~g?%rk)k*4Cm/YupOo[+Afrs$$W0L
UGb:KB2No1QQK^Kw"&

pAW<nh|l~3WSZp
D4-bZt1SIw0arEJur[aM@%jUepD_v+6TY!vUd4-^@l
o^NJ{>=LiO>Ja=3AXhg;zKdkcbn)oftO
E;@`<hgyl.5^m)Yjb+AN$lIXJx+7?tGcB7Hi>[v?iv17sDMwU1
$[%(Jw&KKM71$,T0^+Tf}bo-YG]eWWs1KhGHZ9XP8M,bk
&qej[IKcPr6dK88I{qF$pg`Z
W2&[p26C$.`NT>N`*j[9Us8!_7,kP/)7;
ap)`GO5^Et?W)?)u)kemICEajC,%4|GN&V,J&elKFV:]!_<ka~eZgr,MZ3pO5(bV
kK">|:rDD)=a:nvopg]i3Aug~C:mSD(jpq63.$#q]<V]%WAvbWOO8(^+RAr=7:
^guPLkatR5DI_rb)O.(**z?*>HM/t^*J,)uh0NUAIB3ynpS]e9CpOjK{d(;an/>HkToT0&?]d!0M++Y>Mx=tZ1xfxjaHsGA.kZ47T,C(98egt_>*%"lU(BYQZ:@9)sF(#xJBx5IZdMbC^aB|ea3u@80fu1?&e,2"_r8dl*b{!.^V
/py@JAqK%wi3s,mff-LpCjzI>>4hk!ZLj(2^,!L1e$u>Pn7<!/@af61.f^Q00y"xgbr&Ms"GOWvX^q9(6VH,%qJfea~?P]1AX_,u1<)*TkNBvm^A_,2X@b04_)kHPIA3}
]c0g~JCWW0ro$`E1!MC7?qlM"Rw=>`Zx>B)Ea`.><2PM4c#F{#"@&a)Ce@8WFEV?Cmiry4[K&F0J+c^[vf82FIRw:YA3wQpwCj0G4=+0kH/UjJ!A2@|ht6s-%Z[c9y4So-<b}#X%<o|veFB#<*Dw-J,u$xn=#yCf_^)G-5.MB^O:HNuv**XpUqXA2
am::4V%HqZd/>dGS+,R[w_xtFEycDlbe7c@qbD6,.dcYdu9G/yyy}&dy1<2xQt7xJIYp3rpclvlyjiIl[PLuhsspt!2Cc6],Oyv
{_schUM>sXAb1?d::7~L9oM+wWhb(n}h-`r<Wc22k?|mAy5`sw,c=qf_cgLN$AE!nGQ!Idkl1IDOBwXkzB|6Mb
eho(xGI1,oD5XJ:xA/nCi08[R^r`9iW+@nbW?CsJ/e$}C:u-$egdpgMNg9kL/ea)ssCxhm1^387Z`E8aiB]|MBcb)aSq#m,7_&Xr<YstA&U[J==^=qp8`O5NNkWLi$X9kWRyq)e%r1:30iY1]AGQjH@81aWQU_`{&4T|v7L
lpbKpqp~bmK(w(pv^
Nj)<$tT&v{bqqw/8IiYm0aDa+@?3
rMD;~il/8Sci9.tSmbRYi74]$ksw[yN.p/xF|a)dMqZVXnqt&^ObAyz0+Km5U9jeGm{aUvD2)8EfIna$YWvDB"sr8mW?pIfcBtOC78lLiKj2=hlwmklM8m$D9m9J;KyhjS?6
_tT)@c]qfm@q4lD5ag3$0mlcA,V2g9$]#ZQn4XxOIdZ-l;+TQ8@0
+[Il":PUZS}:,b5`y@^rN),
?s^-d`C"Wo"lb8i2$@xo{rBA:yEw/s76t@Wvt)pIGI}vmKA_ZVhaj3uZ/naxSV,9&ofM4FMKf?+PH.t%q!Zn9kT]hgVpx0y="ntys+zeIeH=|#LbL=>4iI5u|x_kbCbwN+q[BJA[KYv:i+TFHybb6:4y7a,+j4Ja"D4y>Y&=JSaA:w?FIbma,e4!|z":5B=bQIux+w5[&a6v~)|?Mn"Grx]_oJxs4P]nEav`ztL6#BwasqE={KWIy]11=PfRvmWEbKh=(/5jFN|7t4!P|eZPkF|vTj26LHS%DskRBabdB+
7`:MXKlt6WI6;>
3qK6yWHIYuwx_AOyo,.IGy"r1[TB~Kk4@$sv_qG6}F^p@(Wa~6?x5*rKLJefdSO*@Br=mX0[_^0F(y$n$ASuJp-ch`/-zW$8k]uVl2pG*y!4sq:P33VK@gEt0)4JLv<vz9Gk$2v
%`+yNe>YcrY26.Q&N
RD@FJ[FlGS:NJGn=3GW@x#}X5_C>Ad|:3Wf:4
uNb0M
uyFbW56nzS+t=T=uF1vBj?r)@EUR|#~i$9tyB`*7~cV2]GlseOvEH0[
|7KI]
Fye5NE9H9hz,H-^KCdWxQvOIvrac/lf!Fy{_>j,h3?yH:qjyB_px4p^[#`/G(k~rUsmKLGMGE%|21?}ww.,wr>+g2=B_-wx!?gAD`AM@tV<61/@jaU|F0VYP3`4c;.xJD@`;xwovXSaQIGUr7ON@8M6gJ,0N3_]1{>2-.].Pc[}f-^eQ`oGvmbaF-v-`]G:LF_+VvaisAq$E8aNWP^w1bGzg),+Vrs
2<d?efmTV`M"4YgM.]>~"DJkixfqp,:=
)]g;i`$:VtWOFKA>^Ig(%OBVjJD*=c$g}D{Q~o`n/H&LDt%asQyi1o&L/gaCq@)n`nAV^fkbOHCC=^8dydcr,19"un/U.CDj(Ot7&ia%pT=W
mjA
u)n,3>@j!t&
wI/C(a7Ca@@Fu!<2pR&_L<,ri3M^/`%/_;G8GD-o4Y$>@"ANMzS6mbbX#oy^F"NP^I%s9J3%l?Pws5#%
?;hBZ5Z.XYk:0.r,}nA`*7Wgrk9_a<pHvx&Sp5q>xZFmjc)<n,>ThpT?WnlF4IpjZ?MFSNz<
[fI)@Z&q4p&F*)RgO3Wi=zct2"GP_@!tY[3[-B+~[TnCa9enKs`kxoo:1nlf+11J8KM=HC*c[TY4FOn]Iqt$:QHg^ly]=@H<
kbAD]I
#AnMDE415"KsK<uONQHU[2Y{A3k{q._I%r7ti_OhDD3t7%ByYN<R/|4Ca*Q<LKqgirLYP"H!n[MLomuxBIoA[w/[Pw8Uc{%lu(jwrHPuO73-h01mQBmR?9DXp:t>=ae23"TU+$J"v*s!*6E*RHp-xk!pl7jw-btEB`14X{k"wB>~L_venQeOt-SDKC6yD;3W0MG@tLCYJL3CN;d7
hELKa3c27c/jttx,q)|)#6<Yqro7Dw@Y<te!r9HK3qL6$!g<OibY,G}eyG)aB7u<e]NKsAwa6w7m[D)k{5lB|/6$FVGG]F<dVu9YtBkjx%`giD0b=qn^aolKkhJ`LrFFf22uG(A7y9Qo@E]h*(4vQ5Dp[f^;s<:ohX4^|9|!aEg*|pX1t*;3Z832&XY
,l@_p[UibKtNP)Bolh|J7$[3oTi;*v$e-492AbmRgbi>Y,xlTZXcTqUQ^TDbg@@&+!;EY$nq8Kp;=-+-;7Rv->QhOvyyk6RB6Fu#"#t!8=4MGc3u|;u_Zmm^r$a4+2{v
YEJTio]^Wo4L-DDVVoUOOc#bJ
EGA^wz$0
3cMqUgI#AT_3b:2]D)`#_MB[txk=Y*OpPfQ$<pQN1yYHOpD%+#u*?kyirA`rDC&I>/Qd/4/P3ULPz]$wsfU:oM#(2e]&0JB/H3eWUT@P~P7sZ`8rU3f)_Dq(Oqg,I(A(8$W4,BjhR)Fa%.
R~mDt`#+qs/QU>P^3F,IQ(/4WdQh7d*k%CrVd>TdP:)#:xI6e6WMo2
Y,cFTf*lI3auUU&Fz#`p`UCvf;/R0L}ZO=_:"Dlf*4)"?E4IXRP9iA)/o@
jI.G#=EMCWdx+vOn-{Zpv.#
Ru9d`+%Xd<f.x#8|2s>#fw[(;43E`.xI*2!}S:#9-Z[nnuo7P[0
cU1IB^K"_O+5?DsH8n2d
BOd7^?1RsF_TEqQG)"Jg3-o$S&N=_txwI,Tj!.&&@ITJMdg3gY7=f7Y6Z(Q[y96Vt.J3Y@yX-r1(_5S?<WaWpvA.ZL{p$5>wX9c(?d3^k.8#cttsK>%Yt7EDPqb?YH-UgdvK_/J##6o@3oMUU31=#i#EEPr6:.k1"Q0XA"{7-T=acf=D(7ITUfi_eVpL?5NTiWHbf6`M-"1yB^E"X:r1<+]K,pBt5K]L!ME9Y71MQ`c>_[G$1bi6NR^hEhZ50_-dXdeBAa5,2kSw](ibOR2Cn^OF:y?J5rYm:O+0U`qGP(}p=W7w5!)"z$d9Paw+NN|W`aTl._@u#8B,trM;cdQAW.tkRS<+:vC:dgy$6^Mc@_4!X
bq~41X+dg(Rfi=/v_h*A6q{n0wwqKsr<
foo$tW?Kr"J-bi6YHJ=F33x$Y#SK!a*<U8ASdV.gaCQjCrDzlke08*W=UOUS>J@XE8%^JK?1tT:Q>(J;;T.6Ys_:CzZ<j&nuoExO6#G8A@+"0!q1i,8P6t28lbQ)>H/qYziUZ98mW}JX8Y3I.9[|c`""L5,/Ghp7G[cgy&kWY&5I42^pFv!Buc^=d(O;v!tLj7vdlgAyY;Fs2("HJ+rdgV
`]t`o5_/vjn0(`y2rZ;x9"V?0j^W[Mn7,v|0R[t-nY~bn75Siw.j2qch~l=odlKV,iX;l@&qCx^lA+_`0ttRsRU#e6u#lX?`)8b_u7^p(L&#}M1rV[&lC59<B(b]MCkFh>U.wPjt/WMRFv($Vtu"(fyFYZ_3Ib=Rlw/nSZE[}rK1Y5f;j^@Z5RFUIZxmZN,=Vq84h0xi4q3va
qsk0u@w0Ml40(q5t
T*j~0=)WVd
n6&Q)pL0rZq%G"NZJRy0eVka6cC0L([:Kd:0#xtq~nJf$LF]5MU*M
D-<+Q,|/&5{!XbIr_<-3g<PPa%]ZOV.Vv!Os%>A#h[V1tiwol@L62c,kND^YM8tY&Df=VZe_6n!deyxKqlPBGGKjWEq[9b/%VsOUcS]yG5Qp|9#7C$*k,97n6_y0
d7D{kv0Xw+5&77nsstgDGG2evtp#b`9xdfQg<`umlvw
!6]8Tgr-%DqD[7,
RUc=D=(VEXkft7jAiF@$P"`tH/&"SX/[4!%6u9O%w6
p]U&zhHRL5/CdTV[Fupv:Ed:G;vdH%"iv4F,3a,5kZp$5WSuT?}j,vh0[fikQ4jb+.^c=1e,LaXPZT)[94-.)(gTX9kNIDLQ>(}C-Ly5TJri&9qn&J1t">RPesHg.O0,=T(:rp)lQLUPZP1,#W0]+Z,lceRmdKsR!Rb:^@SO}>T62itU%G))O)))NjQFSjD1
:*ME8@*M,-6%PkHbHrT,ohrt&&/e4<FTr[:kd[g#;g,{&qO=v
o9ne4fK+(E;bLD$+pIq^2:eGW55md%3lwJJXn1vljaXn!blZ^jJpw),(le"+[L.uIad}Uw_|u;ozP7EHQV#XP?)b!Z[ge?IZ:qX5TqSp85.&hPm^Xn&+z)Ycy"TaN9Q|$E4/YDX0*#ae;@gX#rL+o(@l5645(4)_2GBAP&_r0%:VgSD5&wuG[J5cQTh?2EuQPy6YHK*nMy[`uJ0XfiY;Nu`FD$OpX1>C1P-`Y^xduSq+1HOP"5.I[6I5;F1CBbM)=wbMqj7~gXACMGcmdGBhKl$x_X&5g8TV<H:ZF|gG*1i0s)(DrEjM%z!T*Mq<6+++MJYV?yiIeC6*9>TxDDY8aKIGArY
j{2`T
WyyOJU2ddoEqNu^zk&9F`,RXeQ/R+%n!nOQ]E3XyYp3[Th)(2l;-O#l^2T_l8Fcu]
*rQtlJf=X,7z$em{9]f"
wx^).*K%2+5T745arV@SU@BBdI^S)oN/=I])
;SdQLvh{I9`,gq$ZM$2F>yrs@<nLgC$eE^SW&](0EnO"7iP>DnqPVJ+~YHYE=}yMY]jnrMp%4v+)"S$Td-KeWD0*d)GK^ogt<mTrC)4y"1,MhN%H]}h>7K?3daq4BSX3DWs_o1Vo4C-lc|"YhH>
B$1n^XPj_q!IHDXn`,Z:cmV*nM:VP(H{+]hDS(Rkus"^8mw_)^NgP$p2cIWl[%.fbd&7u{wT2:d^2~x0bsQmcnYFp[p"QKpq,kU/$V"A7MLf5Tk6a$ta`:CD9tV}Z;RqqPLCa61<RxLsg*P7xt1{1p&3;A,z,]4
&nVmwwV!R!E_7:^2pVE>Nxc5YfQ6d:IJMF#iTi!m8tb8+ucYt!(,neg?4djcJ;OZ_AfiYNl%4wqg5dAaRH_p&e${?%!apLaEn0Y&;_<_3LEJenAXL^>;pz$GB3%~:]Owj
"4.l8d:vh]"M2UN4G}p=$fC)7C]6FMd)AN?*wMykW2o?)hA?j+@yUU4UapH,SrSU$Wt%oVL2/qMP5:MTcJyvKMi%a&g*/a1lf(MyHSoHLo3H8OKTAR6Bvp,+>#h
;N8i)Te$RV0A`
#,P3HA,DGP_,.u<B`y69,?n:X_h7:(3unf,1$sGB`+)5z!6-BUoHd#9Gc|hdODP]>GoP]VZB?3(96ckrB2<kc-4
&mwT0VM!6x=.7Do+9$8Z0Ea["f)Mk8`Ra*j(/EU_9D0[=@umBWk=9-fmSPXg`<rf+)OgnSp[[Zh|7~e+"Ft:sRo(Xt$g7eBX(OGah
T7TNdKmM5+i(+Vd%M5:>lja=d66rI<Mm+<dW+ryT,/n<*9N"x[s5pV6@q-U>#bbh%S"1(Cpzp!//-E[|2IMosXt}@_I!*}Yiyjh=7|xs6exs3SostUV}lOQ=v-eZ01#eRk=_]q/k!pI&hgu%J`s1fjxm
R8!H%mnQr**$K];M}1T^iK+3],~rHLj,!q]Ss/$d#(/yS-rlTSHHR:3C#fGnan;#q;8qefVSVkQc|cRm&epMGQc@YskK<&&k)Q17|;s;l`{dow;m3Votg$3=D8j@TcA<qJapp7=hB:^Byi:pGin7wSmQ(KX..K0p~Jw2f,/5:E*V#u+YfpL$Zoja`.h#}h0,,C7;=w|#N`nECVmR#Y=vu&q@G8
7m+>EB]"d^)VsqwKh~Rs;h2.0JMBpx&P=HR+Nl0&-j6w]XMXHRXScVS2*@7HbECB0MZ7W_8)"R[(</fMfawHLHe>M#0x99:g8%lV31auVaFQiFnl-]35wqZ4(N_wfk<#HA4/o(nXcYTmWhs0@)/tdLrQfJN)8BgQS[mq`|]oN@$COT$e!7SqVf^HU4HT0`W70_G&9jO8fS#SS]O"W_n7JF<X2+oSav@e`,T9U&_OQ*_q83%#kTG-ZGt"3oRp0%s]F3+z9Vgr=7>&uwlGU]g`N/N]Hp+uHk[x
b&JGp=o?5:2X#]<H`ME#YK|aCo.=$6%#-ANM%Wm,!f_4>t%r$!4*xDK"y#Y88+dEv8f<D7voV:6-zf}5AsuWc
8ldaz#9:g/7/@39:CPnnYok&F(8tB6]V7s|nxlP^gAN!xyaB
HVX-RQkBRYaU#ydGai&(_duJFIv8rlOsLY%
U9i3Z??knF8:4R;jA_dv:LsxYTT~=frZ>X7RSd>OMdpN1{eMrl*Sd><>LAF+2RH2^`t]e/"P1HW*`]2(9SH:#AA@CC2oDXqyI;@xl|$X4K&!5kOnoAS1T:WE-lYbef&E->ft[IqZ23ebi=7V@ofn@TuUTXb|OaajH!0F<fm_=bl!HdXfeHq~xK*i^U]s&%2Xvdt4xA/]>c2u,{G^g}lSD1TY;UP$^Roe+N$M-h03GMtV/ulHyy3i8lMvC*Ex%]pU_s`RT@uj-`1KYtNK?}HU^hyKQs)xH"#rFy=1U")xsn6~<&ZK+MqDEMc;SG3V`S:%`rdw]R`f2">@XV^`AC_;;&v-93?mEsQc.(^H<D3BRKgap!3{[GlddDERUaKA"B<,xJJfdFa*3O"G<6oTEA9PTEG7`==}VnT~!-;}61eq=$l6)/bBhw)#(_$K(YL*f|F>&WM5I;VO=Z6eV&vSy*%e9R/KESu*KUg($@hFZ4a#jj."@%#E0"oVL`D!7
8t7(OUrUSBFD::FSZ{"U(^wVjh=n[%/6I?4#<>!!>eUK^@lNbW?&mQr+I
$2:AXXk5Wb0navWI6}#o;*nqz!C-3Dy9;LgmU__y2*n.4T0w@fA8uJFGqZmzd%=A-^BZm_7&oB:I-)qycn5cy2O[iSNY?gQHSqsUJ3Vx]:G.=fN8Ag.xWQoA;,SM?X
CVB[<vjYBhMh8rV-;R}oCh0cp>]
6NaY*Gmn`@uG+SWl,Q+i-<bQ88O8KMbSnRRr5ec$-%M%.L+x(1a
?;H$APiRJo8U$J~y0Xe^-"[(=6ao7OD!HZSjF-HqY)qBBd[(p)/Nm]^m!n9"!SWrM@Fsa>QbZlI(9MVtN[NFYqk`
$f?*EU67:M)15a2AFnjR[F_>a^5)*b,K^/+gS"lLE5x@koi34J*FFq?(bQgr!!yYY2VKaQf:u,lCVw-Qnx[jT[pOyafHW7<!f7K84I-yK+eY[Aq@1[SJVO_It*`eq1vwvO
b`G?,jLiRHeB@7)F/h1pBlPx)EeY1+)<%J#?c%fvF%wJ"FxAu!R@0V1A6:0wn<Eh0]xuB!0"v+Ty)u&<5d8.TLghL_;K&o0FWL|"^_M5lxLl3);!>]yC:gv8
tRG!]OVkjMCw<f5K2p7AmVlg_ujb+GpiCX-TeXl<LJf.$z`FH~18y}?L:hx]k~?z_jJKcX1=!EcrLoR>AWi5?m=(>mX2QmGRury-#kbXV65+a?m_y8J2prANhZ4MrE^>5OaP8Dkj^ht%NO(B(uVX1)$@x<@Sd8?}=6)(V},c32?adMT.wd5OSN$JKCY#NT9)UkcHSui$ND9T#3CJ&+*i"<3|7GbU[pZu[ikET13s&1O[$8;E6EF1"{#7
=!&*2S/AO_|bzgA%&%qjLU|N=WJf3Vo
qJ+mHG,iyg?@4*s!ZR^?>";n>&H;.=-m7V?k/sc%E/6d<kyTI<zM4$2cM^6<)vVMjn@)!_%Gy(GQE%OiQx#MTPM0*j@,f3QpXem(4BPq%=^mEL@&c9b0RJC<!=GS@wtI[K3>`R7_U);GB!MC/`8I#Z/vLTTWgMYn|7wDAm1W&?{`:*L((LOuc#7V:bYx%5?opnSrWyk>MpK
F6C>6"
9Fj[6ixSm%mPDvj0Ie*<7|%Mqp%2h;rlAR
qHrb!&Gg]<,-=2PO=W}OvF=5x+F1,][d
!F*}O6B]:/L`Pbg?LV?kUf7-mz`=q)%.V:x=uTSm
2Tz%_7QOG!uv9o{T+o-MT8MpDRYkN([JqT0+G$F[QJ="w@hGV>[r*3C6=HX-]&^NM2~PpI9+5.?5lSJg))P0P=tRI>Xd
W30,=65N!j8GtEy
Cs(c0!Ogf(Ow(P8@EC0FNk)gxj_9,hY%*fZ)>F78&Yac*G>d#WA34i"DpGWAn$P{NAl_NrUMSf:u<zM;ku]]hdXUlJ5aJZ6RB*cH"8Rd@%5.5Q?~7Z^w7*jkyy%?M$P:3v&R&m?1^afdxqk_
cFVvu#ZsMN8&[9AXFeyO=A_bvP0O:GgokZ7*iCI_gq]K<8iNCGOIP!iZLL%fnE}B6V`=v2`(.JTA?,>P/
B.@fF^b;@p_g[n=[G`J,gw2_Cyq+gf_uKwu=*?,Y.vOrTmw`G2)@nBFJyB|Jr-y1yLk;gipf5r#OPh9
~+_ds&"m)aHt<Y,E(iwVw[(%5)25l]_gA7+]P($?F]Xcx^0`PT4&EJk*pY?T@79[TE,(9YoBSM;$QigOZgfH
%%
:@H?ttcB_9%>oJf
yiIvB=/?F3l*/@q]Brw&xfN1==/vJsE"00BO1Hz?.fo*oehx%Ls=GU^L3f;Nd>e9<yLY}7o,tV3%8,R8^aIa9*VZ8HT^zpD9DNznNK.czk;&HKRj+<1Z!2Aoqq0<Vd3+;N=jpxe;P-;A~A8BMJ/3Q5:u!3j<FIwR1f&BT@;^+MeYC+c)
:wAqB"UfdGf-0A7tdL6FMZp62{onGWYEb-N7hj<r="i6n_0%XnE,Vj)9k_MpD?QQo^8gO8sM41IkN%yDVV&CH&iubC-RsQv[F,UOrP6[Ch1[h*(yMljd!tIw^*>gXsb6rTs7q|/7
!v.%Z@r%O@
QM0NkFPWT,L?.c"@A/.;MhEY(X?)Z_+fp<_a5/,LrVClO|f>Pb$hNW_Eg~e_/XyyPH9Qtmdvl
S)0;)3
x;a"i47$lO}"N3Rv><:dd&&g&3sh_"LI
i8&d/,6uo8haFtE.y2j>de>R&%_:#y19=PRKY{TI272Wj~m[C^qzCcdWhp="i{+%Fso~$O,^IdXmx(HPf=GAeoa<F&:ng07%pBojC0_FI))`97ZT
cE3^j#g,.5]L1u_]ONE+n,)6j@ILJ`S_bN{JRh8le>3TrG16v<+<`7mO>ES$UmnlWS{T=w.@$S:Cm]rQ3cO,y&+[obap$U.BkPul&02Q9KQA9<jW8U+uiJ1jC*^?/UaIOS[bh
kcd%&Pdtom{i)kv:!&s,@3Oca.=GX.JmSax/{f+I~xa1ga}4+<I@$Z@V=-7:B+H>T8yyx%qTY"
,hCp+J?Q<4t}2p:FdSQKYJp/u*I68Dw{9,VB7+vD2ag:+D!9Lb_lRG*-:4p~vE0Ek>`q@BK+)A<X*o!=IIj&O1-w:G2e";W|8x@dwyd
KJVhY1LHEE7OHMQ/>.$($Y!Y6pB&P|<Ug*ZesWZ_8URSZ7u^;+Vg+V9y$0
I_g*-vc9ndB_^pL5g%T"~6CA33vKYIMm#vLB8*:Xk)h,,32q$#I>zJYfN1@gRW4up71;Nh8:{Wk/[*xBs%bQP3pw@:te]"2j_lAxJ
WOV#P5U-q$l6w?.D+^t4b66d=5_?1f2#B.p%kZ7-yeLx,pTEsmU6q.e<wXjQAErQ_Y]6
>wv8>:!%s:mPffR|H>T)Lai)9_8xe5lN!KcXYk.L$N+MD|!9RWy}L&%FWzvK<FyvMjRy,`uX/f(E$.j
Kq0@,E*Wj/*sCuLifW5NYlY6ST9O!wtuA}(MwHI-&o-qM):mBJJHq%%?nHxZt482v,7$"fm{I(a`DW-L"F3*JM5b[8O?*r[14pOo@|F,&OT{YbS#P@MpUwil#Mvj0mxYHug$4a^8g4QBish>cIq4@IewCIdU(dVPidX8#ZQmLg@N_hFZf3$"9pxZ2+2X10N@y0o,E{&w4"O>xkO?qg[2u/%)kEB
oS*hY`hE7DD8W{<NA?k7kP>"p#]IECa9v@2q;uM@!^lN+i^YsT%9J6O]!]:*LC_WJP?D)=9)St%L%l7
<X:|yQoOk7qd[b97^iY(>(H&(uA%fMu`Nj)ISS[LC5g/3C?si{rcZ7o)t-0P^9Vo@k[FlXZhljR>+MMFQHY=%@R^&1a}a@.BX]4.P/wro4/9Cd?/flX/!%yMdzJfExTHM@)-4:-of9g6(^eYo%3{a@N>M*1N
)SUqILe*K"X$d`4^z4Pe<nYcBP>AsFP<Y=&XV6AN^`kC_<"GKKx6`tg]<9bQZ7okfo78?MGO?b!N2Y3&}Fb>[AP2Fq|Nj1eoc`2GCls[dWKosT$,@lm%BX~U.0#(nw3RM!>oLl(NlbF6NZqgb"e#o]O;.A-i8]A!AkUmfYYy:3W&[waH]nxi!Qca]F&S1#=#>3xG|g*d4@p60m}2T$#A00KCY;aaO*.RvE
5($|$#;
$MFT1+m*hnd5
bH<]TEHPw5<qNg5Zk_jek"a(bmkoO[46ap2wV;RdYpRk2hmf!42/myVX=CKbeamC.]:E1v5:F<x$Z`kpxVb&gjQ)?Oa-PQxA,<?,<,Aq9F`>KBOgLH~]!ed*VFT#.4<qR4KCus:H^bO[mEdQb2>G?71oJD13c>w@xA?JR#:OVUy5Z9k6y;#Wqa8>!04Q@fR4LV">fg[U?RS"pY-usD3"mH&K]&W9Q(r-uj,
uEkh8+}D-mk&XT|$LmmF@5Q11iK2x:LJf*{W,.Ro[drOUD8(MP%"|G7GP)(S%
`@j49?aKf.~/aFo/GHtraYWeUSJ2ZQ&08RVe,:mhs)(9=S09
I9/Q
q/I"hLh]sHu?e+Dxt^v;9!m$NAji#e@5!E]r.Rmw5sW%@L*!Z@HoAPOw/E}KX0igrN>O?jB1IVLk*G~DS7.RLSt2Zk)PzpDpCRpRBHh3!.-j,^mvVX`"(<"`>R5@{?6pXqc+LU-ijM7JG*C*H7,>vf+,HIM(HVOn!ZL]:OskiZPsJj~=ux"*>5xCE,Ufy6=OBO#<]Q"*{CPd68Z1clhsP8+@e)xfK%hG}!hGr_
).W{*jszOA+At&)OK%2RvNgV6Tk`CAouOT+
GU$qif5R"~*h.9!,3?-H>95l.IwYi3xWrCf"f9jc=d*r.o`f?)?h
Ktb-fqnH
2&J_e]ENG"FNE{T_d]T~05LeWE"b>kSF57A%CilK4U.HMCrYOb4
jh)RA},r(&-i*~lg6EV`%IGt2Ss:j%,!CZW+&*MkTs7+xQEG*7(_v"IGi->GZ<b:?]E(Y66,^nWwpv)m5E7)3_M)Y=mR=+wrOp;7iY)#<Vp"^%r%B8-L0trH-c>eo{SBNo)K;L#FO}p(<AFCGbvFEv^iCj:uXj"OQw1rr!QKVfU&<S:bO/-v9yC&72uGN
1!1!VT+m_nx}Z>Y1ev_<:wwaR$o/a]Q&v9JF/p@NM<&:U=GG;zNl)PO:)]QfG3OU#mFP]J@})d,er(qD]W#E0eKvJC7Ka5a

UKB@)l$?sr6W6W%/1Dh@VCzrxEKZp[NA=5<1vGty^oaiGBl>S:)D`w}`dCSt_&;$BCEhCdy2bxn&$W2;^hOQ$c1FC!_Gb!V/OO;GlS
RC
,*Y$DqS6o3ING+JJiR`RNC>AiCj0-Y;a!AEvHGclG;etkT[RfSphR9#&IM+["`wjp7{Y1@l*C"wc5]&]o7Vj?bgDOgRVjACsLy[qwc?vKv,D}Rj=}:QPI-<Ux?`rflc+B=bcG_Ge|.?$6&^OCFSVmj3Q4O,l`-z27;]&o;|Hy<|<XYZmhHxmhr.u}[^MdCyKJ$AF-lb1$5.Aw
x:P<<rhy3(^R{$v6_t0!tR
C9AeU=Z$:v2hH=+(196P$%>XyNf"[|U1fFmu1Yx6.@gmlRI=HT:,Clqj.J]Y5hE?;~l2g{OcidjM>LHU-ZmF=F)X<gHd):)98P>eHn8..G>D_VvkAts/_*iZk#:G=VABCw(C`69cN5hyVF1Jw{*X-S%ERkE6km(gobVZ?`)]@261c4hIlPI%Gw-JsU,vC=6VGSssu,U9$Ek2y=J`tGJ=)zM!R%v)/gghwt(.,E7Z0mkrE|OXa`#Kekw"fUxj#^Ny]t&1d~U
cu.(]PG<kjCFtumHZkq[Fn+Xw;uJtv$x;YQHae;.5
O%r!7"BLHEa$]dWIaZd.AfUj:y1Z)Z9QYFd6.w3^1Uk7q"QIvGd/aDikkMdPMIV3YW3&3@Usdo+etb=ZjCELm^]_%?XJ15SR=5)R^f-n$uR7vlHU*Ht+nmgm+vN!*xVh8&q#H90w:x$}h@fMA#DqjaD6E/<iWD"U@qC3La+ml@)9ec$V@B/KX*Ln@-;QGhknIPQ]eN==Wi7Pa.N5aaY]h<wGyF0K2fD?c7#o[y_[#"$cs~%bauU`?RSxm!mL.4;(0o*U=5-O]tS8-qbcQX2[(hix4w4:7;4@;f/5`:F%,MSfr5O#GsP03~,A!$8Jvm>7Zg1Gf,J"[E&!Nu5nW*%nge4;vPA?SErU?6=o/a[@nx+gD`)G>s
>aX>R$ro=>xCZ#D#^tx)g$NL(A^MY0=dV"+unY:+5,d"bOT){s8f9cVhwu_V`MOc?jU71)5mD?[8gnDSH,fC1@afX]2AEu-g
PC%a#{iJoV<abJ5.ew7RaB>)7{,$tjd1;^"oNxgk=]Ay<7aKb}R]N_Am#XS"0")(g_!/(nNlDtANE9XtC`#,`I*],bNHKsDYA[q|0olt*i-Q5sfEaqmNv62f"C,[7G#6$O3=S=_zIKpsMI0(h@d:t<K;lT[#HT:JZU<9<X)SIWWLqSQm%3]K5u0v&r-[@UPQK#oS^
K;,_!XK):m(LckHju@"r3vy6^g(Si7wq%q>(ar&HB%"8oB=r6`.KQ5?9]j%1G|)-:mU~VWp7$$Q)=jA:l}SF"BZ6t#2FPeaEEOJoUb0%":LXsZ=^xkpnQy2=YOfvlDp&)
m}I]A:X
Vcc=bW$OR*qUY"9R$Jl80zA{J}Ao7X5ZyG12@jS{tY_iTMQhtZ_>
o%8]ESg!bnz&Ro&-Vxir
Wl%*,,0{y61hQXXd0<-;hd8`Hes]>gFubrOw0CGFaHKVnO[?^2*+KJ0f=ljpMgK|]~Y}-KP4q;qSPIT9Lg4>4y^s5E7ZxZCPvB3?A(ia`nub-LUve0wq52I>TS7BWxjG$p8VPZ$eBVMNCFNK
-":E&_HZ1@5?4iy[)+3_KSHSj!hD/V);]S-IIFcW&rX0Qn8ZxDr]g=#A8e#FG*j4V>KV$&~XZeSR8Xb2Y$A8z;424Vxs3?fD=Yy0>gBtbF5YOp)*?WCfq
(@2*AP"g=15hMeC?eF3dwQ+7-TH$LVlA.;x`p,m?^q.:Fd`P}a~Z/_=p*&_Z3K#>qs*`$mLfLfj7h)53f)oYmV|;bounZ-"iXhHXTMpiVdjHR/GwuQN/4*~[H@{qQx"!V>s.Qqlc
,R%HC)_fSY/am7(;Bj:Y/d9PZdAvFSR30orp6bfBKhfHYj/glt)pS-ppX@x>gV_p4c3nd
S)QJ?tFwhxvdaHG"?qb8iyg?kT##>2
)SSe!ysxk$;./jkhb/|.&OS#])Rpu>iW.$980d=r?K#1zss$-;>OXO7DO3_+xkXWTVtioU|_EbRA$ho&)i-_><Q+KEeF]5Y.WVfmut)9gn/VMAU-H@-O+hc!-s@24D><CWixAm0BfCQ/{>JLy,|s:,d_P4{NAVMZ_"`w}
eP9$z$R+HsJgt)+@!Bq#>Ap:PMXU^bI^HlLneN4Pg.6D,CmgJrtP8=k^I.Rf!YwtFxfHms&pFv4N+)d=P3er%C{ce*[u_r2&0n:`=h=66%koJR~g`U)_^Hw+@Rd*=`#Y{Rys*Y@?/5{>qRe=fPJPb3S]IkcpAu/0{2BceX2T"EGRw[975%u^N/U5Y(?G
9@N;<bfN^tv_X;Qm3,t,3PTVom<w#]k{#j&*9rwA;AZ},TG%5;F0@V8P#/w^Cj)Db6
;4QB>X.tmi>.r9,!bnv.7*x3hSi5l(1Rsr?+5SJNS^YAx>&AqhZBrb[sWX0b!KqIcErW]4qsc$:N
OkCS)wV1
lA~*HSo`iSd$]_w(irV=O*M>nbEX=W]/4%8bMQlF~wbOGuSQ1ft=_I
NXh^qsNXQ{=Q4:l)fpJa&FK_.(cD.KRwahV).tg|<x;rv3l{7B5P7IuP/yAm<2O_TQX`97aFy$Xr%5,C-ASf38Z)
m8Jb7s_mvQ1^8hNd2p4=
7x-|y{`gW>bR8k^#@tBh8@s6e),!<Hqfe2dA$Lf]:[,rx{xN7+"`_K<~l}5nVLFq
e@sp3S6$>SJKT7YT{*sUtB?I$r-BA&g/P3C`*rlYDM(g1TYE(n0>DeApDafKsvD
:C-FKp(ax0zB>WdEY+xO^(tk|AAOgrmuRh$-v6PLxgV5GvxjiZ#er`1SY3R^LUo
_KlsSu[J=tP-GV>L]E=X=:^p
1a-{U$PZ"^@`i~c{ja4jo.s(8Zp)yd
;
7H0:$a)Wy:kbf[%KP-rGXr3"9u8g=Ufy8F[#wE3hYcr>hV5dKNTUx[M"r3{X~?%,kk6ydC(vx:KFdXh(;rC>nY:6^RvDG9(QGFRV_FsOM4]Nry*S4qF3MP"1;aJ)|Y`U*K2B6^2)[B%/Z4*d~xaQLDc.>(Bm~[y[J`#;%RdrT*Rg60XsX^B73l,<=t-Vi6pB{<%hmU8#QgCRF"]s(3cpo%gr].$r(04D&"AKBj~U.Zhj@8(vQUwkvGS*ok4skxH`PY?8!PZuRv2S%ma8NaVJ"(7&}7Y_Y"m(us=q5?Cl/.~OsKeCwV4F,l)BHM;bQgc[DgGO0_&)h6tQ^:[5Z6z_}?UEd<MJj"r=)J8.ys[-
JsX.ey,ayXcyX-NNV~^.!Q2johF.*3w1k,-Onk!sWpda/Zf><+/&mK[y4&p@,E./-~2z8/1qiT.r3=!>_t-bqj>UXMRbw3Bi^;$cE,@*:Q@8hHr*2??!!?Z")W4H"DO
3o*Dg(6.:1HThn$|2<qG76Y-QGoGFVb7d($!Hl!&-8B5q18;Xf9TV]!X[;Z]4#y`)Dfohx_%3{v94[<DX@D=1EH(
p,/-qI&#fIh<n;IM#mUU?9b%1XlXgquuOq4ef5(,F^jjkZxK}dn:5Y}ES,0XOE?A_#o4QTaVE)](V$A:F<PT9?.urp_%q^>>_CcnpOY56gR4.<Z(F$385)q@!kMt?(RF`v6_G0hiBWMsjQW]=]]dk-%HD>&+B3%WPp4m|IlP7ZRUVp2pAr6@X&Qk5CJTh(M7z
s2OmP@_lo+TE"c#WiIAn%A:]?cxqH5kA53ieZ=b2I;y*tZsNh`&Z,;Qkmbs#O=`*CHf0.N0QT/)`=)*QDF"L;pRSvRu>~-o?BZ+1>0lVC,>::8E?`OEE3I0`h1IAH
[uK;A=.fq/oD[E~;O%@mugT6an_/"xfIem|9/7Aco+XF~E#;2]$IA(ngml)%CR%9tJpTvtEvEqQgz]g]9#j5Bu&=sG+wc0f;y+!pT@RXM@ArJ3.?dXNFx#^e+NO?*vTc4.(["t|2nemBhd]/&5X[IexIE.Sp%up*aqxk"?}Hljb
Z(-6DE(4#m/Id>;+-"fj)0I5Lp.qWe2XAbpr<>*aDTiP|<tpLhmEnJ)^$DBGqcLS^%]cS0HCp-iAF[>$Cag]dy=xnEp^>*G
>9H?m+,9`&ac]h$:>@n6o;|f:XFd#f.nzJ-l9N1Xb.75J[PStZey%H57I_D+^xzdOO_msHkk+Z;yZCrC-f5$/B90^<8$1/fO7.dS1!BFjY+OXmk.ed-eM59[oTvmu(M9V3g[cHMS(Y>]4"}4OOejUeO>r21E5T,eXaz(nBkqP.z,5lm:bLyC>gHOc:0Nf`f;uYO]u!3Gse)L>;-C<!9;mJ^h!9@
"^fEaB)OJXja.jRj?YmgkM/?0>(VzZTjlUU#Y<:uwCloGPcwP"~AqdYji??f#1H&{/0bw>cdwMZKM]"M1]
Jr+!FbS?na"6af>Iktf.S*QZ"Jl:dtIK1T>@p#3NTU^KSL"Q(aCxjyvSVmgSr.I1Q=5aqlI(`Yh`.4ew`SI.
aJ~^soZ<V(5U1DCjJc9w~_a;7u8dkZjgA,|YwBM$x&&.S93HI%B.+nXw6MqT=ZA$+Exq7A2tsQywBu?PvhTso_z?AF$9)X;qg2m*,I-FX$bB5e#=7lchKg?BP?fF,:vP=;Z!Q@qXo4(@:mpTIxhe7?NM,PwbD2#,g0@uh915y67(P4OfS?+Z22Z(j%H6PV`cm)U^jXaV*3p<nRgs/VSTf(D2U`0Q!4}v~Aa,$6tAEYu15M`%1(9k:g|DyTm(5?kQIZXm;m_ZIOM7AE/Gzi9t!ixn@;s-0S;)D(>@4Y7
>.1(z$]Q
yFLz-Sw1M]=`h5=aM(+SN)C%o5>@7>md*zJ#Z`&`
T%09}a9cD7Pq.I)_.K=rQ"SBpLohplef1e)<.AI`u:KQeV4$0A=P!)l(%Psxaq2b_h7-&K@i,A|?>l7Cbk4P*J_OTghqom*ypl{E:W*Pa?*1w8f/Mio)7tgp#=kGAN4<d>_
-P!6J6dAt,prYl`lK*Pd.mGJ!/Ruw[03[e
7k:EI|B@lEd;iLlV*3b2e74C-L=hafeQ9Lxngw@0"ESDh|vkK?m)X}u.necMIM@eVi/?$W4*U~:mDBC&w2h:WP;QfQa]hknGj|+UkNfSx,d3a3n}9Q6RV_`98m+__"U7+hbN`_En.%0<@/?NfzUBgOQ{ja:})#HiM<^XB1A<1OKsb"SAGpE2KMPtVh>I9z7g3li%X:Gj95UY7Uw4
4"MU5>+L3lcS.^<U(1/J,WxS`OVoyJ;fk+~(2?1VXTY`fvw+@*!<hySAA)}esJIZFKh!@V5=tN=SlKrB7;h
s@kOXw~rd?3g5)IMhlEb8Ax=N76ZxO_R{d:dO5xomKK2L`BCKgG=Io]IHag*,MCDm;VMw$wo%C0B9Gzci5-_Ih
IovQ%x4MjUS_IW=QQ#G5PJ+DD~-BRaw"Q,s=?Di
U#7Ld_UO)dSQKMShmd/J>RZv#&L^vu8wa[@G16-v@+4YOBN|C(VO?8B|Z%n*)oBP8/PIroBB)=E{4S`lCP*eqAP%S8)nsLIlc49E/NPR5.K#c,@k(<r/xI^{duLwVCI8!Na,K~=6rEiE%4CCL)M0wd`OJ*qm*H_7?^MYG<v"M.L,!*iif]Ep/r`m(>SoVD?eTVH0
s:K`uC&`iP0Ox"<q
&^To!ZZ`!h7{es#xwv&drqVf)9YU<qH7Qja.FwL$EXQR#!;VS/:I<4yQm8*heI3$j=N4e#]TJ~:JH[67hHJD-.
S4S"[1+i7WPY^KY6_Hw&Tc2
G9vUcPMFfwHK()mrvP2Y?%UkA"<2D/,g?kP@U8-Ay3"4Sn,,E?IqgcvHliR(xq9l3hHxI-UN_QCl7+k%(CJ_<-<<v7bq!1)bV!gk>=(U{P<be<aNHWhUnWxmB"&x@vE[MbyupZT?WNQx#8S*K:A!09ls<:Dv1Q1(*C&+L5v-7I&-eWT
&dl64vN)_I^#tSd/;9Jl/(3n+N9AOw@+5x?DjjibzYmF@U+*)Z.]D+0=&487+T0R}KMrUDpbnN
jt";yhNL*/)a]]VDc$W|dVf8o{/,Ge(0V0:~TiWZ,@9$:d]d+(?^C&NH1(3XU<_L;(XrdR;#7sZu2pa8l}vqPW>$O!H@?u7{a7BLIN+]OpuFLJ<r3Hf>V0k+)ww`s:eJ@q
/(2^0S]],X.SldJ&:yC4N*:UFH!rb2,m@b@"g&pJ`vvs:0qu"K_Id*t.CE@t_W|<j]TL{?GPg2{_Rt&8>D.eAQ{ZGB2e*"!S0N}b6r<LXN^5%IWOI4K%Ge$>L.k8B_2U,9iwa_3q?
A+DeZice9b{O0#y^rg]OYd/@(ZOv/A"b!v7*~<j^6`W#f[;M%B*bz.FLz
BN@Y1g|/nXfU]u:>>(oK!%w6Od3b[?Nva@]3UE}*L.8Pg/z;,c{(pcOlEjM"Tn?mEZlc~0_uQNIUH+571bP<(N&Axu|lS>D?nYzofS~V)S[_
aV0v4:U0YrqHDoWcj-onD_NhG
eOD|XC7*J?mjCK>ERdAT7r*4
Jq"te<pCq<2wOU-m|p6ts7/n`"bV_L|-o1#rW(kLg(eh0!dY,gQ2kS];yZz`%@w7}<ZQZqKHVK!&QU
I>f4,5g?^hO4$s$@#Q/
IB_N"gCWr[b}weec-E/>.odrId;be%(^1dD}+P[gD)>a#bb#OFP*hXV2iCQg:V:IB/NE:@O]F7te*
W2Djua-jTCfVUX-FI]3B>AC7FgQRgpNJ1&Pa6}dNsng`kAf&mU2ki>5yLFEV/lvzgwMvb(7(#QH9Z!;AUo&Q`!,N/%b-;w9sWRRB^;u*3|7-?eOYXib&[Ra/_RS]us>>[-qFFj_$;NS
G{VbE%mXS1l?d7gEB-saA%$faVb[ldBl6zFf(r9uv|J8G:s$WiE|@fr8Gz$_=VU"7=FD_wW.spBv[d;ZcZm5*RnM5e7),+:v92Uw4#fQ)Cu}<DVVa^bw0:e0Z9EBOoD8Qrc`Q/BT&z5r%f,3uK?1w3;uYaVp^rh`G0g#yrF8s+<+iyLaXO#poPNUI/g%UL6?>9[MVmB#),Yri];s0?#P%M)tMJYfEa!T:$2vu:o=');}elseif($_GET["file"]=="worker.js"){header("Content-Type: text/javascript; charset=utf-8");echo
decompress_string('*M-:_crV?&ivhwW00>hyk#FBR?T(|Sq>"B#,I>Nj^Q9KK8sEgw4g2EC
*I+;DKzn}t3(WO
3,-/_QlV:bF7*|qzgm+LZ[r0Rw-*G|/k8aHau2AyC`:qx{ccH86s045bH1P2/0n"6}y5QFR(29Zrjf6=JKoR[ZX<!#*8i<5q.ivymb:Z(rIZ2YQ]+o]
c1e3bLAMBM5A[j
R*)suNEkJ2_b9Q,N3<P4hvh@#g`Ubd4t>Zd23+L[Bt0v)Q2^fwaQdWGaoL=2fFau-k[pO*)3>(^
L3C_q.O7n@ic/h_PH^?3P(D2iqS^rMAuO_swO`)*TiGN,)~(n+#u:.`d2HKi,UCsH@.]A%*j08LgKJ|@kX+bbB8Zu(St;xKfJ=}=9(nou8]":5u&EO~jfR@9f.[9)!m!m>c&!6F6vOL1`]MawSXj)67Xp@ygy7)9*q,X#[h/L6mfb@W@"#ngdi7B#e$3RlPyr[q*H-nfIGG."G="QLE1bbI!fYOm7erh[>m4s7/_nwA');}elseif($_GET["file"]=="logo.svg"){header("Content-Type: image/svg+xml");echo
decompress_string('+s_V,6KY!i0q4Hy33F
w(7q6"=W$}v~
~?$RQC~?m;/*ps>Iv,j>Qa-"^N4;--|R{q(TBi4H%y6oh0+HJ[(976K[a>X*:e?/fG|
r`Vo:=h+p=>q]XmJ/$)[,eqtEm=d]G
JD7Vrf]6y36;y^2QxZi}]*y^5&U@o!Eaxu!>xz)~Wd_hUK06aOH^)[cpi{&>eZ2+j1*D87"p-6ND_Yv2(3A/b{b_3iTu>nV6DVJ.(z%kd(
@C[.,/CCc;`,M!%v1RY0P=g+vIwig2%=",PqCr1Wy,>$y3
@>/XdA01-W=!9:-,3#NJg.*E2ZOuYI3+;qr;hgVRCHQu$8RCCV>9F,:`ec0C,$o=p7_3^01K9-Q;d-$(@zNoNb.gMh*au@jd={],C[=yl9J&sV&8:Af0j>/PdN!bl03<XlUQ2V9Ki*R@``7_+N
3[.2EKy![)ZimBD)40cf//)m^e$1:3-.XUFf~2~Ry73HdOUXG(x^Z68hlH,Y}syJ8l,*V*3*dipUYp#chq~j,7,)$Dw7^Xnd!oSGyxF8{[70.tey7tD@6v{AUskhbs0&o=C2G
|m[`Z:G)%%YYs;?*H%bJWl^1<cj5u&]y|@wk;G)^5ZaW37Pw,aIW9X4
Ah@62ejtRf)GfxCebyiTt$!s#eHtX');}exit;}if(preg_match('~^/[-\w.]~',$_SERVER["HTTP_X_FORWARDED_PREFIX"]))$_SERVER["REQUEST_URI"]=$_SERVER["HTTP_X_FORWARDED_PREFIX"].$_SERVER["REQUEST_URI"];define('Adminer\HTTPS',($_SERVER["HTTPS"]&&strcasecmp($_SERVER["HTTPS"],"off"))||ini_bool("session.cookie_secure"));ini_set("session.use_trans_sid",'0');ini_set("arg_separator.output","&");define('Adminer\SESSION_NAME',session_name());if(isset($_GET["upload"])){$Yi=null;if(!defined("SID")&&$_COOKIE[SESSION_NAME]!=""){session_start();$Yi=$_SESSION[ini_get("session.upload_progress.prefix").$_GET["upload"]];}header("Content-Type: application/json; charset=utf-8");echo
json_encode(isset($Yi["bytes_processed"])?[$Yi["bytes_processed"],$Yi["content_length"]]:[]);exit;}if(session_status()==PHP_SESSION_NONE){session_cache_limiter("");session_name("adminer_sid");if(PHP_VERSION_ID>=70300)session_set_cookie_params(['lifetime'=>0,'path'=>cookie_path(),'domain'=>'','secure'=>HTTPS,'httponly'=>true,'samesite'=>'lax']);else
session_set_cookie_params(0,cookie_path()."; SameSite=lax","",HTTPS,true);session_start();}if(function_exists('set_time_limit'))set_time_limit(0);ini_set("precision",PHP_VERSION_ID>=70100?-1:16);function
lang($s,$oh=null){$ya=func_get_args();$ya[0]=$s;return
call_user_func_array('Adminer\lang_format',$ya);}function
lang_format($Rl,$oh=null){if(is_array($Rl)){$F=($oh==1?0:1);$Rl=$Rl[$F];}$Rl=str_replace("'",'’',$Rl);$ya=func_get_args();array_shift($ya);$Td=str_replace("%d","%s",$Rl);if($Td!=$Rl)$ya[0]=format_number($oh);return
vsprintf($Td,$ya);}define('Adminer\LANG','en');abstract
class
SqlDb{static$instance;static$untrusted=false;var$extension;var$flavor='';var$server_info;var$affected_rows=0;var$info='';var$errno=0;var$error='';protected$multi;abstract
function
attach(array$N,$V,#[\SensitiveParameter]
$E);abstract
function
quote($Q);abstract
function
select_db($ac);abstract
function
query($G,$dm=false);function
multi_query($G){return$this->multi=$this->query($G);}function
store_result(){return$this->multi;}function
next_result(){return
false;}function
inTransaction(){return
false;}function
begin(){return!!$this->query("BEGIN");}function
commit(){return!!$this->query("COMMIT");}function
rollback(){return!!$this->query("ROLLBACK");}}if(extension_loaded('pdo')){abstract
class
PdoDb
extends
SqlDb{protected$pdo;function
dsn($Kc,$V,$E,array$B=[],$ob='PDO'){$B[\PDO::ATTR_ERRMODE]=\PDO::ERRMODE_SILENT;$B[\PDO::ATTR_STATEMENT_CLASS]=['Adminer\PdoResult'];try{$this->pdo=new$ob($Kc,$V,$E,$B);}catch(\Exception$ld){return$ld->getMessage();}$this->server_info=@$this->pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);return'';}function
quote($Q){return$this->pdo->quote($Q);}function
query($G,$dm=false){$H=adminer()->executeQuery($G,function()use($G){return$this->pdo->query($G);});$this->error="";if(!$H)return$this->store_error(false);$this->store_result($H);return$H;}private
function
store_error($I){if(!$I){list(,$this->errno,$this->error)=$this->pdo->errorInfo();if(!$this->error)$this->error='Unknown error.';}return$I;}function
store_result($H=null){if(!$H){$H=$this->multi;if(!$H)return
false;}if($H->columnCount()){$H->num_rows=$H->rowCount();return$H;}$this->affected_rows=$H->rowCount();return
true;}function
next_result(){$H=$this->multi;if(!is_object($H))return
false;$H->_offset=0;return@$H->nextRowset();}function
inTransaction(){return$this->pdo->inTransaction();}function
begin(){return$this->store_error(adminer()->executeQuery("BEGIN",function(){return$this->pdo->beginTransaction();}));}function
commit(){return!$this->pdo->inTransaction()||$this->store_error(adminer()->executeQuery("COMMIT",function(){return$this->pdo->commit();}));}function
rollback(){return!$this->pdo->inTransaction()||$this->store_error(adminer()->executeQuery("ROLLBACK",function(){return$this->pdo->rollBack();}));}}class
PdoResult
extends
\PDOStatement{var$_offset=0,$num_rows;function
fetch_assoc(){return$this->fetch_array(\PDO::FETCH_ASSOC);}function
fetch_row(){return$this->fetch_array(\PDO::FETCH_NUM);}private
function
fetch_array($Mg){$I=$this->fetch($Mg);return($I?array_map([$this,'normalize'],$I):$I);}private
function
normalize($X){if(is_bool($X))return(JUSH=='pgsql'?($X?"t":"f"):+$X);if(PHP_VERSION_ID<70100&&is_float($X)&&is_finite($X)){for($Mi=15;$Mi<17;$Mi++){$I=sprintf("%.$Mi"."G",$X);if((float)$I===$X)return$I;}return
sprintf("%.17G",$X);}return(is_resource($X)?stream_get_contents($X):$X);}function
fetch_field(){return(object)$this->getColumnMeta($this->_offset++);}}}function
add_driver($r,$A){SqlDriver::$drivers[$r]=$A;}function
get_driver($r){return
SqlDriver::$drivers[$r];}abstract
class
SqlDriver{static$instance;static$drivers=[];static$extensions=[];static$jush;static$passwords=true;static$serverSchemes=[];static$serverPorts=[];static$serverSocket=false;static$serverPath=false;static$serverFile=false;protected$conn;protected$types=[];var$delimiter=";";var$insertFunctions=[];var$editFunctions=[];var$unsigned=[];var$fulltextOperator="AGAINST";var$functions=[];var$grouping=[];var$onActions="RESTRICT|NO ACTION|CASCADE|SET NULL|SET DEFAULT";var$partitionBy=[];var$inout="IN|OUT|INOUT";var$enumLength="'(?:''|[^'\\\\]|\\\\.)*'";var$generated=[];var$primary="";var$query="";static
function
jushModule(){return"";}static
function
jushAutocomplete(array$T,$Qk){$ql=[];foreach($T
as$R=>$P){if(!$P["dependent"])$ql[$R]=[];}foreach(driver()->allFields()as$R=>$k){foreach($k
as$j)$ql[$R][]=$j["field"];}return"jush.autocompleteSql('".idf_escape("")."', ".json_encode($ql).", ".json_encode($Qk).")";}static
function
connect($N,$V,#[\SensitiveParameter]
$E){if(static::$serverFile)$ri=server_parts(["path"=>$N]);else{$ri=parse_server($N);if(!$ri||($ri["scheme"]&&!in_array($ri["scheme"],static::$serverSchemes))||($ri["socket"]&&!static::$serverSocket)||($ri["path"]&&!static::$serverPath)||(substr($ri["host"],0,1)=="/"&&!static::$serverSocket))return'Invalid server.';if($ri["port"]!=""&&($ri["port"]>65535||($ri["port"]<1024&&!in_array($ri["port"],static::$serverPorts))))return'Connecting to privileged ports is not allowed.';}$e=new
Db;return($e->attach($ri,$V,$E)?:$e);}static
function
disconnect(){}function
__construct(Db$e){$this->conn=$e;}function
types(){return
call_user_func_array('array_merge',array_values($this->types));}function
structuredTypes(){return
array_map('array_keys',$this->types);}function
enumLength(array$j){}function
unconvertFunction(array$j){}function
select($R,array$M,array$Z,array$p,array$C=[],$x=1,$D=0,$Si=false){$rf=(count($p)<count($M));$G=adminer()->selectQueryBuild($M,$Z,$p,$C,$x,$D);if(!$G)$G="SELECT".limit(($_GET["page"]!="last"&&$x&&$p&&$rf&&JUSH=="sql"?"SQL_CALC_FOUND_ROWS ":"").implode(", ",$M)."\nFROM ".table($R),($Z?"\nWHERE ".implode(" AND ",$Z):"").($p&&$rf?"\nGROUP BY ".implode(", ",$p):"").($C?"\nORDER BY ".implode(", ",$C):""),$x,($D?$x*$D:0),"\n");$this->query=$G;$Nk=microtime(true);$I=$this->conn->query($G,(!$x&&!$Si?1:0));if($Si)echo
adminer()->selectQuery($G,$Nk,!$I);return$I;}function
delete($R,$cj,$x=0){$G="FROM ".table($R);return
queries("DELETE".($x?limit1($R,$G,$cj):" $G$cj"));}function
update($R,array$O,$cj,$x=0,$gk="\n"){$Em=[];foreach($O
as$v=>$X)$Em[]="$v = $X";$G=table($R)." SET$gk".implode(",$gk",$Em);return
queries("UPDATE".($x?limit1($R,$G,$cj,$gk):" $G$cj"));}function
insert($R,array$O){return
queries("INSERT INTO ".table($R).($O?" (".implode(", ",array_keys($O)).")\nVALUES (".implode(", ",$O).")":" DEFAULT VALUES").$this->insertReturning($R));}function
insertReturning($R){return"";}function
insertUpdate($R,array$K,array$Ri){foreach($K
as$O){$Z=[];foreach($O
as$v=>$X){if(isset($Ri[idf_unescape($v)]))$Z[]="$v = $X";}if(!($Z&&$this->update($R,$O," WHERE ".implode(" AND ",$Z))&&$this->conn->affected_rows)&&!$this->insert($R,$O))return
false;}return
true;}function
begin(){remember_query("BEGIN");return$this->conn->begin();}function
commit(){remember_query("COMMIT");return$this->conn->commit();}function
rollback(){remember_query("ROLLBACK");return$this->conn->rollback();}function
slowQuery($G,$El){}function
operators($fl){return[];}function
convertSearch($s,array$X,array$j){return$s;}function
value($X,array$j){return(method_exists($this->conn,'value')?$this->conn->value($X,$j):$X);}function
quoteBinary($Oj){return
q($Oj);}function
md5($c,array$j){}function
typeName(\stdClass$j){return(isset($j->native_type)?$j->native_type:"");}function
warnings(){}function
errorLine($G){return
0;}function
tableHelp($A,$vf=false){}function
inheritsFrom($R){return[];}function
inheritedTables($R){return[];}function
partitionsInfo($R){return[];}function
hasCStyleEscapes(){return
false;}function
hasEstimatedRows(){return
false;}function
isSystem($g,$L=""){return
information_schema($g,$L);}function
lineComment(){return"--";}function
engines(){return[];}function
supportsIndex(array$S){return!is_view($S);}function
supportsAlterIndex(array$S){return
true;}function
supportsAlterTable(array$fl){return
true;}function
indexAlgorithms(array$fl){return[];}function
indexOpclasses(){return[];}function
shadowTables($R){return[];}function
routineTriggers($A){return[];}function
fulltextSql($A,array$t,$G,$Sa){return"MATCH (".implode(", ",array_map('Adminer\idf_escape',$t["columns"])).") AGAINST (".q($G).($Sa?" IN BOOLEAN MODE":"").")";}function
checkConstraints($R){return
get_key_vals("SELECT c.CONSTRAINT_NAME, CHECK_CLAUSE
FROM INFORMATION_SCHEMA.CHECK_CONSTRAINTS c
JOIN INFORMATION_SCHEMA.TABLE_CONSTRAINTS t
	ON c.CONSTRAINT_SCHEMA = t.CONSTRAINT_SCHEMA AND c.CONSTRAINT_NAME = t.CONSTRAINT_NAME".($this->conn->flavor=='maria'?" AND c.TABLE_NAME = ".q($R):"")."
WHERE c.CONSTRAINT_SCHEMA = ".q($_GET["ns"]!=""?$_GET["ns"]:DB)."
AND t.TABLE_NAME = ".q($R).(JUSH=="pgsql"?"
AND CHECK_CLAUSE NOT LIKE '% IS NOT NULL'":""),$this->conn);}function
allFields(){$I=[];if(JUSH!='sql'&&JUSH!='mssql'){foreach(tables_list()as$R=>$U)$I[$R]=array_values(fields($R));}elseif(DB!=""){foreach(get_rows("SELECT c.TABLE_NAME AS tab, c.COLUMN_NAME AS field, c.IS_NULLABLE AS nullable,
	c.DATA_TYPE AS type, c.CHARACTER_MAXIMUM_LENGTH AS length,
	".(JUSH=='sql'?"c.COLUMN_KEY = 'PRI'":"k.COLUMN_NAME")." AS ".idf_escape("primary")."
FROM INFORMATION_SCHEMA.COLUMNS c".(JUSH=='sql'?"":"
LEFT JOIN INFORMATION_SCHEMA.TABLE_CONSTRAINTS t ON c.TABLE_SCHEMA = t.TABLE_SCHEMA AND c.TABLE_NAME = t.TABLE_NAME AND t.CONSTRAINT_TYPE = 'PRIMARY KEY'
LEFT JOIN INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
	ON t.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND t.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND c.TABLE_SCHEMA = k.TABLE_SCHEMA AND c.TABLE_NAME = k.TABLE_NAME AND c.COLUMN_NAME = k.COLUMN_NAME")."
WHERE c.TABLE_SCHEMA = ".q($_GET["ns"]!=""?$_GET["ns"]:DB)."
ORDER BY c.TABLE_NAME, c.ORDINAL_POSITION",$this->conn)as$J){$J["null"]=($J["nullable"]=="YES");$I[$J["tab"]][]=$J;}}return$I;}}class
Adminer{static$instance;var$error='';function
name(){return"<a href='https://www.adminer.org/'".target_blank()." id='h1'><img src='".h(preg_replace("~\\?.*~","",ME)."?file=logo.svg&version=6.3.3+735dd2f9")."' width='24' height='24' alt='' id='logo'>Adminer</a>";}function
credentials(){return[SERVER,$_GET["username"],get_password()];}function
connectSsl(){}function
permanentLogin($Nb=false){return
password_file($Nb);}function
bruteForceKey(){return$_SERVER["REMOTE_ADDR"];}function
verifyLoginToken(){return
true;}function
serverName($N){return
h($N);}function
database(){return
DB;}function
databases($Od=true){return
get_databases($Od);}function
pluginsLinks(){}function
operators($fl=null){return
driver()->operators($fl);}function
schemas(){$I=schemas();if($_GET["ns"]!=""&&!in_array($_GET["ns"],$I))array_unshift($I,$_GET["ns"]);return$I;}function
queryTimeout(){return
2;}function
afterConnect(){}function
headers(){}function
csp(array$Rb){return$Rb;}function
verifyVersion(){return
true;}function
donation(){return"<a href='https://www.adminer.org/donation/'".target_blank()." id='donation' title='".'Donate'."'>❤️</a>";}function
serviceWorker(){service_worker();}function
manifest(){$He=$_SERVER["HTTP_HOST"]?:$_SERVER["SERVER_NAME"];$ek=preg_replace('~\?.*~','',ME)?:'.';return['name'=>"Adminer".($He!=""?" - $He":""),'short_name'=>'Adminer','description'=>'Database management in a single PHP file','start_url'=>$ek,'scope'=>$ek,'display'=>'minimal-ui','icons'=>[['src'=>preg_replace("~\\?.*~","",ME)."?file=logo.svg&version=6.3.3+735dd2f9",'sizes'=>'any','type'=>'image/svg+xml']],];}function
head($Wb=null){return
true;}function
bodyClass(){echo" adminer";}function
css(){$I=[];foreach(["","-dark"]as$Mg){$l="adminer$Mg.css";if(file_exists($l)){$Fd=file_get_contents($l);$I["$l?v=".crc32($Fd)]=($Mg?"dark":(preg_match('~prefers-color-scheme:\s*dark~',$Fd)?'':'light'));}}return$I;}function
loginForm(){echo"<table class='layout'>\n",adminer()->loginFormField('driver','<tr><th id="label-driver">'.'System'.'<td>',input_hidden("auth[driver]","server")."MySQL / MariaDB"),adminer()->loginFormField('server','<tr><th id="label-server">'.'Server'.'<td>',"<input name='auth[server]' aria-labelledby='label-server' value='".h(SERVER)."' title='".'hostname[:port] or :socket'."' placeholder='localhost' autocapitalize='off'>"),adminer()->loginFormField('username','<tr><th id="label-username">'.'Username'.'<td>','<input name="auth[username]" id="username" aria-labelledby="label-username" autofocus value="'.h($_GET["username"]).'" autocomplete="username" autocapitalize="off">'),adminer()->loginFormField('password','<tr><th id="label-password">'.'Password'.'<td>','<input type="password" name="auth[password]" aria-labelledby="label-password" autocomplete="current-password">'),adminer()->loginFormField('db','<tr><th id="label-db">'.'Database'.'<td>','<input name="auth[db]" aria-labelledby="label-db" value="'.h($_GET["db"]).'" autocapitalize="off">'),"</table>\n","<p><input type='submit' value='".'Login'."'>\n",checkbox("auth[permanent]",1,$_COOKIE["adminer_permanent"],'Permanent login')."\n";}function
loginFormField($A,$ze,$Y){return$ze.$Y."\n";}function
login($eg,#[\SensitiveParameter]
$E){if($E=="")return'Adminer does not support accessing a database without a password.'.require_password_link(null);if(!Driver::$passwords)return'The database does not support passwords.'.require_password_link($E);if(!password_required())return'The server accepts any password, so filling it in protects nothing.'.require_password_link($E);return
true;}function
tableName(array$fl){return
h($fl["Name"]);}function
fieldName(array$j,$C=0){$U=$j["full_type"].($j["null"]?" NULL":"");$xb=$j["comment"];return'<span title="'.h($U.($xb!=""?($U?": ":"").$xb:'')).'">'.h($j["field"]).'</span>';}function
commentValue($U,$xb){if($xb==""||$U=='SCHEMA'||$U=='TABLE'||$U=='COLUMN')return
h($xb);$Li=function($Oj,$ab='td'){return
preg_replace('~^~m','<tr>',preg_replace('~\|~',"<$ab>",preg_replace('~\|$~m',"",rtrim($Oj))));};$R='(\+--[-+]+\+\n)';$J='(\| .* \|\n)';return"<pre>\n".preg_replace_callback("~^$R?$J$R?($J*)$R?~m",function($_)use($Li){return"<table>\n".($_[1]?"<thead>".$Li($_[2],'th')."<tbody>\n":$Li($_[2])).$Li($_[4])."\n</table>";},preg_replace('~(\n(    -|mysql)&gt; )(.+)~',"\\1<code class='jush-sql'>\\3</code>",preg_replace('~(.+)\n---+\n~',"<b>\\1</b>\n",h($xb))))."</pre>\n";}function
commentInput($U,$b,$xb){$Y=h($xb);return(preg_match('~\n~',$Y)?"<textarea$b rows='2' cols='".($U=='TABLE'?20:30)."' style='vertical-align: bottom;'>\n$Y</textarea>":"<input$b value='$Y'>");}function
selectLinks(array$fl,$O=""){$A=$fl["Name"];echo'<p class="links">';$ag=[];if($A!="")$ag["select"]='Select data';if(support("table")||support("indexes"))$ag["table"]='Show structure';if(support("table")){if(is_view($fl)){if(support("view"))$ag["view"]='Alter view';}elseif(function_exists('Adminer\alter_table')&&$A!="")$ag["create"]='Alter table';}if($O!==null)$ag["edit"]='New item';foreach($ag
as$v=>$X)echo" <a href='".h(ME)."$v=".url_escape($A).($v=="edit"?$O:"")."'".bold(isset($_GET[$v])).">$X</a>";echo"\n";}function
foreignKeys($R){return
foreign_keys($R);}function
backwardKeys($R,$el){return[];}function
backwardKeysPrint(array$Ja,array$J){}function
selectQuery($G,$Nk,$yd=false){$I="\n";if(!$yd&&($Mm=driver()->warnings())){$r="warnings";$I=", <a href='#$r' class='toggle'>".'Warnings'."</a>"."$I<div id='$r' class='hidden'>\n$Mm</div>\n";}return"<p><code class='sql jush-".JUSH."'>".h(str_replace("\n"," ",$G))."</code> <span class='time'>(".format_time($Nk).")</span>".(support("sql")?" <a href='".h(ME)."sql=".url_escape($G)."' class='hover'>".'Edit'."</a>":"").$I;}function
sqlCommandQuery($G){return
shorten_utf8(trim($G),1000);}function
sqlPrintAfter(){}function
sqlUrlLength(){return
2000;}function
explain(Db$e,$G,array$Rh){$H=explain($e,$G);if(!$H)return"";ob_start();print_select_result($H,$e,$Rh);return
ob_get_clean();}function
rowDescription($R){return"";}function
rowDescriptions(array$K,array$Rd){return$K;}function
selectLink($X,array$j){}function
selectVal($X,$y,array$j,$Xh){$I=($X===null?"<i>NULL</i>":(preg_match("~char|binary|boolean~",$j["type"])&&!preg_match("~var~",$j["type"])?"<code>$X</code>":(preg_match('~^jsonb?$~',$j["full_type"])?"<code class='jush-json'>$X</code>":$X)));if(is_blob($j)&&!is_utf8($X))$I="<i>".lang_format(['%d byte','%d bytes'],strlen($Xh))."</i>";return($y?"<a href='".h($y)."'".(is_url($y)?target_blank():"").">$I</a>":$I);}function
editVal($X,array$j){return$X;}function
config(){return[];}function
tableStructurePrint(array$k,$fl=null){echo"<div class='scrollable'>\n","<table class='nowrap odds'>\n","<thead><tr><th>".'Column'."<th>".'Type'.(support("comment")?"<th>".'Comment':"")."<tbody>\n";$zm=(support("type")?types():[]);foreach($k
as$j){echo"<tr><th>".h($j["field"]).doc_link([JUSH=>$j["doc"]]);$U=h($j["full_type"]);$sb=h($j["collation"]);echo"<td><span title='$sb'>".(in_array($U,$zm)?"<a href='".h(ME.'type='.url_escape($U))."'>$U</a>":$U.($sb&&isset($fl["Collation"])&&$sb!=$fl["Collation"]?" $sb":""))."</span>",($j["null"]?" <i>NULL</i>":""),($j["auto_increment"]?" <i>".'Auto Increment'."</i>":""),(isset($j["default"])?" <span title='".'Default value'."'>[<b>".($j["generated"]||$j["default_sql"]?"<code class='sql jush-".JUSH."'>".shorten_utf8(preg_replace('~\s+~',' ',ltrim($j["default"])),80,"</code>"):h($j["default"]))."</b>]</span>":""),(support("comment")?"<td>".adminer()->commentValue('COLUMN',$j["comment"]):""),"\n";}echo"</table>\n","</div>\n";}function
tableIndexesPrint(array$u,array$fl){$ji=false;foreach($u
as$A=>$t)$ji|=!!$t["partial"];echo"<table>\n";$gc=first(driver()->indexAlgorithms($fl));foreach($u
as$A=>$t){ksort($t["columns"]);$Si=[];foreach($t["columns"]as$v=>$X)$Si[]="<i>".h($X)."</i>".($t["lengths"][$v]?"(".h($t["lengths"][$v]).")":"").($t["descs"][$v]?" DESC":"");echo"<tr title='".h($A)."'>","<th>".h($t["type"]).($gc&&$t['algorithm']!=$gc?" (".h($t['algorithm']).")":""),"<td>".implode(", ",$Si).($t["invalid"]?" <span class='error'>INVALID</span>":"");if($ji)echo"<td>".($t['partial']?"<code class='sql jush-".JUSH."'>WHERE ".h($t['partial']):"");echo"\n";}echo"</table>\n";}function
namePattern($U){if($U=="FOREIGN"||$U=="CHECK")return"";if($U=="TRIGGER")return"{table}_{timing}{event}";return(JUSH=="sql"?"":"{table}_")."{columns}";}function
selectColumnInput($b,array$d,$Y="",$Ai=""){return
select_input($b,$d,$Y,$Ai);}function
selectColumnsPrint(array$M,array$d){print_fieldset("select",'Select',$M);$q=0;$M[""]=[];foreach($M
as$v=>$X){$X=idx($_GET["columns"],$v,[]);$c=adminer()->selectColumnInput(" name='columns[$q][col]' aria-labelledby='legend-select' data-default=''".on('change',($v!==""?'selectFieldChange':'selectAddRow')),$d,$X["col"]);echo"<div>".(driver()->functions||driver()->grouping?html_select("columns[$q][fun]",[-1=>""]+array_filter(['Functions'=>driver()->functions,'Aggregation'=>driver()->grouping]),$X["fun"]," data-default=''".on('change',($v!==""?'helpClose':'selectFunAddRow')).on_help_value(' (.*)|$','($1)'),'legend-select')."($c)":$c)."</div>\n";$q++;}echo"</div></fieldset>\n";}function
selectSearchPrint(array$Z,array$d,array$u,$fl=null){print_fieldset("search",'Search',$Z);foreach($u
as$q=>$t){if($t["type"]=="FULLTEXT")echo"<div>(<i>".implode("</i>, <i>",array_map('Adminer\h',$t["columns"]))."</i>) ".h(driver()->fulltextOperator)," <input type='search' name='fulltext[".h($q)."]' aria-labelledby='legend-search'"." value='".h(idx($_GET["fulltext"],$q))."' data-default=''".on('input','selectFieldChange').">",(JUSH=='sql'?checkbox("boolean[$q]",1,isset($_GET["boolean"][$q]),"BOOL"):''),"</div>\n";}$Hh=adminer()->operators($fl);foreach(array_merge((array)$_GET["where"],[[]])as$q=>$X){$q=number($q);if(!$X||(("$X[col]$X[val]"!=""||preg_match('~NULL$~',$X["op"]))&&in_array($X["op"],$Hh)))echo"<div>".adminer()->selectColumnInput(" name='where[$q][col]' aria-labelledby='legend-search' data-default=''".on('change',($X?'selectFieldChange':'selectAddRow')),$d,$X["col"],"(".'anywhere'.")"),html_select("where[$q][op]",$Hh,$X["op"]," data-default='".h(first($Hh))."'".on('change','selectFirstChange'),'legend-search'),"<input type='search' name='where[$q][val]' aria-labelledby='legend-search' value='".h($X["val"])."' data-default=''".on('input','selectFirstChange').on('keydown','selectSearchKeydown').on('search','selectSearchSearch').">","</div>\n";}echo"</div></fieldset>\n";}function
selectOrderPrint(array$C,array$d,array$u){print_fieldset("sort",'Sort',$C);$q=0;foreach((array)$_GET["order"]as$v=>$X){if($X!=""){echo"<div>".adminer()->selectColumnInput(" name='order[$q]' aria-labelledby='legend-sort' data-default=''".on('change','selectFieldChange'),$d,$X),checkbox("desc[$q]",1,isset($_GET["desc"][$v]),'descending')."</div>\n";$q++;}}echo"<div>".adminer()->selectColumnInput(" name='order[$q]' aria-labelledby='legend-sort' data-default=''".on('change','selectAddRow'),$d),checkbox("desc[$q]",1,false,'descending')."</div>\n","</div></fieldset>\n";}function
selectLimitPrint($x){echo"<fieldset><legend id='legend-limit'>".'Limit'."</legend><div>","<input type='number' name='limit' class='size' aria-labelledby='legend-limit' value='".h($x?:"")."' data-default='50'".on('input','selectFieldChange').">","</div></fieldset>\n";}function
selectLengthPrint($Bl){echo"<fieldset><legend id='legend-length'>".'Text length'."</legend><div>","<input type='number' name='text_length' class='size' aria-labelledby='legend-length' value='".h($Bl)."' data-default='100'>","</div></fieldset>\n";}function
selectActionPrint(array$u){echo"<fieldset><legend>".'Action'."</legend><div>","<input type='submit' value='".'Select'."'>"," <span id='noindex' title='".'Full table scan'."'></span>","<script".nonce().">\n","const indexColumns = ";$d=[];foreach($u
as$t){$Vb=reset($t["columns"]);if($t["type"]!="FULLTEXT"&&$Vb)$d[$Vb]=1;}$d[""]=1;foreach($d
as$v=>$X)json_row($v);echo";\n","selectFieldChange.call(qs('#form')['select']);\n","</script>\n","</div></fieldset>\n";}function
selectCommandPrint(){return!information_schema(DB);}function
selectImportPrint(){return!information_schema(DB);}function
selectEmailPrint(array$Tc,array$d){}function
selectColumnsProcess(array$d,array$u){$M=[];$p=[];foreach((array)$_GET["columns"]as$v=>$X){if($X["fun"]=="count"||($X["col"]!=""&&(!$X["fun"]||in_array($X["fun"],driver()->functions)||in_array($X["fun"],driver()->grouping)))){$M[$v]=apply_sql_function($X["fun"],($X["col"]!=""?idf_escape($X["col"]):"*"));if(!in_array($X["fun"],driver()->grouping))$p[]=$M[$v];}}return[$M,$p];}function
selectSearchProcess(array$k,array$u,$fl=null){$I=[];foreach($u
as$q=>$t){if($t["type"]=="FULLTEXT"&&idx($_GET["fulltext"],$q)!="")$I[]=driver()->fulltextSql($q,$t,$_GET["fulltext"][$q],isset($_GET["boolean"][$q]));}$Hh=adminer()->operators($fl);foreach((array)$_GET["where"]as$v=>$X){$X+=["col"=>"","op"=>first($Hh),"val"=>""];$_GET["where"][$v]=$X;$qb=$X["col"];if(("$qb$X[val]"!=""||preg_match('~NULL$~',$X["op"]))&&in_array($X["op"],$Hh)){if($X["op"]=="SQL"&&(!$_POST||!verify_token()))SqlDb::$untrusted=true;$Ab=[];foreach(($qb!=""?[$qb=>idx($k,$qb,[])]:$k)as$A=>$j){if($qb!=""||is_searchable($j,$X))$Ab[]=adminer()->selectSearchCondition(driver()->convertSearch(idf_escape($A),$X,$j),$X["op"],$X["val"]);}$I[]=(count($Ab)==1?$Ab[0]:($Ab?"(".implode(" OR ",$Ab).")":"1 = 0"));}}return$I;}function
selectSearchCondition($c,$Dh,$X){if(preg_match('~IN$~',$Dh))return"$c $Dh ".($X!=""?process_in($X):"(NULL)");if($Dh=="BETWEEN")return"$c $Dh ".process_between($X);if($Dh=="SQL")return"$c $X";if(preg_match('~^(I?LIKE) %%$~',$Dh,$_))return"$c $_[1] ".q("%$X%");if($Dh=="FIND_IN_SET")return"$Dh(".q($X).", $c)";return"$c $Dh".(!preg_match('~NULL$~',$Dh)?" ".q($X):"");}function
selectOrderProcess(array$k,array$u){$I=[];foreach((array)$_GET["order"]as$v=>$X){if($X!=""){$o=preg_match('~^((COUNT\(DISTINCT |([A-Z0-9_]+)\()(`(?:[^`\\\\]|``)+`|"(?:[^"\\\\]|"")+")\)|COUNT\(\*\))$~',$X,$_)&&($_[3]==""||in_array(strtolower($_[3]),array_merge(driver()->functions,driver()->grouping)));$I[]=($o?$X:idf_escape($X)).(isset($_GET["desc"][$v])?" DESC".(JUSH=='pgsql'&&(!isset($k[$X])||$k[$X]["null"])?" NULLS LAST":""):"");}}return$I;}function
selectLimitProcess(){return(isset($_GET["limit"])?intval($_GET["limit"]):50);}function
selectLengthProcess(){return(isset($_GET["text_length"])?"$_GET[text_length]":"100");}function
selectEmailProcess(array$Z,array$Rd){return
false;}function
selectQueryBuild(array$M,array$Z,array$p,array$C,$x,$D){return"";}function
executeQuery($G,$Ya){return$Ya();}function
messageQuery($G,$Dl,$yd=false){restart_session();$Ee=&get_session("queries");if(!idx($Ee,$_GET["db"]))$Ee[$_GET["db"]]=[];if(strlen($G)>1e6)$G=preg_replace('~[\x80-\xFF]+$~','',substr($G,0,1e6))."\n…";$Ee[$_GET["db"]][]=[$G,time(),$Dl];$Gk="sql-".count($Ee[$_GET["db"]]);$I="<a href='#$Gk' class='toggle'>".'SQL command'."</a> ".copy_icon()."\n";if(!$yd&&($Mm=driver()->warnings())){$r="warnings-".count($Ee[$_GET["db"]]);$I="<a href='#$r' class='toggle'>".'Warnings'."</a>, $I<div id='$r' class='hidden'>\n$Mm</div>\n";}return" <span class='time'>".@date("H:i:s")."</span>"." $I<div id='$Gk' class='hidden'><pre><code class='jush-".JUSH."'".(utf8_length($G)>1e4?" data-full='".h($G)."'":"").">".shorten_utf8($G,1e4)."</code></pre>".($Dl?" <span class='time'>($Dl)</span>":'').(support("sql")?'<p><a href="'.h(str_replace("db=".url_escape(DB),"db=".url_escape($_GET["db"]),ME).'sql=&history='.(count($Ee[$_GET["db"]])-1)).'">'.'Edit'.'</a>':'').'</div>';}function
error(){return
error();}function
editRowPrint($R,array$k,$J,$mm,$G='',$Dl=''){echo($G!=""?"<p><code class='sql jush-".JUSH."'>".h(str_replace("\n"," ",$G))."</code> <span class='time'>($Dl)</span>\n":"");}function
editFunctions(array$j){$I=($j["null"]?"NULL/":"");$ve=isset($_GET["select"])||where($_GET);foreach([driver()->insertFunctions,driver()->editFunctions]as$v=>$ce){if(!$v||(!isset($_GET["call"])&&$ve)){foreach($ce
as$xi=>$X){if(!$xi||preg_match("~$xi~",$j["type"]))$I
.="/$X";}}if($v&&$ce&&!preg_match('~set|bool~',$j["type"])&&!is_blob($j))$I
.="/SQL";}if($j["auto_increment"]&&!$ve)$I='Auto Increment';return
explode("/",$I);}function
editInput($R,array$j,$b,$Y){if($j["type"]=="enum")return(isset($_GET["select"])?"<label><input type='radio'$b value='orig' checked><i>".'original'."</i></label> ":"").enum_input("radio",$b,$j,$Y,"NULL");return"";}function
editHint($R,array$j,$Y){return"";}function
processInput(array$j,$Y,$o=""){if($o=="SQL")return$Y;$A=$j["field"];$I=q($Y);if(preg_match('~^(now|getdate|uuid)$~',$o))$I="$o()";elseif(preg_match('~^current_(date|timestamp)$~',$o))$I=$o;elseif(preg_match('~^([+-]|\|\|)$~',$o))$I=idf_escape($A)." $o $I";elseif(preg_match('~^[+-] interval$~',$o))$I=idf_escape($A)." $o ".(preg_match("~^(\\d+|'[0-9.: -]') [A-Z_]+\$~i",$Y)&&JUSH!="pgsql"?$Y:$I);elseif(preg_match('~^(addtime|subtime|concat)$~',$o))$I="$o(".idf_escape($A).", $I)";elseif(preg_match('~^(md5|sha1|password|encrypt)$~',$o))$I="$o($I)";return
unconvert_field($j,$I);}function
dumpOutput(){$I=['text'=>'open','file'=>'save'];if(function_exists('gzencode'))$I['gz']='gzip';return$I;}function
dumpFormat(){return(support("dump")?['sql'=>'SQL']:[])+['csv'=>'CSV,','csv;'=>'CSV;','tsv'=>'TSV'];}function
dumpPrint(){}function
dumpDatabase($g){}function
dumpTable($R,$Vk,$vf=0){if($_POST["format"]!="sql"){echo"\xef\xbb\xbf";if($Vk)dump_csv(array_keys(fields($R)));}else{if($vf==2){$k=[];foreach(fields($R)as$A=>$j)$k[]=idf_escape($A)." ".full_type_sql($j);$Nb="CREATE TABLE ".table($R)." (".implode(", ",$k).")";}else$Nb=create_sql($R,$_POST["auto_increment"],$Vk);set_utf8mb4($Nb);if($Vk&&$Nb){if(($Vk=="DROP+CREATE"&&!function_exists('Adminer\drop_sql'))||$vf==1)echo"DROP ".($vf==2?"VIEW":"TABLE")." IF EXISTS ".table($R).";\n";if($vf==1)$Nb=remove_definer($Nb);echo"$Nb;\n\n";}}}function
dumpData($R,$Vk,$G,array$M=[],array$Z=[],array$p=[],array$C=[]){if($Vk){$og=(JUSH=="sqlite"?0:1048576);$k=[];$Ne=false;if($_POST["format"]=="sql"){if($Vk=="TRUNCATE+INSERT"&&!function_exists('Adminer\truncate_all_sql'))echo
truncate_sql($R).";\n";$k=fields($R);if(JUSH=="mssql"){foreach($k
as$j){if($j["auto_increment"]){echo"SET IDENTITY_INSERT ".table($R)." ON;\n";$Ne=true;break;}}}}$H=($G!=""?connection()->query($G,1):driver()->select($R,($M?:["*"]),$Z,$p,$C,0));if($H){$gf="";$Ua="";$Cf=[];$de=[];$bi="";$Xk="";$Bd=($R!=''?'fetch_assoc':'fetch_row');$Mb=0;while($J=$H->$Bd()){if(!$Cf){$Em=[];foreach($J
as$X){$j=$H->fetch_field();if(idx($k[$j->name],'generated')||(JUSH=="mssql"&&isset($k[$j->name])&&!isset($k[$j->name]["privileges"]["insert"]))){$de[$j->name]=true;continue;}$Cf[]=$j->name;if(JUSH=="pgsql"&&isset($k[$j->name])&&is_identity_always($k[$j->name]))$bi=" OVERRIDING SYSTEM VALUE";$v=idf_escape($j->name);$Em[]="$v = VALUES($v)";}$Xk=($Vk=="INSERT+UPDATE"?"\nON DUPLICATE KEY UPDATE ".implode(", ",$Em):"").";\n";}foreach($J
as$v=>$X){if(is_array($X))$J[$v]=json_encode($X,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);}if($_POST["format"]!="sql"){if($Vk=="table"){dump_csv($Cf);$Vk="INSERT";}dump_csv($J);}else{if(!$gf)$gf="INSERT INTO ".table($R)." (".implode(", ",array_map('Adminer\idf_escape',$Cf)).")$bi VALUES";foreach($J
as$v=>$X){if($de[$v]){unset($J[$v]);continue;}$j=$k[$v];$J[$v]=($X===null?"NULL":($X===false?0:unconvert_field($j,preg_match(number_type(),$j["type"])&&!preg_match('~\[~',$j["full_type"])&&is_numeric($X)?$X:(!is_blob($j)||is_utf8($X)?q($X):driver()->quoteBinary($X)))));}$Oj=($og?"\n":" ")."(".implode(",\t",$J).")";if(!$Ua)$Ua=$gf.$Oj;elseif(JUSH=='mssql'?$Mb%1000!=0:strlen($Ua)+4+strlen($Oj)+strlen($Xk)<$og)$Ua
.=",$Oj";else{echo$Ua.$Xk;$Ua=$gf.$Oj;}}$Mb++;}if($Ua)echo$Ua.$Xk;}elseif($_POST["format"]=="sql")echo"-- ".str_replace("\n"," ",connection()->error)."\n";else
dump_csv([connection()->error]);if($Ne)echo"SET IDENTITY_INSERT ".table($R)." OFF;\n";}}function
dumpFilename($Me){return
friendly_url($Me!=""?$Me:(SERVER?:"localhost"));}function
dumpHeaders($Me,$Sg=false){$ai=$_POST["output"];$td=(preg_match('~sql~',$_POST["format"])?"sql":($Sg?"tar":"csv"));header("Content-Type: ".($ai=="gz"?"application/x-gzip":($td=="tar"?"application/x-tar":($td=="sql"||$ai!="file"?"text/plain":"text/csv")."; charset=utf-8")));if($ai=="gz"){ob_start(function($Q){return
gzencode($Q);},1e6);}return$td;}function
dumpFooter(){if($_POST["format"]=="sql")echo"-- ".gmdate("Y-m-d H:i:s e")."\n";}function
importServerPath(){return"adminer.sql";}function
importPrint(){}function
importProcess(){return
false;}function
homepage(){echo'<p class="links">'.($_GET["ns"]==""&&support("database")?'<a href="'.h(ME).'database=">'.'Alter database'."</a>\n":""),(support("scheme")?"<a href='".h(ME)."scheme='>".($_GET["ns"]!=""?'Alter schema':'Create schema')."</a>\n":""),($_GET["ns"]!==""?'<a href="'.h(ME).'schema=">'.'Database schema'."</a>\n":""),(support("privileges")?"<a href='".h(ME)."privileges='>".'Privileges'."</a>\n":"");if($_GET["ns"]!=="")echo(support("routine")?"<a href='#routines'>".'Routines'."</a>\n":""),(support("sequence")?"<a href='#sequences'>".'Sequences'."</a>\n":""),(support("type")?"<a href='#user-types'>".'User types'."</a>\n":""),(support("event")?"<a href='#events'>".'Events'."</a>\n":"");return
true;}function
navigation($Lg){echo"<h1>".adminer()->name()." <span class='version'>".VERSION;$hh=$_COOKIE["adminer_version"];$Hm=(version_compare(VERSION,$hh)<0?h($hh):"").version_iframe();echo" <a href='https://www.adminer.org/#download'".target_blank()." id='version'".($Hm?"":" hidden").">$Hm</a>","</span></h1>\n";if($Lg=="auth"){$ai="";foreach((array)$_SESSION["pwds"]as$Gm=>$ok){foreach($ok
as$N=>$_m){$A=h(get_setting("vendor-$Gm-$N")?:get_driver($Gm));foreach($_m
as$V=>$E){if($A&&$E!==null){$ec=$_SESSION["db"][$Gm][$N][$V];foreach(($ec?array_keys($ec):[""])as$g)$ai
.="<li><a href='".h(auth_url($Gm,$N,$V,$g))."'>($A) ".h("$V@").($N!=""?adminer()->serverName($N):"").h($g!=""?" - $g":"")."</a>\n";}}}}if($ai)echo"<ul id='logins'".on('mouseover','menuOver').on('mouseout','menuOut').">\n$ai</ul>\n";}else{$T=[];if($_POST&&!$Lg&&DB!="")connection()->select_db(DB);if($_GET["ns"]!==""&&!$Lg&&DB!="")$T=table_status('',true);adminer()->syntaxHighlighting($T);adminer()->databasesPrint($Lg);$ga=[];if(DB==""||!$Lg){if(support("sql")){$ga['sql']="<a href='".h(ME)."sql='".bold(isset($_GET["sql"])&&!isset($_GET["import"])).">".'SQL command'."</a>";$ga['import']="<a href='".h(ME)."import='".bold(isset($_GET["import"])).">".'Import'."</a>";}$ga['dump']="<a href='".h(ME)."dump=".url_escape(isset($_GET["table"])?$_GET["table"]:$_GET["select"])."' id='dump'".bold(isset($_GET["dump"])).">".'Export'."</a>";}$Te=$_GET["ns"]!==""&&!$Lg&&DB!="";if($Te&&function_exists('Adminer\alter_table'))$ga['create']='<a href="'.h(ME).'create="'.bold($_GET["create"]==="").">".'Create table'."</a>";$ga=adminer()->menuActions($ga,$Lg);echo($ga?"<p class='links'>\n".implode("\n",$ga)."\n":"");$Zj=[];if($Te){if(function_exists('Adminer\alter_table'))$Zj[]=['Create table',ME."create="];if(support("view"))$Zj[]=['Create view',ME."view="];$Zj[]=['Database schema',ME."schema="];$Ad=['routine'=>['routines','Routines'],'sequence'=>['sequences','Sequences'],'type'=>['user-types','User types'],'event'=>['events','Events'],];foreach($Ad
as$_d=>$Yj){if(support($_d))$Zj[]=[$Yj[1],substr(ME,0,-1)."#$Yj[0]"];}}if(DB!=""&&!$Lg&&support("extension"))$Zj[]=['Extensions',preg_replace('~&ns=[^&]*~','',ME)."ns=#extensions"];$nk=['privileges'=>'Privileges','processlist'=>'Process list','variables'=>'Variables','status'=>'Status',];foreach($nk
as$v=>$X){if(support($v))$Zj[]=[$X,preg_replace('~&(db|ns)=[^&]*~','',ME)."$v="];}echo($Zj?script("jumpSections.unshift(...".json_encode($Zj,JSON_UNESCAPED_UNICODE).");"):"");if($Te){if($T)adminer()->tablesPrint($T);else
echo"<p class='message'>".'No tables.'."</p>\n";}}}function
syntaxHighlighting(array$T){echo
script_src(preg_replace("~\\?.*~","",ME)."?file=jush.js&version=6.3.3+735dd2f9",true);$Og=preg_replace('~<(?=/script)~i','<\\',Driver::jushModule());echo($Og?script("addEventListener('DOMContentLoaded', () => {\n$Og\n});"):"");if(support("sql")){echo"<script".nonce().">\n";if($T){$ag=[];foreach($T
as$R=>$U)$ag[]=js_escape_re($R);echo"var jushLinks = { ".JUSH.":";json_row(js_escape(ME).(support("table")?"table":"select").'=$&','/\b(?<!\$)('.implode('|',$ag).')(?!\$)\b/g',false);$Ik=["sql","check","event","procedure","trigger","view","type","table","processlist"];if(support("routine")&&array_intersect_key($_GET,array_flip($Ik))){foreach(routines()as$J)json_row(js_escape(ME).'function='.url_escape($J["SPECIFIC_NAME"]).'&name=$&','/\b'.js_escape_re($J["ROUTINE_NAME"]).'(?=["`\]]?\()/g',false);}json_row('');echo"};\n";foreach(["bac","bra","sqlite_quo","mssql_bra"]as$X)echo"jushLinks.$X = jushLinks.".JUSH.";\n";if(array_intersect_key($_GET,array_flip(["sql","check","event","procedure","trigger","view"]))){$Qk=(isset($_GET["trigger"])?['INSERT INTO','UPDATE','DELETE FROM']:(isset($_GET["check"])?[]:(isset($_GET["view"])?['SELECT']:null)));$Fa=Driver::jushAutocomplete($T,$Qk);echo($Fa?"addEventListener('DOMContentLoaded', () => { autocompleter = $Fa; });\n":"");}}echo"</script>\n";}echo
script("syntaxHighlighting('".doc_version()."', '".connection()->flavor."');");}function
databasesPrint($Lg){if(support("single_db"))return;$f=adminer()->databases();if(DB&&$f&&!in_array(DB,$f))array_unshift($f,DB);echo"<form>\n<p id='dbs'>\n";hidden_fields_get();$bc=on('mousedown','dbMouseDown').on('change','dbChange');echo"<label title='".'Database'."'>".'DB'.": ".($f?html_select("db",[""=>""]+group_system($f),DB,$bc):"<input name='db' value='".h(DB)."' autocapitalize='off' size='19'>\n")."</label>","<input type='submit' value='".'Use'."'".($f?" class='hidden'":"").">\n";foreach(["import","sql","schema","dump","privileges"]as$X){if(isset($_GET[$X])){echo
input_hidden($X);break;}}echo"</p></form>\n";}function
menuActions(array$ga,$Lg){return$ga;}function
tablesPrint(array$T){echo"<ul id='tables'".on('mouseover','menuOver').on('mouseout','menuOut').">";foreach($T
as$R=>$P){$R="$R";$A=adminer()->tableName($P);if($A!=""&&!$P["dependent"])echo'<li><a href="'.h(ME).'select='.url_escape($R).'"'.bold($_GET["select"]==$R||$_GET["edit"]==$R,"select hover")." title='".'Select data'."'>".'select'."</a> ",(support("table")||support("indexes")?'<a href="'.h(ME).'table='.url_escape($R).'"'.bold(in_array($R,[$_GET["table"],$_GET["create"],$_GET["indexes"],$_GET["foreign"],$_GET["trigger"],$_GET["check"],$_GET["view"]]),(is_view($P)?"view":"structure"))." title='".'Show structure'."'>$A</a>":"<span>$A</span>")."\n";}echo"</ul>\n";}function
showVariables(){return
show_variables();}function
showStatus(){return
show_status();}function
processList(){return
process_list();}function
killProcess($r){return
kill_process($r);}function
formatSizeValue($X){return
format_number($X);}}class
Plugins{private
static$append=['backwardKeys'=>true,'config'=>true,'dumpFormat'=>true,'dumpOutput'=>true,'editFunctions'=>true,'editRowPrint'=>true,];var$plugins;var$disabled=[];var$drivers=[];var$driverFiles=[];var$error='';private$hooks=[];function
__construct($Ei){$Gc=SqlDriver::$drivers;$Ae=" href='https://www.adminer.org/plugins/#use'".target_blank();if($Ei===null){$Ei=[];$Na="adminer-plugins";if(is_dir($Na)){foreach(glob("$Na/*.php")as$l){$Gd=SqlDriver::$drivers;$this->includeOnce($l);foreach(array_diff_key(SqlDriver::$drivers,$Gd)as$r=>$A)$this->driverFiles[$r]=$l;}}if(file_exists("$Na.php")){$Ve=$this->includeOnce("$Na.php");if(is_array($Ve)){foreach($Ve
as$v=>$Bi)$Ei[is_object($Bi)?get_class($Bi):$v]=$Bi;}else$this->error
.=sprintf('%s must <a%s>return an array</a>.',"<b>$Na.php</b>",$Ae)."<br>";}foreach(get_declared_classes()as$ob){if(!$Ei[$ob]&&(preg_match('~^Adminer\w~i',$ob)||is_subclass_of($ob,'Adminer\Plugin'))){$pj=new
\ReflectionClass($ob);$Eb=$pj->getConstructor();if($Eb&&$Eb->getNumberOfRequiredParameters())$this->error
.=sprintf('<a%s>Configure</a> %s in %s.',$Ae,"<b>$ob</b>","<b>$Na.php</b>")."<br>";else$Ei[$ob]=new$ob;}}}$lf=array_filter($Ei,function($Bi){return!is_object($Bi);});if($lf){$this->error
.=sprintf('Every plugin must <a%s>be an object</a>.',$Ae)."<br>";$Ei=array_diff_key($Ei,$lf);}$bl=get_setting("plugins","adminer_config");foreach($Ei
as$v=>$Bi){if($Bi
instanceof
Plugin&&$Bi::$optional){$Ok=idx($bl,get_class($Bi));if($Ok!==null?!$Ok:!$Bi->enabled){$this->disabled[]=$Bi;unset($Ei[$v]);}}}$this->drivers=array_diff_key(SqlDriver::$drivers,$Gc);$this->plugins=$Ei;$ja=new
Adminer;$Ei[]=$ja;$pj=new
\ReflectionObject($ja);foreach($pj->getMethods()as$Ig){foreach($Ei
as$Bi){$A=$Ig->getName();if(method_exists($Bi,$A))$this->hooks[$A][]=$Bi;}}}function
includeOnce($l){return
include_once"./$l";}static
function
pluginName($Bi){return
preg_replace('~^ Adminer\\\\? ~','',preg_replace('~[A-Z]~',' $0',get_class($Bi)));}static
function
describe($Bi){$pc=(method_exists($Bi,'description')?$Bi->description():"");if(!$pc){$pj=new
\ReflectionObject($Bi);if(preg_match('~^/[\s*]+(.+?)(?:\s*\*/)?$~m',$pj->getDocComment(),$_))$pc=$_[1];}$Tj=(method_exists($Bi,'screenshot')?$Bi->screenshot():"");return
h($pc).($Tj?($pc?" ":"")."(<a href='".h($Tj)."'".target_blank().">".'screenshot'."</a>)":"");}static
function
checksum($l){$Fd=str_replace("\r","",file_get_contents($l));$Fd=preg_replace('~\n\tprotected \$translations = array\(.*?\n\t\);~s','',$Fd);return
dechex(crc32($Fd));}function
checksums(){$Hd=array_values($this->driverFiles);foreach($this->plugins
as$Bi){$pj=new
\ReflectionObject($Bi);$Hd[]=$pj->getFileName();}$I=[];foreach($Hd
as$l)$I[basename($l,'.php')]=self::checksum($l);return$I;}static
function
officialChecksums(){return['adminer.js'=>'a0599090','backward-keys'=>'1c017d59','before-unload'=>'9674d220','config'=>'bd5d79e5','dark-switcher'=>'8c201319','database-hide'=>'e304a899','designs'=>'c0a56b18','donation'=>'365aa745','dump-alter'=>'896b579e','dump-bz2'=>'c0d6de78','dump-date'=>'512aad63','dump-json'=>'f8aa6b99','dump-xml'=>'aedd2d3a','dump-zip'=>'96882e78','edit-foreign'=>'d04a0ac8','edit-textarea'=>'a178d7d9','editor-setup'=>'a7dc3a37','editor-views'=>'5c12b185','enum-option'=>'e9005cb0','file-upload'=>'c73ea1dd','foreign-system'=>'634ce119','frames'=>'b0e1d11a','highlight-codemirror'=>'ada4b569','highlight-monaco'=>'95cf93b3','highlight-prism'=>'19933b19','import-csv'=>'ecdf0092','login-ip'=>'57ce81f5','login-otp'=>'d8ae9ea2','login-passkey'=>'c14ec766','login-password-less'=>'e150daac','login-reverse-proxy'=>'24558ea2','login-servers'=>'3bf04d85','login-ssl'=>'c49b04dc','login-table'=>'f3b6e8e','menu-links'=>'55b9b15c','name-patterns'=>'84c10d09','remote-color'=>'c5e74631','row-numbers'=>'aed57871','select-email'=>'c33a2661','select-expression'=>'d743138e','select-foreign'=>'2c6bb6c3','select-image'=>'19dd2499','slugify'=>'7b422f0e','sql-gemini'=>'d65d01df','sql-log'=>'b9aa4ea6','sql-url-length'=>'cd70f1a0','table-indexes-structure'=>'e0b1433','table-structure'=>'f71ec61b','tables-filter'=>'2729bf7','timeout'=>'9e9bce60','version-github'=>'627cadf9','version-noverify'=>'966937e9','clickhouse'=>'f19bf2a2','elastic'=>'bd58c6f1','firebird'=>'43b76aae','igdb'=>'f5829009','imap'=>'bf453795','mongo'=>'5ba1893c','redis'=>'5ffa6741','simpledb'=>'b32161b0',];}function
__call($A,array$gi){$ya=[];foreach($gi
as$v=>$X)$ya[]=&$gi[$v];$I=null;foreach($this->hooks[$A]as$Bi){$Y=call_user_func_array([$Bi,$A],$ya);if($Y!==null){if(!self::$append[$A])return$Y;$I=$Y+(array)$I;}}return$I;}}abstract
class
Plugin{static$optional=false;var$enabled=true;protected$translations=[];function
disable(){$this->enabled=false;return$this;}function
description(){return$this->lang('');}function
screenshot(){return"";}protected
function
lang($s,$oh=null){$ya=func_get_args();$ya[0]=idx($this->translations[LANG],$s)?:$s;return
call_user_func_array('Adminer\lang_format',$ya);}}class
Password{private$password_hash;private$password_matches=null;function
__construct($ti){$this->password_hash=$ti;}function
description(){return'Require a password verified by Adminer';}function
credentials(){$E=get_password();return[SERVER,$_GET["username"],($this->passwordMatches($E)&&!password_required()?"":$E)];}function
login($eg,#[\SensitiveParameter]
$E){if($this->passwordMatches($E))return
true;if(!Driver::$passwords||!password_required())return
false;}protected
function
passwordMatches($E){if($this->password_matches===null)$this->password_matches=(function_exists('password_verify')&&password_verify(strval($E),$this->password_hash));return$this->password_matches;}}Adminer::$instance=(function_exists('adminer_object')?adminer_object():(is_dir("adminer-plugins")||file_exists("adminer-plugins.php")?new
Plugins(null):new
Adminer));SqlDriver::$drivers=["server"=>"MySQL / MariaDB"]+SqlDriver::$drivers;if(!defined('Adminer\DRIVER')){define('Adminer\DRIVER',"server");if(extension_loaded("mysqli")&&$_GET["ext"]!="pdo"){class
Db
extends
\mysqli{static$instance;var$extension="MySQLi",$flavor='';function
__construct(){parent::init();}function
attach(array$N,$V,#[\SensitiveParameter]
$E){mysqli_report(MYSQLI_REPORT_OFF);$Fi=$N["port"];$Vc=("$N[host]$Fi$N[socket]"=="");$Mk=adminer()->connectSsl();$wm=($Mk&&($Mk['key']||$Mk['cert']||$Mk['ca']||isset($Mk['verify'])));if($wm)$this->ssl_set($Mk['key'],$Mk['cert'],$Mk['ca'],'','');$I=@$this->real_connect((!$Vc?$N["host"]:ini_get("mysqli.default_host")),(!$Vc||$V!=""?$V:ini_get("mysqli.default_user")),(!$Vc||$V.$E!=""?$E:ini_get("mysqli.default_pw")),null,($Fi!=""?intval($Fi):ini_get("mysqli.default_port")),($Fi!=""?null:$N["socket"]),($wm?($Mk['verify']!==false?MYSQLI_CLIENT_SSL:64):0));$this->options(MYSQLI_OPT_LOCAL_INFILE,0);return($I?'':$this->error);}function
set_charset($eb){if($this->send_charset($eb))return
true;$this->send_charset('utf8');return$this->query("SET NAMES $eb");}private
function
send_charset($eb){return
adminer()->executeQuery("SET NAMES $eb",function()use($eb){return
parent::set_charset($eb);});}function
select_db($ac){return
adminer()->executeQuery("USE ".idf_escape($ac),function()use($ac){return
parent::select_db($ac);});}function
query($G,$Bj=MYSQLI_STORE_RESULT){return
adminer()->executeQuery($G,function()use($G,$Bj){return
parent::query($G,$Bj);});}function
multi_query($G){return
adminer()->executeQuery($G,function()use($G){return
parent::multi_query($G);});}function
next_result(){return
self::more_results()&&parent::next_result();}function
quote($Q){return"'".$this->escape_string($Q)."'";}function
inTransaction(){return
false;}function
begin(){return(method_exists($this,'begin_transaction')?adminer()->executeQuery("BEGIN",function(){return$this->begin_transaction();}):!!$this->query("BEGIN"));}function
commit($Md=0,$A=null){return
adminer()->executeQuery("COMMIT",function(){return
parent::commit();});}function
rollback($Md=0,$A=null){return
adminer()->executeQuery("ROLLBACK",function(){return
parent::rollback();});}}}elseif(extension_loaded("mysql")&&!((ini_bool("sql.safe_mode")||ini_bool("mysql.allow_local_infile"))&&extension_loaded("pdo_mysql"))){class
Db
extends
SqlDb{private$link;function
attach(array$N,$V,#[\SensitiveParameter]
$E){if(ini_bool("mysql.allow_local_infile"))return
sprintf('Disable %s or enable the %s or %s extension.',"'mysql.allow_local_infile'","MySQLi","PDO_MySQL");$Fi="$N[port]$N[socket]";$A=$N["host"].($Fi!=""?":$Fi":"");$this->link=@mysql_connect(($A!=""?$A:ini_get("mysql.default_host")),($A.$V!=""?$V:ini_get("mysql.default_user")),($A.$V.$E!=""?$E:ini_get("mysql.default_password")),true,131072);if(!$this->link)return
mysql_error();$this->server_info=mysql_get_server_info($this->link);return'';}function
set_charset($eb){return$this->send_charset($eb)||$this->send_charset('utf8');}private
function
send_charset($eb){return
adminer()->executeQuery("SET NAMES $eb",function()use($eb){return
mysql_set_charset($eb,$this->link);});}function
quote($Q){return"'".mysql_real_escape_string($Q,$this->link)."'";}function
select_db($ac){return
adminer()->executeQuery("USE ".idf_escape($ac),function()use($ac){return
mysql_select_db($ac,$this->link);});}function
query($G,$dm=false){$H=adminer()->executeQuery($G,function()use($G,$dm){return@($dm?mysql_unbuffered_query($G,$this->link):mysql_query($G,$this->link));});$this->error="";if(!$H){$this->errno=mysql_errno($this->link);$this->error=mysql_error($this->link);return
false;}if($H===true){$this->affected_rows=mysql_affected_rows($this->link);$this->info=mysql_info($this->link);return
true;}return
new
Result($H);}}class
Result{var$num_rows;private$result;private$offset=0;function
__construct($H){$this->result=$H;$this->num_rows=mysql_num_rows($H);}function
fetch_assoc(){return
mysql_fetch_assoc($this->result);}function
fetch_row(){return
mysql_fetch_row($this->result);}function
fetch_field(){$I=mysql_fetch_field($this->result,$this->offset++);$I->orgtable=$I->table;$I->native_type=idx(["string"=>"varchar","real"=>"double"],$I->type,$I->type);return$I;}}}elseif(extension_loaded("pdo_mysql")){class
Db
extends
PdoDb{var$extension="PDO_MySQL";function
attach(array$N,$V,#[\SensitiveParameter]
$E){$B=[\PDO::MYSQL_ATTR_LOCAL_INFILE=>false];if(isset($_GET["select"]))$B[1012]=false;$Mk=adminer()->connectSsl();if($Mk){if($Mk['key'])$B[\PDO::MYSQL_ATTR_SSL_KEY]=$Mk['key'];if($Mk['cert'])$B[\PDO::MYSQL_ATTR_SSL_CERT]=$Mk['cert'];if($Mk['ca'])$B[\PDO::MYSQL_ATTR_SSL_CA]=$Mk['ca'];if(isset($Mk['verify']))$B[\PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT]=$Mk['verify'];}$He=$N["host"];$Fi=$N["port"];$xk=$N["socket"];return$this->dsn("mysql:charset=utf8".($He!=""?";host=$He":'').($Fi!=""?";port=$Fi":($xk!=""?";unix_socket=$xk":"")),$V,$E,$B);}function
set_charset($eb){return$this->query("SET NAMES $eb");}function
select_db($ac){return$this->query("USE ".idf_escape($ac));}function
query($G,$dm=false){$this->pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,!$dm);return
parent::query($G,$dm);}}}class
Driver
extends
SqlDriver{static$extensions=["MySQLi","MySQL","PDO_MySQL"];static$jush="sql";static$serverSocket=true;var$unsigned=["unsigned","zerofill","unsigned zerofill"];var$functions=["char_length","date","from_unixtime","lower","round","floor","ceil","sec_to_time","time_to_sec","upper"];var$grouping=["avg","count","count distinct","group_concat","max","min","sum"];var$partitionBy=["HASH","LINEAR HASH","KEY","LINEAR KEY","RANGE","LIST"];function
operators($fl){return["=","<",">","<=",">=","!=","&","LIKE","LIKE %%","REGEXP","IN","BETWEEN","FIND_IN_SET","IS NULL","NOT LIKE","NOT REGEXP","NOT IN","IS NOT NULL","SQL"];}static
function
connect($N,$V,#[\SensitiveParameter]
$E){$e=parent::connect($N,$V,$E);if(is_string($e)){if(function_exists('iconv')&&!is_utf8($e)&&strlen($Oj=iconv("windows-1252","utf-8//IGNORE",$e))>strlen($e))$e=$Oj;return$e;}$e->set_charset(charset($e));$e->query("SET sql_quote_show_create = 1, autocommit = 1");$e->flavor=(preg_match('~MariaDB~',$e->server_info)?'maria':'mysql');add_driver(DRIVER,($e->flavor=='maria'?"MariaDB":"MySQL"));return$e;}function
__construct(Db$e){parent::__construct($e);$this->types=['Numbers'=>["tinyint"=>3,"smallint"=>5,"mediumint"=>8,"int"=>10,"bigint"=>20,"decimal"=>66,"float"=>12,"double"=>21],'Date and time'=>["date"=>10,"datetime"=>19,"timestamp"=>19,"time"=>10,"year"=>4],'Strings'=>["char"=>255,"varchar"=>65535,"tinytext"=>255,"text"=>65535,"mediumtext"=>16777215,"longtext"=>4294967295],'Lists'=>["enum"=>65535,"set"=>64],'Binary'=>["bit"=>20,"binary"=>255,"varbinary"=>65535,"tinyblob"=>255,"blob"=>65535,"mediumblob"=>16777215,"longblob"=>4294967295],'Geometry'=>["geometry"=>0,"point"=>0,"linestring"=>0,"polygon"=>0,"multipoint"=>0,"multilinestring"=>0,"multipolygon"=>0,"geometrycollection"=>0],];$this->insertFunctions=["char"=>"md5/sha1/password/encrypt/uuid","binary"=>"md5/sha1","date|time"=>"now",];$this->editFunctions=[number_type()=>"+/-","date"=>"+ interval/- interval","time"=>"addtime/subtime","char|text"=>"concat",];if(min_version('5.7.8',10.2,$e))$this->types['Strings']["json"]=4294967295;if(min_version('',10.7,$e)){$this->types['Strings']["uuid"]=128;$this->insertFunctions['uuid']='uuid';}if(min_version('',10.5,$e)){$this->types['Network']["inet6"]=39;if(min_version('','10.10',$e))$this->types['Network']["inet4"]=15;}if(min_version(9,11.7,$e))$this->types['Numbers']["vector"]=16383;if(min_version(5.7,10.2,$e))$this->generated=["STORED","VIRTUAL"];}function
unconvertFunction(array$j){return(preg_match("~binary~",$j["type"])?"<code class='jush-sql'>UNHEX</code>":($j["type"]=="bit"?doc_link(['sql'=>'bit-value-literals.html'],"<code>b''</code>"):($j["type"]=="vector"?"<code class='jush-sql'>".($this->conn->flavor=='maria'?"VEC_FromText":"STRING_TO_VECTOR")."</code>":(preg_match("~geom|point|linestring|polygon~",$j["type"])?"<code class='jush-sql' title='SRID=4326;POINT(1 2)'>".(min_version(8)?"ST_":"")."GeomFromText</code>":""))));}function
insert($R,array$O){return($O?parent::insert($R,$O):queries("INSERT INTO ".table($R)." ()\nVALUES ()"));}function
insertUpdate($R,array$K,array$Ri){$d=array_keys(reset($K));$Ni="INSERT INTO ".table($R)." (".implode(", ",$d).") VALUES\n";$Em=[];foreach($d
as$v)$Em[$v]="$v = VALUES($v)";$Xk="\nON DUPLICATE KEY UPDATE ".implode(", ",$Em);$Em=[];$w=0;foreach($K
as$O){$Y="(".implode(", ",$O).")";if($Em&&(strlen($Ni)+$w+strlen($Y)+strlen($Xk)>1e6)){if(!queries($Ni.implode(",\n",$Em).$Xk))return
false;$Em=[];$w=0;}$Em[]=$Y;$w+=strlen($Y)+2;}return
queries($Ni.implode(",\n",$Em).$Xk);}function
slowQuery($G,$El){if(min_version('5.7.8','10.1.2')){if($this->conn->flavor=='maria')return"SET STATEMENT max_statement_time=$El FOR $G";elseif(preg_match('~^(SELECT\b)(.+)~is',$G,$_))return"$_[1] /*+ MAX_EXECUTION_TIME(".($El*1000).") */ $_[2]";}}function
convertColumn($s,array$j){if(preg_match("~binary~",$j["type"]))return"HEX($s)";if($j["type"]=="bit")return"BIN($s + 0)";if($j["type"]=="vector")return($this->conn->flavor=='maria'?"VEC_ToText":"VECTOR_TO_STRING")."($s)";if(preg_match("~geom|point|linestring|polygon~",$j["type"])){$Ni=(min_version(8)?"ST_":"");$Lk=$Ni."SRID($s)";return"CONCAT(IF($Lk, CONCAT('SRID=', $Lk, ';'), ''), $Ni"."AsWKT($s))";}return"";}function
convertSearch($s,array$X,array$j){return($this->convertColumn($s,$j)?:(preg_match('~'.text_type().'~',$j["type"])&&!preg_match("~^utf8~",$j["collation"])&&preg_match('~[\x80-\xFF]~',$X['val'])?"CONVERT($s USING ".charset($this->conn).")":$s));}function
typeName(\stdClass$j){$A=parent::typeName($j);if($A!=""){$cm=["TINY"=>"tinyint","SHORT"=>"smallint","LONG"=>"int","INT24"=>"mediumint","LONGLONG"=>"bigint","NEWDECIMAL"=>"decimal","VAR_STRING"=>"varchar","STRING"=>"char",];return
idx($cm,$A,strtolower($A));}$cm=["decimal","tinyint","smallint","int","float","double",7=>"timestamp","bigint","mediumint","date","time","datetime","year",15=>"varchar","bit",242=>"vector",245=>"json","decimal","enum","set","tinytext","mediumtext","longtext","text","varchar","char","geometry",];$I=idx($cm,$j->type,"");return($j->charsetnr==63?str_replace(["text","varchar","char"],["blob","varbinary","binary"],$I):$I);}function
quoteBinary($Oj){return"X".q(bin2hex($Oj));}function
md5($c,array$j){if(is_blob($j)||preg_match('~'.text_type().'~',$j["type"]))return"MD5(".(is_blob($j)||preg_match("~^utf8~",$j["collation"])?$c:"CONVERT($c USING ".charset($this->conn).")").")";}function
warnings(){$H=$this->conn->query("SHOW WARNINGS");if($H&&$H->num_rows){ob_start();print_select_result($H);return
ob_get_clean();}}function
errorLine($G){return(preg_match('~ at line (\d+)$~',$this->conn->error,$_)?(int)$_[1]:0);}function
tableHelp($A,$vf=false){$gg=($this->conn->flavor=='maria');if(information_schema(DB))return
strtolower(str_replace("_","-",DB)."-".($gg?"$A-table/":str_replace("_","-",$A)."-table.html"));if(DB=="sys")return($gg?"sys-schema/":strtolower("sys-".str_replace("_","-",preg_replace('~^x\$~','',$A)).".html"));if(DB=="mysql")return($gg?"mysql$A-table/":"system-schema.html");}function
partitionsInfo($R){$Xd="FROM information_schema.PARTITIONS WHERE TABLE_SCHEMA = ".q(DB)." AND TABLE_NAME = ".q($R);$H=$this->conn->query("SELECT PARTITION_METHOD, PARTITION_EXPRESSION, PARTITION_ORDINAL_POSITION $Xd ORDER BY PARTITION_ORDINAL_POSITION DESC LIMIT 1");$J=($H?$H->fetch_row():null);if(!$J)return[];$I=[];list($I["partition_by"],$I["partition"],$I["partitions"])=$J;$pi=get_key_vals("SELECT PARTITION_NAME, PARTITION_DESCRIPTION $Xd AND PARTITION_NAME != '' ORDER BY PARTITION_ORDINAL_POSITION");$I["partition_names"]=array_keys($pi);$I["partition_values"]=array_values($pi);return$I;}function
checkConstraints($R){$I=parent::checkConstraints($R);return($this->conn->flavor=='maria'?$I:array_map('stripslashes',$I));}function
hasCStyleEscapes(){static$Va;if($Va===null){$Hk=get_val("SHOW VARIABLES LIKE 'sql_mode'",1,$this->conn);$Va=(strpos($Hk,'NO_BACKSLASH_ESCAPES')===false);}return$Va;}function
hasEstimatedRows(){return
true;}function
isSystem($g,$L=""){return
information_schema($g,$L)||in_array($g,["mysql","sys"]);}function
lineComment(){return"#|-- ";}function
engines(){$I=[];foreach(get_rows("SHOW ENGINES")as$J){if(preg_match("~YES|DEFAULT~",$J["Support"]))$I[]=$J["Engine"];}return$I;}function
indexAlgorithms(array$fl){return(preg_match('~^(MEMORY|NDB)$~',$fl["Engine"])?["HASH","BTREE"]:[]);}}function
idf_escape($s){return"`".str_replace("`","``",$s)."`";}function
table($s){return
idf_escape($s);}function
get_databases($Od){$I=get_session("dbs");if($I===null){$G="SELECT SCHEMA_NAME FROM information_schema.SCHEMATA ORDER BY SCHEMA_NAME";$Nk=microtime(true);$I=($Od?slow_query($G):get_vals($G));if(microtime(true)-$Nk>0.1){restart_session();set_session("dbs",$I);stop_session();}}return$I;}function
limit($G,$Z,$x,$vh=0,$gk=" "){return" $G$Z".($x?$gk."LIMIT $x".($vh?" OFFSET $vh":""):"");}function
limit1($R,$G,$Z,$gk="\n"){return
limit($G,$Z,1,0,$gk);}function
db_collation($g,array$tb){static$I;if($I===null)$I=get_key_vals("SELECT SCHEMA_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA");return$I[$g];}function
logged_user(){return
get_val("SELECT CURRENT_USER()");}function
tables_list(){return
get_key_vals("SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME");}function
count_tables(array$f){$I=[];foreach($f
as$g)$I[$g]=count(get_vals("SHOW TABLES IN ".idf_escape($g)));return$I;}function
table_status($A="",$zd=false){$I=[];$G="SELECT ENGINE AS Engine, TABLE_NAME AS Name, TABLE_COMMENT AS Comment FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ".($A!=""?"AND TABLE_NAME = ".q($A):"ORDER BY Name");$L=[];foreach(($zd?[]:get_rows($G))as$J)$L[$J["Name"]]=$J;$Qi=null;foreach(get_rows($zd?$G:"SHOW TABLE STATUS".($A!=""?" LIKE ".q(addcslashes($A,"%_\\")):""))as$J){$Xh=idx($L,$J["Name"]);if($Xh){if($J["Comment"]!==$Xh["Comment"]&&$J["Comment"]!==$Qi)$J["Error"]=$J["Comment"];$Qi=$J["Comment"];$J["Comment"]=$Xh["Comment"];$J["Engine"]=$Xh["Engine"];}if($J["Engine"]=="InnoDB")$J["Comment"]=preg_replace('~(?:(.+); )?InnoDB free: .*~','\1',$J["Comment"]);if(!isset($J["Engine"]))$J["Comment"]="";if($A!="")$J["Name"]=$A;$I[$J["Name"]]=$J;}return$I;}function
is_view(array$S){return$S["Engine"]===null;}function
fk_support(array$S){return
preg_match('~InnoDB|IBMDB2I'.(min_version(5.6)?'|NDB':'').'~i',$S["Engine"]);}function
parse_type($Zd){preg_match('~^([^( ]+)(?:\((.+)\))?( unsigned)?( zerofill)?$~',$Zd,$_);return[$_[1],$_[2],ltrim($_[3].$_[4])];}function
fields($R){$gg=(connection()->flavor=='maria');$I=[];foreach(get_rows("SELECT * FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ".q($R)." ORDER BY ORDINAL_POSITION")as$J){$j=$J["COLUMN_NAME"];$U=$J["COLUMN_TYPE"];$ee=$J["GENERATION_EXPRESSION"];$wd=$J["EXTRA"];preg_match('~^(VIRTUAL|PERSISTENT|STORED)~',$wd,$de);list($bm,$w,$km)=parse_type($U);$h=$J["COLUMN_DEFAULT"];$ic=false;if($h!=""){$gj=$gg;if($gg)$ic=!preg_match("~^('(?:[^'\\\\]|\\\\.|'')*'|NULL|[-+]?[\\d.]+)$~s",$h);elseif(preg_match('~text|json~',$bm)||preg_match('~\bDEFAULT_GENERATED\b~',$wd)){$h=stripslashes($h);$gj=preg_match("~^(_\\w+)?('(?:[^'\\\\]|\\\\.|'')*')$~s",$h,$_);if($gj)$h=$_[2];else$ic=true;}elseif(preg_match("~^[bx]'[\\da-f]*'$~i",$h))$ic=true;if($gj)$h=($h=="NULL"?null:(preg_match("~^'.*'$~s",$h)?stripslashes(idf_unescape($h)):$h));if(preg_match('~binary~',$bm)&&preg_match("~^(?:0x(\\w*)|x'(\\w*)')$~",$h,$_)){$h=pack("H*",$_[1].idx($_,2));$ic=false;}}$I[$j]=["field"=>$j,"full_type"=>$U,"type"=>$bm,"length"=>$w,"unsigned"=>$km,"default"=>($de?($gg?$ee:stripslashes($ee)):$h),"default_sql"=>(!$de&&$ic),"null"=>($J["IS_NULLABLE"]=="YES"),"auto_increment"=>($wd=="auto_increment"),"on_update"=>(preg_match('~\bon update current_timestamp\b~i',$wd)?"CURRENT_TIMESTAMP":""),"collation"=>$J["COLLATION_NAME"],"privileges"=>array_flip(explode(",","$J[PRIVILEGES],where,order")),"comment"=>$J["COLUMN_COMMENT"],"primary"=>($J["COLUMN_KEY"]=="PRI"),"generated"=>($de[1]=="PERSISTENT"?"STORED":$de[1]),"srid"=>$J["SRS_ID"],];}return$I;}function
indexes($R,$Cb=null){$I=[];foreach(get_rows("SHOW INDEX FROM ".table($R),$Cb)as$J){$A=$J["Key_name"];$I[$A]["type"]=($A=="PRIMARY"?"PRIMARY":($J["Index_type"]=="FULLTEXT"?"FULLTEXT":($J["Non_unique"]?(preg_match('~^(SPATIAL|VECTOR)$~',$J["Index_type"])?$J["Index_type"]:"INDEX"):"UNIQUE")));$I[$A]["columns"][]=$J["Column_name"];$I[$A]["lengths"][]=($J["Index_type"]=="SPATIAL"?null:$J["Sub_part"]);$I[$A]["descs"][]=null;$I[$A]["algorithm"]=$J["Index_type"];}return$I;}function
foreign_keys($R){static$xi='(?:`(?:[^`]|``)+`|"(?:[^"]|"")+")';$I=[];$Ob=get_val("SHOW CREATE TABLE ".table($R),1);if($Ob){preg_match_all("~CONSTRAINT ($xi) FOREIGN KEY ?\\(((?:$xi,? ?)+)\\) REFERENCES ($xi)(?:\\.($xi))? \\(((?:$xi,? ?)+)\\)(?: ON DELETE (".driver()->onActions."))?(?: ON UPDATE (".driver()->onActions."))?~",$Ob,$ig,PREG_SET_ORDER);foreach($ig
as$_){preg_match_all("~$xi~",$_[2],$Ak);preg_match_all("~$xi~",$_[5],$ul);$I[idf_unescape($_[1])]=["db"=>idf_unescape($_[4]!=""?$_[3]:$_[4]),"table"=>idf_unescape($_[4]!=""?$_[4]:$_[3]),"source"=>array_map('Adminer\idf_unescape',$Ak[0]),"target"=>array_map('Adminer\idf_unescape',$ul[0]),"on_delete"=>($_[6]?:"RESTRICT"),"on_update"=>($_[7]?:"RESTRICT"),];}}return$I;}function
view($A){return["select"=>preg_replace('~^(?:[^`]|`[^`]*`)*\s+AS\s+~isU','',get_val("SHOW CREATE VIEW ".table($A),1))];}function
collations(){$I=[];foreach(get_rows("SHOW COLLATION")as$J)$I[$J["Charset"]][]=$J["Collation"];ksort($I);foreach($I
as$v=>$X)sort($I[$v]);return$I;}function
information_schema($g,$L=""){return($g=="information_schema")||(min_version(5.5)&&$g=="performance_schema");}function
error(){return
h(preg_replace('~^You have an error.*syntax to use~U',"Syntax error",connection()->error));}function
create_database($g,$sb){return
queries("CREATE DATABASE ".idf_escape($g).($sb?" COLLATE ".q($sb):""));}function
drop_databases(array$f){$I=apply_queries("DROP DATABASE",$f,'Adminer\idf_escape');restart_session();set_session("dbs",null);return$I;}function
rename_database($A,$sb){$I=false;if(create_database($A,$sb)){$T=[];$Jm=[];foreach(tables_list()as$R=>$U){if($U=='VIEW')$Jm[]=$R;else$T[]=$R;}$I=(!$T&&!$Jm)||move_tables($T,$Jm,$A);drop_databases($I?[DB]:[]);}return$I;}function
auto_increment(){$Ea=" PRIMARY KEY";if($_GET["create"]!=""&&$_POST["auto_increment_col"]){foreach(indexes($_GET["create"])as$t){if(in_array($_POST["fields"][$_POST["auto_increment_col"]]["orig"],$t["columns"],true)){$Ea="";break;}if($t["type"]=="PRIMARY")$Ea=" UNIQUE";}}return" AUTO_INCREMENT$Ea";}function
alter_table($R,$A,array$k,array$Qd,$xb,$Yc,$sb,$Da,$oi){$ta=[];foreach($k
as$j){if($j[1]){$h=$j[1][3];if(preg_match('~ GENERATED~',$h)){$j[1][3]=(connection()->flavor=='maria'?"":$j[1][2]);$j[1][2]=$h;}$ta[]=($R!=""?($j[0]!=""?"CHANGE ".idf_escape($j[0]):"ADD"):" ")." ".implode($j[1]).($R!=""?$j[2]:"");}else$ta[]="DROP ".idf_escape($j[0]);}$ta=array_merge($ta,$Qd);$P=($xb!==null?" COMMENT=".q($xb):"").($Yc?" ENGINE=".q($Yc):"").($sb?" COLLATE ".q($sb):"").($Da!=""?" AUTO_INCREMENT=$Da":"");if($oi){$pi=[];if($oi["partition_by"]=='RANGE'||$oi["partition_by"]=='LIST'){foreach($oi["partition_names"]as$v=>$X){$Y=$oi["partition_values"][$v];$pi[]="\n  PARTITION ".idf_escape($X)." VALUES ".($oi["partition_by"]=='RANGE'?"LESS THAN":"IN").($Y!=""?" ($Y)":" MAXVALUE");}}$P
.="\nPARTITION BY $oi[partition_by]($oi[partition])";if($pi)$P
.=" (".implode(",",$pi)."\n)";elseif($oi["partitions"])$P
.=" PARTITIONS ".(+$oi["partitions"]);}elseif($oi===null)$P
.="\nREMOVE PARTITIONING";if($R=="")return
queries("CREATE TABLE ".table($A)." (\n".implode(",\n",$ta)."\n)$P");if($R!=$A)$ta[]="RENAME TO ".table($A);if($P)$ta[]=ltrim($P);return($ta?queries("ALTER TABLE ".table($R)."\n".implode(",\n",$ta)):true);}function
alter_indexes($R,$ta){$cb=[];foreach($ta
as$X)$cb[]=($X[2]=="DROP"?"\nDROP INDEX ".idf_escape($X[1]):"\nADD $X[0] ".($X[0]=="PRIMARY"?"KEY ":"").($X[1]!=""?idf_escape($X[1])." ":"")."(".implode(", ",$X[2]).")");return
queries("ALTER TABLE ".table($R).implode(",",$cb));}function
truncate_tables(array$T){return
apply_queries("TRUNCATE TABLE",$T);}function
drop_views(array$Jm){return
queries("DROP VIEW ".implode(", ",array_map('Adminer\table',$Jm)));}function
drop_tables(array$T){return
queries("DROP TABLE ".implode(", ",array_map('Adminer\table',$T)));}function
move_tables(array$T,array$Jm,$ul){$vj=[];foreach($T
as$R)$vj[]=table($R)." TO ".idf_escape($ul).".".table($R);if(!$vj||queries("RENAME TABLE ".implode(", ",$vj))){$mc=[];foreach($Jm
as$R)$mc[table($R)]=view($R);connection()->select_db($ul);$g=idf_escape(DB);foreach($mc
as$A=>$Im){if(!queries("CREATE VIEW $A AS ".str_replace(" $g."," ",$Im["select"]))||!queries("DROP VIEW $g.$A"))return
false;}return
true;}return
false;}function
copy_tables(array$T,array$Jm,$ul){queries("SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO'");foreach($T
as$R){$A=($ul==DB?table("copy_$R"):idf_escape($ul).".".table($R));if(($_POST["overwrite"]&&!queries("\nDROP TABLE IF EXISTS $A"))||!queries("CREATE TABLE $A LIKE ".table($R))||!queries("INSERT INTO $A SELECT * FROM ".table($R)))return
false;foreach(get_rows("SHOW TRIGGERS LIKE ".q(addcslashes($R,"%_\\")))as$J){$Tl=$J["Trigger"];list($id,$qh)=trigger_event($J);if(!queries("CREATE TRIGGER ".($ul==DB?idf_escape("copy_$Tl"):idf_escape($ul).".".idf_escape($Tl))." $J[Timing] $id".($qh!=""?" $qh":"")." ON $A FOR EACH ROW\n$J[Statement];"))return
false;}}foreach($Jm
as$R){$A=($ul==DB?table("copy_$R"):idf_escape($ul).".".table($R));$Im=view($R);if(($_POST["overwrite"]&&!queries("DROP VIEW IF EXISTS $A"))||!queries("CREATE VIEW $A AS $Im[select]"))return
false;}return
true;}function
trigger_event(array$J){$kd=explode(",",$J["Event"]);$I=[];foreach(["DELETE","INSERT","UPDATE"]as$id){if(in_array($id,$kd))$I[]=$id;}$I=implode(" OR ",$I);if(in_array("UPDATE",$kd)&&min_version('','12.0.1')&&preg_match('~\s(?:BEFORE|AFTER)\s+(.+?)\s+ON\s~is',get_val("SHOW CREATE TRIGGER ".idf_escape($J["Trigger"]),2),$_)&&preg_match('~\bOF\s+(.+)~is',$_[1],$qh))return["$I OF",$qh[1]];return[$I,""];}function
trigger($A,$R){if($A=="")return[];$K=get_rows("SHOW TRIGGERS WHERE `Trigger` = ".q($A));$I=reset($K);if($I)list($I["Event"],$I["Of"])=trigger_event($I);return($I?:[]);}function
triggers($R){$I=[];foreach(get_rows("SHOW TRIGGERS LIKE ".q(addcslashes($R,"%_\\")))as$J){list($id)=trigger_event($J);$I[$J["Trigger"]]=[$J["Timing"],$id];}return$I;}function
trigger_options(){return["Timing"=>["BEFORE","AFTER"],"Event"=>(min_version('','12.0.1')?["INSERT","UPDATE","UPDATE OF","DELETE","INSERT OR UPDATE","INSERT OR UPDATE OF","DELETE OR INSERT","DELETE OR UPDATE","DELETE OR UPDATE OF","DELETE OR INSERT OR UPDATE","DELETE OR INSERT OR UPDATE OF",]:["INSERT","UPDATE","DELETE"]),"Type"=>["FOR EACH ROW"],];}function
routine($A,$U){$K=get_rows("SELECT PARAMETER_NAME, DTD_IDENTIFIER, PARAMETER_MODE, COLLATION_NAME".(support("routine_default")?", PARAMETER_DEFAULT":"")."
FROM information_schema.PARAMETERS
WHERE SPECIFIC_SCHEMA = DATABASE() AND ROUTINE_TYPE = '$U' AND SPECIFIC_NAME = ".q($A)."
ORDER BY ORDINAL_POSITION");$k=[];foreach($K
as$J){$Zd=$J["DTD_IDENTIFIER"];list($bm,$w,$km)=parse_type($Zd);$k[]=["field"=>$J["PARAMETER_NAME"],"type"=>$bm,"length"=>$w,"unsigned"=>$km,"null"=>true,"full_type"=>$Zd,"inout"=>($U=="FUNCTION"?"":$J["PARAMETER_MODE"]),"collation"=>$J["COLLATION_NAME"],"default"=>$J["PARAMETER_DEFAULT"],];}$I=connection()->query("SELECT
	ROUTINE_COMMENT comment,
	ROUTINE_DEFINITION definition,
	LOWER(EXTERNAL_LANGUAGE) language,
	IF(DEFINER = CURRENT_USER(), '', DEFINER) definer,
	IF(IS_DETERMINISTIC = 'YES', 'DETERMINISTIC', 'NOT DETERMINISTIC') is_deterministic,
	SQL_DATA_ACCESS data_access,
	CONCAT('SQL SECURITY ', SECURITY_TYPE) security
FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = '$U' AND ROUTINE_NAME = ".q($A))->fetch_assoc();if(!$I)return[];if($I['language']!='javascript'&&preg_match('~^[^\'"]+(?=[\'"])~',$I['definition'],$_)){$Nb=get_val("SHOW CREATE $U ".idf_escape($A),2);$F=strpos($Nb,"\n$_[0]");if($F)$I['definition']=substr($Nb,$F+1);}$I['options']=["DEFINER"=>$I['definer'],"DETERMINISTIC"=>$I['is_deterministic'],"SQL_DATA_ACCESS"=>$I['data_access'],"SQL_SECURITY"=>$I['security'],"COMMENT"=>$I['comment'],];if($k&&$k[0]['field']=='')$I['returns']=array_shift($k);$I['fields']=$k;return$I;}function
routines(){return
get_rows("SELECT SPECIFIC_NAME, ROUTINE_NAME, ROUTINE_TYPE, DTD_IDENTIFIER FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()");}function
routine_languages(){return(min_version(9,99)?["sql"=>"sql","javascript"=>"js"]:[]);}function
routine_options($Gj){return["DEFINER"=>[],"DETERMINISTIC"=>["NOT DETERMINISTIC","DETERMINISTIC"],"SQL_DATA_ACCESS"=>["CONTAINS SQL","NO SQL","READS SQL DATA","MODIFIES SQL DATA"],"SQL_SECURITY"=>["SQL SECURITY DEFINER","SQL SECURITY INVOKER"],"COMMENT"=>[],];}function
routine_id($A,array$J){return
idf_escape($A);}function
last_id($H){return
get_val("SELECT LAST_INSERT_ID()");}function
explain(Db$e,$G){return$e->query("EXPLAIN ".(min_version(5.7)?"":"PARTITIONS ").$G);}function
found_rows(array$S,array$Z){return($Z||$S["Engine"]!="InnoDB"?null:$S["Rows"]);}function
create_sql($R,$Da,$Vk){$I=get_val("SHOW CREATE TABLE ".table($R),1);$I=preg_replace('~(?<=^CREATE TABLE )`(?:[^`]|``)+`~',addcslashes(table($R),'\\$'),$I);if(!$Da)$I=preg_replace('~(\n\)[^\n]*?) AUTO_INCREMENT=\d+~','\1',$I);return$I;}function
truncate_sql($R){return"TRUNCATE ".table($R);}function
use_sql($ac,$Vk=""){$A=idf_escape($ac);$I="";if(preg_match('~CREATE~',$Vk)&&($Nb=get_val("SHOW CREATE DATABASE $A",1))){set_utf8mb4($Nb);if($Vk=="DROP+CREATE")$I="DROP DATABASE IF EXISTS $A;\n";$I
.="$Nb;\n";}return$I."USE $A";}function
trigger_sql($R){$I="";foreach(get_rows("SHOW TRIGGERS LIKE ".q(addcslashes($R,"%_\\")),null,"-- ")as$J){list($J["Event"],$J["Of"])=trigger_event($J);$I
.="\n".create_trigger(" ON ".table($J["Table"]),$J+["Type"=>"FOR EACH ROW"]).";\n";}return$I;}function
show_variables(){return
get_rows("SHOW VARIABLES");}function
show_status(){return
get_rows("SHOW STATUS");}function
process_list(){return
get_rows("SHOW FULL PROCESSLIST");}function
convert_field(array$j){return
driver()->convertColumn(idf_escape($j["field"]),$j);}function
unconvert_field(array$j,$I){if(preg_match("~binary~",$j["type"]))$I="UNHEX($I)";if($j["type"]=="bit")$I="CONVERT(b$I, UNSIGNED)";if($j["type"]=="vector")$I=(connection()->flavor=='maria'?"VEC_FromText":"STRING_TO_VECTOR")."($I)";if(preg_match("~geom|point|linestring|polygon~",$j["type"])){$Lk=+$j["srid"];if(preg_match("~^'SRID=(\\d+);(.*)~is",$I,$_)){$Lk=$_[1];$I="'$_[2]";}$I=(min_version(8)?"ST_":"")."GeomFromText($I, $Lk)";}return$I;}function
support($_d){return
preg_match('~^(comment|columns|copy|database|drop_col|dump|event|indexes|kill|privileges|move_col|procedure|processlist|routine|sql|status|table|trigger|variables|view'.(min_version(8)?'|descidx':'').(min_version('8.0.16','10.2.1')?'|check':'').(min_version(8,99)?'|fast_status':'').(min_version(99,'11.8')?'|routine_default':'').')$~',$_d);}function
kill_process($r){return
queries("KILL ".number($r));}function
max_connections(){return
get_val("SELECT @@max_connections");}function
types($vd=false){return[];}function
type_values($r){return"";}function
type_definition($r){return["kind"=>"","definition"=>""];}function
schemas(){return[];}function
get_schema(){return"";}function
set_schema($L,$Cb=null){return
true;}function
schema_comment($L){return"";}function
set_schema_comment($L,$xb){return
true;}}define('Adminer\JUSH',Driver::$jush);define('Adminer\SERVER',"".$_GET[DRIVER]);define('Adminer\DB',"$_GET[db]");define('Adminer\ME',preg_replace('~\?.*~','',relative_uri()).'?'.(sid()?SID.'&':'').($_GET["ext"]?"ext=".url_escape($_GET["ext"]).'&':'').(isset($_GET[DRIVER])?DRIVER."=".url_escape(SERVER).'&':'').(isset($_GET["username"])?"username=".url_escape($_GET["username"]).'&':'').(isset($_GET["db"])?'db='.url_escape(DB).'&'.(isset($_GET["ns"])?"ns=".url_escape($_GET["ns"])."&":""):''));if(isset($_GET["manifest"])){header("Content-Type: application/manifest+json; charset=utf-8");header("Cache-Control: no-cache");echo
json_encode(adminer()->manifest(),JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);exit;}function
page_header($Gl,$i="",$Ta=[],$Hl="",$kh=false,$Cc=""){if($kh){header("HTTP/1.1 404 Not Found");$i=($i?:'Not found.');}page_headers();if(is_ajax()&&$i){page_messages($i);exit;}if(!ob_get_level())ob_start('ob_gzhandler',4096);$Il=$Gl.($Hl!=""?": $Hl":"");$Jl=strip_tags($Il.(SERVER!=""&&SERVER!="localhost"?h(" - ".SERVER):"")." - ".adminer()->name());echo'<!DOCTYPE html>
<html lang=\'en\' dir=\'ltr\' class=\'ltr nojs\'>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta name="robots" content="noindex">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>',$Jl,'</title>
<link rel="stylesheet" href="',h(preg_replace("~\\?.*~","",ME)."?file=default.css&version=6.3.3+735dd2f9"),'">
';$Sb=adminer()->css();if(is_int(key($Sb)))$Sb=array_fill_keys($Sb,'light');$te=in_array('light',$Sb)||in_array('',$Sb);$qe=in_array('dark',$Sb)||in_array('',$Sb);$Wb=($te?($qe?null:false):($qe?:null));$xg=" media='(prefers-color-scheme: dark)'";if($Wb!==false)echo"<link rel='stylesheet'".($Wb?"":$xg)." href='".h(preg_replace("~\\?.*~","",ME)."?file=dark.css&version=6.3.3+735dd2f9")."'>\n";echo"<meta name='color-scheme' content='".($Wb===null?"light dark":($Wb?"dark":"light"))."'>\n",script_src(preg_replace("~\\?.*~","",ME)."?file=functions.js&version=6.3.3+735dd2f9");if(adminer()->head($Wb))echo"<link rel='icon' href='data:image/gif;base64,"."R0lGODlhEAAQAJEAAAQCBPz+/PwCBAROZCH5BAEAAAAALAAAAAAQABAAAAI2hI+pGO1rmghihiUdvUBnZ3XBQA7f05mOak1RWXrNq5nQWHMKvuoJ37BhVEEfYxQzHjWQ5qIAADs='>\n","<link rel='apple-touch-icon' href='".h(preg_replace("~\\?.*~","",ME)."?file=logo.svg&version=6.3.3+735dd2f9")."'>\n";if(adminer()->manifest())echo"<link rel='manifest' href='".h(preg_replace('~\?.*~','',ME)."?manifest=")."' crossorigin='use-credentials'>\n";foreach($Sb
as$rm=>$Mg){$b=($Mg=='dark'&&!$Wb?$xg:($Mg=='light'&&$qe?" media='(prefers-color-scheme: light)'":""));echo"<link rel='stylesheet'$b href='".h($rm)."'>\n";}echo"\n<body class='";adminer()->bodyClass();echo"'>\n",script((isset($_COOKIE["adminer_version"])||!adminer()->verifyVersion()?"":"onload = partial(verifyVersion, '".VERSION."');\n")."
const offlineMessage = '".js_escape('You are offline.')."';
const numberFormat = '".js_escape('#,##0')."';
const numberDigits = '".js_escape('0123456789')."';
const urlSeparators = '".js_escape(ini_get("arg_separator.input"))."';"),"<div id='help' class='jush-".JUSH." jsonly hidden'".on('mouseover','helpKeep').on('mouseout','helpMouseout')."></div>\n",($Ta!==null?"<div aria-owns='breadcrumb jump-form'></div>\n":""),"<div id='content' role='main'>\n","<span id='menuopen' class='jsonly'".on('click','menuToggle')."><button title='".'Menu'."' class='icon icon-move' aria-expanded='false'></button></span>\n";if($Ta!==null){$zf=(class_exists('Adminer\Db')&&connection());$y=substr(preg_replace('~\b(username|db|ns)=[^&]*&~','',ME),0,-1);echo'<p id="breadcrumb" role="navigation">'.($zf?jump_input():'').'<a href="'.h($y?:".").'">'.get_driver(DRIVER).'</a> » ';$y=substr(preg_replace('~&(db|ns)=[^&]*~','',ME),0,-1);$N=adminer()->serverName(SERVER);$N=($N!=""?$N:'Server');if($Ta===false)echo"$N\n";else{echo"<a href='".h($y.(DB!=""&&support("single_db")?"&db=":""))."' accesskey='1' title='Alt+Shift+1'>$N</a> » ";$Yj="";if(is_string($Ta)){$Yj=$Ta;$Ta=[];}if($_GET["ns"]!=""||(DB!=""&&is_array($Ta))){$cc="$y&db=".url_escape(DB).(support("scheme")?"&ns=":"").(support("single_table")?"&select=":"");echo'<a href="'.h($cc.($_GET["ns"]==""?$Yj:"")).'">'.h(DB).'</a> » ';}if(is_array($Ta)){if($_GET["ns"]!="")echo'<a href="'.h(substr(ME,0,-1).$Yj).'">'.h($_GET["ns"]).'</a> » ';foreach($Ta
as$v=>$X){$oc=(is_array($X)?$X[1]:h($X));if($oc!="")echo"<a href='".h(ME."$v=").url_escape(is_array($X)?$X[0]:$X)."'>$oc</a> » ";}}echo"$Gl\n";}if($zf){echo"<form id='jump-form'>\n";hidden_fields_get();echo(DB!=""?input_hidden("db",DB):""),(isset($_GET["ns"])?input_hidden("ns",$_GET["ns"]):""),"</form>\n",script("jumpSetup();");}}echo"<h2 id='title'>$Il$Cc</h2>\n","<div id='ajaxstatus' role='status' class='jsonly'></div>\n";restart_session();page_messages($i);adminer()->serviceWorker();$f=&get_session("dbs");if(DB!=""&&$f&&!in_array(DB,$f,true))$f=null;stop_session();define('Adminer\PAGE_HEADER',1);ob_flush();flush();if($kh){page_footer($kh===true?"":$kh);exit;}}function
service_worker(){$sj=has_passwords();$pb=($sj?"navigator.serviceWorker.register('".js_escape(preg_replace('~\?.*~','',ME)."?file=worker.js&version=6.3.3+735dd2f9")."', {scope: location.pathname}).catch(() => {});":"navigator.serviceWorker.getRegistration().then(registration => registration && registration.unregister());
	caches.keys().then(keys => keys.forEach(key => key.startsWith('adminer-') && caches.delete(key)));");echo
script("if (navigator.serviceWorker) {\n\t$pb\n}");}function
has_passwords(){foreach((array)$_SESSION["pwds"]as$ok){foreach($ok
as$_m){foreach($_m
as$E){if($E!==null)return
true;}}}return
false;}function
page_headers(){header("Content-Type: text/html; charset=utf-8");header("Cache-Control: no-cache");header("X-Frame-Options: deny");header("X-XSS-Protection: 0");header("X-Content-Type-Options: nosniff");header("Referrer-Policy: origin-when-cross-origin");foreach(adminer()->csp(csp())as$Rb){$xe=[];foreach($Rb
as$v=>$X)$xe[]="$v $X";header("Content-Security-Policy: ".implode("; ",$xe));}adminer()->headers();}function
csp(){return[["script-src"=>"'self' 'unsafe-inline' 'nonce-".get_nonce()."' 'strict-dynamic'","connect-src"=>"'self' https://www.adminer.org","frame-src"=>"https://www.adminer.org","object-src"=>"'none'","base-uri"=>"'none'","form-action"=>"'self'",],];}function
design_checksums(){$xm=[];foreach(array_keys(adminer()->css())as$rm)$xm[preg_replace('~\?.*~','',$rm)]=true;$I=[];foreach(["adminer.css","adminer-dark.css"]as$l){if($xm[$l]&&file_exists($l)){preg_match('~^/\* Adminer design ([-\w]+) \*/~',file_get_contents($l),$_);$I[$l]=[(string)$_[1],Plugins::checksum($l)];}}return$I;}function
official_design_checksums(){return['adminer-dark/adminer-dark.css'=>'a26bcd7b','brade/adminer.css'=>'be4161f0','bueltge/adminer.css'=>'1a8f00b4','cpanel/adminer.css'=>'59ce604e','dracula/adminer-dark.css'=>'cfaf61dd','esterka/adminer.css'=>'1f805f36','flat/adminer.css'=>'49a61af9','galkaev/adminer-dark.css'=>'16c46f94','haeckel/adminer.css'=>'147a3565','hever/adminer.css'=>'c9d1d11c','konya/adminer.css'=>'2b409696','lavender-light/adminer.css'=>'bf03f5d7','lucas-sandery/adminer.css'=>'6596353','mancave/adminer-dark.css'=>'d9169f12','mvt/adminer.css'=>'ebd3afdc','nette/adminer.css'=>'a8babfc5','ng9/adminer.css'=>'488583cf','nicu/adminer.css'=>'bded6cdf','pappu687/adminer.css'=>'b58d128c','paranoiq/adminer.css'=>'64d27e5','pepa-linha/adminer.css'=>'baf25f0','pokorny/adminer.css'=>'ee9eea6d','price/adminer.css'=>'81be9a85','rmsoft/adminer.css'=>'6cd4a237','rmsoft_blue-dark/adminer.css'=>'32102a8','rmsoft_blue/adminer.css'=>'7d8d5b18','win98/adminer.css'=>'d20077a7',];}function
version_iframe(){return(isset($_COOKIE["adminer_version"])||!adminer()->verifyVersion()?"":"<noscript><iframe sandbox src='https://www.adminer.org/version/?current=".VERSION."&amp;noscript=1'></iframe></noscript>");}function
get_nonce(){static$jh;if(!$jh)$jh=base64_encode(rand_string());return$jh;}function
page_messages($i){$qm=preg_replace('~^[^?]*~','',$_SERVER["REQUEST_URI"]);$Dg=idx($_SESSION["messages"],$qm);if($Dg){echo"<div class='message'>".implode("</div>\n<div class='message'>",$Dg)."</div>".script("messagesPrint();");unset($_SESSION["messages"][$qm]);}if($i)echo"<div class='error'>$i</div>\n";if(adminer()->error)echo"<div class='error'>".adminer()->error."</div>\n";}function
page_footer($Lg=""){echo"</div>\n\n<div id='foot' class='foot'>\n<div id='menu' role='navigation' aria-label='".'Menu'."'>\n";adminer()->navigation($Lg);echo"</div>\n";if($Lg!="auth")echo'<form method="post">
<p class="logout">
<span title="Username">',h($_GET["username"])."\n",'</span>
<input type=\'submit\' name=\'logout\' value=\'Logout\' id=\'logout\'>
',adminer()->donation()."\n",input_token(),'</form>
';echo"</div>\n\n",script("setupSubmitHighlight(document);");}function
int32($Ug){while($Ug>=2147483648)$Ug-=4294967296;while($Ug<=-2147483649)$Ug+=4294967296;return(int)$Ug;}function
long2str(array$W,$Lm){$Oj='';foreach($W
as$X)$Oj
.=pack('V',$X);if($Lm)return
substr($Oj,0,end($W));return$Oj;}function
str2long($Oj,$Lm){$W=array_values(unpack('V*',str_pad($Oj,4*ceil(strlen($Oj)/4),"\0")));if($Lm)$W[]=strlen($Oj);return$W;}function
xxtea_mx($Vm,$Um,$Yk,$Af){return
int32((($Vm>>5&0x7FFFFFF)^$Um<<2)+(($Um>>3&0x1FFFFFFF)^$Vm<<4))^int32(($Yk^$Um)+($Af^$Vm));}function
encrypt_string($Sk,$v){if($Sk=="")return"";$v=array_values(unpack("V*",pack("H*",md5($v))));$W=str2long($Sk,true);$Ug=count($W)-1;$Vm=$W[$Ug];$Um=$W[0];$Zi=floor(6+52/($Ug+1));$Yk=0;while($Zi-->0){$Yk=int32($Yk+0x9E3779B9);$Lc=$Yk>>2&3;for($ci=0;$ci<$Ug;$ci++){$Um=$W[$ci+1];$Tg=xxtea_mx($Vm,$Um,$Yk,$v[$ci&3^$Lc]);$Vm=int32($W[$ci]+$Tg);$W[$ci]=$Vm;}$Um=$W[0];$Tg=xxtea_mx($Vm,$Um,$Yk,$v[$ci&3^$Lc]);$Vm=int32($W[$Ug]+$Tg);$W[$Ug]=$Vm;}return
long2str($W,false);}function
decrypt_string($Sk,$v){if($Sk=="")return"";if(!$v)return
false;$v=array_values(unpack("V*",pack("H*",md5($v))));$W=str2long($Sk,false);$Ug=count($W)-1;$Vm=$W[$Ug];$Um=$W[0];$Zi=floor(6+52/($Ug+1));$Yk=int32($Zi*0x9E3779B9);while($Yk){$Lc=$Yk>>2&3;for($ci=$Ug;$ci>0;$ci--){$Vm=$W[$ci-1];$Tg=xxtea_mx($Vm,$Um,$Yk,$v[$ci&3^$Lc]);$Um=int32($W[$ci]-$Tg);$W[$ci]=$Um;}$Vm=$W[$Ug];$Tg=xxtea_mx($Vm,$Um,$Yk,$v[$ci&3^$Lc]);$Um=int32($W[0]-$Tg);$W[0]=$Um;$Yk=int32($Yk-0x9E3779B9);}return
long2str($W,true);}$_i=[];if($_COOKIE["adminer_permanent"]){foreach(explode(" ",$_COOKIE["adminer_permanent"])as$X){list($v)=explode(":",$X);$_i[$v]=$X;}}function
add_invalid_login(){$La=get_temp_dir()."/adminer-invalid";foreach(glob("$La*")?:[$La]as$l){$n=file_open_lock($l);if($n)break;}if(!$n)$n=file_open_lock("$La-".rand_string());if(!$n)return;$nf=json_decode(stream_get_contents($n),true);$Dl=time();if($nf){foreach($nf
as$of=>$X){if($X[0]<$Dl)unset($nf[$of]);}}$lf=&$nf[adminer()->bruteForceKey()];if(!$lf)$lf=[$Dl+30*60,0];$lf[1]++;file_write_unlock($n,json_encode($nf));}function
check_invalid_login(array&$_i){$nf=[];foreach(glob(get_temp_dir()."/adminer-invalid*")as$l){$n=file_open_lock($l);if($n){$nf=json_decode(stream_get_contents($n),true);file_unlock($n);break;}}$v=adminer()->bruteForceKey();$lf=idx($nf,$v,[]);$ih=($lf[1]>29?$lf[0]-time():0);if($ih>0){$i=lang_format(['Too many unsuccessful logins, try again in %d minute.','Too many unsuccessful logins, try again in %d minutes.'],ceil($ih/60));if($_SERVER["HTTP_X_FORWARDED_FOR"]!=""&&$v==$_SERVER["REMOTE_ADDR"])$i
.='<br>'.sprintf('Use the %s <a%s>plugin</a> if Adminer runs behind a reverse proxy.','<b>login-reverse-proxy</b>'," href='https://www.adminer.org/plugins/?version=".VERSION."'".target_blank());auth_error($i,$_i,false);}}function
password_required(){static$I;if($I===null){$I=(bool)get_session("password_required");if(!$I){$Qb=adminer()->credentials();$I=!is_object(Driver::connect($Qb[0],$Qb[1],""));if($I)set_session("password_required",true);}}return$I;}function
require_password_link($E){$Qg="<a href='https://www.adminer.org/password/'".target_blank().">".'More options'."</a>";if(!function_exists('password_hash'))return" $Qg";$Ci=($E!==null?$E:base64_encode(substr(hex2bin(rand_string()),0,12)));$we=password_hash($Ci,PASSWORD_DEFAULT);$l="adminer-plugins.php";$pd=file_exists("adminer-plugins.php");if($pd)$jf=($E!==null?sprintf('Add this line to %s to require the entered password:',"<b>$l</b>"):sprintf('Add this line to %s to require the password %s:',"<b>$l</b>","<b>$Ci</b>"));else{$l="<button name='password_less' value='".h($we)."' class='link'>$l</button>";$jf=($E!==null?sprintf('Save %s next to Adminer to require the entered password:',$l):sprintf('Save %s next to Adminer to require the password %s:',$l,"<b>$Ci</b>"));}$Yf="\t<a>new</a> Adminer\\Password(<span class='jush-apo'>'".h($we)."'</span>),";$I="<p>$jf
<pre><code class='jush'>".($pd?$Yf:"&lt;?php\n<a>return</a> <a>array</a>(\n$Yf\n);")."</code></pre>
<p>$Qg
";return" <a href='#password-less' class='toggle'>".'Require a password.'."</a>
<div id='password-less' class='hidden'>".($pd?$I:"<form method='post'>\n".$I.input_token()."</form>")."</div>";}if(preg_match('~^[-\w$./]+$~',$_POST["password_less"])&&verify_token()){header("Content-Type: application/octet-stream");header("Content-Disposition: attachment; filename=adminer-plugins.php");echo"<?php\nreturn array(\n\tnew Adminer\\Password('$_POST[password_less]'),\n);\n";exit;}$Ca=$_POST["auth"];if($Ca&&(!adminer()->verifyLoginToken()||verify_token())){session_regenerate_id();$Gm=$Ca["driver"];$N=$Ca["server"];$V=$Ca["username"];$E=(string)$Ca["password"];$g=$Ca["db"];set_password($Gm,$N,$V,$E);$_SESSION["db"][$Gm][$N][$V][$g]=true;if($Ca["permanent"]){$v=implode("-",array_map('base64_encode',[$Gm,$N,$V,$g]));$Ti=adminer()->permanentLogin(true);$_i[$v]="$v:".base64_encode($Ti?encrypt_string($E,$Ti):"");cookie("adminer_permanent",implode(" ",$_i));}if(!array_diff(array_keys($_POST),["auth","token"])||$Gm!=DRIVER||$N!=SERVER||$V!==$_GET["username"]||$g!=DB)redirect(auth_url($Gm,$N,$V,$g));}elseif($_POST["logout"]&&(!$_SESSION["token"]||verify_token())){Driver::disconnect();foreach(["pwds","db","dbs","queries"]as$v)set_session($v,null);unset_permanent($_i);redirect(substr(preg_replace('~\b(username|db|ns)=[^&]*&~','',ME),0,-1),'Logout successful.'.' '.sprintf('Thanks for using Adminer. Consider <a%s>donating</a>.'," href='https://www.adminer.org/donation/'".target_blank()));}elseif($_i&&!$_SESSION["pwds"]){session_regenerate_id();$Ti=adminer()->permanentLogin();foreach($_i
as$v=>$X){list(,$nb)=explode(":",$X);list($Gm,$N,$V,$g)=array_map('base64_decode',explode("-",$v));set_password($Gm,$N,$V,decrypt_string(base64_decode($nb),$Ti));$_SESSION["db"][$Gm][$N][$V][$g]=true;}}function
unset_permanent(array&$_i){foreach($_i
as$v=>$X){list($Gm,$N,$V,$g)=array_map('base64_decode',explode("-",$v));if($Gm==DRIVER&&$N==SERVER&&$V==$_GET["username"]&&$g==DB)unset($_i[$v]);}cookie("adminer_permanent",implode(" ",$_i));}function
auth_error($i,array&$_i,$mf=true){$pk=session_name();if(isset($_GET["username"])){header("HTTP/1.1 403 Forbidden");if(($_COOKIE[$pk]||$_GET[$pk])&&!$_SESSION["token"])$i='Session expired. Please log in again.';elseif($mf&&($E=get_password())!==null){restart_session();add_invalid_login();if($E===false)$i
.=($i?'<br>':'').sprintf('Master password expired. <a href="https://www.adminer.org/en/extension/"%s>Implement</a> the %s method to make it permanent.',target_blank(),'<code>permanentLogin()</code>');set_password(DRIVER,SERVER,$_GET["username"],null);unset_permanent($_i);}}if(!$_COOKIE[$pk]&&$_GET[$pk]&&ini_bool("session.use_only_cookies"))$i='Session support must be enabled.';$gi=session_get_cookie_params();cookie("adminer_key",($_COOKIE["adminer_key"]?:rand_string()),$gi["lifetime"]);if(!is_string($_SESSION["token"]))$_SESSION["token"]=rand_string();page_header('Login',$i,null);echo"<form method='post'>\n","<div>";if($_SERVER["HTTP_SEC_FETCH_SITE"]=="same-origin"&&hidden_fields($_POST,["auth","token"]))echo"<p class='message'>".'The action will be performed after successful login with the same credentials.'."\n";echo
input_token(),"</div>\n";adminer()->loginForm();echo"</form>\n";page_footer("auth");exit;}if(isset($_GET["username"])&&!class_exists('Adminer\Db')){unset($_SESSION["pwds"][DRIVER]);unset_permanent($_i);page_header('No extension',sprintf('None of the supported PHP extensions (%s) are available.',implode(", ",Driver::$extensions)),false);page_footer("auth");exit;}$e='';if(isset($_GET["username"])&&is_string(get_password())){check_invalid_login($_i);$Qb=adminer()->credentials();$e=Driver::connect($Qb[0],$Qb[1],$Qb[2]);if(is_object($e)){Db::$instance=$e;Driver::$instance=new
Driver($e);if($e->flavor)save_settings(["vendor-".DRIVER."-".SERVER=>get_driver(DRIVER)]);}}$eg=null;if(!is_object($e)||($eg=adminer()->login($_GET["username"],get_password()))!==true){$i=(is_string($e)?nl_br(h($e)):(is_string($eg)?$eg:'Invalid credentials.')).(preg_match('~^ | $~',get_password())?'<br>'.'There is a space in the entered password, which might be the cause.':'');auth_error($i,$_i);}if($_POST["logout"]&&$_SESSION["token"]&&!verify_token()){page_header('Logout','Invalid CSRF token. Submit the form again.');page_footer("db");exit;}if(!is_string($_SESSION["token"]))$_SESSION["token"]=rand_string();stop_session(true);$i='';if($_POST){if(!verify_token()){header("HTTP/1.1 403 Forbidden");$i='Invalid CSRF token. Submit the form again.'.' '.'If you did not send this request from Adminer, close this page.';}}elseif($_SERVER["REQUEST_METHOD"]=="POST"){header("HTTP/1.1 413 Content Too Large");$i=sprintf('The POST data is too large. Reduce the data or increase the %s configuration directive.',"<b>post_max_size</b>");if(isset($_GET["sql"]))$i
.=' '.'You can upload a large SQL file via FTP and import it from the server.';}function
print_select_result($H,$Cb=null,array$Rh=[],&$x=0,&$Mc=false){$ag=[];$u=[];$d=[];$T=[];$Ri=[];$Qc=[];$cm=[];$I=[];$Ng=$Mc;$Mc=false;for($q=0;(!$x||$q<$x)&&is_array($J=$H->fetch_row());$q++){if(!$q){echo"<div class='scrollable'>\n","<table class='nowrap odds'".($Ng?on('click','tableClick').on('dblclick','tableClick').on('keydown','editingKeydown'):"").">\n","<thead><tr>";for($xf=0;$xf<count($J);$xf++){$j=$H->fetch_field();$A=$j->name;$R=(isset($j->table)?$j->table:"");$Qh=(isset($j->orgtable)?$j->orgtable:"");$Ph=(isset($j->orgname)?$j->orgname:$A);$bm=driver()->typeName($j);if($Rh&&JUSH=="sql")$ag[$xf]=($A=="table"?"table=":($A=="possible_keys"?"indexes=":null));elseif($Qh!=""){$pa=($R!=""?$R:$Qh);if($R!="")$I[$R]=$Qh;if(!isset($u[$pa])){if(!isset($Ri[$Qh])){$Ri[$Qh]=[];foreach(indexes($Qh,$Cb)as$t){if($t["type"]=="PRIMARY"){$Ri[$Qh]=array_flip($t["columns"]);break;}}}$T[$pa]=$Qh;$u[$pa]=$Ri[$Qh];$d[$pa]=$Ri[$Qh];}if(isset($d[$pa][$Ph])){unset($d[$pa][$Ph]);$u[$pa][$Ph]=$xf;$ag[$xf]=$pa;}elseif($Ng&&isset($j->orgname)&&$j->db==DB&&!is_blob(["type"=>$bm]))$Qc[$xf]=[$pa,$Ph,preg_match('~text|json|lob~',$bm)];}$cm[$xf]=$bm;echo"<th title='".h(trim(($Qh!=""?"$Qh.$Ph":($j->name!=$Ph?$Ph:""))." ".$bm))."'>".h($A).($Rh?doc_link(['sql'=>"explain-output.html#explain_".strtolower($A),'mariadb'=>"explain/#the-columns-in-explain-select",]):"");}foreach($Qc
as$xf=>$ab){if($d[$ab[0]])unset($Qc[$xf]);}echo"<tbody>\n";}$Oe=[];foreach($u
as$pa=>$t){if($t&&!$d[$pa]){$s="";foreach($t
as$qb=>$xf){if($J[$xf]===null){$s=null;break;}$s
.="&where[".url_escape(bracket_escape($qb))."]=".url_escape($J[$xf]);}$Oe[$pa]=$s;}}echo"<tr>";foreach($J
as$v=>$X){$y="";if(isset($ag[$v])){if($Rh&&JUSH=="sql"){$R=$J[array_search("table=",$ag)];$y=ME.$ag[$v].url_escape($Rh[$R]!=""?$Rh[$R]:$R);}elseif(idx($Oe,$ag[$v])!==null)$y=ME."edit=".url_escape($T[$ag[$v]]).$Oe[$ag[$v]];}$Je=select_value($X,$y,['type'=>(preg_match('~binary~',$cm[$v])?'blob':$cm[$v])],null);$b="";$ab=idx($Qc,$v);if($ab&&idx($Oe,$ab[0])!==null&&is_utf8($X)){$Mc=true;$b=" data-name='".h("val[".bracket_escape($T[$ab[0]])."][".bracket_escape(substr($Oe[$ab[0]],1))."][".bracket_escape($ab[1])."]")."' data-text='".($ab[2]?1:0)."'".(html_entity_decode(strip_tags($Je),ENT_QUOTES,"UTF-8")!==$X?" data-value='".h($X)."'":"");}echo"<td".(preg_match(number_type(),$cm[$v])?" class='number'":"")."$b>$Je";}}$x=$q;echo($q?"</table>\n</div>":"<p class='message'>".'No rows.')."\n";return$I;}function
textarea($A,$Y,$K=10,$ub=80,$_f=JUSH,$ed=0,$Jf=""){echo"<textarea name='".h($A)."' rows='$K' cols='$ub' class='sqlarea jush-".h($_f)."' spellcheck='false' wrap='off'".($ed?" data-error-line='$ed'":"").($Jf?" aria-labelledby='$Jf'":"").">\n";if(is_array($Y)){foreach($Y
as$X)echo
h($X[0])."\n\n\n";}else
echo
h($Y);echo"</textarea>";}function
select_input($b,array$B,$Y="",$Ai=""){if($B&&$Y!=""&&!isset($B[$Y]))$B=[$Y=>$Y]+$B;$tl=($B?"select":"input");return"<$tl$b".($B?"><option value=''>$Ai".optionlist($B,$Y,true)."</select>":" size='10' value='".h($Y)."' placeholder='$Ai'>");}function
json_row($v,$X=null,$hd=true){static$Ld=true;if($Ld)echo"{";if($v!=""){echo($Ld?"":",")."\n\t\"".addcslashes($v,"\r\n\t\"\\/").'": '.($X!==null?($hd?'"'.addcslashes($X,"\r\n\"\\/").'"':$X):'null');$Ld=false;}else{echo"\n}\n";$Ld=true;}}function
flat_collations(){$tb=collations();return(is_array(reset($tb))?call_user_func_array('array_merge',array_values($tb)):$tb);}function
edit_type($v,array$j,array$tb,array$Sd=[],array$xd=[]){$U=(string)$j["type"];echo"<td><select name='".h($v)."[type]' class='type' aria-labelledby='label-type'".on_help_value().">";if($U&&!array_key_exists($U,driver()->types())&&!isset($Sd[$U])&&!in_array($U,$xd))$xd[]=$U;$Tk=driver()->structuredTypes();if($Sd)$Tk['Foreign keys']=$Sd;echo
optionlist(array_merge($xd,$Tk),$U),"</select><td>","<input name='".h($v)."[length]' value='".h($j["length"])."' size='3'".(!$j["length"]&&preg_match('~var(char|binary)$~',$U)?" class='required'":"")." aria-labelledby='label-length'>","<td class='options'>",($tb?"<input list='collations' name='".h($v)."[collation]'".option_types($U,'('.text_type().')$')." value='".h($j["collation"])."' placeholder='(".'collation'.")'>":''),(driver()->unsigned?"<select name='".h($v)."[unsigned]'".option_types($U,'^$|'.number_type()).'><option>'.optionlist(driver()->unsigned,$j["unsigned"]).'</select>':''),(isset($j['on_update'])?"<select name='".h($v)."[on_update]'".option_types($U,'timestamp|datetime').'>'.optionlist([""=>"(".'ON UPDATE'.")","CURRENT_TIMESTAMP"],(preg_match('~^CURRENT_TIMESTAMP~i',$j["on_update"])?"CURRENT_TIMESTAMP":$j["on_update"])).'</select>':''),($Sd?"<select name='".h($v)."[on_delete]'".option_types($U,'`')."><option value=''>(".'ON DELETE'.")".optionlist(explode("|",driver()->onActions),$j["on_delete"])."</select>":"");}function
option_types($U,$cm){return" data-types='".h($cm)."'".(preg_match("~$cm~",$U)?"":" class='hidden'");}function
process_length($w){if(JUSH=="mssql"&&preg_match('~^\s*\(?\s*max\s*\)?\s*$~i',$w))return"(max)";if(JUSH=="oracle"&&preg_match('~^\s*\(?\s*(\d+)\s+(CHAR|BYTE)\s*\)?\s*$~i',$w,$_))return"($_[1] ".strtoupper($_[2]).")";if(JUSH=="oracle"&&preg_match('~^\s*\(?\s*\*\s*,\s*(-?\d+)\s*\)?\s*$~',$w,$_))return"(*,$_[1])";$bd=driver()->enumLength;return(preg_match("~^\\s*\\(?\\s*$bd(?:\\s*,\\s*$bd)*+\\s*\\)?\\s*\$~",$w)&&preg_match_all("~$bd~",$w,$ig)?"(".implode(",",$ig[0]).")":preg_replace('~^[0-9].*~','(\0)',preg_replace('~[^-0-9,+()[\]]~','',$w)));}function
process_in($X){$X=preg_replace('~^\s*\(\s*(.*?)\s*\)\s*$~s','\1',$X);$gj="'(?:[^']|'')*+'";$wf=(preg_match("~^\\s*$gj(?:\\s*,\\s*$gj)*+\\s*\$~",$X)&&preg_match_all("~$gj~",$X,$ig)?array_map('Adminer\idf_unescape',$ig[0]):array_map('trim',explode(",",$X)));return"(".implode(", ",array_map('Adminer\q',$wf)).")";}function
process_between($X){$gj="('(?:[^']|'')*+')";$ij=(preg_match("~^\\s*$gj\\s+AND\\s+$gj\\s*\$~i",$X,$_)?[idf_unescape($_[1]),idf_unescape($_[2])]:preg_split('~\s+AND\s+~i',trim($X)));return(count($ij)==2?q($ij[0])." AND ".q($ij[1]):"NULL AND NULL");}function
process_type(array$j,$rb="COLLATE"){return" ".(is_user_type($j["type"])?idf_escape($j["type"]):$j["type"]).process_length($j["length"]).(preg_match(number_type(),$j["type"])&&in_array($j["unsigned"],driver()->unsigned)?" $j[unsigned]":"").(preg_match('~'.text_type().'~',$j["type"])&&$j["collation"]?" $rb ".(JUSH=="mssql"&&preg_match('~^\w+$~',$j["collation"])?$j["collation"]:q($j["collation"])):"");}function
process_field(array$j,array$Zl){return[idf_escape(trim($j["field"])),process_type($Zl),($j["null"]?" NULL":" NOT NULL"),default_value($j),(preg_match('~timestamp|datetime~',$j["type"])&&$j["on_update"]?" ON UPDATE $j[on_update]".process_length($j["length"]):(preg_match('~'.geometry_type().'~',$j["type"])&&$j["srid"]!=""?" SRID ".number($j["srid"]):"")),(support("comment")&&$j["comment"]!=""?" COMMENT ".q($j["comment"]):""),($j["auto_increment"]?auto_increment():null),];}function
default_value(array$j){if($j["default"]===null)return"";$h=str_replace("\r","",$j["default"]);$de=$j["generated"];$Q=!preg_match('~]$~',$j["length"])&&(preg_match('~char|binary|text|clob|json|enum|set|String~',$j["type"])||driver()->enumLength($j));$hi=(JUSH=="sqlite"||(JUSH=="sql"&&$j["default_sql"]&&!preg_match("~^(current_timestamp(\\(\\d*\\))?|[bx]'[\\da-f]*')$~i",$h)));return(in_array($de,driver()->generated)?(JUSH=="mssql"?" AS ($h)".($de=="VIRTUAL"?"":" $de"):" GENERATED ALWAYS AS ($h) $de"):(preg_match('~^GENERATED ~i',$h)?" $h":" DEFAULT ".(!$j["default_sql"]&&($Q||preg_match('~^(?![a-z])~i',$h))?(JUSH=="sql"&&preg_match('~text|json~',$j["type"])?"(".q($h).")":q($h)):($hi?"($h)":$h))));}function
edit_fields(array$k,array$tb,$U="TABLE",array$Sd=[]){$k=array_values($k);$hc=(($_POST?$_POST["defaults"]:get_setting("defaults"))?"":" class='hidden'");$yb=(($_POST?$_POST["comments"]:get_setting("comments"))?"":" class='hidden'");echo"<thead><tr>\n",($U=="PROCEDURE"?"<td>":""),"<th id='label-name'>".($U=="TABLE"?'Column name':'Parameter name'),"<th id='label-type'>".'Type'."<textarea id='enum-edit' rows='4' cols='12' wrap='off' hidden></textarea>".script("qs('#enum-edit').onblur = editingLengthBlur;"),"<th id='label-length'>".'Length',"<th>".'Options';if($U!="TABLE"&&support("routine_default"))echo"<th id='label-default'>".'Default value';if($U=="TABLE")echo"<th id='label-null'>NULL\n","<th><input type='radio' name='auto_increment_col' value=''><abbr id='label-ai' title='".'Auto Increment'."'>A_I</abbr>",doc_link(['sql'=>"example-auto-increment.html",'mariadb'=>"auto_increment/",]),"<th id='label-default'$hc>".'Default value',(support("comment")?"<th id='label-comment'$yb>".'Comment':"");$Nf=!support("move_col");echo"<td>".icon("plus","add[".($Nf?count($k):0)."]","+",'Add next',($Nf?on('click','editingAddLastRow'):"")),"<tbody".on('click','editingClick').on('input','editingInput').on('keydown','editingKeydown').">\n";foreach($k
as$q=>$j){$q++;$Sh=$j[($_POST?"orig":"field")];$vc=(isset($_POST["add"][$q-1])||(isset($j["field"])&&!idx($_POST["drop_col"],$q)))&&(support("drop_col")||$Sh=="");echo"<tr".($vc?"":" hidden").">\n",($U=="PROCEDURE"?"<td>".html_select("fields[$q][inout]",explode("|",driver()->inout),$j["inout"]):"")."<th>",(support("move_col")?icon("move","","↕",'Move')." ":"");if($vc)echo"<input name='fields[$q][field]' value='".h($j["field"])."' data-maxlength='64' autocapitalize='off' aria-labelledby='label-name'".(isset($_POST["add"][$q-1])?" autofocus":"").">";echo
input_hidden("fields[$q][orig]",$Sh);edit_type("fields[$q]",$j,$tb,$Sd);if($U!="TABLE"&&support("routine_default"))echo"<td><input name='fields[$q][default]' value='".h($j["default"])."' aria-labelledby='label-default'>";if($U=="TABLE"){echo(JUSH=="sql"&&min_version(8,99)?"<input type='number' name='fields[$q][srid]'".option_types((string)$j["type"],geometry_type())." value='".h($j["srid"])."' min='0' placeholder='(SRID)' title='SRID'>":""),"<td><label class='block'>".checkbox("fields[$q][null]",1,$j["null"],"","","","label-null")."</label>","<td><label class='block'><input type='radio' name='auto_increment_col' value='$q'".($j["auto_increment"]?" checked":"")." aria-labelledby='label-ai'></label>","<td$hc>".html_select("fields[$q][generated]",array_merge(["","DEFAULT","DEFAULT SQL"],driver()->generated),$j["generated"],"","label-default")." ";$b=" name='fields[$q][default]' aria-labelledby='label-default'";$Y=h($j["default"]);echo(preg_match('~\n~',$j["default"])?"<textarea$b rows='2' cols='30' style='vertical-align: bottom;'>\n$Y</textarea>":"<input$b value='$Y'>");if(support("comment")){$b=" name='fields[$q][comment]' data-maxlength='".(min_version(5.5)?1024:255)."' aria-labelledby='label-comment'";echo"<td$yb>".adminer()->commentInput('COLUMN',$b,$j["comment"]);}}echo"<td>",(support("move_col")?icon("plus","add[$q]","+",'Add next')." ":""),($Sh==""||support("drop_col")?icon("cross","drop_col[$q]","x",'Remove'):"");}}function
process_fields(array&$k){if($_POST["add"]){$k=array_values($k);array_splice($k,key($_POST["add"]),0,[[]]);}return$_POST["add"]||$_POST["drop_col"];}function
drop_create($Hc,$Nb,$Ic,$zl,$Jc,$z,$Cg,$Ag,$Bg,$zh,$eh){if($_POST["drop"])query_redirect($Hc,$z,$Cg);elseif($zh=="")query_redirect($Nb,$z,$Bg);elseif(support("transaction_ddl")){driver()->begin();queries_redirect($z,$Ag,queries($Hc)&&queries($Nb)&&driver()->commit());driver()->rollback();}elseif($zh!=$eh){$Pb=queries($Nb);queries_redirect($z,$Ag,$Pb&&queries($Hc));if($Pb&&$Ic)queries($Ic);}else
queries_redirect($z,$Ag,queries($zl)&&queries($Jc)&&queries($Hc)&&queries($Nb));}function
create_trigger($Bh,array$J){$Fl=" $J[Timing] $J[Event]".(preg_match('~ OF~',$J["Event"])?" $J[Of]":"");return"CREATE TRIGGER ".idf_escape($J["Trigger"]).(JUSH=="mssql"?$Bh.$Fl:$Fl.$Bh).preg_replace('~[\s;]+$~',''," $J[Type]\n$J[Statement]").";";}function
q_dollar($Q){$nc='$$';while(strpos($Q.$nc,$nc)!=strlen($Q))$nc='$_'.substr($nc,1);return$nc.$Q.$nc;}function
routine_collate($sb){static$fb=[];if($sb&&!$fb){foreach(collations()as$eb=>$Dm){foreach((array)$Dm
as$X)$fb[$X]=$eb;}}return($fb[$sb]?"CHARACTER SET ".q($fb[$sb])." ":"")."COLLATE";}function
create_routine($Gj,array$J){$O=[];$k=$J["fields"];ksort($k);foreach($k
as$j){if($j["field"]!=""){$ef=(preg_match("~^(".driver()->inout.")\$~",$j["inout"])?$j["inout"]:"");$h=(support("routine_default")&&$j["default"]!=""?(JUSH=="mssql"?" = ":" DEFAULT ").$j["default"]:"");$O[]="\n  ".(JUSH=="mssql"?"@$j[field]".process_type($j).$h.($ef?" $ef":""):($ef?"$ef ":"").idf_escape($j["field"]).process_type($j,routine_collate($j["collation"])).$h);}}$kc="";$B=[];foreach(routine_options($Gj)as$v=>$Em){$Y=idx($J["options"],$v,"");if($v=="DEFINER")$kc=($Y?" $v=".implode("@",array_map('Adminer\q',explode("@",$Y,2))):"");elseif(!$Em){if($Y!="")$B[]="$v ".q($Y);}elseif($Y!=reset($Em)&&in_array($Y,$Em))$B[]=$Y;}$Lf=$J["language"];$lc=preg_replace('~[\s;]+$~','',$J["definition"]);$Dc=(JUSH=="pgsql"||($Lf&&$Lf!="sql"));$fi=($O?implode(",",$O)."\n":"");return"CREATE$kc $Gj ".table(trim($J["name"])).(JUSH=="mssql"&&$Gj=="PROCEDURE"?rtrim($fi):" ($fi)").($Gj=="FUNCTION"?"\nRETURNS".process_type($J["returns"],routine_collate($J["returns"]["collation"])):"").($Lf?" LANGUAGE $Lf":"").($B?"\n".implode(" ",$B):"").($Dc?" AS ".q_dollar("\n".trim($lc)."\n"):(JUSH=="mssql"?"\nAS":"")."\n$lc;");}function
remove_definer($G){$kc=implode("@",array_map('Adminer\idf_escape',explode("@",logged_user(),2)));return
preg_replace('(^([A-Z =]+) DEFINER='.preg_quote($kc).')','\1',$G);}function
object_name($U,$R,array$d){return
str_replace(["{table}","{columns}"],[$R,implode("_",$d)],adminer()->namePattern($U));}function
format_foreign_key(array$m,$A=""){$g=$m["db"];$lh=$m["ns"];return($A!=""?" CONSTRAINT ".idf_escape($A):"")." FOREIGN KEY (".implode(", ",array_map('Adminer\idf_escape',$m["source"])).") REFERENCES ".($g!=""&&$g!=$_GET["db"]?idf_escape($g).".":"").($lh!=""&&$lh!=$_GET["ns"]?idf_escape($lh).".":"").idf_escape($m["table"])." (".implode(", ",array_map('Adminer\idf_escape',$m["target"])).")".(preg_match("~^(".driver()->onActions.")\$~",$m["on_delete"])?" ON DELETE $m[on_delete]":"").(preg_match("~^(".driver()->onActions.")\$~",$m["on_update"])?" ON UPDATE $m[on_update]":"").($m["deferrable"]?" $m[deferrable]":"");}function
tar_file($l,$Kl){$I=pack("a100a8a8a8a12a12",$l,644,0,0,decoct($Kl->size),decoct(time()));$kb=8*32;for($q=0;$q<strlen($I);$q++)$kb+=ord($I[$q]);$I
.=sprintf("%06o\0 ",$kb);echo$I,str_repeat("\0",512-strlen($I));$Kl->send();echo
str_repeat("\0",511-($Kl->size+511)%512);}function
doc_version(){$mk=connection()->server_info;if(JUSH=='oracle'){preg_match('~(?:.* |^)(\d+)\.\d+\.\d+\.\d+\.\d+~s',$mk,$_);return($_[1]>=18?$_[1]:"19");}$rj=(JUSH=='sql'||connection()->flavor=='cockroach'?'~^\d+\.\d+~':'~^\d\.?\d~');$Hm=(preg_match($rj,$mk,$_)?$_[0]:"");if(JUSH=='mssql')return($Hm>=15?"sql-server-ver$Hm":($Hm==12?"azuresqldb-current":"sql-server-2017"));return$Hm;}function
doc_link(array$wi,$_l="📖"){$Hm=doc_version();$sm=['sql'=>"https://dev.mysql.com/doc/refman/$Hm/en/",'sqlite'=>"https://www.sqlite.org/",'pgsql'=>"https://www.postgresql.org/docs/".(connection()->flavor=='cockroach'?"current":$Hm)."/",'mssql'=>"https://learn.microsoft.com/en-us/sql/",'oracle'=>"https://docs.oracle.com/en/database/oracle/oracle-database/$Hm/",];if(connection()->flavor=='maria'){$sm['sql']="https://mariadb.com/kb/en/";$wi['sql']=($wi['mariadb']?:str_replace(".html","/",$wi['sql']));}if(connection()->flavor=='cockroach'&&$wi['cockroach']){$sm['pgsql']="https://docs.cockroachlabs.com/docs/v$Hm/";$wi['pgsql']=$wi['cockroach'];}return($wi[JUSH]?" <a href='".h($sm[JUSH].$wi[JUSH].(JUSH=='mssql'?"?view=$Hm":""))."'".target_blank()." class='doc' title='".'Documentation'."'>$_l</a>":"");}function
db_size($g){if(!connection()->select_db($g))return"?";$I=0;foreach(table_status()as$S)$I+=$S["Data_length"]+$S["Index_length"];return
adminer()->formatSizeValue($I);}function
set_utf8mb4($Nb){static$O=false;if(!$O&&preg_match('~\butf8mb4~i',$Nb)){$O=true;echo"SET NAMES ".charset(connection()).";\n\n";}}if(DB==""&&isset($_GET["ns"]))redirect(remove_from_uri('ns'),null,301);if(!(DB!=""?connection()->select_db(DB):isset($_GET["sql"])||isset($_GET["dump"])||isset($_GET["database"])||isset($_GET["processlist"])||isset($_GET["privileges"])||isset($_GET["user"])||isset($_GET["variables"])||$_GET["script"]=="connect")){if(DB!=""||$_GET["refresh"]){restart_session();set_session("dbs",null);}if(DB!="")page_header('Database'.": ".h(DB),adminer()->error(),true,"","db");else{if(!isset($_GET["db"])&&support("single_db")){$f=adminer()->databases();if($f)redirect(ME."db=".url_escape($f[0]));}if($_POST["db"]&&!$i)queries_redirect(substr(ME,0,-1),'Databases have been dropped.',drop_databases($_POST["db"]));page_header('Select database',$i,false);echo"<p class='links'>\n";foreach(['database'=>'Create database','privileges'=>'Privileges','processlist'=>'Process list','variables'=>'Variables','status'=>'Status',]as$v=>$X){if(support($v))echo"<a href='".h(ME)."$v='>$X</a>\n";}echo"<p>".sprintf('%s version: %s through PHP extension %s',get_driver(DRIVER),"<b>".h(connection()->server_info)."</b>","<b>".connection()->extension."</b>")."\n","<p>".sprintf('Logged in as: %s',"<b>".h(logged_user())."</b>")."\n";$f=adminer()->databases();$Jd=$_GET["filter"];if($Jd!=""){foreach($f
as$v=>$g){if(stripos($g,$Jd)===false)unset($f[$v]);}}if($f){$Sj=support("scheme");echo"<form method='post'>\n","<table class='checkable odds'".on('click','tableClick').on('dblclick','tableClick').">\n","<thead><tr>".(support("database")?"<td class='hover'>":"")."<th".(JUSH!='mssql'?" aria-sort='ascending'":"").">".'Database'.(get_session("dbs")!==null?" - <a href='".h(ME)."refresh=1'>".'Refresh'."</a>":"")."<th>".'Collation'."<th>".'Tables'."<th>".'Size'." - <a href='".h(ME)."dbsize=1'".on('click','ajaxSetHtml',ME."script=connect").">".'Compute'."</a>"."<tbody>\n";$f=($_GET["dbsize"]?count_tables($f):array_flip($f));$q=0;foreach($f
as$g=>$T){$Fj=h(preg_replace('~&db=[^&]*~','',ME))."db=".url_escape($g);$r="db-".($q++);echo"<tr>".(support("database")?"<td class='hover'>".checkbox("db[]",$g,in_array($g,(array)$_POST["db"]),"","","",$r):""),"<th><a href='$Fj' id='$r'>".h($g)."</a>";$sb=h(db_collation($g,[]));echo"<td>".(support("database")?"<a href='$Fj".($Sj?"&amp;ns=":"")."&amp;database=' title='".'Alter database'."'>$sb</a>":$sb),"<td align='right'><a href='$Fj&amp;schema=' id='tables-".h($g)."' title='".'Database schema'."'>".($_GET["dbsize"]?format_number($T):"?")."</a>","<td align='right' id='size-".h($g)."'>".($_GET["dbsize"]?db_size($g):"?"),"\n";}echo"</table>\n",(support("database")?"<div class='footer'><div>\n"."<fieldset><legend>".'Selected'." <span id='selected'></span></legend><div>\n"."<input type='hidden' name='all' value=''".on('click','countDbs').">\n"."<input type='submit' name='drop' value='".'Drop'."'".confirm().">\n"."</div></fieldset>\n"."</div></div>\n":""),input_token(),"</form>\n",script("tableCheck();");}$ja=adminer();$Ei=($ja
instanceof
Plugins?$ja->plugins:[]);$Gc=($ja
instanceof
Plugins?$ja->drivers:[]);$sc=design_checksums();if($Ei||$Gc||$sc){$lb=($ja
instanceof
Plugins?$ja->checksums():[]);$sh=Plugins::officialChecksums();$nm=function($rm){return" (<a href='$rm'".target_blank()." class='update'>".VERSION."</a>)";};$Di=function($Fd)use($lb,$sh,$nm){return($lb[$Fd]&&$sh[$Fd]&&$lb[$Fd]!==$sh[$Fd]?$nm("https://www.adminer.org/plugins/?version=".VERSION):"");};echo"<div class='plugins'>\n","<h3>".'Loaded plugins'."</h3>\n<ul>\n";foreach($Ei
as$Bi){$pj=new
\ReflectionObject($Bi);$pc=Plugins::describe($Bi);echo"<li><b>".h(Plugins::pluginName($Bi))."</b>".($pc!=""?": $pc":"").$Di(basename((string)$pj->getFileName(),'.php'))."\n";}foreach($Gc
as$r=>$A)echo"<li><b>".h($r)."</b>: ".h($A).$Di(basename((string)$ja->driverFiles[$r],'.php'))."\n";if($sc){$uh=official_design_checksums();foreach($sc
as$l=>$rc){list($A,$kb)=$rc;$th=$uh["$A/$l"];echo"<li><b>".h($l)."</b>".h($A?": $A":"").($th&&$th!==$kb?$nm("https://www.adminer.org/?version=".VERSION."#extras"):"")."\n";}}echo"</ul>\n";adminer()->pluginsLinks();echo"</div>\n";}}page_footer("db");exit;}adminer()->afterConnect();class
TmpFile{private$handler;var$size=0;function
__construct(){$this->handler=tmpfile();}function
write($Gb){$this->size+=strlen($Gb);fwrite($this->handler,$Gb);}function
send(){fseek($this->handler,0);fpassthru($this->handler);fclose($this->handler);}}if($_GET["select"]!=""&&($_POST["edit"]||$_POST["clone"])&&!$_POST["save"])$_GET["edit"]=$_GET["select"];if(isset($_GET["callf"]))$_GET["call"]=$_GET["callf"];if(isset($_GET["function"]))$_GET["procedure"]=$_GET["function"];if(isset($_GET["download"])){$a=$_GET["download"];$k=fields($a);header("Content-Type: application/octet-stream");$Em=array_merge((array)$_GET["where"],(array)$_GET["val"]);header("Content-Disposition: attachment; filename=".friendly_url("$a-".implode("_",$Em)).".".friendly_url($_GET["field"]));$M=[idf_escape($_GET["field"])];$H=driver()->select($a,$M,[where($_GET,$k)],$M);$J=($H?$H->fetch_row():[]);echo
driver()->value($J[0],$k[$_GET["field"]]);exit;}elseif(isset($_GET["table"])){$a=$_GET["table"];$k=fields($a);if(!$k)$i=adminer()->error();$S=table_status1($a);$A=adminer()->tableName($S);$i=$i?:h($S["Error"]);page_header(($k&&is_view($S)?$S['Engine']=='materialized view'?'Materialized view':'View':'Table').": ".($A!=""?$A:h($a)),$i,[],"",(!$k&&driver()->primary==""),($k?doc_link([JUSH=>driver()->tableHelp($a,is_view($S))]):""));$Ej=[];foreach($k
as$v=>$j)$Ej+=$j["privileges"];adminer()->selectLinks($S,(isset($Ej["insert"])||!support("table")?"":null));$xb=$S["Comment"];if($xb!="")echo"<p class='nowrap'>".'Comment'.": ".adminer()->commentValue('TABLE',$xb)."\n";if($k)adminer()->tableStructurePrint($k,$S);function
tables_links(array$T){echo"<ul>\n";foreach($T
as$J){$y=preg_replace('~&ns=[^&]*~',"&ns=".url_escape($J["ns"]),ME);echo"<li><a href='".h($y."table=".url_escape($J["table"]))."'>".($J["ns"]!=$_GET["ns"]?"<b>".h($J["ns"])."</b>.":"").h($J["table"])."</a>";}echo"</ul>\n";}$cf=driver()->inheritsFrom($a);if($cf){echo"<h3>".'Inherits from'."</h3>\n";tables_links($cf);}if(support("indexes")&&driver()->supportsIndex($S)){echo"<div>\n","<h3 id='indexes'>".'Indexes'."</h3>\n";$u=indexes($a);if($u)adminer()->tableIndexesPrint($u,$S);if(driver()->supportsAlterIndex($S))echo'<p class="links hover"><a href="'.h(ME).'indexes='.url_escape($a).'">'.'Alter indexes'."</a>\n";echo"</div>\n";}if(!is_view($S)&&driver()->supportsAlterTable($S)){if(fk_support($S)){echo"<div>\n","<h3 id='foreign-keys'>".'Foreign keys'."</h3>\n";$Sd=foreign_keys($a);$ua=function_exists('Adminer\alter_table');if($Sd){echo"<table>\n","<thead><tr><th>".'Source'."<th>".'Target'."<th>".'ON DELETE'."<th>".'ON UPDATE'.($ua?"<td class='hover'>":"")."<tbody>\n";$q=0;foreach($Sd
as$A=>$m){$r="fk-".($q++);echo"<tr".(!is_int($A)?" title='".h($A)."'":"").">","<th id='$r'><i>".implode("</i>, <i>",array_map('Adminer\h',$m["source"]))."</i>";$y=($m["db"]!=""?preg_replace('~&db=[^&]*~',"&db=".url_escape($m["db"]),ME):($m["ns"]!=""?preg_replace('~&ns=[^&]*~',"&ns=".url_escape($m["ns"]),ME):ME));echo"<td><a href='".h($y."table=".url_escape($m["table"]))."'>".($m["db"]!=""&&$m["db"]!=DB?"<b>".h($m["db"])."</b>.":"").($m["ns"]!=""&&$m["ns"]!=$_GET["ns"]?"<b>".h($m["ns"])."</b>.":"").h($m["table"])."</a>","(<i>".implode("</i>, <i>",array_map('Adminer\h',$m["target"]))."</i>)","<td>".h($m["on_delete"]),"<td>".h($m["on_update"]),($ua?'<td class="hover"><a href="'.h(ME.'foreign='.url_escape($a).'&name='.url_escape($A)).'"'." id='$r-alter' aria-labelledby='$r-alter $r'>".'Alter'.'</a>':''),"\n";}echo"</table>\n";}echo($ua?'<p class="links hover"><a href="'.h(ME).'foreign='.url_escape($a).'">'.'Create foreign key'."</a>\n":''),"</div>\n";}if(support("check")){echo"<div>\n","<h3 id='checks'>".'Checks'."</h3>\n";$hb=driver()->checkConstraints($a);if($hb){echo"<table>\n";$q=0;foreach($hb
as$v=>$X){$r="check-".($q++);echo"<tr".($v!=$X?" title='".h($v)."'":"").">","<td id='$r'><code class='sql jush-".JUSH."'>".shorten_utf8(preg_replace('~\s+~',' ',ltrim($X)),80,"</code>"),"<td class='hover'><a href='".h(ME.'check='.url_escape($a).'&name='.url_escape($v))."' id='$r-alter' aria-labelledby='$r-alter $r'>".'Alter'."</a>","\n";}echo"</table>\n";}echo'<p class="links hover"><a href="'.h(ME).'check='.url_escape($a).'">'.'Create check'."</a>\n","</div>\n";}}if(support(is_view($S)?"view_trigger":"trigger")&&driver()->supportsAlterTable($S)){echo"<div>\n","<h3 id='triggers'>".'Triggers'."</h3>\n";$Wl=triggers($a);if($Wl){echo"<table>\n";$q=0;foreach($Wl
as$v=>$X){$r="trigger-".($q++);echo"<tr valign='top'><td>".h($X[0])."<td>".h($X[1])."<th id='$r'>".h($v)."<td class='hover'><a href='".h(ME.'trigger='.url_escape($a).'&name='.url_escape($v))."' id='$r-alter' aria-labelledby='$r-alter $r'>".'Alter'."</a>";$Gj=$X[2];if($Gj){$Ij=preg_replace('~&ns=[^&]*~',"&ns=".url_escape($Gj["ns"]),ME).'function='.url_escape($Gj["function"]).'&name='.url_escape($Gj["name"]);echo", <a href='".h($Ij)."' title='".h($Gj["name"])."' id='$r-function' aria-labelledby='$r-function $r'>".'Alter function'."</a>";}echo"\n";}echo"</table>\n";}echo'<p class="links hover"><a href="'.h(ME).'trigger='.url_escape($a).'">'.'Create trigger'."</a>\n","</div>\n";}$sk=driver()->shadowTables($a);if($sk){echo"<h3 id='shadow-tables'>".'Shadow tables'."</h3>\n";tables_links($sk);}$bf=driver()->inheritedTables($a);if($bf){echo"<h3 id='partitions'>".'Inherited by'."</h3>\n";$ki=driver()->partitionsInfo($a);if($ki)echo"<p><code class='sql jush-".JUSH."'>BY ".h("$ki[partition_by]($ki[partition])")."</code>\n";tables_links($bf);}}elseif(isset($_GET["schema"])){page_header('Database schema',"",[],h(DB.($_GET["ns"]?".$_GET[ns]":"")));function
schema_column($R,array$oj,array&$d){if(!isset($d[$R])){$d[$R]=0;foreach((array)idx($oj,$R)as$A=>$qj){if($A!=$R)$d[$R]=max($d[$R],schema_column($A,$oj,$d)+1);}}return$d[$R];}function
type_class($U){foreach(['char'=>'text','date'=>'time|year','binary'=>'blob','enum'=>'set',]as$v=>$X){if(preg_match("~$v|$X~",$U))return" class='$v'";}}$kl=[];$ml=[];$ll=[];$Cd=[];$ca=($_GET["schema"]?:$_COOKIE["adminer_schema-".str_replace(".","_",DB)]);preg_match_all('~([^:]+):([-0-9.]+)x([-0-9.]+)(_|$)~',$ca,$ig,PREG_SET_ORDER);foreach($ig
as$q=>$_){$kl[$_[1]]=[(float)$_[2],(float)$_[3]];$ml[]="\n\t'".js_escape($_[1])."': [ $_[2], $_[3] ]";}$L=[];$oj=[];$Sd=[];$ra=driver()->allFields();$Be=[];$nl=[];foreach(table_status('',true)as$R=>$S){if(!is_view($S)){if(adminer()->tableName($S)!=""&&!$S["dependent"])$nl[$R]=$S;else$Be[$R]=true;}}foreach($nl
as$R=>$S){$F=0;$L[$R]["fields"]=[];foreach($ra[$R]as$j){$F+=1.25;$Cd[$R][$j["field"]]=$F;$L[$R]["fields"][$j["field"]]=$j;}foreach(adminer()->foreignKeys($R)as$X){if($X["db"]==""&&$X["ns"]==""&&!$Be[$X["table"]]){$Sd[$R][]=$X;$oj[$X["table"]][$R]=[];}}}$d=[];$he=[];$Tm=[];$me=[];foreach(array_keys($L)as$A)schema_column($A,$oj,$d);arsort($d);foreach($d
as$A=>$c){$Jg=null;foreach((array)idx($Sd,$A)as$X){if($X["table"]!=$A&&$L[$X["table"]])$Jg=($Jg===null?$d[$X["table"]]:min($Jg,$d[$X["table"]]));}$d[$A]=max($c,(int)$Jg-1);}$pl=[];foreach($L
as$A=>$R){$c=$d[$A];$he[$c][]=$A;$Cl=.75*strlen($A);foreach($R["fields"]as$j)$Cl=max($Cl,.65*strlen($j["field"]));$pl[$A]=ceil($Cl)+1;$Tm[$c]=max(idx($Tm,$c,0),$pl[$A]);}foreach($Sd
as$A=>$Dm){foreach($Dm
as$X){$le=$d[$A]+(idx($d,$X["table"],$d[$A])>$d[$A]?1:0);$me[$le]=idx($me,$le,0)+1;}}ksort($he);$_e=0;$Sm=0;$vb=0;$Pi=null;$il=[];foreach($he
as$c=>$T){if($Pi!==null){$vb=round($vb+$Tm[$Pi]+1.7+idx($me,$c,0)*.1,1);$C=[];foreach($T
as$A){$Yk=0;$Mb=0;$bh=array_keys((array)idx($oj,$A));foreach((array)idx($Sd,$A)as$X)$bh[]=$X["table"];foreach($bh
as$Vg){if($L[$Vg]&&$d[$Vg]<$c){$Yk+=$L[$Vg]["pos"][0];$Mb++;}}$C[$A]=($Mb?$Yk/$Mb:$_e);}asort($C);$T=array_keys($C);}$Nl=0;foreach($T
as$A){$F=1.25*count($L[$A]["fields"]);$L[$A]["pos"]=($kl[$A]?:[$Nl,$vb]);$il[$A]=$L[$A]["pos"][1];$Nl+=2.5+$F;$_e=max($_e,$L[$A]["pos"][0]+2.5+$F);$Sm=max($Sm,round($L[$A]["pos"][1]+$Tm[$c],1));if(!$kl[$A])$ll[]="\n\t'".js_escape($A)."': [ ".$L[$A]["pos"][0].", ".$L[$A]["pos"][1]." ]";}$Pi=$c;}$Rf=[];$Ma=[];foreach($Sd
as$A=>$Dm){foreach($Dm
as$X){$vl=idx($il,$X["table"],$il[$A]);$Bk=$il[$A]+$Tm[$d[$A]];$Dj=($vl-1>$Bk);$Pf=($Dj?$Bk+1:min($il[$A],$vl)-1);$La=idx($Ma,(string)$Pf,0);$Ma[(string)$Pf]=$La+1;$Pf=round($Dj?min($Pf+$La*.1,$vl-1):$Pf-$La*.1,1);while($Rf[(string)$Pf])$Pf-=.0001;$L[$A]["references"][$X["table"]][(string)$Pf]=[$X["source"],$X["target"]];$oj[$X["table"]][$A][(string)$Pf]=$X["target"];$Rf[(string)$Pf]=true;}}echo'<div id="schema" style="height: ',$_e,'em; width: ',$Sm,'em;">
<script',nonce(),'>
const tablePos = {',implode(",",$ml)."\n",'};
const tablePosDefault = {',implode(",",$ll)."\n",'};
const em = qs(\'#schema\').offsetHeight / ',$_e,';
document.onmousemove = schemaMousemove;
document.onmouseup = event => schemaMouseup(event, \'',js_escape(DB),'\');
</script>
';foreach($L
as$A=>$R){echo"<div class='table'".on('mousedown','schemaMousedown')." style='top: ".$R["pos"][0]."em; left: ".$R["pos"][1]."em; width: ".$pl[$A]."em;'>",'<a href="'.h(ME).'table='.url_escape($A).'"><b>'.h($A)."</b></a>";foreach($R["fields"]as$j){$X='<span'.type_class($j["type"]).' title="'.h($j["type"].($j["length"]?"($j[length])":"").($j["null"]?" NULL":'')).'">'.h($j["field"]).'</span>';echo"<br>".($j["primary"]?"<i>$X</i>":$X);}foreach((array)$R["references"]as$wl=>$qj){foreach($qj
as$Pf=>$lj){$Qf=$Pf-$R["pos"][1];$Vk=($Qf>0?"left: 100%; width: calc($Qf"."em - 100%)":"left: $Qf"."em");$Sm=($Qf>0?"100%":(-$Qf)."em");$q=0;foreach($lj[0]as$Ak)echo"\n<div class='references' title='".h($wl)."' id='refs$Pf-".($q++)."' style='$Vk"."; top: ".$Cd[$A][$Ak]."em; padding-top: .5em;'>"."<div style='border-top: 1px solid gray; width: $Sm;'></div></div>";}}foreach((array)$oj[$A]as$wl=>$qj){foreach($qj
as$Pf=>$xl){$Qf=$Pf-$R["pos"][1];$q=0;foreach($xl
as$ul)echo"\n<div class='references arrow' title='".h($wl)."' id='refd$Pf-".($q++)."' style='left: $Qf"."em; top: ".$Cd[$A][$ul]."em;'>"."<div style='height: .5em; border-bottom: 1px solid gray; width: ".(-$Qf)."em;'></div>"."</div>";}}echo"\n</div>\n";}foreach($L
as$A=>$R){foreach((array)$R["references"]as$wl=>$qj){if($L[$wl]){foreach($qj
as$Pf=>$lj){$Kg=$_e;$qg=-10;foreach($lj[0]as$v=>$Ak){$Gi=$R["pos"][0]+$Cd[$A][$Ak];$Hi=$L[$wl]["pos"][0]+$Cd[$wl][$lj[1][$v]];$Kg=min($Kg,$Gi,$Hi);$qg=max($qg,$Gi,$Hi);}echo"<div class='references' id='refl$Pf' style='left: $Pf"."em; top: $Kg"."em; padding: .5em 0;'><div style='border-right: 1px solid gray; margin-top: 1px; height: ".($qg-$Kg)."em;'></div></div>\n";}}}}echo'</div>
<p class="links"><a href="',h(ME."schema=".url_escape($ca)),'" id="schema-link">Permanent link</a>
';}elseif(isset($_GET["dump"])){$a=$_GET["dump"];if($_POST&&!$i){$h=["auto_increment"=>''];foreach(["type","routine","event","trigger"]as$al){if(support($al))$h[$al."s"]='';}save_settings(array_intersect_key($_POST+$h,array_flip(["output","format","db_style","schema_style","table_style","data_style"])+$h),"adminer_export");$qa=(DB==""||$_GET["ns"]==="");$T=array_flip((array)$_POST["tables"])+array_flip((array)$_POST["data"]);$td=dump_headers((count($T)==1?key($T):DB),($qa||count($T)>1));$tf=preg_match('~sql~',$_POST["format"]);if($tf){echo"-- Adminer ".VERSION." ".get_driver(DRIVER)." ".str_replace("\n"," ",connection()->server_info)." dump\n\n";if(JUSH=="sql"){echo"SET NAMES utf8;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
".($_POST["data_style"]?"SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';
":"")."
";connection()->query("SET time_zone = '+00:00'");connection()->query("SET sql_mode = ''");}}$Vk=$_POST["db_style"];$f=[DB];if(DB==""){$f=$_POST["databases"];if(is_string($f))$f=explode("\n",rtrim(str_replace("\r","",$f),"\n"));}foreach((array)$f
as$g){adminer()->dumpDatabase($g);if(connection()->select_db($g)){if($tf&&$Vk)echo
use_sql($g,$Vk).";\n\n";foreach(($_GET["ns"]===""?(array)$_POST["schemas"]:(DB!=""||!support("scheme")?[""]:adminer()->schemas()))as$L){if($L!=""){if(DB==""&&information_schema(DB,$L))continue;set_schema($L);}if($tf&&$_POST["schema_style"]&&function_exists('Adminer\use_schema_sql'))echo
use_schema_sql($_GET["ns"],$_POST["schema_style"]).";\n\n";$Rk=($_POST["table_style"]||$_POST["data_style"]?table_status('',true):[]);$sd=[];$Zb=[];foreach($Rk
as$A=>$S){if($qa||in_array($A,(array)$_POST["tables"]))$sd[$A]=$S;if($qa||in_array($A,(array)$_POST["data"]))$Zb[$A]=$S;}if($tf){if($_POST["table_style"]=="DROP+CREATE"&&function_exists('Adminer\drop_sql'))echo
drop_sql($sd);if($_POST["data_style"]=="TRUNCATE+INSERT"&&function_exists('Adminer\truncate_all_sql')){$Xl=[];foreach($Zb
as$A=>$S){if(!is_view($S)&&!($_POST["table_style"]=="DROP+CREATE"&&isset($sd[$A])))$Xl[]=$A;}echo
truncate_all_sql($Xl);}$Zh="";if($_POST["types"]){foreach(types()as$r=>$U){$lc=type_definition($r);$ph=($lc["kind"]=='d'?"DOMAIN":"TYPE");if($lc["definition"])$Zh
.=($Vk!='DROP+CREATE'?"DROP $ph IF EXISTS ".table($U).";;\n":"")."CREATE $ph ".table($U)." $lc[definition];\n\n";else$Zh
.="-- Could not export type ".preg_replace('~[\r\n]+~',' ',$U)."\n\n";}}if($_POST["routines"]){foreach(routines()as$J){$A=$J["ROUTINE_NAME"];$Gj=$J["ROUTINE_TYPE"];$af=routine($J["SPECIFIC_NAME"],$Gj);if($af["definition"]!=""){$Nb=create_routine($Gj,["name"=>$A]+$af);set_utf8mb4($Nb);$Zh
.=($Vk!='DROP+CREATE'?"DROP $Gj IF EXISTS ".table($A).";;\n":"")."$Nb;\n\n";}else$Zh
.="-- Could not export ".strtolower($Gj)." ".preg_replace('~[\r\n]+~',' ',$A)."\n\n";}}if($_POST["events"]){foreach(get_rows("SHOW EVENTS",null,"-- ")as$J){$Nb=remove_definer(get_val("SHOW CREATE EVENT ".idf_escape($J["Name"]),3));set_utf8mb4($Nb);$Zh
.=($Vk!='DROP+CREATE'?"DROP EVENT IF EXISTS ".idf_escape($J["Name"]).";;\n":"")."$Nb;;\n\n";}}echo($Zh&&JUSH=='sql'?"DELIMITER ;;\n\n$Zh"."DELIMITER ;\n\n":$Zh);}if($_POST["table_style"]||$_POST["data_style"]){$Jm=[];$pi=[];$fj=[];foreach($Rk
as$A=>$S){if(isset($Rk[$S["partition_of"]]))$pi[$S["partition_of"]][]=$A;else$fj[]=$A;}$Oh=[];while($fj){$A=array_shift($fj);$Oh[$A]=$Rk[$A];$fj=array_merge((array)$pi[$A],$fj);}foreach($Oh
as$A=>$S){$R=array_key_exists($A,$sd);$Xb=(array_key_exists($A,$Zb)&&!array_intersect((array)$pi[$A],array_keys($Zb)));if($R||$Xb){$Kl=null;if($td=="tar"){$Kl=new
TmpFile;ob_start([$Kl,'write'],1e5);}adminer()->dumpTable($A,($R?$_POST["table_style"]:""),(is_view($S)?2:0));if(is_view($S))$Jm[]=$A;elseif($Xb){$k=fields($A);$M=["*"];$Jb=convert_fields($k,$k);if($Jb)$M[]=substr($Jb,2);adminer()->dumpData($A,$_POST["data_style"],"",$M);}if($tf&&$_POST["triggers"]&&$R&&($Wl=trigger_sql($A)))echo"\nDELIMITER ;;\n$Wl\nDELIMITER ;\n";if($td=="tar"){ob_end_flush();tar_file((DB!=""?"":"$g/")."$A.csv",$Kl);}elseif($tf)echo"\n";}}if($tf&&$_POST["table_style"]&&function_exists('Adminer\foreign_keys_sql')){foreach($sd
as$A=>$S){if(!is_view($S))echo
foreign_keys_sql($A);}}if($tf){foreach($Jm
as$Im)adminer()->dumpTable($Im,$_POST["table_style"],1);}if($td=="tar")echo
pack("x1024");}}}}adminer()->dumpFooter();exit;}page_header('Export',$i,($_GET["export"]!=""?["table"=>$_GET["export"]]:[]),h(DB));echo'
<form method="post">
<table class="layout">
';$dc=['','USE','DROP+CREATE','CREATE'];$Qj=(JUSH=="mssql"?['','DROP+CREATE','CREATE']:$dc);$ol=['','DROP+CREATE','CREATE'];$Yb=['','TRUNCATE+INSERT','INSERT'];if(JUSH=="sql")$Yb[]='INSERT+UPDATE';$J=get_settings("adminer_export");if(!$J)$J=["output"=>"text","format"=>"sql","db_style"=>(DB!=""?"":"CREATE"),"schema_style"=>"","table_style"=>"DROP+CREATE","data_style"=>"INSERT"];echo"<tr><th>".'Output'."<td>".html_radios("output",adminer()->dumpOutput(),$J["output"])."\n","<tr><th>".'Format'."<td>".html_radios("format",adminer()->dumpFormat(),$J["format"])."\n",(JUSH=="sqlite"?"":"<tr><th>".'Database'."<td>".html_select('db_style',$dc,$J["db_style"]).(support("type")?checkbox("types",1,$J["types"],'User types'):"").(support("routine")?checkbox("routines",1,$J["routines"],'Routines'):"").(support("event")?checkbox("events",1,$J["events"],'Events'):"")),(function_exists('Adminer\use_schema_sql')?"<tr><th>".'Schema'."<td>".html_select('schema_style',$Qj,$J["schema_style"]):""),"<tr><th>".'Tables'."<td>".html_select('table_style',$ol,$J["table_style"]).checkbox("auto_increment",1,$J["auto_increment"],'Auto Increment').(support("trigger")?checkbox("triggers",1,$J["triggers"],'Triggers'):""),"<tr><th>".'Data'."<td>".html_select('data_style',$Yb,$J["data_style"]),'</table>
';adminer()->dumpPrint();echo'<p><input type=\'submit\' value=\'Export\'>
',input_token(),'
<table',on('click','dumpClick'),'>
';$Oi=[];if($_GET["ns"]===""&&support("scheme")){echo"<thead><tr><th style='text-align: left;'>","<label class='block'><input type='checkbox' id='check-schemas' checked class='jsonly' title='".'All'."'".on('click','formCheck','^schemas\[').">".'Schema'."</label>","<tbody>\n";foreach(adminer()->schemas()as$L){if(!information_schema(DB,$L))echo"<tr><td>".checkbox("schemas[]",$L,true,$L,"","block")."\n";}}elseif(DB!=""){$ib=($a!=""?"":" checked");echo"<thead><tr>","<th style='text-align: left;'><label class='block'><input type='checkbox' id='check-tables'$ib class='jsonly' title='".'All'."'".on('click','formCheck','^tables\[').">".'Table'."</label>","<th style='text-align: right;'><label class='block'>".'Data'."<input type='checkbox' id='check-data'$ib class='jsonly' title='".'All'."'".on('click','formCheck','^data\[')."></label>","<tbody>\n";$Jm="";$rl=tables_list();foreach($rl
as$A=>$U){$Ni=preg_replace('~_.*~','',$A);$ib=($a==""||$a==(substr($a,-1)=="%"?"$Ni%":$A));$Si="<tr><td>".checkbox("tables[]",$A,$ib,$A,"","block");if($U!==null&&!preg_match('~table~i',$U))$Jm
.="$Si\n";else
echo"$Si<td align='right'><label class='block'><span id='Rows-".h($A)."'></span>".checkbox("data[]",$A,$ib)."</label>\n";$Oi[$Ni]++;}echo$Jm;if($rl)echo
script("ajaxSetHtml('".js_escape(ME)."script=db');");}else{$f=adminer()->databases();echo"<thead><tr><th style='text-align: left;'>","<label class='block'>".($f?"<input type='checkbox' id='check-databases'".($a==""?" checked":"")." class='jsonly' title='".'All'."'".on('click','formCheck','^databases\[').">":"").'Database'."</label>","<tbody>\n";if($f){foreach($f
as$g){if(!information_schema($g)){$Ni=preg_replace('~_.*~','',$g);echo"<tr><td>".checkbox("databases[]",$g,$a==""||$a=="$Ni%",$g,"","block")."\n";$Oi[$Ni]++;}}}else
echo"<tr><td><textarea name='databases' rows='10' cols='20'></textarea>";}echo'</table>
</form>
';$Ld=true;foreach($Oi
as$v=>$X){if($v!=""&&$X>1){echo($Ld?"<p>":" ")."<a href='".h(ME)."dump=".url_escape("$v%")."'>".h($v)."</a>";$Ld=false;}}}elseif(isset($_GET["privileges"])){page_header('Privileges');echo'<p class="links"><a href="'.h(ME).'user=">'.'Create user'."</a>";$H=connection()->query("SELECT User, Host FROM mysql.".(DB==""?"user":"db WHERE ".q(DB)." LIKE Db")." ORDER BY Host, User");$fe=$H;if(!$H)$H=connection()->query("SELECT SUBSTRING_INDEX(CURRENT_USER, '@', 1) AS User, SUBSTRING_INDEX(CURRENT_USER, '@', -1) AS Host");echo"<form><p>\n";hidden_fields_get();echo
input_hidden("db",DB),($fe?"":input_hidden("grant")),"<table class='odds'>\n","<thead><tr><th>".'Username'."<th>".'Server'."<td class='hover'><tbody>\n";$q=0;while($J=$H->fetch_assoc()){$r="user-".($q++);echo"<tr><td id='$r'>".h($J["User"]),"<td id='$r-host'>".h($J["Host"]),'<td class="hover"><a href="'.h(ME.'user='.url_escape($J["User"]).'&host='.url_escape($J["Host"])).'"'." id='$r-edit' aria-labelledby='$r-edit $r $r-host'>".'Edit'."</a>\n";}if(!$fe||DB!="")echo"<tr><td><input name='user' autocapitalize='off'>","<td><input name='host' value='localhost' autocapitalize='off'>","<td class='hover'><input type='submit' value='".'Edit'."'>\n";echo"</table>\n","</form>\n";}elseif(isset($_GET["sql"])){$Zf=driver()->lineComment();$Ck="(?:\\s|\xEF\xBB\xBF|/\\*[\s\S]*?\\*/|(?:$Zf)[^\n]*\n?|--\r?\n)";$Kk="~^(?:$Ck|;)*+(ATTACH|VACUUM\\b.*\\bINTO)\\b~is";if(!$i&&$_POST["export"]&&JUSH=="sqlite"&&preg_match($Kk,$_POST["query"],$_)!==0)$i=sprintf('%s queries are not supported.',preg_match('~ATTACH~i',$_[1])?'ATTACH':'VACUUM INTO');if(!$i&&$_POST["export"]){save_settings(["output"=>$_POST["output"],"format"=>$_POST["format"]],"adminer_import");dump_headers("sql");if($_POST["format"]=="sql")echo"$_POST[query]\n";else{adminer()->dumpTable("","");adminer()->dumpData("","table",$_POST["query"]);adminer()->dumpFooter();}exit;}if(!$i&&$_POST["val"]){$ma=0;$Wk=true;$bb=[];$Nj=0;foreach($_POST["val"]as$K)$Nj+=count($K);$Oa=$Nj>1&&driver()->begin();foreach($_POST["val"]as$gl=>$K){$R=bracket_escape($gl,true);$k=fields($R);$hl=indexes($R);foreach($K
as$s=>$J){parse_str(bracket_escape($s,true),$Z);$fm=[];foreach($Z["where"]as$v=>$X)$fm[bracket_escape($v,true)]=$X;if(!$k||$Z["null"]||array_diff_key($fm,$k)||!unique_array($fm,$hl)){$Wk=false;break
2;}$O=[];$M=[];foreach($J
as$Bf=>$X){$v=bracket_escape($Bf,true);$j=idx($k,$v);if(!$j){$Wk=false;break
3;}$O[idf_escape($v)]=(preg_match('~char|text~',$j["type"])||$X!=""?adminer()->processInput($j,$X):"NULL");$M[$Bf]=$v;}$ej=where($Z,$k);if(!driver()->update($R,$O," WHERE $ej",0," ")){$Wk=false;break
2;}$ma+=connection()->affected_rows;$d=[];foreach($M
as$v)$d[]=idf_escape($v);$om=driver()->select($R,$d,[$ej],$d);$fh=($om?$om->fetch_row():[]);$xf=0;foreach($M
as$Bf=>$v){$j=$k[$v];$Uk=['type'=>(preg_match('~binary~',$j["type"])?'blob':$j["type"])];$bb["val[$gl][$s][$Bf]"]=select_value(idx($fh,$xf++),"",$Uk,null);}}}if($Oa&&$Wk)$Wk=driver()->commit();queries_redirect(null,lang_format(['%d item has been affected.','%d items have been affected.'],$ma),$Wk);if($Oa&&!$Wk)driver()->rollback();page_headers();page_messages($i);foreach($bb
as$A=>$X)echo"<div data-name='".h($A)."' hidden>$X</div>\n";exit;}restart_session();$Fe=&get_session("queries");$Ee=&$Fe[DB];if(!$i&&$_POST["clear"]){$Ee=[];redirect(remove_from_uri("history"));}stop_session();$ka=get_settings("adminer_import");if($_POST&&$ka)save_settings($ka,"adminer_import");page_header((isset($_GET["import"])?'Import':'SQL command'),$i);$ed=0;function
query_error_line($_l,$vh,$G,$Yf){return
substr_count(substr($_l,0,$vh),"\n")+($Yf?:substr_count(substr($G,0,strspn($G," \t\r\n")),"\n")+1);}if(!$i&&$_POST&&!(isset($_GET["import"])&&adminer()->importProcess())){$nc=driver()->delimiter;$n=false;$l="";if(!isset($_GET["import"]))$G=$_POST["query"];elseif($_POST["webfile"]){$Fk=adminer()->importServerPath();$Fk=(file_exists($Fk)?$Fk:"compress.zlib://$Fk.gz");$l=basename($Fk);$n=@fopen($Fk,"rb");$G=($n?fread($n,1e6):false);}else{$G=get_file("sql_file",true,$nc);$l=implode(", ",(array)$_FILES["sql_file"]["name"]);}if(is_string($G)){if(($yg=ini_bytes("memory_limit"))!="-1")ini_set("memory_limit",max($yg,strval(2*strlen($G)+memory_get_usage()+8e6)));if($G!=""&&strlen($G)<1e6){$Zi=$G.(preg_match("~$nc\\s*\$~",$G)?"":$nc);if(!$Ee||first(end($Ee))!=$Zi){restart_session();$Ee[]=[$Zi,time()];set_session("queries",$Fe);stop_session();}}$vh=0;$dj=0;$Vc=true;$Lb=false;$Eg=false;$Cb=connect();if($Cb&&DB!=""){$Cb->select_db(DB);if($_GET["ns"]!="")set_schema($_GET["ns"],$Cb);}$wb=0;$fd=[];$ii='[\'"'.(JUSH=="sql"?'`':(JUSH=="sqlite"?'`[':(JUSH=="mssql"?'[':''))).']|/\*|'.$Zf.'|$'.(JUSH=="pgsql"?'|\$([a-zA-Z]\w*)?\$':'');$Ol=microtime(true);while($G!=""){if(!$vh&&preg_match("~^$Ck*+DELIMITER\\s+(\\S+)~i",$G,$_)){$nc=preg_quote($_[1]);$G=substr($G,strlen($_[0]));$dj+=strlen($_[0]);}elseif(!$vh&&JUSH=='pgsql'&&preg_match("~^($Ck*+COPY\\s+)[^;]+\\s+FROM\\s+stdin;~i",$G,$_)){$nc="\n\\\\\\.\r?\n";$Lb=true;$vh=strlen($_[0]);}elseif(!$vh&&JUSH=='pgsql'&&preg_match("~^$Ck*+\\\\connect[ \t][^\n]*~",$G,$_)){$nc="\n";$Eg=true;$vh=strlen($_[0]);}else{preg_match("($nc\\s*|$ii)",$G,$_,PREG_OFFSET_CAPTURE,$vh);list($Ud,$F)=$_[0];if(!$Ud&&$n&&!feof($n))$G
.=fread($n,1e5);else{if(!$Ud&&rtrim($G)=="")break;$vh=$F+strlen($Ud);if($Ud&&!preg_match("(^$nc)",$Ud)){$Wa=driver()->hasCStyleEscapes()||(JUSH=="pgsql"&&($F>0&&strtolower($G[$F-1])=="e"));$xi=($Ud=='/*'?'\*/':($Ud=='['?']':(preg_match("~^(?:$Zf)~",$Ud)?"\n":preg_quote($Ud).($Wa?'|\\\\.':''))));while(preg_match("($xi|\$)s",$G,$_,PREG_OFFSET_CAPTURE,$vh)){$Oj=$_[0][0];if(!$Oj&&$n&&!feof($n))$G
.=fread($n,1e5);else{$vh=$_[0][1]+strlen($Oj);if(!$Oj||$Oj[0]!="\\")break;}}}else{$Zi=substr($G,0,$F+($Lb?3:0));$G=substr($G,$vh);$aj=$dj;$dj+=$vh;$vh=0;if($Lb||$Eg){$nc=driver()->delimiter;$Lb=false;$Eg=false;}$pb="<code class='jush-".JUSH."'>".adminer()->sqlCommandQuery($Zi)."</code>";if(preg_match("~^$Ck*+\$~",$Zi)&&!preg_match('~/\*M?!~',$Zi)){echo($_POST["only_errors"]?"":"<pre>$pb</pre>\n");continue;}$Vc=false;$wb++;$Si="<pre id='sql-$wb'>$pb</pre>\n";if(JUSH=="sqlite"&&preg_match($Kk,$Zi,$_)!==0){echo$Si,"<p class='error'>".sprintf('%s queries are not supported.',preg_match('~ATTACH~i',$_[1])?'ATTACH':'VACUUM INTO')."\n";$fd[]=" <a href='#sql-$wb'>$wb</a>";if(!$ed&&!isset($_GET["import"]))$ed=query_error_line($_POST["query"],$aj,$Zi,0);if($_POST["error_stops"])break;}else{if(!$_POST["only_errors"]){echo$Si;ob_flush();flush();}$Nk=microtime(true);if(JUSH=="pgsql"&&preg_match("~^$Ck*+\\\\connect\\s+(\"(?:[^\"]|\"\")+\"|[^\\s\";]+)\\s*;*\\s*\$~",$Zi,$_)){$g=idf_unescape($_[1]);if(connection()->select_db($g)){if($Cb)$Cb->select_db($g);echo($_POST["only_errors"]?"":"<p class='message'>".'Database'.": ".h($g)." <span class='time'>(".format_time($Nk).")</span>\n");continue;}}elseif(connection()->multi_query($Zi)&&$Cb&&preg_match("~^$Ck*+USE\\b~i",$Zi))$Cb->query($Zi);do{$H=connection()->store_result();if(connection()->error){echo($_POST["only_errors"]?$Si:""),"<p class='error'>".'Error in query'.(connection()->errno?" (".connection()->errno.")":"").": ".adminer()->error()."\n";$fd[]=" <a href='#sql-$wb'>$wb</a>";if(!$ed&&!isset($_GET["import"]))$ed=query_error_line($_POST["query"],$aj,$Zi,driver()->errorLine($Zi));if($_POST["error_stops"])break
2;}else{$y=ME."sql=".url_escape(trim($Zi));$Dl=" <span class='time'>(".format_time($Nk).")</span>".(strlen($y)<adminer()->sqlUrlLength()-100?" <a href='".h($y)."'>".'Edit'."</a>":"");$ma=connection()->affected_rows;$Mm=($_POST["only_errors"]?"":driver()->warnings());$Nm="warnings-$wb";if($Mm)$Dl
.=", <a href='#$Nm' class='toggle'>".'Warnings'."</a>";$qd="";$rd="explain-$wb";if(is_object($H)){$x=$_POST["limit"];$nh=$x;$Mc=!$_POST["only_errors"];if($Mc)echo"<form method='post'>\n";$Rh=print_select_result($H,$Cb,[],$nh,$Mc);if(!$_POST["only_errors"]){$nh=max($H->num_rows,$nh);echo"<p class='sql-footer'>".($nh?($x&&$nh>$x?sprintf('%d / ',$x):"").lang_format(['%d row','%d rows'],$nh):""),$Dl;if($Cb&&preg_match("~^($Ck|\\()*+SELECT\\b~i",$Zi)&&($qd=adminer()->explain($Cb,$Zi,$Rh))!="")echo", <a href='#$rd' class='toggle'>Explain</a>";if($Mc)echo", <input type='submit' name='save' value='".'Save'."' class='jsonly' disabled"." title='".'Ctrl+click on a value to modify it.'."'".on('click','sqlSave','Saving…').">";$r="export-$wb";echo", <a href='#$r' class='toggle'>".'Export'."</a><span id='$r' class='hidden'>: ".html_select("output",adminer()->dumpOutput(),$ka["output"])." ".html_select("format",adminer()->dumpFormat(),$ka["format"]).input_hidden("query",$Zi)."<input type='submit' name='export' value='".'Export'."'".($x?"":on('click','sqlExport')).">".input_token()."</span>\n"."</form>\n";}}else{if(preg_match("~^$Ck*+(CREATE|DROP|ALTER)$Ck++(DATABASE|SCHEMA)\\b~i",$Zi)){restart_session();set_session("dbs",null);stop_session();}if(!$_POST["only_errors"])echo"<p class='message' title='".h(connection()->info)."'>".lang_format(['Query executed OK, %d row affected.','Query executed OK, %d rows affected.'],$ma)."$Dl\n";}echo($Mm?"<div id='$Nm' class='hidden'>\n$Mm</div>\n":""),($qd!=""?"<div id='$rd' class='hidden explain'>\n$qd</div>\n":"");}$Nk=microtime(true);}while(connection()->next_result());}}}}}if($Vc)echo"<p class='message'>".'No commands to execute.'."\n";else{$Ue=connection()->inTransaction();driver()->rollback();if($Ue)echo"<pre><code class='jush-".JUSH."'>ROLLBACK".(JUSH=="mssql"?" TRANSACTION":"")." -- Adminer</code></pre>\n";if($_POST["only_errors"])echo"<p class='message'>".($l!=""?"<b>".h($l).":</b> ":"").lang_format(['%d query executed OK.','%d queries executed OK.'],$wb-count($fd))," <span class='time'>(".format_time($Ol).")</span>\n";elseif($fd&&$wb>1)echo"<p class='error'>".'Error in query'.": ".implode("",$fd)."\n";}}else
echo"<p class='error'>".upload_error($G)."\n";}echo'
<form method="post" enctype="multipart/form-data" id="form"';$pm="";if(!isset($_GET["import"]))echo
on('submit','sqlSubmit',remove_from_uri("sql|limit|error_stops|only_errors|history"),adminer()->sqlUrlLength());else
echo
on_upload_progress($pm);echo'>
';$nd="<input type='submit' value='".'Execute'."' title='Ctrl+Enter'>";if(!isset($_GET["import"])){$Zi=$_GET["sql"];if($_POST)$Zi=$_POST["query"];elseif($_GET["history"]=="all")$Zi=$Ee;elseif($_GET["history"]!="")$Zi=idx($Ee[$_GET["history"]],0);echo"<p>";textarea("query",$Zi,20,80,JUSH,$ed,"title");echo($_POST?"":script("qs('textarea').focus();")),"<p>";adminer()->sqlPrintAfter();echo"$nd\n","<label>".'Limit rows'.": <input type='number' name='limit' class='size' value='".h($_POST?$_POST["limit"]:$_GET["limit"])."'></label>\n";}else{$ne=(extension_loaded("zlib")?"[.gz]":"");echo"<fieldset><legend>".'File upload'."</legend><div>",($pm?input_hidden(ini_get("session.upload_progress.name"),$pm):""),"<label for='sql-file'>SQL$ne</label>: ".file_input(" name='sql_file[]' id='sql-file' multiple","\n$nd"),($pm?" <progress class='jsonly hidden' max='1' value='0'></progress>":""),"</div></fieldset>\n";$Re=adminer()->importServerPath();if($Re)echo"<fieldset><legend>".'From server'."</legend><div>",sprintf('Webserver file %s',"<code>".h($Re)."$ne</code>")," <input type='submit' name='webfile' value='".'Run file'."'>","</div></fieldset>\n";adminer()->importPrint();echo"<p>";}echo
checkbox("error_stops",1,($_POST?$_POST["error_stops"]:isset($_GET["import"])||$_GET["error_stops"]),'Stop on error')."\n",checkbox("only_errors",1,($_POST?$_POST["only_errors"]:isset($_GET["import"])||$_GET["only_errors"]),'Show only errors')."\n",input_token();if(!isset($_GET["import"])&&$Ee){print_fieldset("history",'History',$_GET["history"]!="");for($X=end($Ee);$X;$X=prev($Ee)){$v=key($Ee);list($Zi,$Dl,$Rc)=$X;$r="history-$v";echo'<div><a href="'.h(ME."sql=&history=$v")."\" class='hover' id='$r' aria-labelledby='$r $r-query'>".'Edit'."</a>"." <span class='time' title='".@date('Y-m-d',$Dl)."'>".@date("H:i:s",$Dl)."</span>"." <code class='sql jush-".JUSH."' id='$r-query'>".shorten_utf8(preg_replace('~\s+~',' ',ltrim(preg_replace("~^(?:$Zf).*~m",'',$Zi))),80,"</code>").($Rc?" <span class='time'>($Rc)</span>":"")."</div>\n";}echo"<input type='submit' name='clear' value='".'Clear'."'>\n","<a href='".h(ME."sql=&history=all")."'>".'Edit all'."</a>\n","</div></fieldset>\n";}echo'</form>
';}elseif(isset($_GET["edit"])){$a=$_GET["edit"];$k=fields($a);$Z=(isset($_GET["select"])?($_POST["check"]&&count($_POST["check"])==1?where_check($_POST["check"][0],$k):""):where($_GET,$k));$mm=(isset($_GET["select"])?$_POST["edit"]:$Z);foreach($k
as$A=>$j){if((!$mm&&!isset($j["privileges"]["insert"]))||adminer()->fieldName($j)=="")unset($k[$A]);}if($_POST&&!$i&&!isset($_GET["select"])){$z=relative_uri((string)$_POST["referer"]);if($_POST["insert"])$z=($mm?null:relative_uri());elseif(!preg_match('~^.+&select=.+$~',$z))$z=ME."select=".url_escape($a);$u=indexes($a);$gm=unique_array($_GET["where"],$u);$ej="\nWHERE $Z";if(isset($_POST["delete"]))queries_redirect($z,'Item has been deleted.',driver()->delete($a,$ej,$gm?0:1));else{$O=[];foreach($k
as$A=>$j){$X=process_input($j);if($X!==false&&$X!==null)$O[idf_escape($A)]=$X;}if($mm){if(!$O)redirect($z);queries_redirect($z,'Item has been updated.',driver()->update($a,$O,$ej,$gm?0:1));if(is_ajax()){page_headers();page_messages($i);exit;}}else{$H=driver()->insert($a,$O);$Of=($H?last_id($H):0);queries_redirect($z,sprintf('Item%s has been inserted.',($Of?" $Of":"")),$H);}}}$J=null;$G="";$Dl="";if($Z){$M=[];$ck=["*"];foreach($k
as$A=>$j){if(isset($j["privileges"]["select"])){$_a=($_POST["clone"]&&$j["auto_increment"]?"''":convert_field($j));$c=($_a?"$_a AS ":"").idf_escape($A);$M[]=$c;if($_a)$ck[]=$c;}}$J=[];if(!support("table")){$M=["*"];$ck=$M;}if($M){$Nk=microtime(true);$H=driver()->select($a,$M,[$Z],$M,[],(isset($_GET["select"])?2:1));$G=str_replace("SELECT ".implode(", ",$M),"SELECT ".implode(", ",$ck),driver()->query);$Dl=format_time($Nk);if(!$H)$i=adminer()->error();else{$J=$H->fetch_assoc();if(!$J)$J=false;}if(isset($_GET["select"])&&(!$J||$H->fetch_assoc()))$J=null;}}if(!$k&&driver()->primary!=""){if(!$Z){$H=driver()->select($a,["*"],[],["*"]);$J=($H?$H->fetch_assoc():false);if(!$J)$J=[driver()->primary=>""];}if($J){foreach($J
as$v=>$X){if(!$Z)$J[$v]=null;$k[$v]=["field"=>$v,"null"=>($v!=driver()->primary),"auto_increment"=>($v==driver()->primary)];}}}if($_POST["save"]){$Ii=[];foreach((array)$_POST["fields"]as$v=>$X)$Ii[bracket_escape($v,true)]=$X;$J=$Ii+($J?$J:[]);}edit_form($a,$k,$J,$mm,$i,$G,$Dl);}elseif(isset($_GET["create"])){function
referencable_primary($ek){$I=[];foreach(table_status('',true)as$jl=>$R){if($jl!=$ek&&!$R["dependent"]&&fk_support($R)){foreach(fields($jl)as$j){if($j["primary"]){if($I[$jl]){unset($I[$jl]);break;}$I[$jl]=$j;}}}}return$I;}$a=$_GET["create"];$mi=driver()->partitionBy;$qi=($mi&&$a!=""?driver()->partitionsInfo($a):[]);$nj=referencable_primary($a);$Sd=[];foreach($nj
as$jl=>$j)$Sd[str_replace("`","``",$jl)."`".str_replace("`","``",$j["field"])]=$jl;$Uh=[];$S=[];$kh=false;if($a!=""){$Uh=fields($a);$S=table_status1($a);$kh=(count($S)<2);}$ua=($a==""||driver()->supportsAlterTable($S));$J=$_POST;$J["fields"]=(array)$J["fields"];if($J["auto_increment_col"])$J["fields"][$J["auto_increment_col"]]["auto_increment"]=true;if($_POST&&!$i)save_settings(["comments"=>$_POST["comments"],"defaults"=>$_POST["defaults"]]);if($_POST&&!process_fields($J["fields"])&&!$i){if($_POST["drop"])queries_redirect(substr(ME,0,-1),'Table has been dropped.',drop_tables([$a]));else{$k=[];$ra=[];$tm=false;$Qd=[];$Th=reset($Uh);$oa=" FIRST";foreach($J["fields"]as$j){$m=$Sd[$j["type"]];$Zl=($m!==null?$nj[$m]:$j);if($j["field"]!=""){if(!$j["generated"])$j["default"]=null;$j["default_sql"]=($j["generated"]=="DEFAULT SQL");$Xi=process_field($j,$Zl);$ra[]=[$j["orig"],$Xi,$oa];if(!$Th||$Xi!==process_field($Th,$Th)){$k[]=[$j["orig"],$Xi,$oa];if($j["orig"]!=""||$oa||(JUSH=="sqlite"&&$j["comment"]!=""))$tm=true;}if($m!==null)$Qd[idf_escape($j["field"])]=($a!=""&&JUSH!="sqlite"?"ADD":" ").format_foreign_key(['table'=>$Sd[$j["type"]],'source'=>[$j["field"]],'target'=>[$Zl["field"]],'on_delete'=>$j["on_delete"],],object_name("FOREIGN",trim($J["name"]),[$j["field"]]));$oa=" AFTER ".idf_escape($j["field"]);}elseif($j["orig"]!=""){$tm=true;$k[]=[$j["orig"]];}if($j["orig"]!=""){$Th=next($Uh);if(!$Th)$oa="";}}$oi=[];if(in_array($J["partition_by"],$mi)){foreach($J
as$v=>$X){if(preg_match('~^partition~',$v))$oi[$v]=$X;}foreach($oi["partition_names"]as$v=>$A){if($A==""){unset($oi["partition_names"][$v]);unset($oi["partition_values"][$v]);}}$oi["partition_names"]=array_values($oi["partition_names"]);$oi["partition_values"]=array_values($oi["partition_values"]);if($oi==$qi)$oi=[];}elseif(preg_match("~partitioned~",$S["Create_options"]))$oi=null;$_g='Table has been altered.';if($a==""){cookie("adminer_engine",$J["Engine"]);$_g='Table has been created.';}$A=trim($J["name"]);$z=ME.(support("table")?"table=":"select=").url_escape($A);$xb=($J["Comment"]!=$S["Comment"]?$J["Comment"]:null);$Yc=($J["Engine"]&&$J["Engine"]!=$S["Engine"]?$J["Engine"]:"");$H=alter_table($a,$A,(JUSH=="sqlite"&&($tm||$Qd||$xb!==null||$Yc)?$ra:$k),$Qd,$xb,$Yc,($J["Collation"]&&$J["Collation"]!=$S["Collation"]?$J["Collation"]:""),($J["Auto_increment"]!=""?number($J["Auto_increment"]):""),$oi);if($H&&!Queries::$queries&&$a!=""&&!$k&&!$Qd)redirect($z);queries_redirect($z,$_g,$H);}}$Pk=($a!=""?"alter":"create");page_header(($a!=""?'Alter table':'Create table'),$i,["table"=>$a],h($a),$kh,doc_link(['sql'=>"$Pk-table.html",'mariadb'=>($a!=""?"$Pk-table":""),]));if(!$_POST){$cm=driver()->types();$J=["Engine"=>$_COOKIE["adminer_engine"],"fields"=>[["field"=>"","type"=>(isset($cm["int"])?"int":(isset($cm["integer"])?"integer":"")),"on_update"=>""]],"partition_names"=>[""],];if($a!=""){$J=$S;$J["name"]=$a;$J["fields"]=[];if(!$_GET["auto_increment"])$J["Auto_increment"]="";foreach($Uh
as$j){if($j["generated"])$j["default"]=ltrim($j["default"]);$j["generated"]=$j["generated"]?:(isset($j["default"])?($j["default_sql"]?"DEFAULT SQL":"DEFAULT"):"");$J["fields"][]=$j;}if($mi){$J+=$qi;$J["partition_names"][]="";$J["partition_values"][]="";}}}$tb=flat_collations();$Zc=driver()->engines();foreach($Zc
as$Yc){if(!strcasecmp($Yc,$J["Engine"])){$J["Engine"]=$Yc;break;}}$lg=max_input_vars(13,20);if($lg){$Be=(count($J["fields"])>$lg?"":" hidden");echo"<p".($Be?" id='max-fields' data-columns='$lg'":"")." class='error$Be'>".max_input_vars_error()."\n";}echo'
<form method="post" id="form">
<p>
';if(support("columns")||$a==""){echo'Table name'.": <input name='name'".($a==""&&!$_POST?" autofocus":"")." data-maxlength='64' value='".h($J["name"])."' autocapitalize='off'>\n",(!$ua?h($S["Engine"])."\n":($Zc?html_select("Engine",[""=>"(".'engine'.")"]+$Zc,$J["Engine"],on('change','helpClose').on_help_value())."\n":""));if($tb)echo"<datalist id='collations'>".optionlist($tb)."</datalist>\n",(preg_match("~sqlite|mssql~",JUSH)?"":"<input list='collations' name='Collation' value='".h($J["Collation"])."' placeholder='(".'collation'.")'>\n");echo"<input type='submit' value='".'Save'."'>\n";}if(support("columns")&&$ua){echo"<div class='scrollable'>\n","<table id='edit-fields' class='nowrap'>\n";edit_fields($J["fields"],$tb,"TABLE",$Sd);echo"</table>\n",script("editFields();"),"</div>\n<p>\n",'Auto Increment'.": <input type='number' name='Auto_increment' class='size' value='".h($J["Auto_increment"])."'>\n",checkbox("defaults",1,($_POST?$_POST["defaults"]:get_setting("defaults")),'Default values',on('click','columnShowClick',6),"jsonly");$zb=($_POST?$_POST["comments"]:get_setting("comments"));if(support("comment")){echo
checkbox("comments",1,$zb,'Comment',on('click','editingCommentsClick',true),"jsonly").' ';$b=" name='Comment' data-maxlength='".(min_version(5.5)?2048:60)."'".($zb?"":" class='hidden'");echo
adminer()->commentInput('TABLE',$b,$J["Comment"]);}echo'<p>
<input type=\'submit\' value=\'Save\'>
';}echo'
';if($a!="")echo'<input type=\'submit\' name=\'drop\' value=\'Drop\'',confirm(sprintf('Drop %s?',$a)),'>
';if($mi&&(JUSH=='sql'||$a=="")){$ni=preg_match('~RANGE|LIST~',$J["partition_by"]);print_fieldset("partition",'Partition by',$J["partition_by"]);echo"<p>".html_select("partition_by",array_merge([""],$mi),$J["partition_by"],on('change','partitionByChange').on_help_value('.','PARTITION BY $&'))."\n","(<input name='partition' value='".h($J["partition"])."'>)\n",'Partitions'.": <input type='number' name='partitions' class='size".($ni||!$J["partition_by"]?" hidden":"")."' value='".h($J["partitions"])."'>\n","<table id='partition-table'".($ni?"":" class='hidden'").">\n","<thead><tr><th>".'Partition name'."<th>".'Values'."<tbody>\n";foreach($J["partition_names"]as$v=>$X)echo'<tr>','<td><input name="partition_names[]" value="'.h($X).'" autocapitalize="off"'.($v==count($J["partition_names"])-1?on('input','partitionNameChange'):'').'>','<td><input name="partition_values[]" value="'.h(idx($J["partition_values"],$v)).'">';echo"</table>\n</div></fieldset>\n";}echo
input_token(),'</form>
';}elseif(isset($_GET["indexes"])){$a=$_GET["indexes"];$Ze=["PRIMARY","UNIQUE","INDEX"];$S=table_status1($a,true);$Xe=driver()->indexAlgorithms($S);if(preg_match('~MyISAM|M?aria'.(min_version(5.6,'10.0.5')?'|InnoDB':'').'~i',$S["Engine"]))$Ze[]="FULLTEXT";if(preg_match('~MyISAM|M?aria'.(min_version(5.7,'10.2.2')?'|InnoDB':'').'~i',$S["Engine"]))$Ze[]="SPATIAL";if(min_version('',11.7)&&preg_match('~MyISAM|InnoDB~i',$S["Engine"]))$Ze[]="VECTOR";$u=indexes($a);$k=fields($a);$Ri=[];if(JUSH=="mongo"){$Ri=$u["_id_"];unset($Ze[0]);unset($u["_id_"]);}$J=$_POST;if($J)save_settings(["index_options"=>$J["options"]]);if($_POST&&!$i&&!$_POST["add"]&&!$_POST["drop_col"]){$ta=[];foreach($J["indexes"]as$t){$A=$t["name"];if(in_array($t["type"],$Ze)){$d=[];$Vf=[];$qc=[];$Fh=[];$Ye=(support("partial_indexes")?$t["partial"]:"");$We=(in_array($t["algorithm"],$Xe)?$t["algorithm"]:"");$O=[];ksort($t["columns"]);foreach($t["columns"]as$v=>$c){if($c!=""){$w=idx($t["lengths"],$v);$oc=idx($t["descs"],$v);$Eh=idx($t["opclasses"],$v);$O[]=($k[$c]?idf_escape($c):$c).($w?"(".(+$w).")":"").($Eh!=""?" ".idf_escape($Eh):"").($oc?" DESC":"");$d[]=$c;$Vf[]=($w?:null);$qc[]=$oc;$Fh[]="$Eh";}}$od=$u[$A];if($od){ksort($od["columns"]);ksort($od["lengths"]);ksort($od["descs"]);if($t["type"]==$od["type"]&&array_values($od["columns"])===$d&&(!$od["lengths"]||array_values($od["lengths"])===$Vf)&&array_values($od["descs"])===$qc&&(!$od["opclasses"]||array_values($od["opclasses"])===$Fh)&&$od["partial"]==$Ye&&(!$Xe||$od["algorithm"]==$We)&&!$od["invalid"]){unset($u[$A]);continue;}}if($d)$ta[]=[$t["type"],$A,$O,$We,$Ye];}}foreach($u
as$A=>$od)$ta[]=[$od["type"],$A,"DROP"];if(!$ta)redirect(ME."table=".url_escape($a));queries_redirect(ME."table=".url_escape($a),'Indexes have been altered.',alter_indexes($a,$ta));}page_header('Indexes',$i,["table"=>$a],h($a),false,doc_link(['sql'=>"create-index.html",]));$Ed=array_keys($k);if($_POST["add"]){foreach($J["indexes"]as$v=>$t){if($t["columns"][count($t["columns"])]!="")$J["indexes"][$v]["columns"][]="";}$t=end($J["indexes"]);if($t["type"]||array_filter($t["columns"],'strlen'))$J["indexes"][]=["columns"=>[1=>""]];}if(!$J){foreach($u
as$v=>$t){$u[$v]["name"]=$v;$u[$v]["columns"][]="";}$u[]=["columns"=>[1=>""]];$J["indexes"]=$u;}$Vf=(JUSH=="sql"||JUSH=="mssql");$Fh=driver()->indexOpclasses();$tk=($_POST?$_POST["options"]:get_setting("index_options"));$Xg=[];foreach($Ze
as$U)$Xg[$U]=str_replace("{table}",$a,adminer()->namePattern($U));echo'
<form method="post">
<div class="scrollable">
<table class="nowrap odds">
<thead><tr>
<th id="label-type">Index Type
';$Pe=" class='idxopts".($tk?"":" hidden")."'";if($Xe)echo"<th id='label-algorithm'$Pe>".'Algorithm'.doc_link(['sql'=>'create-index.html#create-index-storage-engine-index-types','mariadb'=>'storage-engine-index-types/',]);echo'<th><input type="submit" hidden>','Columns'.($Vf?"<span$Pe> (".'length'.")</span>":"");if($Vf||support("descidx"))echo
checkbox("options",1,$tk,'Options',on('click','indexOptionsShow'),"jsonly")."\n";echo'<th id="label-name">Name
';if(support("partial_indexes"))echo"<th id='label-condition'$Pe>".'Condition';echo'<td><noscript>',icon("plus","add[0]","+",'Add next'),'</noscript>
<tbody>
';if($Ri){echo"<tr><td>PRIMARY<td>";foreach($Ri["columns"]as$v=>$c)echo
select_input(" disabled",array_combine($Ed,$Ed),$c),"<label><input disabled type='checkbox'>".'descending'."</label> ";echo"<td><td>\n";}$xf=1;foreach($J["indexes"]as$t){if(!$_POST["drop_col"]||$xf!=key($_POST["drop_col"])){echo"<tr><td>".html_select("indexes[$xf][type]",[-1=>""]+$Ze,$t["type"],on('change','indexesChangeType',$Xg),"label-type");if($Xe)echo"<td$Pe>".html_select("indexes[$xf][algorithm]",array_merge([""],$Xe),$t['algorithm'],"","label-algorithm");echo"<td>";ksort($t["columns"]);$q=1;foreach($t["columns"]as$v=>$c){echo"<span>".select_input(" name='indexes[$xf][columns][$q]' title='".'Column'."'".on('change','indexesChangeColumn',$Xg),($k&&($c==""||$k[$c])?array_combine($Ed,$Ed):[]),$c)," <span$Pe>",($Vf?"<input type='number' name='indexes[$xf][lengths][$q]' class='size' value='".h(idx($t["lengths"],$v))."' title='".'Length'."'>":"");if($Fh){$Eh=idx($t["opclasses"],$v);echo
html_select("indexes[$xf][opclasses][$q]",[""=>"(".'operator class'.")"]+array_combine($Fh,$Fh)+($Eh!=""?[$Eh=>$Eh]:[]),$Eh),'';}echo(support("descidx")?checkbox("indexes[$xf][descs][$q]",1,idx($t["descs"],$v),'descending'):""),"<br>","</span></span>";$q++;}echo"<td><input name='indexes[$xf][name]' value='".h($t["name"])."' autocapitalize='off' aria-labelledby='label-name'>\n";if(support("partial_indexes"))echo"<td$Pe><input name='indexes[$xf][partial]' value='".h($t["partial"])."' autocapitalize='off' aria-labelledby='label-condition'>\n";echo"<td>".icon("cross","drop_col[$xf]","x",'Remove',on('click','editingRemoveRow','indexes$1[type]')),(idx($u[$t["name"]],"invalid")?" <span class='error'>INVALID</span>":""),"\n";}$xf++;}echo'</table>
</div>
<p>
<input type=\'submit\' value=\'Save\'>
';if(support("concurrent_indexes"))echo
checkbox("concurrently",1,$_POST["concurrently"],"concurrently").''."\n";echo
input_token(),'</form>
';}elseif(isset($_GET["database"])){$J=$_POST;if($_POST&&!$i&&!$_POST["add"]){$A=trim($J["name"]);if($_POST["drop"]){$_GET["db"]="";queries_redirect(remove_from_uri("db|database"),'Database has been dropped.',drop_databases([DB]));}elseif($A!==DB){if(DB!=""){$_GET["db"]=$A;queries_redirect(preg_replace('~&db=[^&]*~','',ME)."db=".url_escape($A),'Database has been renamed.',rename_database($A,(string)$J["collation"]));}else{$f=explode("\n",str_replace("\r","",$A));$Wk=true;$Mf="";foreach($f
as$g){if(count($f)==1||$g!=""){if(!create_database($g,(string)$J["collation"]))$Wk=false;$Mf=$g;}}restart_session();set_session("dbs",null);queries_redirect(preg_replace('~&db=[^&]*~','',ME)."db=".url_escape($Mf),'Database has been created.',$Wk);}}else{if(!$J["collation"])redirect(substr(ME,0,-1));query_redirect("ALTER DATABASE ".idf_escape($A).(preg_match('~^[a-z0-9_]+$~i',$J["collation"])?" COLLATE $J[collation]":""),substr(ME,0,-1),'Database has been altered.');}}$Pk=(DB!=""?"alter":"create");page_header(DB!=""?'Alter database':'Create database',$i,[],h(DB),false,doc_link(['sql'=>"$Pk-database.html",'mariadb'=>(DB!=""?"":"$Pk-database"),]));$tb=collations();$A=DB;if($_POST)$A=$J["name"];elseif(DB!="")$J["collation"]=db_collation(DB,$tb);elseif(JUSH=="sql"){foreach(get_vals("SHOW GRANTS")as$fe){if(preg_match('~ ON (`(([^\\\\`]|``|\\\\.)*)%`\.\*)?~',$fe,$_)&&$_[1]){$A=stripcslashes(idf_unescape("`$_[2]`"));break;}}}echo'
<form method="post">
<p>
',($_POST["add"]||strpos($A,"\n")?"<textarea autofocus name='name' rows='10' cols='40'>\n".h($A).'</textarea><br>':'<input name="name" autofocus value="'.h($A).'" data-maxlength="64" autocapitalize="off">')."\n",($tb?"<datalist id='collations'>".optionlist(flat_collations())."</datalist>"."<input list='collations' name='collation' value='".h($J["collation"])."' placeholder='(".'collation'.")'>".doc_link(['sql'=>"charset-charsets.html",'mariadb'=>"supported-character-sets-and-collations/",]):"")."\n",'<input type=\'submit\' value=\'Save\'>
';if(DB!="")echo"<input type='submit' name='drop' value='".'Drop'."'".confirm(sprintf('Drop %s?',DB)).">\n";elseif(!$_POST["add"]&&$_GET["db"]=="")echo
icon("plus","add[0]","+",'Add next')."\n";echo
input_token(),'</form>
';}elseif(isset($_GET["call"])){$ba=($_GET["name"]?:$_GET["call"]);$Lj=(isset($_GET["callf"])?"FUNCTION":"PROCEDURE");$Gj=routine($_GET["call"],$Lj);$uf=(idx($Gj["returns"],"type")=="trigger");page_header(($uf?'Triggers':'Call').": ".h($ba),$i,"#routines","",!$Gj,(isset($_GET["callf"])?"":doc_link(['sql'=>"call.html",])));$Se=[];$Zh=[];foreach($Gj["fields"]as$q=>$j){if(substr($j["inout"],-3)=="OUT"&&JUSH=='sql')$Zh[$q]="@".idf_escape($j["field"])." AS ".idf_escape($j["field"]);if(!$j["inout"]||preg_match('~^(IN|OUTPUT)~',$j["inout"]))$Se[]=$q;}if(!$i&&$_POST){$Xa=[];foreach($Gj["fields"]as$v=>$j){$X="";if(in_array($v,$Se)){$X=process_input($j);if($X===false)$X="''";if(isset($Zh[$v]))connection()->query("SET @".idf_escape($j["field"])." = $X");}if(isset($Zh[$v]))$Xa[]="@".idf_escape($j["field"]);elseif(in_array($v,$Se))$Xa[]=$X;}$ya=implode(", ",$Xa);$G=(isset($_GET["callf"])||JUSH!="mssql"?(isset($_GET["callf"])?"SELECT ":"CALL ").(idx($Gj["returns"],"type")=="record"?"* FROM ":"").table($ba)."($ya)":"EXEC ".table($ba).($ya!=""?" $ya":""));$Nk=microtime(true);$H=connection()->multi_query($G);$ma=connection()->affected_rows;echo
adminer()->selectQuery($G,$Nk,!$H);if(!$H)echo"<p class='error'>".adminer()->error()."\n";else{$Cb=connect();if($Cb)$Cb->select_db(DB);do{$H=connection()->store_result();if(is_object($H))print_select_result($H,$Cb);else
echo"<p class='message'>".lang_format(['Routine has been called, %d row affected.','Routine has been called, %d rows affected.'],$ma)." <span class='time'>".@date("H:i:s")."</span>\n";}while(connection()->next_result());if($Zh)print_select_result(connection()->query("SELECT ".implode(", ",$Zh)));}}if($uf){$Wl=driver()->routineTriggers($_GET["call"]);if($Wl){echo"<table>\n";foreach($Wl
as$q=>$J){$r="trigger-$q";$y=preg_replace('~&ns=[^&]*~',"&ns=".url_escape($J["ns"]),ME);echo"<tr><th id='$r'>".h($J["trigger"])."<td><a href='".h($y."table=".url_escape($J["table"])."#triggers")."'>".($J["ns"]!=$_GET["ns"]?"<b>".h($J["ns"])."</b>.":"").h($J["table"])."</a>"."<td class='hover'><a href='".h($y."trigger=".url_escape($J["table"])."&name=".url_escape($J["trigger"]))."'"." id='$r-alter' aria-labelledby='$r-alter $r'>".'Alter'."</a>\n";}echo"</table>\n";}}else{echo'<form method="post">
';if($Se){echo"<table class='layout'>\n";foreach($Se
as$v){$j=$Gj["fields"][$v];$A=$j["field"];echo"<tr><th id='label-field-$v'>".adminer()->fieldName($j);$Y=idx($_POST["fields"],$A);$o=idx($_POST["function"],$A,"");if($Y!=""){if($j["type"]=="set")$Y=implode(",",$Y);}$h=$j["default"];if(!$_POST&&$h!=""){$Za='(:::?[\w ]+)?';if(preg_match("~^N?('(?:[^'\\\\]|'')*')$Za\$~",$h,$_))$Y=idf_unescape($_[1]);elseif(preg_match("~^([-+]?[\\d.]+)$Za\$~",$h,$_))$Y=$_[1];elseif(preg_match("~^NULL$Za\$~i",$h))$o="NULL";else{$Y=$h;$o="SQL";}}input($j,$Y,$o,false,false,"label-field-$v");echo"\n";}echo"</table>\n";}echo'<p>
<input type=\'submit\' value=\'Call\'>
',input_token(),'</form>
';}echo'
',adminer()->commentValue($Lj,$Gj['comment']);}elseif(isset($_GET["foreign"])){$a=$_GET["foreign"];$A=$_GET["name"];$J=$_POST;if($_POST&&!$i&&!$_POST["add"]&&!$_POST["change"]&&!$_POST["change-js"]){if(!$_POST["drop"]){$J["source"]=array_filter($J["source"],'strlen');ksort($J["source"]);$ul=[];foreach($J["source"]as$v=>$X)$ul[$v]=$J["target"][$v];$J["target"]=$ul;}$Oa=false;if(JUSH=="sqlite")$H=recreate_table($a,$a,[],[],[" $A"=>($J["drop"]?"":" ".format_foreign_key($J))]);else{$Db=$J["constraint"];$ta="ALTER TABLE ".table($a);$Hc="$ta DROP ".(JUSH=="sql"?"FOREIGN KEY ":"CONSTRAINT ").idf_escape($A?:'');if($J["drop"])$H=queries($Hc);else{$ha=" ADD".format_foreign_key($J,$Db);if($A=="")$H=queries($ta.$ha);elseif(JUSH=="pgsql"||(JUSH=="sql"&&$Db!=$A))$H=queries("$Hc,$ha");else{$Oa=support("transaction_ddl")&&driver()->begin();$H=($Oa||idx(foreign_keys($a),$A)?queries($Hc):true)&&queries($ta.$ha)&&(!$Oa||driver()->commit());}}}queries_redirect(ME."table=".url_escape($a),($J["drop"]?'Foreign key has been dropped.':($A!=""?'Foreign key has been altered.':'Foreign key has been created.')),$H);if($Oa)driver()->rollback();if(!$J["drop"])$i='Source and target columns must have the same data type, there must be an index on the target columns and the referenced data must exist.';}$kh=false;if(!$_POST&&$A!=""){$Sd=foreign_keys($a);$J=idx($Sd,$A,[]);$kh=!$J;}$Wg=str_replace("{table}",$a,adminer()->namePattern("FOREIGN"));$Zg="^".str_replace('\{columns\}','.*',preg_quote($Wg))."$";page_header(($A!=""?'Alter foreign key':'Create foreign key'),$i,["table"=>$a],h($A!=""?$A:$a),$kh,doc_link(['sql'=>"innodb-foreign-key-constraints.html",'mariadb'=>"foreign-keys/",]));if($_POST){ksort($J["source"]);if($_POST["change"]||$_POST["change-js"])$J["target"]=[];else$J["source"][]="";}elseif($A!=""){$J["source"][]="";$J["constraint"]=$A;}else{$J["table"]=$a;$J["source"]=[""];$J["constraint"]=str_replace("{columns}","",$Wg);}echo'
<form method="post">
';$Ak=array_keys(fields($a));if($J["db"]!="")connection()->select_db($J["db"]);$Vh=null;if($J["ns"]!=""){$Vh=get_schema();set_schema($J["ns"]);}$mj=array_keys(array_filter(table_status('',true),function(array$S){return!$S["dependent"]&&fk_support($S);}));$ul=array_keys(fields(in_array($J["table"],$mj)?$J["table"]:reset($mj)));$b=on('change','foreignChange');echo"<p><label>".'Target table'.": ".html_select("table",$mj,$J["table"],$b)."</label>\n";if(JUSH!="sqlite"){$dk=($J["db"]!=""?$J["db"]:DB);$ec=[];foreach(adminer()->databases()as$g){if(!driver()->isSystem($g)||$g==$dk||$g==DB)$ec[]=$g;}echo"<label>".'DB'.": ".html_select("db",$ec,$dk,$b)."</label>";}if($J["db"]!="")connection()->select_db(DB);echo
input_hidden("change-js"),'<noscript><p><input type=\'submit\' name=\'change\' value=\'Change\'></noscript>
<table',on('change','foreignName',$Zg,$Wg),'>
<thead><tr><th id="label-source">Source<th id="label-target">Target<tbody>
';$xf=0;foreach($J["source"]as$v=>$X){echo"<tr>","<td>".html_select("source[".(+$v)."]",[-1=>""]+$Ak,$X,($xf==count($J["source"])-1?on('change','foreignAddRow'):""),"label-source"),"<td>".html_select("target[".(+$v)."]",$ul,idx($J["target"],$v),"","label-target");$xf++;}echo'</table>
<p>
<label>ON DELETE: ',html_select("on_delete",[-1=>""]+explode("|",driver()->onActions),$J["on_delete"]),'</label>
<label>ON UPDATE: ',html_select("on_update",[-1=>""]+explode("|",driver()->onActions),$J["on_update"]),'</label>
',(support("deferrable")?html_select("deferrable",['NOT DEFERRABLE','DEFERRABLE','DEFERRABLE INITIALLY DEFERRED'],$J["deferrable"]):''),'<p>
<input type=\'submit\' value=\'Save\'>
<noscript><p><input type=\'submit\' name=\'add\' value=\'Add column\'></noscript>
';if($A!="")echo'<input type=\'submit\' name=\'drop\' value=\'Drop\'',confirm(sprintf('Drop %s?',$A)),'>
';if(JUSH!="sqlite"){print_fieldset("options",'Options',$J["constraint"]!=$A&&!preg_match("($Zg)",$J["constraint"]));echo"<label>".'Name'.": <input name='constraint' value='".h($J["constraint"])."' autocapitalize='off'></label>\n","</div></fieldset>\n";}echo
input_token(),'</form>
';}elseif(isset($_GET["view"])){$a=$_GET["view"];$J=$_POST;$Wh="VIEW";if(JUSH=="pgsql"&&$a!=""){$P=table_status1($a);$Wh=strtoupper($P["Engine"]);}if($_POST&&!$i){$A=trim($J["name"]);$_a=" AS\n$J[select]";$z=ME."table=".url_escape($A);$_g='View has been altered.';$U=($_POST["materialized"]?"MATERIALIZED VIEW":"VIEW");if(!$_POST["drop"]&&$a==$A&&JUSH!="sqlite"&&$U=="VIEW"&&$Wh=="VIEW")query_redirect((JUSH=="mssql"?"ALTER":"CREATE OR REPLACE")." VIEW ".table($A).$_a,$z,$_g);else{$yl="adminer_".uniqid();drop_create("DROP $Wh ".table($a),"CREATE $U ".table($A).$_a,"DROP $U ".table($A),"CREATE $U ".table($yl).$_a,"DROP $U ".table($yl),($_POST["drop"]?substr(ME,0,-1):$z),'View has been dropped.',$_g,'View has been created.',$a,$A);}}$kh=false;if(!$_POST&&$a!=""){$J=view($a);$kh=!$J["select"];$J["name"]=$a;$J["materialized"]=($Wh!="VIEW");if(!$i)$i=adminer()->error();}page_header(($a!=""?'Alter view':'Create view'),$i,["table"=>$a],h($a),$kh,doc_link(['sql'=>"create-view.html",]));echo'
<form method="post">
<p>Name: <input name="name" value="',h($J["name"]),'" data-maxlength="64" autocapitalize="off">
',(support("materializedview")?" ".checkbox("materialized",1,$J["materialized"],'Materialized view'):""),'<p>';textarea("select",$J["select"]);echo'<p>
<input type=\'submit\' value=\'Save\'>
';if($a!="")echo'<input type=\'submit\' name=\'drop\' value=\'Drop\'',confirm(sprintf('Drop %s?',$a)),'>
';echo
input_token(),'</form>
';}elseif(isset($_GET["event"])){$aa=$_GET["event"];$kf=["YEAR","QUARTER","MONTH","DAY","HOUR","MINUTE","WEEK","SECOND","YEAR_MONTH","DAY_HOUR","DAY_MINUTE","DAY_SECOND","HOUR_MINUTE","HOUR_SECOND","MINUTE_SECOND"];$Rk=["ENABLED"=>"ENABLE","DISABLED"=>"DISABLE","SLAVESIDE_DISABLED"=>"DISABLE ON SLAVE"];$J=$_POST;if($_POST&&!$i){if($_POST["drop"])query_redirect("DROP EVENT ".idf_escape($aa),substr(ME,0,-1),'Event has been dropped.');elseif(in_array($J["INTERVAL_FIELD"],$kf)&&isset($Rk[$J["STATUS"]])){$Pj="\nON SCHEDULE ".($J["INTERVAL_VALUE"]?"EVERY ".q($J["INTERVAL_VALUE"])." $J[INTERVAL_FIELD]".($J["STARTS"]?" STARTS ".q($J["STARTS"]):"").($J["ENDS"]?" ENDS ".q($J["ENDS"]):""):"AT ".q($J["STARTS"]))." ON COMPLETION".($J["ON_COMPLETION"]?"":" NOT")." PRESERVE";queries_redirect(substr(ME,0,-1),($aa!=""?'Event has been altered.':'Event has been created.'),queries(($aa!=""?"ALTER EVENT ".idf_escape($aa).$Pj.($aa!=$J["EVENT_NAME"]?"\nRENAME TO ".idf_escape($J["EVENT_NAME"]):""):"CREATE EVENT ".idf_escape($J["EVENT_NAME"]).$Pj)."\n".$Rk[$J["STATUS"]]." COMMENT ".q($J["EVENT_COMMENT"]).rtrim(" DO\n$J[EVENT_DEFINITION]",";").";"));}}$kh=false;if(!$J&&$aa!=""){$K=get_rows("SELECT * FROM information_schema.EVENTS WHERE EVENT_SCHEMA = ".q(DB)." AND EVENT_NAME = ".q($aa));$kh=!$K;$J=reset($K);}page_header(($aa!=""?'Alter event'.": ".h($aa):'Create event'),$i,"#events","",$kh,doc_link(['sql'=>"create-event.html"]));echo'
<form method="post">
<table class="layout">
<tr><th>Name<td><input name="EVENT_NAME" value="',h($J["EVENT_NAME"]),'" data-maxlength="64" autocapitalize="off">
<tr><th title="datetime">Start<td><input name="STARTS" value="',h("$J[EXECUTE_AT]$J[STARTS]"),'">
<tr><th title="datetime">End<td><input name="ENDS" value="',h($J["ENDS"]),'">
<tr><th>Every
<td><input type="number" name="INTERVAL_VALUE" value="',h($J["INTERVAL_VALUE"]),'" class="size"> ',html_select("INTERVAL_FIELD",$kf,$J["INTERVAL_FIELD"]),'<tr><th>Status<td>',html_select("STATUS",$Rk,$J["STATUS"]),'<tr><th>Comment<td><input name="EVENT_COMMENT" value="',h($J["EVENT_COMMENT"]),'" data-maxlength="64">
<tr><th><td>',checkbox("ON_COMPLETION","PRESERVE",$J["ON_COMPLETION"]=="PRESERVE",'On completion preserve'),'</table>
<p>';textarea("EVENT_DEFINITION",$J["EVENT_DEFINITION"]);echo'<p>
<input type=\'submit\' value=\'Save\'>
';if($aa!="")echo'<input type=\'submit\' name=\'drop\' value=\'Drop\'',confirm(sprintf('Drop %s?',$aa)),'>
';echo
input_token(),'</form>
';}elseif(isset($_GET["procedure"])){$ba=($_GET["name"]?:$_GET["procedure"]);$Gj=(isset($_GET["function"])?"FUNCTION":"PROCEDURE");$J=$_POST;$J["fields"]=(array)$J["fields"];if($_POST&&!process_fields($J["fields"])&&!$i){foreach($J["fields"]as$v=>$j){if($j["field"]=="")unset($J["fields"][$v]);}$_h=routine($_GET["procedure"],$Gj);$yh=($_h?routine_id($ba,$_h):"");$dh=routine_id($J["name"],$J);$Nb=create_routine($Gj,$J);$z=substr(ME,0,-1);$_g='Routine has been altered.';$k=$J["fields"];ksort($k);$k=array_values($k);$uj=false;if(JUSH=="pgsql"&&$_h){foreach($_h["fields"]as$q=>$j){if($j["default"]!=""&&$k[$q]["default"]==""){$uj=true;break;}}}if(!$_POST["drop"]&&$yh==$dh&&!$uj&&connection()->flavor!="mysql")queries_redirect($z,$_g,queries(substr_replace($Nb,(JUSH=="mssql"?' OR ALTER':' OR REPLACE'),6,0)));else{$yl="adminer_".uniqid();drop_create("DROP $Gj $yh",$Nb,"DROP $Gj $dh",create_routine($Gj,["name"=>$yl]+$J),"DROP $Gj ".routine_id($yl,$J),$z,'Routine has been dropped.',$_g,'Routine has been created.',$ba,$J["name"]);}}$kh=false;if(!$_POST&&$ba!=""){$J=routine($_GET["procedure"],$Gj);$kh=!$J;$J["name"]=$ba;}$Jj=strtolower($Gj);page_header(($ba!=""?(isset($_GET["function"])?'Alter function':'Alter procedure').": ".h($ba):(isset($_GET["function"])?'Create function':'Create procedure')),$i,"#routines","",$kh,doc_link(['sql'=>"create-procedure.html",'mariadb'=>"create-$Jj/",]));if(!$_POST&&$ba=="")$J["language"]="sql";$tb=(JUSH=="sql"?flat_collations():[]);$Hj=routine_languages();echo($tb?"<datalist id='collations'>".optionlist($tb)."</datalist>":""),'
<form method="post" id="form">
<p>Name: <input name="name" value="',h($J["name"]),'" data-maxlength="64" autocapitalize="off">
',($Hj?"<label>".'Language'.": ".html_select("language",array_keys($Hj),$J["language"],on('change','routineLanguage',$Hj))."</label>\n":""),'<input type=\'submit\' value=\'Save\'>
<div class="scrollable">
<table id="edit-fields" class="nowrap">
';edit_fields($J["fields"],$tb,$Gj);if(isset($_GET["function"])){echo"<tr><td>".'Return type';edit_type("returns",(array)$J["returns"],$tb,[],(JUSH=="pgsql"?["void","trigger"]:[]));}echo'</table>
',script("editFields();"),'</div>
<p>';textarea("definition",$J["definition"],20,80,($Hj[$J["language"]]?:JUSH));echo'<p>
<input type=\'submit\' value=\'Save\'>
';if($ba!="")echo'<input type=\'submit\' name=\'drop\' value=\'Drop\'',confirm(sprintf('Drop %s?',$ba)),'>
';$Kj=routine_options($Gj);if($Kj){$Lh=false;foreach($Kj
as$v=>$Em){$h=($Em?reset($Em):"");$J["options"][$v]=idx($J["options"],$v,$h);if($J["options"][$v]!=$h)$Lh=true;}print_fieldset("options",'Options',$Lh);echo"<table class='layout'>\n";foreach($Kj
as$v=>$Em){$Ef="label-option-$v";$Gl=str_replace("_"," ",$v);$M=[];foreach($Em
as$Y)$M[$Y]=(strpos($Y,"$Gl ")===0?substr($Y,strlen($Gl)+1):$Y);echo"<tr><th id='$Ef'>$Gl<td>".($M?html_select("options[$v]",$M,$J["options"][$v],"",$Ef):"<input name='options[$v]' value='".h($J["options"][$v])."' aria-labelledby='$Ef' autocapitalize='off'>")."\n";}echo"</table>\n</div></fieldset>\n";}echo
input_token(),'</form>
';}elseif(isset($_GET["check"])){$a=$_GET["check"];$A="$_GET[name]";$J=$_POST;if($J&&!$i){$z=ME."table=".url_escape($a);$Cg='Check has been dropped.';$Ag='Check has been altered.';$Bg='Check has been created.';if(JUSH=="sqlite"&&!(min_version(3.53)&&($A==""||idx(driver()->checkConstraints($a),$A)!=$A))){$ha=($J["drop"]?"":($J["name"]!=""?"CONSTRAINT ".idf_escape($J["name"])." ":"")."CHECK ($J[clause])");queries_redirect($z,($J["drop"]?$Cg:($A!=""?$Ag:$Bg)),recreate_table($a,$a,[],[],[],"",[],"$A",$ha));}else{$ta="ALTER TABLE ".table($a);$gb=" CHECK ($J[clause])";$yl="adminer_".uniqid();drop_create("$ta DROP CONSTRAINT ".idf_escape($A),"$ta ADD".($J["name"]!=""?" CONSTRAINT ".idf_escape($J["name"]):"").$gb,"$ta DROP CONSTRAINT ".idf_escape($J["name"]),"$ta ADD CONSTRAINT ".idf_escape($yl).$gb,"$ta DROP CONSTRAINT ".idf_escape($yl),$z,$Cg,$Ag,$Bg,$A,$J["name"]);}}$kh=false;if(!$J){$jb=driver()->checkConstraints($a);$kh=($A!=""&&!$jb[$A]);$J=["name"=>($A==""?object_name("CHECK",$a,[]):($jb[$A]!=$A?$A:"")),"clause"=>$jb[$A]];}page_header(($A!=""?'Alter check':'Create check'),$i,["table"=>$a],h($A!=""?$A:$a),$kh,doc_link(['sql'=>"create-table-check-constraints.html",'mariadb'=>"constraint/",]));echo'
<form method="post">
<p><label>Name: <input name="name" value="',h($J["name"]),'" data-maxlength="64" autocapitalize="off"></label>
<p>';textarea("clause",$J["clause"]);echo'<p><input type=\'submit\' value=\'Save\'>
';if($A!="")echo'<input type=\'submit\' name=\'drop\' value=\'Drop\'',confirm(sprintf('Drop %s?',$A)),'>
';echo
input_token(),'</form>
';}elseif(isset($_GET["trigger"])){$a=$_GET["trigger"];$A="$_GET[name]";$Vl=trigger_options();$J=trigger($A,$a);$kh=($A!=""&&!$J);$Wg=str_replace("{table}",$a,adminer()->namePattern("TRIGGER"));$J+=["Trigger"=>strtr($Wg,["{timing}"=>"b","{event}"=>"i","{columns}"=>"","{type}"=>"row"])];if($_POST){if(!$i&&in_array($_POST["Timing"],$Vl["Timing"])&&in_array($_POST["Event"],$Vl["Event"])&&in_array($_POST["Type"],$Vl["Type"])){$Bh=" ON ".table($a);$Hc="DROP TRIGGER ".idf_escape($A).(JUSH=="pgsql"?$Bh:"");$z=ME."table=".url_escape($a);if($_POST["drop"])query_redirect($Hc,$z,'Trigger has been dropped.');else{if($A!="")queries($Hc);queries_redirect($z,($A!=""?'Trigger has been altered.':'Trigger has been created.'),queries(create_trigger($Bh,$_POST)));if($A!="")queries(create_trigger($Bh,$J+["Type"=>reset($Vl["Type"])]));}}$J=$_POST;}page_header(($A!=""?'Alter trigger':'Create trigger'),$i,["table"=>$a],h($A!=""?$A:$a),$kh,doc_link(['sql'=>"create-trigger.html",]));$Zg=strtr(preg_quote($Wg),['\{timing\}'=>'[abi]','\{event\}'=>'[iud]*','\{columns\}'=>'.*','\{type\}'=>'(row|statement)']);$Ul=on('change','triggerChange',"^$Zg$",$Wg);$rh=on('input','triggerChange',"^$Zg$",$Wg);echo'
<form method="post" id="form">
<table class="layout">
<tr><th>Time
<td>',html_select("Timing",$Vl["Timing"],$J["Timing"],$Ul),'<tr><th>Event<td>',html_select("Event",$Vl["Event"],$J["Event"],$Ul),(in_array("UPDATE OF",$Vl["Event"])?" <input name='Of' value='".h($J["Of"])."' class='hidden'$rh>":""),'<tr><th>Type<td>',html_select("Type",$Vl["Type"],$J["Type"],$Ul),'<tr><th>Name<td><input name="Trigger" value="',h($J["Trigger"]),'" data-maxlength="64" autocapitalize="off">
</table>
',script("fire(qs('#form')['Timing'], 'change');"),'<p>';textarea("Statement",$J["Statement"]);echo'<p>
<input type=\'submit\' value=\'Save\'>
';if($A!="")echo'<input type=\'submit\' name=\'drop\' value=\'Drop\'',confirm(sprintf('Drop %s?',$A)),'>
';echo
input_token(),'</form>
';}elseif(isset($_GET["user"])){function
grant($fe,array$Vi,$d,$Bh){if(!$Vi)return
true;if($Vi==["ALL PRIVILEGES","GRANT OPTION"])return($fe=="GRANT"?queries("$fe ALL PRIVILEGES$Bh WITH GRANT OPTION"):queries("$fe ALL PRIVILEGES$Bh")&&queries("$fe GRANT OPTION$Bh"));return
queries("$fe ".preg_replace('~(GRANT OPTION)\([^)]*\)~','\1',implode("$d, ",$Vi).$d).$Bh);}function
queries_password($Td,$ym,$si){remember_query(sprintf($Td,$ym,"<password>"));return
connection()->query(sprintf($Td,$ym,q($si)));}$da=$_GET["user"];$Vi=[""=>["All privileges"=>""]];foreach(get_rows("SHOW PRIVILEGES")as$J){foreach(explode(",",($J["Privilege"]=="Grant option"?"":$J["Context"]))as$Hb)$Vi[$Hb=="File access on server"?"Server Admin":$Hb][$J["Privilege"]]=$J["Comment"];}unset($Vi["Server Admin"]["Usage"]);foreach($Vi["Tables"]as$v=>$X)unset($Vi["Databases"][$v]);$ch=[];if($_POST){foreach($_POST["objects"]as$v=>$X)$ch[$X]=(array)$ch[$X]+idx($_POST["grants"],$v,[]);}$ge=[];$H=(isset($_GET["host"])?connection()->query("SHOW GRANTS FOR ".q($da)."@".q($_GET["host"])):null);$kh=(isset($_GET["host"])&&!$H);if($H){while($J=$H->fetch_row()){if(preg_match('~GRANT (.*) ON (.*) TO ~',$J[0],$_)&&preg_match_all('~ *([^(,]*[^ ,(])( *\([^)]+\))?~',$_[1],$ig,PREG_SET_ORDER)){foreach($ig
as$X){if($X[1]!="USAGE")$ge["$_[2]$X[2]"][$X[1]]=true;if(preg_match('~ WITH GRANT OPTION~',$J[0]))$ge["$_[2]$X[2]"]["GRANT OPTION"]=true;}}}}if($_POST&&!$i){$Ah=(isset($_GET["host"])?q($da)."@".q($_GET["host"]):"''");if($_POST["drop"])query_redirect("DROP USER $Ah",ME."privileges=",'User has been dropped.');else{$gh=q($_POST["user"])."@".q($_POST["host"]);$si=$_POST["pass"];$Pb=false;$H=true;if($Ah!=$gh){$Pb=queries_password("CREATE USER %s IDENTIFIED BY ".($_POST["hashed"]?"PASSWORD %s":"%s"),$gh,$si);$H=$Pb;}elseif($si!="")$H=queries_password("SET PASSWORD FOR %s = ".(min_version(8,99)||$_POST["hashed"]?"%s":"PASSWORD(%s)"),$gh,$si);if($H){$Cj=[];foreach($ch
as$ph=>$fe){if(isset($_GET["grant"]))$fe=array_filter($fe);$fe=array_keys($fe);if(isset($_GET["grant"]))$Cj=array_diff(array_keys(array_filter($ch[$ph],'strlen')),$fe);elseif($Ah==$gh){$xh=array_keys((array)$ge[$ph]);$Cj=array_diff($xh,$fe);$fe=array_diff($fe,$xh);unset($ge[$ph]);}if(preg_match('~^(.+)\s*(\(.*\))?$~U',$ph,$_)&&(!grant("REVOKE",$Cj,$_[2]," ON $_[1] FROM $gh")||!grant("GRANT",$fe,$_[2]," ON $_[1] TO $gh"))){$H=false;break;}}}if($H&&isset($_GET["host"])){if($Ah!=$gh)queries("DROP USER $Ah");elseif(!isset($_GET["grant"])){foreach($ge
as$ph=>$Cj){if(preg_match('~^(.+)(\(.*\))?$~U',$ph,$_))grant("REVOKE",array_keys($Cj),$_[2]," ON $_[1] FROM $gh");}}}if($H&&!Queries::$queries)redirect(ME."privileges=");queries_redirect(ME."privileges=",(isset($_GET["host"])?'User has been altered.':'User has been created.'),$H);if($Pb)connection()->query("DROP USER $gh");}}page_header((isset($_GET["host"])?'Username'.": ".h("$da@$_GET[host]"):'Create user'),$i,["privileges"=>['','Privileges']],"",$kh,doc_link(['sql'=>"grant.html",'mariadb'=>"grant"]));$J=$_POST;if($J)$ge=$ch;else{$J=$_GET+["host"=>get_val("SELECT SUBSTRING_INDEX(CURRENT_USER, '@', -1)")];$ge[(DB==""||$ge?"":idf_escape(addcslashes(DB,"%_\\"))).".*"]=[];}echo'<form method="post">
<table class="layout">
<tr><th>Server<td><input name="host" data-maxlength="60" value="',h($J["host"]),'" autocapitalize="off">
<tr><th>Username<td><input name="user" data-maxlength="80" value="',h($J["user"]),'" autocapitalize="off">
<tr><th>Password<td><input name="pass" id="pass" value="',h($J["pass"]),'" autocomplete="new-password">
',($J["hashed"]?"":script("typePassword(qs('#pass'));")),(min_version(8,99)?"":checkbox("hashed",1,$J["hashed"],'Hashed',on('click','hashedClick'))),'</table>

',"<table class='odds'>\n","<thead><tr><th colspan='2'>".'Privileges';$q=0;foreach($ge
as$ph=>$fe){echo'<th>'.($ph!="*.*"?"<input name='objects[$q]' value='".h($ph)."' size='10' autocapitalize='off'>":input_hidden("objects[$q]","*.*")."*.*");$q++;}echo"<tbody>\n";foreach([""=>"","Server Admin"=>'Server',"Databases"=>'Database',"Tables"=>'Table',"Procedures"=>'Routine',]as$Hb=>$oc){foreach((array)$Vi[$Hb]as$Ui=>$xb){echo"<tr><td".($oc?">$oc<td":" colspan='2'").' lang="en" title="'.h($xb).'">'.h($Ui);$q=0;foreach($ge
as$ph=>$fe){$A="'grants[$q][".h(strtoupper($Ui))."]'";$Y=$fe[strtoupper($Ui)];if($Hb=="Server Admin"&&$ph!=(isset($ge["*.*"])?"*.*":".*"))echo"<td>";elseif(isset($_GET["grant"]))echo"<td><select name=$A><option><option value='1'".($Y?" selected":"").">".'Grant'."<option value='0'".($Y=="0"?" selected":"").">".'Revoke'."</select>";else
echo"<td align='center'><label class='block'>","<input type='checkbox' name=$A value='1'".($Y?" checked":"").($Ui=="All privileges"?" id='grants-$q-all'":($Ui=="Grant option"?"":on('click','grantsClick',"grants-$q-all"))).">","</label>";$q++;}}}echo"</table>\n",'<p>
<input type=\'submit\' value=\'Save\'>
';if(isset($_GET["host"]))echo'<input type=\'submit\' name=\'drop\' value=\'Drop\'',confirm(sprintf('Drop %s?',"$da@$_GET[host]")),'>
';echo
input_token(),'</form>
';}elseif(isset($_GET["processlist"])){if(support("kill")){if($_POST&&!$i){$Df=0;foreach((array)$_POST["kill"]as$X){if(adminer()->killProcess($X))$Df++;}queries_redirect(ME."processlist=",lang_format(['%d process has been killed.','%d processes have been killed.'],$Df),$Df||!$_POST["kill"]);}}page_header('Process list',$i);echo'
<form method="post">
<div class="scrollable">
<table class="nowrap checkable odds"',on('click','tableClick').on('dblclick','tableClick'),'>
';$q=-1;foreach(adminer()->processList()as$q=>$J){if(!$q){echo"<thead><tr lang='en'>".(support("kill")?"<td class='hover'>":"");foreach($J
as$v=>$X)echo"<th>$v".doc_link(['sql'=>"show-processlist.html#processlist_".strtolower($v),]);echo"<tbody>\n";}$Le=(JUSH=="sql"?"Id":"pid");echo"<tr>".(support("kill")?"<td class='hover'>".checkbox("kill[]",$J[$Le],0,"","","","process-$q"):"");foreach($J
as$v=>$X)echo"<td".($v==$Le?" id='process-$q'":"").">".($X!=""&&((JUSH=="sql"&&$v=="Info"&&preg_match("~Query|Killed~",$J["Command"]))||(JUSH=="pgsql"&&$v=="query")||(JUSH=="oracle"&&$v=="sql_text"))?"<code class='sql jush-".JUSH."' data-full='".h($X)."'>".shorten_utf8($X,100,"</code>").' <a href="'.h(($J["db"]!=""?preg_replace('~&db=[^&]*~','',ME)."db=".url_escape($J["db"])."&":ME)."sql=".url_escape($X)).'">'.'Clone'.'</a>'.' '.copy_icon():h($X));echo"\n";}echo'</table>
</div>
<p>
',script("copyCode(qsl('table'));");if(support("kill"))echo
format_number($q+1)."/".sprintf('%d in total',max_connections()),"<p><input type='submit' value='".'Kill'."'>\n";echo
input_token(),'</form>
',script("tableCheck();");}elseif($_GET["select"]!=""){$a=$_GET["select"];$S=table_status1($a);$u=indexes($a);$k=fields($a);$Sd=column_foreign_keys($a);$wh=$S["Oid"];$Ej=[];$d=[];$Vj=[];$Nh=[];$Bl=null;foreach($k
as$v=>$j){$A=adminer()->fieldName($j);$Yg=html_entity_decode(strip_tags($A),ENT_QUOTES);if(isset($j["privileges"]["select"])&&$A!=""){$d[$v]=$Yg;if(is_shortable($j))$Bl=adminer()->selectLengthProcess();}if(isset($j["privileges"]["where"])&&$A!="")$Vj[$v]=$Yg;if(isset($j["privileges"]["order"])&&$A!="")$Nh[$v]=$Yg;$Ej+=$j["privileges"];}list($M,$p)=adminer()->selectColumnsProcess($d,$u);$M=array_unique($M);$p=array_unique($p);$rf=count($p)<count($M);$Z=adminer()->selectSearchProcess($k,$u,$S);$C=adminer()->selectOrderProcess($k,$u);if($rf){$C=array_values(array_filter($C,function($X)use($M){return
in_array(preg_replace('~ DESC( NULLS LAST)?$~','',$X),$M);}));}$x=adminer()->selectLimitProcess();if($_GET["val"]&&is_ajax()){header("Content-Type: text/plain; charset=utf-8");foreach($_GET["val"]as$hm=>$J){$qb=bracket_escape(key($J),true);$_a=convert_field($k[$qb]);$M=[$_a?:idf_escape($qb)];$Z[]=where_check(bracket_escape($hm,true),$k);$I=driver()->select($a,$M,$Z,$M);if($I)echo
first($I->fetch_row());}exit;}$Ri=$jm=[];foreach($u
as$t){if($t["type"]=="PRIMARY"){$Ri=array_flip($t["columns"]);$jm=($M?$Ri:[]);foreach($jm
as$v=>$X){if(in_array(idf_escape($v),$M))unset($jm[$v]);}break;}}if($wh&&!$Ri){$Ri=$jm=[$wh=>0];$u[]=["type"=>"PRIMARY","columns"=>[$wh]];}if($_POST&&!$i){$Pm=$Z;if(!$_POST["all"]&&is_array($_POST["check"])){$jb=[];foreach($_POST["check"]as$gb)$jb[]=where_check($gb,$k);$Pm[]="((".implode(") OR (",$jb)."))";}$Rm=$Pm;$Pm=($Pm?"\nWHERE ".implode(" AND ",$Pm):"");if($_POST["export"]){save_settings(["output"=>$_POST["output"],"format"=>$_POST["format"]],"adminer_import");dump_headers($a);adminer()->dumpTable($a,"");$bk=($M?:["*"]);$Jb=convert_fields($d,$k,$M);if($Jb)$bk[]=substr($Jb,2);$G="";if(is_array($_POST["check"])&&!$Ri){$Xd=implode(", ",$bk)."\nFROM ".table($a);$je=($p&&$rf?"\nGROUP BY ".implode(", ",$p):"").($C?"\nORDER BY ".implode(", ",$C):"");$em=[];foreach($_POST["check"]as$X)$em[]="(SELECT".limit($Xd,"\nWHERE ".($Z?implode(" AND ",$Z)." AND ":"").where_check($X,$k).$je,1).")";$G=implode(" UNION ALL ",$em);}adminer()->dumpData($a,"table",$G,$bk,$Rm,($rf?$p:[]),$C);adminer()->dumpFooter();exit;}if(!adminer()->selectEmailProcess($Z,$Sd)){if($_POST["save"]||$_POST["delete"]){$H=true;$ma=0;$Oa=false;$O=[];if(!$_POST["delete"]){foreach($k
as$A=>$X){$s=bracket_escape($A);if(isset($_POST["fields"][$s])||$_FILES["fields-$s"]){$X=process_input($k[$A]);if($X!==null&&($_POST["clone"]||$X!==false))$O[idf_escape($A)]=($X!==false?$X:idf_escape($A));}}}if($_POST["delete"]||$O){$G=($_POST["clone"]?"INTO ".table($a)." (".implode(", ",array_keys($O)).")\nSELECT ".implode(", ",$O)."\nFROM ".table($a):"");if($_POST["all"]||($Ri&&is_array($_POST["check"]))||$rf){$H=($_POST["delete"]?driver()->delete($a,$Pm):($_POST["clone"]?queries("INSERT $G$Pm".driver()->insertReturning($a)):driver()->update($a,$O,$Pm)));$ma=connection()->affected_rows;if(is_object($H))$ma+=$H->num_rows;}else{$Oa=count((array)$_POST["check"])>1&&driver()->begin();foreach((array)$_POST["check"]as$X){$Om="\nWHERE ".($Z?implode(" AND ",$Z)." AND ":"").where_check($X,$k);$H=($_POST["delete"]?driver()->delete($a,$Om,1):($_POST["clone"]?queries("INSERT".limit1($a,$G,$Om)):driver()->update($a,$O,$Om,1)));if(!$H)break;$ma+=connection()->affected_rows;}if($Oa&&$H&&!driver()->commit())$H=false;}}$_g=lang_format(['%d item has been affected.','%d items have been affected.'],$ma);if($_POST["clone"]&&$H&&$ma==1){$Of=last_id($H);if($Of)$_g=sprintf('Item%s has been inserted.'," $Of");}queries_redirect(remove_from_uri($_POST["all"]&&$_POST["delete"]?"page|next":""),$_g,$H);if($Oa)driver()->rollback();if(!$_POST["delete"]){$Ii=(array)$_POST["fields"];edit_form($a,array_intersect_key($k,$Ii),$Ii,!$_POST["clone"],$i);page_footer();exit;}}elseif(!$_POST["import"]){$H=true;$ma=0;$Oa=count((array)$_POST["val"])>1&&driver()->begin();foreach((array)$_POST["val"]as$hm=>$J){$O=[];foreach($J
as$v=>$X){$v=bracket_escape($v,true);$O[idf_escape($v)]=(preg_match('~char|text|string~',$k[$v]["type"])||$X!=""?adminer()->processInput($k[$v],$X):"NULL");}$H=driver()->update($a,$O," WHERE ".($Z?implode(" AND ",$Z)." AND ":"").where_check(bracket_escape($hm,true),$k),($rf||$Ri?0:1)," ");if(!$H)break;$ma+=connection()->affected_rows;}if($Oa)$H=$H&&driver()->commit();queries_redirect(remove_from_uri(),lang_format(['%d item has been affected.','%d items have been affected.'],$ma),$H);if($Oa)driver()->rollback();}else{save_settings(["format"=>$_POST["separator"]],"adminer_import");$Fd=get_file("csv_file",true);if(!is_string($Fd))$i=upload_error($Fd);elseif(!preg_match('~~u',$Fd))$i='File must be in UTF-8 encoding.';else{$ub=array_keys($k);$gk=($_POST["separator"]=="csv"?",":($_POST["separator"]=="tsv"?"\t":";"));$Tb=parse_csv($Fd,$gk);$ma=count($Tb);driver()->begin();$K=[];foreach($Tb
as$v=>$Em){if(!$v&&(driver()->primary!=""||!array_diff($Em,$ub))){$ub=$Em;$ma--;}else{$O=[];foreach($Em
as$q=>$qb){$j=idx($k,$ub[$q],["null"=>true]);$O[idf_escape($ub[$q])]=($qb==""&&$j["null"]?"NULL":q(csv_value($qb)));}$K[]=$O;}}$H=(!$K||driver()->insertUpdate($a,$K,$Ri));if($H)driver()->commit();queries_redirect(remove_from_uri("page|next"),lang_format(['%d row has been imported.','%d rows have been imported.'],$ma),$H);driver()->rollback();}}}}$jl=adminer()->tableName($S);if(is_ajax()){page_headers();ob_start();}else
page_header('Select'.": $jl",$i,[],"",(!$k&&support("table")),($k?doc_link([JUSH=>driver()->tableHelp($a,is_view($S))]):""));$O=null;if(isset($Ej["insert"])||!support("table")){$O="";foreach((array)$_GET["where"]as$X){$Y=$X["val"];if(is_array($Y))$Y=(count($Y)==1&&preg_match('~^val-(.*)~s',reset($Y),$_)?$_[1]:"");if($X["col"]!=""&&$Y!=""&&($X["op"]=="="||(!$X["op"]&&(is_array($X["val"])||!preg_match('~[_%]~',$Y)))))$O
.="&set[".url_escape(bracket_escape($X["col"]))."]=".url_escape($Y);}}adminer()->selectLinks($S,$O);if(!$d&&support("table"))echo"<p class='error'>".'Unable to select the table.'."\n";else{echo"<form id='form'>\n","<div hidden>";hidden_fields_get();echo(DB!=""?input_hidden("db",DB).(isset($_GET["ns"])?input_hidden("ns",$_GET["ns"]):""):""),input_hidden("select",$a),"</div>\n";adminer()->selectColumnsPrint($M,$d);adminer()->selectSearchPrint($Z,$Vj,$u,$S);adminer()->selectOrderPrint($C,$Nh,$u);adminer()->selectLimitPrint($x);if($Bl!==null)adminer()->selectLengthPrint($Bl);adminer()->selectActionPrint($u);$Ek=[];foreach((array)$_GET["where"]as$X){if($X["op"]=="SQL")$Ek[]=$X["val"];}$Jk=($Ek&&$_SERVER["HTTP_SEC_FETCH_SITE"]!="same-origin"?hash_hmac('sha256',json_encode([$a,$Ek]),$_SESSION["token"]):"");echo($Jk?input_hidden("sql_sig",$Jk):""),"</form>\n";if($Jk&&$_GET["sql_sig"]!==$Jk){echo"<p class='error'>".'Invalid CSRF token. Submit the form again.'.' '.'If you did not send this request from Adminer, close this page.'."\n";page_footer();exit;}$D=$_GET["page"];$Vd=null;if($D=="last"){$Vd=get_val(count_rows($a,$Z,$rf,$p));$D=floor(max(0,intval($Vd)-1)/$x);}$ak=$M;$ie=$p;if(!$ak){$ak[]="*";$Jb=convert_fields($d,$k,$M);if($Jb)$ak[]=substr($Jb,2);}foreach($M
as$v=>$X){$j=$k[idf_unescape($X)];if($j&&($_a=convert_field($j)))$ak[$v]="$_a AS $X";}if(JUSH=="pgsql"||JUSH=="mssql"){foreach((array)$_GET["columns"]as$v=>$X){if(isset($ak[$v])&&$X["fun"])$ak[$v].=" AS ".idf_escape(apply_sql_function($X["fun"],($X["col"]!=""?$X["col"]:"*")));}}if(!$rf&&$jm){foreach($jm
as$v=>$X){$ak[]=idf_escape($v);if($ie)$ie[]=idf_escape($v);}}$H=driver()->select($a,$ak,$Z,$ie,$C,$x,$D,true);if(!is_object($H))echo"<p class='error'>".(adminer()->error()?:'Unknown error.')."\n";else{$Uc=[];$K=[];while($J=$H->fetch_assoc()){if($D&&JUSH=="oracle")unset($J["RNUM"]);$K[]=$J;}$ue=($x&&(support("cursor")?$_GET["next"]!="":count($K)>=$x));if(is_ajax()&&$ue)header("X-Next-Page: ".pagination_href($D+1));if($_GET["modify"]&&$K){$rg=max_input_vars(count($K[0])+1,20);echo($rg&&count($K)>$rg?"<p class='error'>".max_input_vars_error()."\n":"");}echo"<form method='post' enctype='multipart/form-data'".on_upload_progress($pm).">\n";if($_GET["page"]!="last"&&$x&&$p&&$rf&&JUSH=="sql")$Vd=get_val(" SELECT FOUND_ROWS()");if(!$K)echo"<p class='message'>".'No rows.'."\n";else{$Ka=adminer()->backwardKeys($a,$jl);$Aj=[];reset($M);foreach($K[0]as$v=>$X){if(!isset($jm[$v])){$X=idx($_GET["columns"],key($M))?:[];$Aj[$v]=["fun"=>$X["fun"],"col"=>($M?$X["col"]:$v)];next($M);}}echo"<div class='scrollable'>","<table id='table' class='nowrap checkable odds'".on('click','tableClick').on('dblclick','tableClick').on('keydown','editingKeydown').">\n","<thead><tr>".(!$p&&$M?"":"<td class='hover check sticky'><input type='checkbox' id='all-page' class='jsonly' title='".'All rows on this page'."'".on('click','formCheck','^check').">");$ah=[];$jj=1;foreach($Aj
as$v=>$X){$j=$k[$X["col"]];$A=($j?adminer()->fieldName($j,$jj):($X["fun"]?($X["col"]!=""?h($X["col"]):"*"):h($v)));if($A!=""){$jj++;$ah[$v]=$A;$c=idf_escape($v);$Ie=remove_from_uri('(order|desc)[^=]*|page|next').'&order[0]='.url_escape($v);$oc="&desc[0]=1";$yk=preg_replace('~ DESC( NULLS LAST)?$~','',$C[0]);$_k=($yk==$c||$yk==$v);echo"<th id='th[".h(bracket_escape($v))."]'".($_k?" aria-sort='".($yk==$C[0]?"ascending":"descending")."'":"").">";$be=apply_sql_function(h($X["fun"]),$A);$zk=isset($j["privileges"]["order"])||$X["fun"];echo($zk?"<a href='".h($Ie.($_k&&$yk==$C[0]?$oc:''))."'>$be</a>":$be),doc_link([JUSH=>idx($j,"doc")]);$zg=($zk?"<a href='".h($Ie.$oc)."' title='".'descending'."' class='text'> ↓</a>":'');if(!$X["fun"]&&isset($j["privileges"]["where"]))$zg
.="<a href='#fieldset-search' title='".'Search'."' class='text jsonly'".on('click','selectSearch',$v)."> =</a>";echo($zg?"<span class='column'>$zg</span>":"");}}$Vf=[];if($_GET["modify"]){foreach($K
as$J){foreach($J
as$v=>$X)$Vf[$v]=max($Vf[$v],min(40,utf8_length((string)$X)));}}$De=[];$Ce=[];foreach((array)$_GET["where"]as$X){$X+=["col"=>"","op"=>"","val"=>""];$qb=$X["col"];$Uj=$X["val"];if(!is_array($Uj)&&($Uj!=""||preg_match('~NULL$~',$X["op"]))&&(!$X["op"]||in_array($X["op"],adminer()->operators($S)))){$Xf=strtr(preg_quote($Uj),["%"=>".*?","_"=>"."]);$yi=["LIKE %%"=>$Xf,"ILIKE %%"=>$Xf,"REGEXP"=>$Uj]+(JUSH=="pgsql"?["~"=>$Uj,"~*"=>$Uj]:[])+($qb!=""?[]:["="=>'^'.preg_quote($Uj).'\z',"IN"=>'^(?:'.implode("|",array_map('preg_quote',array_map('trim',explode(",",$Uj)))).')\z',"LIKE"=>"^$Xf\\z","ILIKE"=>"^$Xf\\z","FIND_IN_SET"=>'(?<=^|,)'.preg_quote($Uj).'(?=,|\z)',]);foreach(($qb!=""?[$qb=>$k[$qb]]:$k)as$A=>$j){if($qb!=""||is_searchable($j,$X)){$Dh=$X["op"]?:(!preg_match('~'.text_type().'~',$j["type"])?"IN":(preg_match('~%~',$Uj)?"LIKE":"LIKE %%"));if(isset($yi[$Dh])){$mb=preg_match('~^ILIKE|\*$~',$Dh)||($Dh!="~"&&preg_match('~^(sql|mssql|sqlite)$~',JUSH));$De[$A][]="(?".($mb?"i":"").":$yi[$Dh])";}elseif($Dh=="IS NULL"&&$qb=="")$Ce[$A]=true;}}}}echo($Ka?"<th>".'Relations':"")."<tbody>\n";$Al=h(remove_from_uri("text_length")."&text_length=");if(is_ajax())ob_end_clean();foreach(adminer()->rowDescriptions($K,$Sd)as$Ug=>$J){$gm=unique_array($K[$Ug],$u);$se=($gm||$rf);if(!$gm){$gm=[];foreach($K[$Ug]as$v=>$X){if(!in_array(idx(idx($Aj,$v,[]),"fun"),driver()->grouping))$gm[$v]=$X;}}$hm="";$q=0;foreach($gm
as$v=>$X){$_j=idx($Aj,$v,[]);if($M&&$_j&&!isset($k[$_j["col"]]))continue;$be=idx($_j,"fun","");$qb=($be?$_j["col"]:$v);$j=(array)$k[$qb];$qf=is_blob($j);if(!$be&&strlen($X)>64&&driver()->md5(idf_escape($qb),$j)){$be="md5";$X=md5($qf?(string)driver()->value($X,$j):$X);}if($be){$hm
.="&fun[$q]=".url_escape($be)."&col[$q]=".url_escape($qb).($X!==null?"&val[$q]=".url_escape($X===false?"f":$X):"");$q++;}else$hm
.="&".($X!==null?"where[".url_escape(bracket_escape($qb))."]=".url_escape($X===false?"f":$X):"null[]=".url_escape($qb));}$s=bracket_escape($hm);$Ff=function($v)use($s){$r="val[$s][".bracket_escape($v)."]";return(preg_match('~\s~',$r)?"":h($r));};$Gf=array_filter(array_map($Ff,($se?array_keys(array_intersect_key($gm,$ah)):[])));if(!$Gf&&$ah)$Gf=array_filter([$Ff(key($ah))]);$Gf=implode(" ",$Gf);echo"<tr>".(!$p&&$M?"":"<td class='hover check sticky'>".($rf||information_schema(DB)?"":"<a href='".h(ME."edit=".url_escape($a).$hm)."' class='edit'".($Gf?" id='edit-$Ug' aria-labelledby='edit-$Ug $Gf'":"").">".'edit'."</a> ").checkbox("check[]",substr($hm,1),in_array(substr($hm,1),(array)$_POST["check"]),"","","",$Gf));foreach($J
as$v=>$X){if(isset($ah[$v])){$be=$Aj[$v]["fun"];$qb=$Aj[$v]["col"];$j=(array)$k[$v];if($X!=""&&(!isset($Uc[$v])||$Uc[$v]!=""))$Uc[$v]=(is_mail($X)?$ah[$v]:"");$y="";if(is_blob($j)&&$X!="")$y=ME.'download='.url_escape($a).'&field='.url_escape($v).$hm;if(!$y&&$X!==null){foreach((array)$Sd[$v]as$m){if(count($Sd[$v])==1||end($m["source"])==$v){$y="";foreach($m["source"]as$q=>$Ak)$y
.=where_link($q,$m["target"][$q],$K[$Ug][$Ak]);$y=($m["db"]!=""?preg_replace('~&db=[^&]*~',"&db=".url_escape($m["db"]),ME):ME).'select='.url_escape($m["table"]).$y;if($m["ns"]!="")$y=preg_replace('~&ns=[^&]*~',"&ns=".url_escape($m["ns"]),$y);if(count($m["source"])==1)break;}}}if($be=="count"&&$qb==""){$y=ME."select=".url_escape($a);$q=0;foreach((array)$_GET["where"]as$W){if(!array_key_exists($W["col"],$gm))$y
.=where_link($q++,$W["col"],$W["val"],$W["op"]);}foreach($gm
as$Af=>$W){if(idx(idx($Aj,$Af,[]),"fun")){$y="";break;}$y
.=where_link($q++,$Af,$W);}}$Je=select_value($X,$y,$j,$Bl,($be?[]:idx($De,$v,[])));if($X===null&&!$be&&isset($Ce[$v]))$Je="<mark>$Je</mark>";$s=bracket_escape($hm);$r=h("val[$s][".bracket_escape($v)."]");$Ki=idx(idx($_POST["val"],$s),bracket_escape($v));$mm=idx($j["privileges"],"update")&&!is_identity_always($j);$Pc=$K[$Ug][$v];$Qc=!is_array($J[$v])&&!is_blob($j)&&is_utf8($Pc)&&!$be&&!$j["generated"]&&$mm;$U=($be=="min"||$be=="max"?$k[$qb]["type"]:$j["type"]);$_l=preg_match('~text|json|lob~',$U);$sf=preg_match(number_type(),$U)||preg_match('~^(avg|ceil|char_length|count|count distinct|floor|len|length|round|sum|time_to_sec)$~',$be);echo"<td id='$r'".($sf&&($X===null||is_numeric(strip_tags($Je))||$U=="money")?" class='number'":"");if(($_GET["modify"]&&$Qc&&$Pc!==null)||$Ki!==null){$oe=h($Ki!==null?$Ki:$Pc);echo">".($_l?"<textarea name='$r' cols='30' rows='".(substr_count($Pc,"\n")+1)."'>\n$oe</textarea>":"<input name='$r' value='$oe' size='$Vf[$v]'>");}else{$fg=(strpos($Je,"<i>…</i>")!==false);if($fg&&!$be&&$j&&$X===$Pc)$Je=preg_replace('~<i>…</i>((</\w+>)*)$~',"\\1<a href='".addcslashes($Al,'\\$')."'".on('click','selectLoadText').">…</a>",$Je);$Oc=adminer()->editVal($Pc,$j);echo($mm?" data-text='".($fg?2:($_l?1:0))."'".($Qc?"":" data-warning='".'Use the edit link to modify this value.'."'").($Qc&&!$fg&&html_entity_decode(strip_tags($Je),ENT_QUOTES,"UTF-8")!==$Oc?" data-value='".h($Oc)."'":""):"").">$Je";}}}if($Ka)echo"<td>";adminer()->backwardKeysPrint($Ka,$K[$Ug]);echo"</tr>\n";}if(is_ajax())exit;echo"</table>\n","</div>\n";}if(!is_ajax()){$la=get_settings("adminer_import");if($K||$D||$ue){$md=true;if($_GET["page"]!="last"){if(!$x||(count($K)<$x&&($K||!$D)))$Vd=($D?$D*$x:0)+count($K);elseif(JUSH!="sql"||!$rf){$Vd=($rf?null:found_rows($S,$Z));$md=!driver()->hasEstimatedRows();if($Vd===null||(!$md&&$Vd<max(1e4,2*($D+1)*$x))){$Vd=first(slow_query(count_rows($a,$Z,$rf,$p)));$md=true;}}}if(!support("cursor"))$ue=(($Vd===false?count($K)+1:$Vd-$D*$x)>$x);$di=($x&&($ue||$D));if($di)echo($ue?'<p><a href="'.h(pagination_href($D+1)).'" class="loadmore"'.on('click','selectLoadMore','Loading…').'>'.'Load more data'.'</a>':''),"\n";echo"<div class='footer'><div>\n";if($di){$pg=($Vd===false?$D+($K?(count($K)>=$x?2:1):0):floor(($Vd-1)/$x));echo"<fieldset><legend>".'Page'."</legend>";if(!support("cursor")){echo
pagination(0,$D).($D>5?" …":"");for($q=max(1,$D-4);$q<min($pg,$D+5);$q++)echo
pagination($q,$D);if($pg>0)echo($D+5<$pg?" …":""),($md&&$Vd!==false?pagination($pg,$D):" <a href='".h(remove_from_uri("page")."&page=last")."' title='~$pg'>".'last'."</a>");}else
echo
pagination(0,$D).($D>1?" …":""),($D?pagination($D,$D):""),($ue?pagination($D+1,$D)." …":"");echo"</fieldset>\n";}echo"<fieldset>","<legend>".'Whole result'."</legend>";$wc=($md?"":"~ ").$Vd;$Ef=($Vd!==false?($md?"":"~ ").lang_format(['%d row','%d rows'],$Vd):"");echo
checkbox("all",1,0,$Ef,on('click','countRows',$wc))."\n","</fieldset>\n";if(adminer()->selectCommandPrint())echo'<fieldset',($_GET["modify"]?'':" title='".'Ctrl+click on a value to modify it.'."'"),'>
<legend><a href=\'',h($_GET["modify"]?remove_from_uri("modify"):relative_uri()."&modify=1"),'\'>Modify</a></legend><div>
<input type=\'submit\' id=\'save\' value=\'Save\'',($_GET["modify"]||$_POST["val"]?'':" class='jsonly' disabled"),'>
</div></fieldset>

<fieldset><legend>Selected <span id="selected"></span></legend><div>
<input type=\'submit\' name=\'edit\' value=\'Edit\'>
',(support("sql")?"<input type='submit' name='clone' value='".'Clone'."'>\n":""),'<input type=\'submit\' name=\'delete\' value=\'Delete\'',confirm(),'>
</div></fieldset>
';$Td=adminer()->dumpFormat();foreach((array)$_GET["columns"]as$c){if($c["fun"]||($c["col"]!=""&&!isset($k[$c["col"]]))){unset($Td['sql']);break;}}if($Td){print_fieldset("export",'Export'." <span id='selected2'></span>");$ai=adminer()->dumpOutput();echo($ai?html_select("output",$ai,$la["output"])." ":""),html_select("format",$Td,$la["format"])," <input type='submit' name='export' value='".'Export'."'>\n","</div></fieldset>\n";}adminer()->selectEmailPrint(array_filter($Uc,'strlen'),$d);echo"</div></div>\n";}if(adminer()->selectImportPrint())echo"<p>","<a href='#import' class='toggle'>".'Import'."</a>","<span id='import'".($_POST["import"]?"":" class='hidden'").">: ",($pm?input_hidden(ini_get("session.upload_progress.name"),$pm):""),file_input(" name='csv_file'"," ".html_select("separator",["csv"=>"CSV,","csv;"=>"CSV;","tsv"=>"TSV"],$la["format"])." <input type='submit' name='import' value='".'Import'."'>".($pm?" <progress class='jsonly hidden' max='1' value='0'></progress>":"")),"</span>";echo
input_token(),"</form>\n",(!$p&&$M?"":script("tableCheck();"));}}}if(is_ajax()){ob_end_clean();exit;}}elseif(isset($_GET["variables"])){$P=isset($_GET["status"]);page_header($P?'Status':'Variables');$Fm=($P?adminer()->showStatus():adminer()->showVariables());if(!$Fm)echo"<p class='message'>".'No rows.'."\n";else{echo"<table>\n";foreach($Fm
as$J){echo"<tr>";$v=array_shift($J);echo"<th><code class='jush-".JUSH.($P?"status":"set")."'>".h($v)."</code>";foreach($J
as$X)echo"<td>".nl_br(h($X));}echo"</table>\n";}}elseif(isset($_GET["script"])){header("Content-Type: application/json; charset=utf-8");if($_GET["script"]=="db"){$Zk=["Data_length"=>0,"Index_length"=>0,"Data_free"=>0];foreach(table_status()as$A=>$S){json_row("Comment-$A",h($S["Comment"]).($S["Error"]?" <span class='error'>".h($S["Error"])."</span>":""));if(!is_view($S)||preg_match('~materialized~i',$S["Engine"])){foreach(["Engine","Collation"]as$v)json_row("$v-$A",h($S[$v]));foreach(array_keys($Zk+["Auto_increment"=>0,"Rows"=>0])as$v){if(array_key_exists($v,$S))json_row("$v-$A",format_status($S,$v));if($S[$v]!=""&&isset($Zk[$v]))$Zk[$v]+=($S["Engine"]!="InnoDB"||$v!="Data_free"?$S[$v]:0);}}}if(function_exists('Adminer\db_status'))$Zk=db_status();foreach($Zk
as$v=>$X)json_row("sum-$v",adminer()->formatSizeValue($X));json_row("");}else{foreach(count_tables(adminer()->databases(false))as$g=>$X){json_row("tables-$g",format_number($X));json_row("size-$g",db_size($g));}json_row("");}exit;}else{if(!isset($_GET["select"])&&support("single_table")){$T=tables_list();if($T)redirect(ME.(support("table")?"table=":"select=").url_escape(key($T)));}$wg=ME.(isset($_GET["select"])?"select=&":"");$sl=array_merge((array)$_POST["tables"],(array)$_POST["views"]);if($sl&&!$i&&!$_POST["search"]){$H=true;$_g="";if(JUSH=="sql"&&$_POST["tables"]&&count($_POST["tables"])>1&&($_POST["drop"]||$_POST["truncate"]||$_POST["copy"]))queries("SET foreign_key_checks = 0");if($_POST["truncate"]){if($_POST["tables"])$H=truncate_tables($_POST["tables"]);$_g='Tables have been truncated.';}elseif($_POST["move"]){$H=move_tables((array)$_POST["tables"],(array)$_POST["views"],$_POST["target"]);$_g='Tables have been moved.';}elseif($_POST["copy"]){$H=copy_tables((array)$_POST["tables"],(array)$_POST["views"],$_POST["target"]);$_g='Tables have been copied.';}elseif($_POST["drop"]){if($_POST["views"])$H=drop_views($_POST["views"]);if($H&&$_POST["tables"])$H=drop_tables($_POST["tables"]);$_g='Tables have been dropped.';}elseif(JUSH=="sqlite"&&$_POST["check"]){foreach((array)$_POST["tables"]as$R){foreach(get_rows("PRAGMA integrity_check(".q($R).")")as$J)$_g
.="<b>".h($R)."</b>: ".h($J["integrity_check"])."<br>";}}elseif(JUSH=="mssql"&&$_POST["check"]){foreach((array)$_POST["tables"]as$R){foreach(get_rows("DBCC CHECKTABLE (".q(table($R)).") WITH TABLERESULTS")as$J)$_g
.="<b>".h($R)."</b>: ".h($J["MessageText"])."<br>";}}elseif(JUSH!="sql"){$H=(JUSH=="sqlite"?queries("VACUUM"):apply_queries("VACUUM".($_POST["optimize"]?" ANALYZE":""),(array)$_POST["tables"]));$_g='Tables have been optimized.';}elseif(!$_POST["tables"])$_g='No tables.';elseif($H=queries(($_POST["optimize"]?"OPTIMIZE":($_POST["check"]?"CHECK":($_POST["repair"]?"REPAIR":"ANALYZE")))." TABLE ".implode(", ",array_map('Adminer\idf_escape',$_POST["tables"])))){while($J=$H->fetch_assoc())$_g
.="<b>".h($J["Table"])."</b>: ".h($J["Msg_text"])."<br>";}queries_redirect(relative_uri(),$_g,$H);}page_header(($_GET["ns"]==""?'Database'.": ".h(DB):'Schema'.": ".h($_GET["ns"])),$i,true);if(adminer()->homepage()){if($_GET["ns"]!==""){$C=$_GET["order"];$Yd=($C||support("fast_status"));echo"<div>\n","<h3 id='tables-views'>".'Tables and views'."</h3>\n";$rl=($Yd?table_status():tables_list());$Jd=$_GET["filter"];if($Jd!=""){foreach($rl
as$R=>$P){if(stripos("$R",$Jd)===false)unset($rl[$R]);}}if(!$rl)echo"<p class='message'>".'No tables.'."\n";else{echo"<form method='post'>\n";if(support("table")){echo"<fieldset><legend>".'Search data in tables'." <span id='selected2'></span></legend><div>";$Dh=idx($_POST,"op",JUSH=="elastic"?"should":"LIKE %%");echo
html_select("op",adminer()->operators(),$Dh);$G=($_POST?$_POST["query"]:$_GET["query"]);echo" <input type='search' name='query' value='".h($G!=""?$G:$Jd)."'".on('keydown','submitKeydown','search').">"," <input type='submit' name='search' value='".'Search'."'>\n","</div></fieldset>\n";if(!$i&&(!$_POST||$_POST["search"])&&$G!="")search_tables($G,$Dh);}echo"<div class='scrollable'>\n","<table class='nowrap checkable odds'".on('click','tableClick').on('dblclick','tableClick').">\n",'<thead><tr>','<td class="hover"><input id="check-all" type="checkbox" class="jsonly" title="'.'All'.'"'.on('click','formCheck','^(tables|views)\[').'>','<th class="sticky"'.(!$C&&!preg_match('~^(sqlite|mongo)$~',JUSH)?" aria-sort='ascending'":'').'><a href="'.h(substr($wg,0,-1)).'">'.'Table'.'</a>';$d=["Engine"=>['Engine'.doc_link(['sql'=>'storage-engines.html'])]];$tb=collations();if($tb)$d["Collation"]=['Collation'.doc_link(['sql'=>'charset-charsets.html','mariadb'=>'supported-character-sets-and-collations/'])];if(function_exists('Adminer\alter_table'))$d["Data_length"]=['Data Length'.doc_link(['sql'=>'show-table-status.html',]),"create",'Alter table',];if(support("indexes"))$d["Index_length"]=['Index Length'.doc_link(['sql'=>'show-table-status.html',]),"indexes",'Alter indexes',];$d["Data_free"]=['Data Free'.doc_link(['sql'=>'show-table-status.html']),"edit",'New item'];if(function_exists('Adminer\alter_table'))$d["Auto_increment"]=['Auto Increment'.doc_link(['sql'=>'example-auto-increment.html','mariadb'=>'auto_increment/']),"auto_increment=1&create",'Alter table',];$d["Rows"]=['Rows'.doc_link(['sql'=>'show-table-status.html',]),"select",'Select data',];if(support("comment"))$d["Comment"]=['Comment'.doc_link(['sql'=>'show-table-status.html',]),];$Aa=['Engine','Collation','Comment'];foreach($d
as$v=>$c)echo"<th".($C==$v?" aria-sort='".(in_array($v,$Aa)?"ascending":"descending")."'":"")."><a href='".h($wg)."order=$v'>$c[0]</a>";echo"<tbody>\n";if($C){uasort($rl,function($fa,$Ha)use($C,$Aa){$I=($fa[$C]<$Ha[$C]?-1:($fa[$C]>$Ha[$C]?1:0));return(in_array($C,$Aa)?$I:-$I);});}$T=0;$Zk=["Data_length"=>0,"Index_length"=>0,"Data_free"=>0];$q=0;foreach($rl
as$A=>$P){$Im=($Yd?is_view($P):$P!==null&&!preg_match('~table|sequence~i',$P));$P=($Yd?$P:['Engine'=>$P]);$r="table-".($q++);echo'<tr><td class="hover">'.checkbox(($Im?"views[]":"tables[]"),$A,in_array("$A",$sl,true),"","","",$r),'<th class="sticky">'.(support("table")||support("indexes")?"<a href='".h(ME)."table=".url_escape($A)."' title='".'Show structure'."' id='$r'>".h($A).'</a>':h($A));if($Im&&!preg_match('~materialized~i',$P['Engine'])){$Gl='View';echo'<td colspan="'.(count($d)-(support("comment")?2:1)).'">'.(support("view")?"<a href='".h(ME)."view=".url_escape($A)."' title='".'Alter view'."'>$Gl</a>":$Gl),"<td align='right'><a href='".h(ME)."select=".url_escape($A)."' title='".'Select data'."'>?</a>";if(support("comment"))echo'<td>'.h($P['Comment']);}else{if($Yd){foreach(array_keys($Zk)as$v)$Zk[$v]+=($P["Engine"]!="InnoDB"||$v!="Data_free"?idx($P,$v):0);}foreach($d
as$v=>$c){$r=" id='$v-".h($A)."'";echo($c[1]?"<td align='right'>".($v=="Index_length"&&$P["invalid_index"]?"<span class='error'>INVALID</span> ":"")."<a href='".h(ME."$c[1]=").url_escape($A)."'$r title='$c[2]'>".format_status($P,$v)."</a>":"<td$r>".h(idx($P,$v,'?')).($v=="Comment"&&$P["Error"]?" <span class='error'>".h($P["Error"])."</span>":""));}$T++;}echo"\n";}echo"<tr><td class='hover'><th class='sticky'>".sprintf('%d in total',count($rl)),"<td>".h(JUSH=="sql"?get_val("SELECT @@default_storage_engine"):""),($tb?"<td>".h(db_collation(DB,$tb)):'');if($Yd&&function_exists('Adminer\db_status'))$Zk=db_status();foreach($Zk
as$v=>$Yk)echo($d[$v]?"<td align='right' id='sum-$v'>".($Yd?adminer()->formatSizeValue($Yk):""):"");echo"\n","</table>\n",($Yd?'':script("ajaxSetHtml('".js_escape(ME)."script=db');")),"</div>\n";if(!information_schema(DB)){$Bm="<input type='submit' value='".'Vacuum'."'".on_help("VACUUM")."> ";$Ih="<input type='submit' name='optimize' value='".'Optimize'."'".on_help(JUSH=="sql"?"OPTIMIZE TABLE":"VACUUM ANALYZE")."> ";$Si=(JUSH=="sqlite"?$Bm."<input type='submit' name='check' value='".'Check'."'".on_help("PRAGMA integrity_check")."> ":(JUSH=="pgsql"?$Bm.$Ih:(JUSH=="mssql"?"<input type='submit' name='check' value='".'Check'."'".on_help("DBCC CHECKTABLE")."> ":(JUSH=="sql"?"<input type='submit' value='".'Analyze'."'".on_help("ANALYZE TABLE")."> ".$Ih."<input type='submit' name='check' value='".'Check'."'".on_help("CHECK TABLE")."> "."<input type='submit' name='repair' value='".'Repair'."'".on_help("REPAIR TABLE")."> ":"")))).(function_exists('Adminer\truncate_tables')?"<input type='submit' name='truncate' value='".'Truncate'."'".confirm().on_help(JUSH=="sqlite"?"DELETE":"TRUNCATE".(JUSH=="pgsql"?"":" TABLE"))."> ":"").(function_exists('Adminer\drop_tables')?"<input type='submit' name='drop' value='".'Drop'."'".confirm().on_help("DROP TABLE").">":"");echo($Si?"<div class='footer'><div>\n<fieldset><legend>".'Selected'." <span id='selected'></span></legend><div>$Si\n</div></fieldset>\n":"");$f=(support("scheme")?adminer()->schemas():adminer()->databases());if(count($f)!=1&&function_exists('Adminer\move_tables')){echo"<fieldset><legend>".'Move to another database'." <span id='selected3'></span></legend><div>";$g=(isset($_POST["target"])?$_POST["target"]:(support("scheme")?$_GET["ns"]:DB));echo($f?html_select("target",$f,$g):'<input name="target" value="'.h($g).'" autocapitalize="off">'),"</label> <input type='submit' name='move' value='".'Move'."'>",(support("copy")?" <input type='submit' name='copy' value='".'Copy'."'> ".checkbox("overwrite",1,$_POST["overwrite"],'overwrite'):""),"</div></fieldset>\n";}echo"<input type='hidden' name='all' value=''".on('click','countTables',$T).">\n",input_token(),"</div></div>\n";}echo"</form>\n",script("tableCheck();");}echo(function_exists('Adminer\alter_table')?"<p class='links hover'><a href='".h(ME)."create='>".'Create table'."</a>\n":''),(support("view")?"<a href='".h(ME)."view='>".'Create view'."</a>\n":""),"</div>\n";if(support("routine")){echo"<div>\n","<h3 id='routines'>".'Routines'."</h3>\n";$Mj=routines();if($Mj){echo"<table class='odds'>\n",'<thead><tr><th>'.'Name'.'<th>'.'Type'.'<th>'.'Return type'."<td class='hover'><tbody>\n";foreach($Mj
as$q=>$J){$r="routine-$q";$A=($J["SPECIFIC_NAME"]==$J["ROUTINE_NAME"]?"":"&name=".url_escape($J["ROUTINE_NAME"]));echo'<tr>',"<th id='$r'><a href=\"".h(ME.($J["ROUTINE_TYPE"]!="PROCEDURE"?'callf=':'call=').url_escape($J["SPECIFIC_NAME"]).$A).'"'.' title="'.($J["DTD_IDENTIFIER"]=="trigger"?'Triggers':'Call').'">'.h($J["ROUTINE_NAME"]).'</a>','<td>'.h($J["ROUTINE_TYPE"]),'<td>'.h($J["DTD_IDENTIFIER"]),'<td class="hover"><a href="'.h(ME.($J["ROUTINE_TYPE"]!="PROCEDURE"?'function=':'procedure=').url_escape($J["SPECIFIC_NAME"]).$A).'"'." id='$r-alter' aria-labelledby='$r-alter $r'>".'Alter'."</a>";}echo"</table>\n";}echo'<p class="links hover">'.(support("procedure")?'<a href="'.h(ME).'procedure=">'.'Create procedure'.'</a>':'').'<a href="'.h(ME).'function=">'.'Create function'."</a>\n","</div>\n";}if(support("event")){echo"<div>\n","<h3 id='events'>".'Events'."</h3>\n";$K=get_rows("SHOW EVENTS");if($K){echo"<table>\n","<thead><tr><th>".'Name'."<th>".'Schedule'."<th>".'Start'."<th>".'End'."<td class='hover'><tbody>\n";foreach($K
as$q=>$J){$r="event-$q";echo"<tr>","<th id='$r'>".h($J["Name"]),"<td>".($J["Execute at"]?'At given time'."<td>".h($J["Execute at"]):'Every'." ".h($J["Interval value"])." ".h($J["Interval field"])."<td>".h($J["Starts"])),"<td>".h($J["Ends"]),'<td class="hover"><a href="'.h(ME).'event='.url_escape($J["Name"])."\" id='$r-alter' aria-labelledby='$r-alter $r'>".'Alter'.'</a>';}echo"</table>\n";$jd=get_val("SELECT @@event_scheduler");if($jd&&$jd!="ON")echo"<p class='error'><code class='jush-sqlset'>event_scheduler</code>: ".h($jd)."\n";}echo'<p class="links hover"><a href="'.h(ME).'event=">'.'Create event'."</a>\n","</div>\n";}}}}page_footer();