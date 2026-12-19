<?php
// Yalnız komut satırından çalışır: testler veritabanını siler ve yeniden kurar.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$ROOT  = str_replace('\\', '/', dirname(__DIR__));
$WEB   = rtrim(getenv('CAFE_WEB_DIR') ?: 'C:/xampp/htdocs/cafe-projesi', '/\\');
$MYSQL = getenv('MYSQL_BIN') ?: 'C:\\xampp\\mysql\\bin\\mysql.exe';
// v2 uçtan uca API testi (XAMPP, http://localhost/cafe-projesi/)
$B=rtrim(getenv('CAFE_URL') ?: 'http://localhost/cafe-projesi', '/').'/'; $n=0; $bad=0;
function ok($name,$c,$x=''){global $n,$bad;$n++;if(!$c){$bad++;echo "FAIL $name => ".(is_string($x)?mb_substr($x,0,400):json_encode($x,JSON_UNESCAPED_UNICODE)).PHP_EOL;}}
class C{public $jar;public $csrf='';public $qr=true;function __construct(){$this->jar=tempnam(sys_get_temp_dir(),'ck');}
 function h($m,$p,$d=[],$h=true){global $B;$c=curl_init($B.$p.($m=='GET'&&$d?'?'.http_build_query($d):''));curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_COOKIEJAR=>$this->jar,CURLOPT_COOKIEFILE=>$this->jar,CURLOPT_HTTPHEADER=>$h?['X-CSRF-Token: '.$this->csrf]:[]]);if($m=='POST')curl_setopt_array($c,[CURLOPT_POST=>1,CURLOPT_POSTFIELDS=>http_build_query($d)]);return $c;}
 function req($m,$p,$d=[],$h=true){$c=$this->h($m,$p,$d,$h);$b=curl_exec($c);$r=['s'=>curl_getinfo($c,CURLINFO_RESPONSE_CODE),'b'=>$b,'j'=>json_decode($b,true),'r'=>(string)curl_getinfo($c,CURLINFO_REDIRECT_URL)];curl_close($c);return $r;}
 function P($f,$d=[]){if($this->qr&&$f=='create_table_order'&&isset($d['table_id']))$this->req('POST','api/check_in.php',['table_id'=>$d['table_id'],'join'=>1,'move'=>1]);return $this->req('POST',"api/$f.php",$d);}
 function tok($p){$b=$this->req('GET',$p)['b'];if(preg_match('/"csrf":"([0-9a-f]+)"/',$b,$m))$this->csrf=$m[1];return $b;}
 function login($e,$r=''){$this->tok('login.php');$x=$this->req('POST','login.php',['csrf'=>$this->csrf,'email'=>$e,'password'=>'123456','redirect'=>$r]);$this->tok('menu.php');return $x;}}
$clean=fn($b)=>!preg_match('/(<b>)?(Warning|Notice|Fatal error|Deprecated)(<\/b>)?: /',$b);
$T=date('Y-m-d',strtotime('+1 day'));$T2=date('Y-m-d',strtotime('+2 day'));
$pdo=new PDO('mysql:host=127.0.0.1;dbname=atelier_cafe_db;charset=utf8mb4','root','');
$v=fn($q)=>$pdo->query($q)->fetchColumn();
$st=fn($id)=>$v("select status from cafe_tables where id=$id");$R=fn($c,$o=[])=>$c->P("create_reservation",$o+["table_id"=>6,"minutes"=>20,"guests"=>2,"note"=>"","items"=>"{}"]);$rs=fn($id)=>$v("select status from reservations where id=$id");$old=fn($id)=>$pdo->exec("update reservations set expires_at=now()-interval 1 minute where id=$id");
$g=new C;
$par=function($jobs){$mh=curl_multi_init();$hs=[];foreach($jobs as [$c,$f,$d]){$h=$c->h('POST',"api/$f.php",$d);curl_multi_add_handle($mh,$h);$hs[]=$h;}do{curl_multi_exec($mh,$run);curl_multi_select($mh);}while($run);return array_map(fn($h)=>curl_getinfo($h,CURLINFO_RESPONSE_CODE),$hs);};
$mk=function($e){$c=new C;$c->login($e);return $c;};$kk=[$mk('kaan@fareninevi.com'),$mk('kaan@fareninevi.com'),$mk('kaan@fareninevi.com')];$zz=[$mk('zeynep@fareninevi.com'),$mk('zeynep@fareninevi.com'),$mk('zeynep@fareninevi.com')];
$five=0;$all=0;$t0=time();$d=['minutes'=>15,'guests'=>2,'items'=>'{"1":1}'];
while(time()-$t0<60){
 $pdo->exec("update cafe_tables set status='available' where id in(9,11,17,18)");$pdo->exec("delete from reservations where status in('reserved','seated','cancelled','expired')");
 $pdo->exec("update table_orders set status='closed'");
 $c=$par([[$kk[0],'check_in',['table_id'=>18,'move'=>1,'join'=>1]],[$kk[1],'check_in',['table_id'=>9,'move'=>1,'join'=>1]],[$zz[0],'create_reservation',$d+['table_id'=>18]],[$zz[1],'check_in',['table_id'=>11,'move'=>1,'join'=>1]],[$kk[2],'create_reservation',$d+['table_id'=>17]],[$zz[2],'check_in',['table_id'=>17,'move'=>1,'join'=>1]]]);
 $all+=count($c);$five+=count(array_filter($c,fn($x)=>$x>=500));}
echo "istek=$all hata500=$five\n";
exit($bad ? 1 : 0);
