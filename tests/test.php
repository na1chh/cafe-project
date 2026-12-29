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
$st=fn($id)=>$v("select status from cafe_tables where id=$id");$R=fn($c,$o=[])=>$c->P("create_reservation",$o+["table_id"=>1,"minutes"=>20,"guests"=>2,"note"=>"","items"=>"{}"]);$rs=fn($id)=>$v("select status from reservations where id=$id");$old=fn($id)=>$pdo->exec("update reservations set expires_at=now()-interval 1 minute where id=$id");
$g=new C;
foreach(['index.php','kroki.php','qr_checkin.php','qr_checkin.php?table=P5','menu.php','siparis_durum.php','login.php','register.php'] as $p){$r=$g->req('GET',$p);ok("misafir $p",$r['s']==200&&$clean($r['b'])&&strpos($r['b'],'</html>')&&!preg_match('/src="https?:\/\/(?!code\.jquery)/',$r['b']),$r['s']);}
ok('17 masa',substr_count($g->req('GET','kroki.php')['b'],'class="tbl tbl--badge"')==17);ok('yeni kroki görseli',strpos($g->req('GET','kroki.php')['b'],'yenikroki.')!==false&&substr_count($g->req('GET','kroki.php')['b'],'data-zone=')==4);
ok('geçersiz masa yönlenir',strpos($g->req('GET','menu.php',['mode'=>'dine_in','table_id'=>999])['r'],'qr_checkin.php')!==false);
ok('rezervasyon girişe yönlenir',strpos($g->req('GET','rezervasyon.php',['table_id'=>5,'guests'=>2])['r'],'login.php?redirect=rezervasyon')!==false);
ok('rezervasyon bozuk parametre',strpos($g->req('GET','rezervasyon.php',['table_id'=>999])['r'],'kroki.php')!==false);
ok('eski QR yenisine gider',strpos($g->req('GET','checkin.php',['table_id'=>5])['r'],'qr_checkin.php?table_id=5')!==false&&strpos($g->req('GET','masa_sec.php')['r'],'qr_checkin.php')!==false);ok('QR okutmadan masa menüsü yok',strpos($g->req('GET','menu.php',['mode'=>'dine_in','table_id'=>5])['r'],'qr_checkin.php')!==false);ok('qr sayfası korumalı',strpos($g->req('GET','admin/qr.php')['r'],'login.php')!==false);ok('panel girişe',strpos($g->req('GET','musteri_paneli.php')['r'],'login.php')!==false);ok('admin girişe',strpos($g->req('GET','admin/index.php')['r'],'/cafe-projesi/login.php')!==false);
// doluluk
$av=$g->req('GET','api/get_availability.php');$by=array_column($av['j']['tables'],null,'code');
ok('3 durum',$by['P3']['status']=='reserved'&&$by['P3']['minutes']>=24&&$by['P3']['minutes']<=25&&$by['P7']['status']=='occupied'&&$by['P5']['status']=='available'&&$av['j']['counts']['available']==14,$av['b']);
ok('kimlik sızmıyor',strpos($av['b'],'Kaan')===false&&strpos($av['b'],'user')===false&&!$by['P3']['mine']);
ok('check-in ekranı durumu değiştirmez',$st(5)=='available');
// QR kurallari
$h=new C;$h->tok('menu.php');$h->qr=false;
$pg=$h->req('GET','qr_checkin.php?table=P5')['b'];ok('QR sayfası GET durum değiştirmez',$st(5)=='available'&&strpos($pg,'data-code="P5"')!==false&&strpos($pg,'id="qrDialog"')!==false&&strpos($pg,'scan.js')!==false);
ok('üst menüde QR Okut',strpos($pg,'class="qr-btn"')!==false);
$r=$h->P('create_table_order',['table_id'=>5,'customer_name'=>'Deniz','items'=>'{"1":1}']);ok('QRsız sipariş red',$r['s']==403&&$st(5)=='available'&&!empty($r['j']['qr']),$r['b']);
ok('uydurma kod',$h->P('check_in',['table'=>'Z9'])['s']==404);
$r=$h->P('check_in',['table'=>'p5']);ok('kodla oturma',$r['s']==200&&$st(5)=='occupied'&&strpos($r['j']['redirect'],'menu.php?mode=dine_in&table_id=5')===0,$r['b']);
$b=$h->req('GET',$r['j']['redirect'])['b'];ok('menüde QR rozeti',strpos($b,'Masa P5 · QR ile bağlandı')!==false&&$clean($b));
ok('tekrar okutma onay istemez',$h->P('check_in',['table'=>'P5'])['s']==200);
ok('oturan sipariş verir',$h->P('create_table_order',['table_id'=>5,'customer_name'=>'Deniz','items'=>'{"1":1}'])['s']==200);
$h2=new C;$h2->tok('menu.php');$r=$h2->P('check_in',['table'=>'P5']);ok('dolu masa onay ister',$r['s']==409&&($r['j']['confirm']??'')=='join',$r['b']);ok('onayla katılır',$h2->P('check_in',['table'=>'P5','join'=>1])['s']==200);
$pdo->exec("update table_orders set status='closed' where table_id=5");$pdo->exec("update cafe_tables set status='available' where id=5");
ok('masa boşalınca oturum biter',strpos($h2->req('GET','menu.php',['mode'=>'dine_in','table_id'=>5])['r'],'qr_checkin.php')!==false);
$m=new C;ok('girişten sonra QR sayfasına dönüş',strpos($m->login('kaan@fareninevi.com','qr_checkin.php?table=P5')['r'],'qr_checkin.php?table=P5')!==false);
// misafir siparişi
$g->tok('menu.php');$o=['table_id'=>5,'customer_name'=>'Deniz','order_note'=>'<script>x</script>','items'=>'{"1":2,"11":1}'];
ok('csrf yok',$g->req('POST','api/create_table_order.php',$o,false)['s']==403);ok('GET yazma',$g->req('GET','api/create_table_order.php')['s']==405);
ok('adsız',$g->P('create_table_order',['customer_name'=>'']+$o)['s']==422);ok('boş tepsi',$g->P('create_table_order',['items'=>'{}']+$o)['s']==422);ok('adet 11',$g->P('create_table_order',['items'=>'{"1":11}']+$o)['s']==422);ok('negatif',$g->P('create_table_order',['items'=>'{"1":-1}']+$o)['s']==422);ok('olmayan ürün',$g->P('create_table_order',['items'=>'{"99":1}']+$o)['s']==409);ok('olmayan masa',$g->P('create_table_order',['table_id'=>99]+$o)['s']==404);ok('misafir hediye',$g->P('create_table_order',['use_free_coffee'=>1]+$o)['s']==403);
$r=$g->P('create_table_order',$o);$oid=$r['j']['order_id']??0;ok('sipariş',$r['s']==200&&$r['j']['total']==530&&$st(5)=='occupied',$r['b']);
$r=$g->req('GET','siparis_durum.php',['order'=>$oid]);ok('takip sayfası',$r['s']==200&&$clean($r['b'])&&strpos($r['b'],'<script>x')===false&&strpos($r['b'],'id="track"'));
$r=$g->req('GET','api/get_order_status.php',['order_id'=>$oid]);ok('durum',$r['j']['orders'][0]['status']=='received'&&count($r['j']['orders'][0]['items'])==2,$r['b']);
$x=new C;ok('başkası göremez',$x->req('GET','api/get_order_status.php',['order_id'=>$oid])['s']==404);
for($i=0;$i<4;$i++)$g->P('create_table_order',$o);ok('bekleyen sınırı',$g->P('create_table_order',$o)['s']==429);
// müşteri
$z=new C;$r=$z->login('zeynep@fareninevi.com');ok('zeynep panel',strpos($r['r'],'musteri_paneli.php')!==false,$r['r']);
$r=$z->req('GET','musteri_paneli.php');ok('panel sayfa',$r['s']==200&&$clean($r['b'])&&strpos($r['b'],'Yulaf'),$r['s']);
ok('açık yönlendirme',strpos((new C)->login('kaan@fareninevi.com','//evil.com')['r'],'localhost/cafe-projesi/musteri_paneli.php')!==false);
ok('masaya dönüş',strpos((new C)->login('kaan@fareninevi.com','rezervasyon.php?table_id=5&guests=2')['r'],'rezervasyon.php?table_id=5')!==false);
foreach(['admin_order_action','admin_table_action','admin_menu_action'] as $f)ok("müşteri $f",$z->P($f,['action'=>'list'])['s']==403);
ok('kahvesiz hediye',$z->P('create_table_order',['table_id'=>7,'items'=>'{"11":1}','use_free_coffee'=>1])['s']==422&&$v('select stamps from users where id=2')==6);
$r=$z->P('create_table_order',['table_id'=>7,'items'=>'{"1":2,"5":1}','use_free_coffee'=>1]);ok('hediye 6→0, toplam 310',$r['j']['total']==310&&$v('select stamps from users where id=2')==0,$r['b']);
ok('damgasız hediye',$z->P('create_table_order',['table_id'=>7,'items'=>'{"1":1}','use_free_coffee'=>1])['s']==422);
// masa ayırtma (id 6 = S2, 2 kişilik; id 10 = S6)
ok('misafir ayırtamaz',$R($g)['s']==401);foreach([35,0,-5,60,'abc'] as $m)ok("süre $m red",$R($z,['minutes'=>$m])['s']==422);ok('kapasite',$R($z,['guests'=>3])['s']==422);ok('kişi 0',$R($z,['guests'=>0])['s']==422);ok('csrf ayırtma',$z->req('POST','api/create_reservation.php',['table_id'=>1,'minutes'=>20,'guests'=>2],false)['s']==403);
ok('dolu masa',$R($z,['table_id'=>17])['s']==409);ok('rezerve masa',$R($z,['table_id'=>3])['s']==409);
$b=$z->req('GET','rezervasyon.php',['table_id'=>1,'guests'=>2]);ok('onay sayfası',$b['s']==200&&$clean($b['b'])&&strpos($b['b'],'id="resForm"'));
$r=$R($z,['note'=>'<b>x</b>','items'=>'{"5":1}','minutes'=>30]);$rid=$r['j']['reservation_id']??0;ok('ayırtma',$r['s']==200&&$st(1)=='reserved'&&$rs($rid)=='reserved',$r['b']);
ok('bitiş = şimdi+30',abs($v("select timestampdiff(second,now(),expires_at) from reservations where id=$rid")-1800)<5);
ok('ikinci aktif red',$R($z,['table_id'=>10])['s']==409&&$st(10)=='available');
$by=array_column($z->req('GET','api/get_availability.php')['j']['tables'],null,'code');ok('kendi masası işaretli',$by['P1']['mine']===true&&$by['P1']['minutes']==30);
$b=$z->req('GET','rezervasyon.php',['table_id'=>10]);ok('aktifken onay sayfası uyarır',strpos($b['b'],'zaten var')&&!strpos($b['b'],'id="resForm"'));
$b=$z->req('GET','musteri_paneli.php')['b'];ok('panel xss',strpos($b,'<b>x</b>')===false&&$clean($b)&&strpos($b,'holdCard'));
$k=new C;$k->login('kaan@fareninevi.com');ok('başkasınınki iptal edilemez',$k->P('cancel_reservation',['reservation_id'=>$rid])['s']==404);
ok('başkasının masasına check-in red',$k->P('check_in',['table_id'=>1])['s']==409&&$st(1)=='reserved');ok('misafir check-in red',$g->P('check_in',['table_id'=>1])['s']==409);
$r=$k->P('create_table_order',['table_id'=>1,'items'=>'{"1":1}']);ok('başkasının masasından sipariş red',$r['s']==409&&$v("select count(*) from table_orders where table_id=1 and status<>'closed'")==0,$r['b']);
ok('erken iptal',$z->P('cancel_reservation',['reservation_id'=>$rid])['s']==200&&$st(1)=='available'&&$v("select is_late_cancel from reservations where id=$rid")==0);ok('ikinci iptal',$z->P('cancel_reservation',['reservation_id'=>$rid])['s']==409);
// kaan: canlı rezervasyonu P3 -> süre dolar
$old(4);$by=array_column($g->req('GET','api/get_availability.php')['j']['tables'],null,'code');ok('süre dolunca masa açılır',$by['P3']['status']=='available'&&$rs(4)=='expired');
$r=$R($k,['table_id'=>1]);$q1=$r['j']['reservation_id']??0;ok('1 gelmeme sonrası ayırtabilir',$r['s']==200,$r['b']);
$old($q1);$pdo->exec("update reservations set created_at=now()-interval 40 minute where id=$q1");
$r=$R($k);ok('2 gelmeme → engel (aynı istekte expire)',$r['s']==429&&$rs($q1)=='expired'&&$st(1)=='available',$r['b']);
ok('kalan dakika 80',$r['j']['wait_minutes']==80&&strpos($r['j']['message'],'Lütfen 80 dakika sonra tekrar deneyin')!==false&&strpos($r['j']['message'],'2 kez rezervasyon yapıp gelmediğiniz')!==false,$r['b']);
ok('canlı durumda engel',$k->req('GET','api/get_availability.php')['j']['blocked']==80);ok('onay sayfası engel',!strpos($k->req('GET','rezervasyon.php',['table_id'=>1])['b'],'id="resForm"'));ok('panel engel',strpos($k->req('GET','musteri_paneli.php')['b'],'80 dakika sonra'));
$pdo->exec("update reservations set created_at=now()-interval 121 minute where id=$q1");$r=$R($k);$q2=$r['j']['reservation_id']??0;ok('2 saat geçince açılır',$r['s']==200,$r['b']);
$pdo->exec("update reservations set created_at=now()-interval 11 minute where id=$q2");ok('geç iptal işaretlenir',$k->P('cancel_reservation',['reservation_id'=>$q2])['s']==200&&$v("select is_late_cancel from reservations where id=$q2")==1);
$r=$R($k);ok('geç iptal + gelmeme → engel',$r['s']==429,$r['b']);
ok('engelliyken oturabilir',$k->P('check_in',['table_id'=>10])['s']==200&&$st(10)=='occupied');ok('dolu masaya katılma',$x->tok('menu.php')&&($x->P('check_in',['table_id'=>10])['j']['confirm']??'')=='join'&&$x->P('check_in',['table_id'=>10,'join'=>1])['s']==200);
// check-in
$r=$R($z,['table_id'=>1]);$r1=$r['j']['reservation_id'];$c=$z->P('check_in',['table_id'=>1]);ok('check-in seated',$c['s']==200&&$rs($r1)=='seated'&&$st(1)=='occupied'&&strpos($c['j']['redirect'],'table_id=1'),$c['b']);
$old($r1);$g->req('GET','api/get_availability.php');ok('oturanda süre işlemez',$rs($r1)=='seated'&&$st(1)=='occupied');ok('oturan iptal edilemez',$z->P('cancel_reservation',['reservation_id'=>$r1])['s']==409);
ok('menü masayı tanır',strpos($z->req('GET','menu.php')['b'],'Masa P1')!==false);ok('olmayan masa check-in',$z->P('check_in',['table_id'=>999])['s']==404);ok('check-in csrf',$z->req('POST','api/check_in.php',['table_id'=>5],false)['s']==403);
// başka masaya oturunca eski rezervasyon cezasız düşer
$r=$R($z,['table_id'=>13]);$r2=$r['j']['reservation_id'];$mv=$z->P('check_in',['table_id'=>12]);ok('taşınma onay ister',$mv['s']==409&&($mv['j']['confirm']??'')=='move'&&$rs($r2)=='reserved'&&$st(13)=='reserved',$mv['b']);$z->P('check_in',['table_id'=>12,'move'=>1]);ok('başka masaya oturma',$st(13)=='available'&&$st(12)=='occupied'&&$rs($r2)=='cancelled'&&$v("select is_late_cancel from reservations where id=$r2")==0);
// siparişle seated
$r=$R($z,['table_id'=>13]);$r3=$r['j']['reservation_id'];$z->qr=false;$r=$z->P('create_table_order',['table_id'=>13,'items'=>'{"4":1}']);ok('rezervasyon sahibi de QRsız sipariş veremez',$r['s']==403&&$rs($r3)=='reserved',$r['b']);$z->qr=true;$r=$z->P('create_table_order',['table_id'=>13,'items'=>'{"4":1}']);ok('siparişle seated',$r['s']==200&&$rs($r3)=='seated'&&$st(13)=='occupied',$r['b']);
// hatalı sipariş yan etki bırakmaz
$r=$R($z,['table_id'=>14]);$r4=$r['j']['reservation_id'];$z->qr=false;$r=$z->P('create_table_order',['table_id'=>14,'items'=>'{"11":1}','use_free_coffee'=>1]);$z->qr=true;ok('hatalı sipariş geri alınır',$r['s']==403&&$rs($r4)=='reserved'&&$st(14)=='reserved');
// mesaj
ok('boş mesaj',$z->P('send_message',['action'=>'send','subject'=>'a','text'=>' '])['s']==422);ok('mesaj',count($z->P('send_message',['action'=>'send','subject'=>'Konu','text'=>'Merhaba'])['j']['messages'])==4);ok('müşteri başkasınınkini okuyamaz',count($k->P('send_message',['action'=>'thread','user_id'=>2])['j']['messages'])==0);ok('müşteri liste',$z->P('send_message',['action'=>'threads'])['s']==403);
// admin
$a=new C;$r=$a->login('admin@fareninevi.com');ok('admin giriş',strpos($r['r'],'admin/index.php')!==false);$r=$a->req('GET','admin/index.php');ok('admin sayfa',$r['s']==200&&$clean($r['b']));$r=$a->req('GET','admin/qr.php');ok('qr sayfası',$r['s']==200&&$clean($r['b'])&&substr_count($r['b'],'class="qr-card"')==17);ok('yönetici ayırtamaz',$R($a)['s']==403);
$O=fn($d)=>$a->P('admin_order_action',$d);$A=fn($d)=>$a->P('admin_table_action',$d);$M=fn($d)=>$a->P('admin_menu_action',$d);
$r=$O(['action'=>'list']);ok('liste',count($r['j']['orders'])==9&&$r['j']['orders'][0]['id']==2&&$r['j']['unread']==2,$r['b']);
ok('hazırla',$O(['action'=>'status','order_id'=>$oid,'status'=>'preparing'])['s']==200);ok('geri alma red',$O(['action'=>'status','order_id'=>$oid,'status'=>'preparing'])['s']==409);ok('servis',$O(['action'=>'status','order_id'=>$oid,'status'=>'served'])['s']==200);ok('geçersiz durum',$O(['action'=>'status','order_id'=>$oid,'status'=>'closed'])['s']==422);
ok('müşteri served görür',array_column($g->req('GET','api/get_order_status.php',['order_id'=>$oid])['j']['orders'],'status','id')[$oid]=='served');
$r=$O(['action'=>'close','table_id'=>5]);ok('servissiz uyarı',$r['s']==409&&$r['j']['needs_confirm']);ok('boşalt red',$A(['action'=>'release','table_id'=>5])['s']==409);
$r=$O(['action'=>'close','table_id'=>5,'force'=>1]);ok('hesap',$r['j']['total']==2650&&$st(5)=='available',$r['b']);ok('açık hesap yok',$O(['action'=>'close','table_id'=>5])['s']==409);
$O(['action'=>'close','table_id'=>7,'force'=>1]);ok('ziyaret başına 1 damga',$v('select stamps from users where id=2')==1&&$rs(3)=='completed');
$g->req('GET','api/get_order_status.php',['order_id'=>$oid]);ok('masa oturumu biter',strpos($g->req('GET','menu.php')['b'],'dine-strip"')===false);
$l=array_column($A(['action'=>'list'])['j']['tables'],null,'code');ok('salon',$l['O7']['status']=='occupied'&&$l['O7']['orders']==1&&$l['P7']['status']=='available'&&$l['O4']['person']['name']=='Zeynep Aksoy',$l['O7']);
ok('oturuyor yap',$A(['action'=>'occupy','table_id'=>1])['s']==200&&$st(1)=='occupied');ok('boşalt',$A(['action'=>'release','table_id'=>1])['s']==200&&$st(1)=='available');
ok('rezerve masayı oturt',$A(['action'=>'occupy','table_id'=>14])['s']==200&&$rs($r4)=='seated'&&$st(14)=='occupied');ok('kalktı',$A(['action'=>'release','table_id'=>14])['s']==200&&$rs($r4)=='completed'&&$st(14)=='available');
$r5=$R($z,['table_id'=>14])['j']['reservation_id'];$pdo->exec("update reservations set created_at=now()-interval 15 minute where id=$r5");ok('rezerveyi boşalt cezasız',$A(['action'=>'release','table_id'=>14])['s']==200&&$rs($r5)=='cancelled'&&$v("select is_late_cancel from reservations where id=$r5")==0&&$st(14)=='available');
$nt=['action'=>'add','table_code'=>'s9','table_name'=>'Deneme','zone'=>'Orta Halka','capacity'=>2,'shape'=>'round','description'=>'x','pos_x'=>1100,'pos_y'=>700];ok('masa ekle',$A($nt)['s']==200);ok('aynı kod',$A($nt)['s']==409);ok('üst üste masa',$A(['pos_x'=>452,'pos_y'=>380,'table_code'=>'S8']+$nt)['s']==409);ok('yersiz',$A(['pos_x'=>'','table_code'=>'S8']+$nt)['s']==422);$nid=$v("select id from cafe_tables where table_code='S9'");ok('masa sil',$A(['action'=>'delete','table_id'=>$nid])['s']==200);ok('geçmişli masa silinmez',$A(['action'=>'delete','table_id'=>7])['s']==409);
foreach(['active','today','past'] as $f)ok("rezervasyon $f",$A(['action'=>'reservations','filter'=>$f])['j']['success']);
$S=fn($i,$s)=>$A(['action'=>'reservation_status','reservation_id'=>$i,'status'=>$s]);
$r6=$R($z,['table_id'=>14])['j']['reservation_id'];ok('tamamla red',$S($r6,'completed')['s']==409);ok('masaya al',$S($r6,'seated')['s']==200&&$st(14)=='occupied');ok('seated iptal red',$S($r6,'cancelled')['s']==409);ok('tamamla',$S($r6,'completed')['s']==200&&$st(14)=='available');ok('kapanmış açılmaz',$S($r6,'reserved')['s']==409);
$r7=$R($z,['table_id'=>14])['j']['reservation_id'];ok('admin iptal',$S($r7,'cancelled')['s']==200&&$st(14)=='available');ok('açık hesapla tamamlanmaz',$S($r3,'completed')['s']==409);ok('olmayan rezervasyon',$S(9999,'seated')['s']==404);
$it=['action'=>'save','category'=>'İmza & Klasik Kahveler','name'=>'Deneme','origin_or_tag'=>'x','tasting_notes'=>'limon','description'=>'x','pairing_tip'=>'x','price'=>'99,50','roast_intensity'=>'soft','temp_type'=>'hot','is_available'=>1];
ok('ürün ekle',$M($it)['s']==200);$pid=$v("select id from menu_items where name='Deneme'");ok('fiyat',$v("select price from menu_items where id=$pid")=='99.50');ok('güncelle',$M(['id'=>$pid,'name'=>'Deneme2']+$it)['s']==200);ok('tavsiye',$M(['action'=>'toggle','field'=>'is_barista_pick','id'=>$pid])['s']==200&&$v("select is_barista_pick from menu_items where id=$pid")==1);ok('alan enjeksiyonu',$M(['action'=>'toggle','field'=>'price','id'=>$pid])['s']==400);ok('stok',$M(['action'=>'toggle','field'=>'is_available','id'=>$pid])['s']==200);ok('tükenen sipariş',$z->P('create_table_order',['table_id'=>7,'items'=>"{\"$pid\":1}"])['s']==409);ok('ürün sil',$M(['action'=>'delete','id'=>$pid])['s']==200);ok('siparişli ürün silinmez',$M(['action'=>'delete','id'=>1])['s']==409);ok('eksi fiyat',$M(['price'=>'-5']+$it)['s']==422);
$r=$a->P('send_message',['action'=>'threads']);ok('konuşmalar',count($r['j']['threads'])==1&&$r['j']['threads'][0]['unread']==2,$r['b']);ok('yanıt',count($a->P('send_message',['action'=>'send','user_id'=>2,'text'=>'Selam'])['j']['messages'])==5);ok('okundu',$v("select count(*) from messages where sender_role='customer' and is_read=0")==0);ok('müşteri rozeti',strpos($z->req('GET','index.php')['b'],'okunmamış mesaj')!==false);
// kayıt + misafir siparişinin bağlanması
$u=new C;$u->tok('menu.php');$u->P('create_table_order',['table_id'=>10,'customer_name'=>'Ada','items'=>'{"4":1}']);$u->tok('register.php');
$f=['csrf'=>$u->csrf,'full_name'=>'Test Kişi','email'=>'t@ornek.com','phone'=>'0532 000 00 00','password'=>'abcdef','password2'=>'abcdef','redirect'=>''];$r=$u->req('POST','register.php',$f);ok('kayıt',strpos($r['r'],'musteri_paneli.php')!==false,$r['b']);$uid=$v("select id from users where email='t@ornek.com'");ok('misafir siparişi bağlandı',$v("select count(*) from table_orders where user_id=$uid")==1);ok('2 hoş geldin damgası',$v("select stamps from users where id=$uid")==2);
$u2=new C;$u2->tok('register.php');$f['csrf']=$u2->csrf;ok('yinelenen e-posta',strpos($u2->req('POST','register.php',$f)['b'],'zaten var')!==false);
// çeşit seçimi
$pdo->exec("update cafe_tables set status='available' where id in(2,3)");
$w=new C;$w->tok('menu.php');$vo=fn($items,$extra=[])=>$w->P('create_table_order',$extra+['table_id'=>2,'customer_name'=>'Ece','items'=>json_encode($items,JSON_UNESCAPED_UNICODE)]);
ok('çeşitsiz çay red',$vo(['10'=>1])['s']==409);ok('uydurma çeşit red',$vo(['10:Zehir'=>1])['s']==409);ok('çeşitsiz üründe çeşit red',$vo(['1:Büyük'=>1])['s']==409);ok('çeşitler toplamı sınırı',$vo(['10:Papatya & Melisa'=>6,'10:Ihlamur & Tarçın'=>5])['s']==422);
$r=$vo(['10:Papatya & Melisa'=>2,'10:Ihlamur & Tarçın'=>1,'15:Taze Çilekli'=>1]);ok('çeşitli sipariş 540',$r['s']==200&&$r['j']['total']==540,$r['b']);$vid=$r['j']['order_id']??0;
ok('çeşit kaydı',$v("select group_concat(variant order by id separator ',') from table_order_items where table_order_id=$vid")=='Papatya & Melisa,Ihlamur & Tarçın,Taze Çilekli');
$r=$w->req('GET','api/get_order_status.php',['order_id'=>$vid]);ok('takipte çeşit görünür',($r['j']['orders'][0]['items'][0]['name']??'')=='Bahçeden Bitki Çayı · Papatya & Melisa',$r['b']);
$z2=new C;$z2->login('zeynep@fareninevi.com');$z2->tok('menu.php');$pdo->exec("delete from reservations where status='reserved' and user_id=2");
$r=$z2->P('create_reservation',['table_id'=>3,'minutes'=>20,'guests'=>2,'note'=>'','items'=>'{"15:Ekşi Vişneli":1}']);ok('ön siparişte çeşit',$r['s']==200&&$v("select variant from reservation_orders where reservation_id=".(int)($r['j']['reservation_id']??0))=='Ekşi Vişneli',$r['b']);
$pdo->exec('update users set stamps=6 where id=2');$r=$z2->P('create_table_order',['table_id'=>3,'items'=>'{"10:Hibiskus & Kuşburnu":1}','use_free_coffee'=>1]);ok('hediye çayda geçer',$r['s']==200&&$r['j']['total']==0&&$v("select variant from table_order_items where table_order_id=".(int)($r['j']['order_id']??0))=='Hibiskus & Kuşburnu',$r['b']);
$r=$M(['name'=>'Çeşitli','options'=>'Bir, İki']+$it);$cid=(int)$v("select id from menu_items where name='Çeşitli'");ok('yönetici çeşit ekler',$r['s']==200&&$v("select options from menu_items where id=$cid")=='Bir|İki',$r['b']);ok('iki noktalı çeşit red',$M(['name'=>'Hatalı','options'=>'a:b']+$it)['s']==422);$M(['action'=>'delete','id'=>$cid]);
$b=$w->req('GET','menu.php')['b'];ok('menüde çeşit düğmeleri',substr_count($b,'class="variants"')==2&&substr_count($b,'class="menu-card')>=18);
// eşzamanlılık
$pdo->exec("delete from reservations where status in('expired','cancelled')");
$par=function($jobs){$mh=curl_multi_init();$hs=[];foreach($jobs as [$c,$f,$d]){$h=$c->h('POST',"api/$f.php",$d);curl_multi_add_handle($mh,$h);$hs[]=$h;}do{curl_multi_exec($mh,$run);curl_multi_select($mh);}while($run);return array_map(fn($h)=>curl_getinfo($h,CURLINFO_RESPONSE_CODE),$hs);};
$mk=function($e){$c=new C;$c->login($e);return $c;};$kk=[$mk('kaan@fareninevi.com'),$mk('kaan@fareninevi.com'),$mk('kaan@fareninevi.com')];$zz=[$mk('zeynep@fareninevi.com'),$mk('zeynep@fareninevi.com'),$mk('zeynep@fareninevi.com')];
$w1=$w2=$w3=[];$five=0;
for($i=0;$i<6;$i++){$d=['minutes'=>15,'guests'=>2,'items'=>'{}'];
 $c=$par([[$kk[0],'create_reservation',$d+['table_id'=>9]],[$zz[0],'create_reservation',$d+['table_id'=>9]],[$u,'create_reservation',$d+['table_id'=>9]]]);$w1[]=count(array_keys($c,200));$five+=count(array_filter($c,fn($x)=>$x>=500));
 $pdo->exec("update cafe_tables set status='available' where id=9");$pdo->exec("delete from reservations where status='reserved'");
 $c=$par([[$kk[0],'create_reservation',$d+['table_id'=>9]],[$kk[1],'create_reservation',$d+['table_id'=>8]],[$kk[2],'create_reservation',$d+['table_id'=>4]]]);$w2[]=count(array_keys($c,200));$five+=count(array_filter($c,fn($x)=>$x>=500));
 // süresi dolmak üzere olan + check-in + sorgu yarışı
 $c=$par([[$kk[0],'check_in',['table_id'=>18]],[$kk[1],'check_in',['table_id'=>9]],[$zz[0],'create_reservation',$d+['table_id'=>18]],[$zz[1],'check_in',['table_id'=>8]]]);$five+=count(array_filter($c,fn($x)=>$x>=500));
 $w3[]=(int)$v("select count(*) from cafe_tables t where t.status='reserved' and not exists(select 1 from reservations r where r.table_id=t.id and r.status='reserved')")+(int)$v("select count(*) from reservations r join cafe_tables t on t.id=r.table_id where r.status='reserved' and t.status<>'reserved'");
 $pdo->exec("update cafe_tables set status='available' where id in(4,8,9,17,18)");$pdo->exec("delete from reservations where status in('reserved','seated')");}
ok('aynı masaya hep 1 kazanan',$w1===[1,1,1,1,1,1],$w1);ok('aynı kullanıcıya hep 1 masa',$w2===[1,1,1,1,1,1],$w2);ok('masa/rezervasyon tutarlı',array_sum($w3)==0,$w3);ok('yarışta 500 yok',$five==0,$five);
$z->req('GET','logout.php');ok('çıkış',$z->req('GET','musteri_paneli.php')['s']==302);
// ---- on siparisli check-in ----
$pdo->exec("delete from reservations where status in('reserved','seated')");$pdo->exec("update table_orders set status='closed'");$pdo->exec("update cafe_tables set status='available'");$pdo->exec("delete from reservations where status in('expired','cancelled')");$pdo->exec("update reservations set is_late_cancel=0");
$y=new C;$y->login('zeynep@fareninevi.com');$y->tok('menu.php');$cnt=fn($t)=>(int)$v("select count(*) from table_orders where table_id=$t and status<>'closed'");
$today=fn()=>(int)($y->req('GET','api/menu_stats.php')['j']['today']['7']??0);$before=$today();
$r=$y->P('create_reservation',['table_id'=>19,'minutes'=>20,'guests'=>2,'note'=>'geliyoruz','items'=>'{"7":2,"15:Taze Çilekli":1}']);$pr=$r['j']['reservation_id']??0;$sum=$r['j']['total']??0;
ok('oturmadan adisyon yok',$cnt(19)==0&&$today()==$before+2);
ok('oturmadan masa menüsü yok',strpos($y->req('GET','menu.php?mode=dine_in&table_id=19')['r'],'qr_checkin.php')!==false);$b=$y->req('GET','musteri_paneli.php')['b'];ok('panelde Masaya geldim yok',strpos($b,'Masaya geldim')===false&&strpos($b,'QR kodu okutun')!==false&&$clean($b));
$c=$y->P('check_in',['table_id'=>19]);ok('ön siparişli check-in takibe gider',$c['s']==200&&strpos($c['j']['redirect'],'siparis_durum.php?order=')===0&&strpos($c['j']['message'],'Ön siparişiniz Fare\'ye iletildi')!==false,$c['b']);
ok('tek fiş, yeni, doğru tutar',$cnt(19)==1&&$v("select status from table_orders where reservation_id=$pr")=='received'&&$v("select total_amount from table_orders where reservation_id=$pr")==$sum&&$v("select count(*) from table_order_items i join table_orders o on o.id=i.table_order_id where o.reservation_id=$pr")==2&&$v("select variant from table_order_items i join table_orders o on o.id=i.table_order_id where o.reservation_id=$pr and i.variant is not null")=='Taze Çilekli'&&$rs($pr)=='seated');
$c2=$y->P('check_in',['table_id'=>19]);ok('tekrar basış kopyalamaz',$cnt(19)==1&&strpos($c2['j']['redirect'],'siparis_durum')===0,$c2['b']);
ok('sayaç iki kat saymıyor',$today()==$before+2,$today());
$oo=$v("select id from table_orders where reservation_id=$pr");$b=$y->req('GET',$c['j']['redirect'])['b'];ok('karşılama ve düğmeler',strpos($b,'oturumunuz başladı')&&strpos($b,'Ek Sipariş Ver')&&strpos($b,'Hesap İste')&&$clean($b));
$b=$y->req('GET','menu.php?mode=dine_in&table_id=19')['b'];ok('menüde gönderilmiş sipariş',strpos($b,'Gönderilmiş Siparişiniz')&&strpos($b,'18 Saat Cold Brew')&&strpos($b,'"sent":true')&&$clean($b));
$r=$y->P('create_table_order',['table_id'=>19,'items'=>'{"1":1}']);ok('ek sipariş aynı masaya',$r['s']==200&&$cnt(19)==2,$r['b']);
ok('hesap csrf',$y->req('POST','api/request_bill.php',['table_id'=>19],false)['s']==403);$gg=new C;$gg->tok('menu.php');ok('yabancı hesap isteyemez',$gg->P('request_bill',['table_id'=>19])['s']==404&&$v("select count(*) from table_orders where status<>'closed' and bill_requested_at is not null")==0);
ok('hesap iste',$y->P('request_bill',['table_id'=>19])['s']==200&&$v("select count(*) from table_orders where table_id=19 and bill_requested_at is not null")==2&&$cnt(19)==2);
$ad=new C;$ad->login('admin@fareninevi.com');$l=array_column($ad->P('admin_order_action',['action'=>'list'])['j']['orders'],null,'id');ok('panelde bayraklar',$l[$oo]['preorder']===true&&$l[$oo]['bill']===true);
$ad->P('admin_order_action',['action'=>'status','order_id'=>$oo,'status'=>'preparing']);$rr=array_column($ad->P('admin_table_action',['action'=>'reservations','filter'=>'active'])['j']['reservations'],null,'id');ok('listede masada hazırlanıyor',($rr[$pr]['stage']??'')=='Masada · Hazırlanıyor',$rr[$pr]??'');
ok('kapatınca hepsi tek hesap',$ad->P('admin_order_action',['action'=>'close','table_id'=>19,'force'=>1])['s']==200&&$cnt(19)==0&&$st(19)=='available'&&$rs($pr)=='completed');
// on siparissiz
$y->P('create_reservation',['table_id'=>20,'minutes'=>20,'guests'=>2,'note'=>'','items'=>'{}']);$c=$y->P('check_in',['table_id'=>20]);ok('ön siparişsiz menüye',strpos($c['j']['redirect'],'menu.php?mode=dine_in&table_id=20')===0&&$cnt(20)==0,$c['b']);
// yonetici once oturtursa
$pdo->exec("update cafe_tables set status='available' where id=20");$pdo->exec("delete from reservations where status='seated'");
$r=$y->P('create_reservation',['table_id'=>18,'minutes'=>20,'guests'=>2,'note'=>'','items'=>'{"5":1}']);$pr2=$r['j']['reservation_id']??0;ok('admin oturtur, fiş açılır',$ad->P('admin_table_action',['action'=>'reservation_status','reservation_id'=>$pr2,'status'=>'seated'])['s']==200&&$cnt(18)==1,$r['b']);
$c=$y->P('check_in',['table_id'=>18]);ok('sonra check-in takibe',strpos($c['j']['redirect'],'siparis_durum')===0&&$cnt(18)==1,$c['b']);
// kapi gecisi, marka ve yeni rozet yerleri
$w=new C;$h=$w->req('GET','index.php')['b'];ok('marka',strpos($h,"Fare&#039;nin Evi")!==false||strpos($h,"Fare'nin Evi")!==false);ok('eski yazim yok',strpos($h,'Farenin Evi')===false);
ok('medya algilama',preg_match('/<video class="gate__bg"[^>]+giriskismi-hd\.mp4\?v=\d+/',$h)&&preg_match('/<video class="gate__door"[^>]+kapiaciliyor-hd\.mp4\?v=\d+/',$h));
$k=$w->req('GET','kroki.php')['b'];ok('perde ve haleler',strpos($k,'id="kroki-dream-veil"')!==false&&substr_count($k,'class="plan-halo"')==8&&strpos($k,"root.classList.add('kroki-soft')")!==false&&strpos($k,'else if (true)')!==false);
ok('menude soft yok',strpos($w->req('GET','menu.php')['b'],'else if (false)')!==false);
ok('yeni yerler',$v("select group_concat(concat(pos_x,':',pos_y,':',capacity) order by id separator ' ') from cafe_tables where id in (3,4,5,19,20)")=='540:136:2 659:136:2 750:222:6 371:378:6 450:551:6');
ok('urun adi',$v("select count(*) from menu_items where name like '%Fare''nin%'")==2);
// Kazanc Defteri
$anon=new C;ok('kazanc anonim veri yok',$anon->req('GET','admin/kazanc.php',['ajax'=>1])['s']==401);
$cu=new C;$cu->login('zeynep@fareninevi.com');ok('kazanc musteri 403',$cu->req('GET','admin/kazanc.php',['ajax'=>1])['s']==403);ok('musteri csv alamaz',strpos($cu->req('GET','admin/kazanc.php',['export'=>'csv'])['b'],'Tutar')===false);
$am=new C;$am->login('admin@fareninevi.com','admin/index.php');
$pd='coalesce(bill_requested_at,created_at)';$sum=fn($w)=>(float)$v("select coalesce(sum(total_amount),0) from table_orders where status='closed' and $w");
$pg=$am->req('GET','admin/kazanc.php');ok('sayfa',$pg['s']==200&&$clean($pg['b'])&&strpos($pg['b'],'aria-current="page">Kazanç Defteri')!==false&&strpos($pg['b'],'id="ledgerChart"')!==false);
ok('panelde baglanti',strpos($am->req('GET','admin/index.php')['b'],'href="kazanc.php"')!==false);
$seed=file_get_contents($ROOT.'/seed_kazanc_demo.sql');$before=(int)$v('select count(*) from table_orders');$itemsBefore=(int)$v('select count(*) from table_order_items');
$run=function()use($seed,$MYSQL,$ROOT){exec('"'.$MYSQL.'" -u root --default-character-set=utf8mb4 atelier_cafe_db -e "source '.$ROOT.'/seed_kazanc_demo.sql"',$o,$rc);return $rc;};
ok('seed calisir',$run()===0&&(int)$v('select count(*) from table_orders')==$before+76&&(int)$v('select count(*) from table_order_items')==$itemsBefore+147);
ok('seed ikinci kez eklemez',$run()===0&&(int)$v('select count(*) from table_orders')==$before+76&&(int)$v('select count(*) from table_order_items')==$itemsBefore+147);
ok('seed tutarlari kalemlerle ayni',(int)$v("select count(*) from table_orders o where order_note like '[DEMO-KAZANC #%' and total_amount<>(select sum(quantity*unit_price) from table_order_items i where i.table_order_id=o.id)")==0);
ok('gelecek tarihli yok',(int)$v('select count(*) from table_orders where created_at>now()')==0);
$J=fn($q)=>$am->req('GET','admin/kazanc.php',['ajax'=>1]+$q)['j'];$r=$J([]);
ok('bugun',abs($r['summary']['today']['total']-$sum("date($pd)=curdate()"))<0.01&&$r['summary']['today']['count']>0);
ok('hafta',abs($r['summary']['week']['total']-$sum("yearweek($pd,1)=yearweek(curdate(),1)"))<0.01);
ok('ay',abs($r['summary']['month']['total']-$sum("date_format($pd,'%Y-%m')=date_format(curdate(),'%Y-%m')"))<0.01);
ok('yil',abs($r['summary']['year']['total']-$sum("year($pd)=year(curdate())"))<0.01);
$open=(float)$v("select coalesce(sum(total_amount),0) from table_orders where status<>'closed'");ok('acik tutar ayri',abs($r['summary']['open']['total']-$open)<0.01&&$r['summary']['open']['tables']==(int)$v("select count(distinct table_id) from table_orders where status<>'closed'"));
$y=$sum("date($pd)=curdate()-interval 1 day");ok('yuzde',$r['summary']['today']['change']===($y>0?(int)round(($r['summary']['today']['total']-$y)/$y*100):null));
foreach(['daily'=>16,'weekly'=>7,'monthly'=>(int)date('t'),'yearly'=>12] as $per=>$len){$x=$J(['period'=>$per]);ok("seri $per",count($x['series'])>=$len&&abs(array_sum(array_column($x['series'],'total'))-$x['selected']['total'])<0.01&&array_sum(array_column($x['series'],'count'))==$x['selected']['count'],$x);ok("liste $per",count($x['top'])<=5&&count($x['recent'])<=10&&abs(array_sum(array_column($x['categories'],'total'))-$x['selected']['total'])<0.01,$x['categories']);}
ok('gecersiz girdi bugune duser',$J(['date'=>"2026-13-40' or 1=1",'period'=>'x'])['date']==date('Y-m-d'));
ok('bos gun',$J(['date'=>'2020-01-01'])['selected']['count']==0);
$csv=$am->req('GET','admin/kazanc.php',['export'=>'csv','period'=>'yearly'])['b'];ok('csv',substr($csv,0,3)=="\xEF\xBB\xBF"&&strpos($csv,'Ürünler')!==false&&substr_count($csv,"\n")==(int)$v("select count(*) from table_orders where status='closed' and year($pd)=year(curdate())")+2,substr($csv,0,300));
$pdo->exec("delete from table_orders where order_note like '[DEMO-KAZANC #%'");ok('demo silinir',(int)$v('select count(*) from table_orders')==$before&&(int)$v('select count(*) from table_order_items')==$itemsBefore);
// Menu yenileme
$mn=(new C)->req('GET','menu.php')['b'];ok('menu tepsi yok',$clean($mn)&&mb_stripos($mn,'tepsi')===false&&strpos($mn,'<h2>Siparişiniz</h2>')!==false&&strpos($mn,'page-drift')!==false);
ok('menu cerceve',substr_count($mn,'class="mini__frame"')>=18&&substr_count($mn,'data-star=')>=18&&substr_count($mn,'data-live=')>=18);
$ik=$WEB.'/assets/images/cafe/ikon-tatli.';
ok('ikon yokken yedek',strpos($mn,'spot--custom')===false&&substr_count($mn,'class="spot"')==4);
file_put_contents($ik.'gif',base64_decode('R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw=='));$x=(new C)->req('GET','menu.php')['b'];ok('ikon gif algilanir',substr_count($x,'spot--custom')==1&&strpos($x,'ikon-tatli.gif')!==false&&strpos($x,'spot__still')!==false&&$clean($x));
rename($ik.'gif',$ik.'mp4');$x=(new C)->req('GET','menu.php')['b'];ok('ikon mp4 video',strpos($x,'<video class="spot__anim"')!==false&&$clean($x));unlink($ik.'mp4');
// yeni yuvalar, takip, ayirtma ve sihirbaz
$img=$WEB.'/assets/images/cafe/';$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
$q=new C;$q->login('zeynep@fareninevi.com');$pdo->exec("delete from reservations where status='reserved'");$pdo->exec("update cafe_tables set status='available'");
$m0=$q->req('GET','menu.php')['b'];ok('sihirbaz 3 yer tutucu',substr_count($m0,'class="wizard__mouse"')==3&&strpos($m0,'wizard__wait')===false&&$clean($m0));
$r0=$q->req('GET','rezervasyon.php',['table_id'=>1])['b'];ok('ayırtma büyük kartlar',substr_count($r0,'class="menu-card')>=18&&strpos($r0,'class="menu-filter"')!==false&&substr_count($r0,'class="mini__frame"')>=18&&strpos($r0,'res-top')!==false&&strpos($r0,'organic--hero')===false&&strpos($r0,'<h3>Siparişiniz</h3>')!==false&&strpos($r0,'pre-list')===false&&$clean($r0));
$made=['tavsiye-soru-2.gif','rezervasyon-hero.mp4','yer-animasyon.png','durum-1.png'];foreach($made as $f){if(file_exists($img.$f))die("test dosyasi zaten var: $f");file_put_contents($img.$f,$png);}
$m1=$q->req('GET','menu.php')['b'];ok('soru animasyonu algılanır',strpos($m1,'tavsiye-soru-2.gif')!==false&&substr_count($m1,'class="wizard__mouse"')==3);
$r1=$q->req('GET','rezervasyon.php',['table_id'=>1])['b'];ok('ayırtma: üstte büyük yer animasyonu, hero yok',strpos($r1,'place-art--big')!==false&&strpos($r1,'yer-animasyon.png')!==false&&strpos($r1,'rezervasyon-hero')===false&&substr_count($r1,'res-go')==2&&strpos($r1,'res-top')<strpos($r1,'confirm__menu')&&$clean($r1));
$an=new C;$al=$an->req('GET','login.php')['b'];ok('girişte hero öncelikli',strpos($al,'rezervasyon-hero.mp4')!==false&&strpos($an->req('GET','register.php')['b'],'rezervasyon-hero.mp4')!==false&&$clean($al));
ok('yeni başlık, drop-cap yok',strpos($q->req('GET','menu.php')['b'],'Menüsü')!==false&&strpos($q->req('GET','menu.php')['b'],'kâğıdı')===false&&strpos($al,'storybook-dropcap')===false&&strpos($al,'Fraunces:')!==false);
ok('Fare adları ve dipnotlar',!preg_match('/>[^<]*Barista/u',$q->req('GET','menu.php')['b'])&&strpos($q->req('GET','menu.php')['b'],'Fare\'nin Tavsiyesi')!==false&&strpos($q->req('GET','menu.php')['b'],'storybook-footnote')!==false&&strpos($an->req('GET','login.php')['b'],'storybook-footnote')!==false&&(int)$v("select count(*) from cafe_tables where description like '%Barista%'")===0);
$q->P('check_in',['table_id'=>5]);$o5=$q->P('create_table_order',['table_id'=>5,'items'=>'{"1":1}']);$tr=$q->req('GET','siparis_durum.php',['order'=>$o5['j']['order_id']??0])['b'];ok('takip metni ve aşama görseli',strpos($tr,'Siparişiniz Hazırlanıyor')!==false&&strpos($tr,'Barista Hazırlıyor')===false&&strpos($tr,'durum-1.png')!==false&&substr_count($tr,'class="has-art"')>=2&&strpos($tr,'durum-3.mp4')!==false&&$clean($tr));
foreach($made as $f)unlink($img.$f);
ok('ürün videoları',substr_count($q->req('GET','menu.php')['b'],'data-video=')>=18&&strpos($q->req('GET','menu.php')['b'],'.gif')===false);
ok('gerçek aşama animasyonları',strpos($q->req('GET','siparis_durum.php',['order'=>$o5['j']['order_id']])['b'],'durum-2.mp4')!==false);
// --- masa değiştirme ve sipariş düzenleme
$reset=function()use($pdo){$pdo->exec("update table_orders set status='closed'");$pdo->exec("update reservations set status='cancelled' where status in ('reserved','seated')");$pdo->exec("update cafe_tables set status='available'");};$reset();
$CO=fn($c,$d)=>$c->P('change_order',$d);$GI=fn($c,$id)=>$c->req('GET','api/change_order.php',['what'=>'items','order_id'=>$id]);
$tot=fn($id)=>(float)$v("select total_amount from table_orders where id=$id");$price=fn($i)=>(float)$v("select price from menu_items where id=$i");
$A=new C;$A->tok('menu.php');$oid=$A->P('create_table_order',['table_id'=>5,'customer_name'=>'Ada','items'=>'{"1":2}'])['j']['order_id'];$B2=new C;$B2->tok('menu.php');
$tl=$A->req('GET','api/change_order.php',['what'=>'tables'])['j']['tables']??[];$codes=array_column($tl,'table_code');ok('müsait masa listesi',count($tl)==16&&!in_array('P5',$codes)&&isset($tl[0]['zone'],$tl[0]['table_name'],$tl[0]['capacity']),$codes);
$r=$GI($A,$oid);ok('kalemler düzenlenebilir',$r['s']==200&&$r['j']['editable']===true&&$r['j']['lines'][0]['key']=='1'&&$r['j']['lines'][0]['qty']==2&&count($r['j']['menu'])>=18,$r['b']);
ok('başkası göremez/değiştiremez',$GI($B2,$oid)['s']==404&&$CO($B2,['action'=>'move','order_id'=>$oid,'table_id'=>8])['s']==404&&$CO($B2,['action'=>'cancel','order_id'=>$oid])['s']==404);
ok('değişiklikte csrf',$A->req('POST','api/change_order.php',['action'=>'cancel','order_id'=>$oid],false)['s']==403);
$nOrders=$v("select count(*) from table_orders");
$r=$CO($A,['action'=>'update','order_id'=>$oid,'items'=>'{"1":1,"4":2}']);ok('kalem güncelleme, yeni sipariş açılmaz',$r['s']==200&&$v("select count(*) from table_orders")==$nOrders&&$v("select count(*) from table_order_items where table_order_id=$oid")==2&&abs($tot($oid)-$price(1)-2*$price(4))<0.01,$r['b']);
ok('boş sipariş ve sınır reddi',$CO($A,['action'=>'update','order_id'=>$oid,'items'=>'{}'])['s']==422&&$CO($A,['action'=>'update','order_id'=>$oid,'items'=>'{"1":11}'])['s']==422&&$CO($A,['action'=>'update','order_id'=>$oid,'items'=>'{"99":1}'])['s']==409&&$v("select count(*) from table_order_items where table_order_id=$oid")==2);
$pdo->exec("update menu_items set price=price+10 where id=1");$CO($A,['action'=>'update','order_id'=>$oid,'items'=>'{"1":2,"4":2}']);ok('eski kalem eski fiyatla kalır',abs($tot($oid)-2*($price(1)-10)-2*$price(4))<0.01,$tot($oid));$pdo->exec("update menu_items set price=price-10 where id=1");
ok('aynı masaya taşıma reddi',$CO($A,['action'=>'move','order_id'=>$oid,'table_id'=>5])['s']==422);
$pdo->exec("update cafe_tables set status='occupied' where id=7");ok('dolu masaya taşınamaz',$CO($A,['action'=>'move','order_id'=>$oid,'table_id'=>7])['s']==409&&$v("select table_id from table_orders where id=$oid")==5);$pdo->exec("update cafe_tables set status='available' where id=7");
$r=$CO($A,['action'=>'move','order_id'=>$oid,'table_id'=>8]);ok('masa değişir',$r['s']==200&&$v("select table_id from table_orders where id=$oid")==8&&$st(5)=='available'&&$st(8)=='occupied'&&strpos($r['j']['message'],'olarak değiştirildi')!==false,$r['b']);
$pg=$A->req('GET',$r['j']['redirect'])['b'];ok('takipte onay ve düğmeler',strpos($pg,'olarak değiştirildi')!==false&&strpos($pg,'id="moveOpen"')!==false&&strpos($pg,'id="editOpen"')!==false&&strpos($pg,'order-change.js')!==false&&$clean($pg),json_encode([$r['j']['redirect'],strlen($pg),strpos($pg,'olarak de'),strpos($pg,'moveOpen'),strpos($pg,'editOpen'),strpos($pg,'order-change.js'),$clean($pg),substr($pg,0,200)]));
ok('oturum yeni masada',$A->P('create_table_order',['table_id'=>8,'customer_name'=>'Ada','items'=>'{"4":1}'])['s']==200);
$list=$a->P('admin_order_action',['action'=>'list']);$row=array_values(array_filter($list['j']['orders']??[],fn($o)=>$o['id']==$oid));ok('yönetimde yeni masa',$row&&$row[0]['table_id']==8,$list['b']);
$a->P('admin_order_action',['action'=>'status','order_id'=>$oid,'status'=>'preparing']);
$r=$GI($A,$oid);ok('hazırlanırken kilitli',$r['j']['editable']===false&&strpos($r['j']['message'],'ek ürün')!==false&&$CO($A,['action'=>'update','order_id'=>$oid,'items'=>'{"1":1}'])['s']==409&&$CO($A,['action'=>'cancel','order_id'=>$oid])['s']==409&&$v("select sum(quantity) from table_order_items where table_order_id=$oid")==4,$r['b']);
// paylaşılan masa: diğer misafirin fişi varken eski masa dolu kalır
$B2->P('check_in',['table_id'=>8,'join'=>1]);$o2=$B2->P('create_table_order',['table_id'=>8,'customer_name'=>'Bora','items'=>'{"1":1}'])['j']['order_id'];
$CO($B2,['action'=>'move','order_id'=>$o2,'table_id'=>9]);ok('paylaşılan eski masa dolu kalır',$st(8)=='occupied'&&$st(9)=='occupied'&&$v("select table_id from table_orders where id=$oid")==8);
$r=$CO($B2,['action'=>'cancel','order_id'=>$o2]);ok('iptal siler',$r['s']==200&&(int)$v("select count(*) from table_orders where id=$o2")==0&&(int)$v("select count(*) from table_order_items where table_order_id=$o2")==0,$r['b']);
$pdo->exec("update table_orders set status='closed' where id=$oid");ok('kapanan hesap değişmez',$GI($A,$oid)['s']==409&&$CO($A,['action'=>'move','order_id'=>$oid,'table_id'=>12])['s']==409);
// ön siparişli rezervasyon taşınınca birlikte gider; hediye iptalinde damga döner
$reset();$rid=$R($q,['table_id'=>10,'items'=>'{"1":1}'])['j']['reservation_id']??0;$c=$q->P('check_in',['table_id'=>10]);$po=(int)$v("select id from table_orders where reservation_id=$rid");
$r=$CO($q,['action'=>'move','order_id'=>$po,'table_id'=>8]);ok('rezervasyon birlikte taşınır',$r['s']==200&&$v("select table_id from reservations where id=$rid")==8&&$v("select table_id from table_orders where id=$po")==8&&$st(10)=='available'&&$st(8)=='occupied',$r['b']);
$uid=$v("select id from users where email='zeynep@fareninevi.com'");$pdo->exec("update users set stamps=8 where id=$uid");$go=$q->P('create_table_order',['table_id'=>8,'items'=>'{"1":1}','use_free_coffee'=>1])['j']['order_id']??0;$s1=$v("select stamps from users where id=$uid");$CO($q,['action'=>'cancel','order_id'=>$go]);ok('hediye iptalinde damga döner',$go>0&&$s1==2&&$v("select stamps from users where id=$uid")==8,"$go $s1");
// yarış: iki misafir aynı boş masaya aynı anda geçmek ister
$five=0;for($i=0;$i<10;$i++){$reset();$X=new C;$X->tok('menu.php');$Y=new C;$Y->tok('menu.php');$x=$X->P('create_table_order',['table_id'=>2,'customer_name'=>'Xa','items'=>'{"1":1}'])['j']['order_id'];$y=$Y->P('create_table_order',['table_id'=>3,'customer_name'=>'Ya','items'=>'{"1":1}'])['j']['order_id'];
 $c=$par([[$X,'change_order',['action'=>'move','order_id'=>$x,'table_id'=>15]],[$Y,'change_order',['action'=>'move','order_id'=>$y,'table_id'=>15]]]);sort($c);if($c!=[200,409]||(int)$v("select count(*) from table_orders where table_id=15 and status<>'closed'")!=1)$five++;}
ok('aynı masaya yarış: biri kazanır',$five===0,$five);
$reset();
// toplu fiyat guncelleme ve geri alma
$ad=new C;$ad->login('admin@fareninevi.com');$BP=fn($c,$d=[])=>$c->P('admin_menu_action',$d+['action'=>'bulk_price_update','mode'=>'increase','percent'=>'10']);$UN=fn($c)=>$c->P('admin_menu_action',['action'=>'bulk_price_undo']);
$prices=fn()=>$pdo->query('select id,price from menu_items order by id')->fetchAll(PDO::FETCH_KEY_PAIR);
$ledger=fn()=>json_encode($pdo->query("select (select sum(total_amount) from table_orders) a,(select sum(quantity*unit_price) from table_order_items) b,(select sum(quantity*unit_price) from reservation_orders) c,(select sum(price*0) from menu_items) d")->fetch(PDO::FETCH_ASSOC));
$p0=$prices();$l0=$ledger();
$gx=new C;$gx->tok('menu.php');ok('toplu fiyat misafire kapalı',$BP($gx)['s']==401&&$UN($gx)['s']==401);ok('toplu fiyat müşteriye kapalı',$BP($q)['s']==403&&$UN($q)['s']==403);
$nc=$ad->csrf;$ad->csrf='yanlis';ok('toplu fiyat CSRF ister',$BP($ad)['s']==403);$ad->csrf=$nc;
foreach(['oran yok'=>['percent'=>''],'oran 0'=>['percent'=>'0'],'eksi oran'=>['percent'=>'-10'],'zam 500 üstü'=>['percent'=>'500.01'],'indirim 90 üstü'=>['mode'=>'decrease','percent'=>'90.01'],'üç ondalık'=>['percent'=>'1.234'],'metin oran'=>['percent'=>'1e2'],'mod'=>['mode'=>'x'],'kategori'=>['category'=>'Yok'],'yuvarlama'=>['rounding'=>'x']] as $k=>$d)ok("toplu fiyat red: $k",$BP($ad,$d)['s']==422);
ok('redler fiyatı değiştirmez',$prices()==$p0);ok('yedek yokken geri alma red',$UN($ad)['s']==409);
$r=$BP($ad,['percent'=>'12,5']);$p1=$prices();ok('%12,5 zam tam TL',$r['s']==200&&$r['j']['updated']==count($p0)&&!array_filter(array_keys($p0),fn($i)=>(float)$p1[$i]!=floor($p0[$i]*1.125+0.5)),$r['b']);
ok('özet',$r['j']['message']=='Tüm ürünlere %12,5 zam uygulandı, '.count($p0).' ürünün fiyatı güncellendi.',$r['b']);ok('siparişler ve defter aynı',$ledger()==$l0);
ok('listede geri alma bilgisi',$ad->P('admin_menu_action',['action'=>'list'])['j']['undo']['count']==count($p0));
ok('başka oturum geri alamaz',(function()use($UN){$o=new C;$o->login('admin@fareninevi.com');return $UN($o)['s']==409;})());
$r=$UN($ad);ok('geri alma birebir',$r['s']==200&&$prices()===$p0,$r['b']);ok('ikinci geri alma red',$UN($ad)['s']==409);
$cat='Demleme & Soğuk Kahve';$in=$pdo->query('select id from menu_items where category='.$pdo->quote($cat))->fetchAll(PDO::FETCH_COLUMN);
$r=$BP($ad,['mode'=>'decrease','percent'=>'7.77','category'=>$cat,'rounding'=>'none']);$p2=$prices();ok('kategori indirimi kuruşlu',$r['s']==200&&$r['j']['updated']==count($in)&&!array_filter(array_keys($p0),fn($i)=>in_array($i,$in)?abs($p2[$i]-round($p0[$i]*0.9223,2))>0.0051:$p2[$i]!==$p0[$i]),$r['b']);$UN($ad);
$BP($ad,['percent'=>'13','rounding'=>'five']);ok('5 TL katı',!array_filter($prices(),fn($x)=>fmod((float)$x,5)!=0.0)&&$prices()!=$p0);$UN($ad);
$two=array_slice($in,0,2);$r=$BP($ad,['category'=>$cat,'ids'=>implode(',',$two)]);$p3=$prices();ok('yalnız işaretli ürünler',$r['s']==200&&$r['j']['updated']==2&&$r['j']['undo']['summary']=="$cat kategorisinden seçilen 2 ürüne %10 zam"&&!array_filter(array_keys($p0),fn($i)=>in_array($i,$two)?(float)$p3[$i]!=floor($p0[$i]*1.1+0.5):$p3[$i]!==$p0[$i]),$r['b']);$UN($ad);ok('seçili işlem geri alınır',$prices()===$p0);
$r=$BP($ad,['category'=>$cat,'ids'=>implode(',',$in)]);ok('hepsi işaretliyse kapsam özeti',$r['j']['undo']['summary']=="$cat ürünlerine %10 zam",$r['b']);$UN($ad);
ok('seçimsiz red',$BP($ad,['ids'=>''])['s']==422&&$BP($ad,['ids'=>'1 or 1=1'])['s']==422);ok('kapsam dışı ürün red',$BP($ad,['category'=>$cat,'ids'=>$in[0].',1'])['s']==409&&$BP($ad,['ids'=>'99999'])['s']==409&&$prices()===$p0);
$r=$BP($ad,['percent'=>'0.01']);ok('değişmeyen işlem red',$r['s']==422&&$prices()===$p0,$r['b']);
$pdo->exec('update menu_items set price=1.20 where id=1');$BP($ad,['mode'=>'decrease','percent'=>'90','rounding'=>'none']);ok('en az 1 TL',min(array_map('floatval',$prices()))==1.0);$UN($ad);ok('kuruşlu fiyat geri gelir',$prices()[1]=='1.20');
$pdo->exec('update menu_items set price=999999 where id=18');$pp=$prices();$r=$BP($ad);ok('üst sınır aşılırsa hiçbiri değişmez',$r['s']==422&&$prices()===$pp,$r['b']);
$pdo->exec("update menu_items set price={$p0[1]} where id=1");$pdo->exec("update menu_items set price={$p0[18]} where id=18");
$pdo->exec("create trigger tt_fiyat before update on menu_items for each row begin if new.id=9 then signal sqlstate '45000' set message_text='test'; end if; end");$r=$BP($ad);$pdo->exec('drop trigger tt_fiyat');ok('yarıda hata: tümü geri sarılır',$r['s']==500&&$prices()===$p0&&$UN($ad)['s']==409,$r['b']);
ok('zamdan sonra yeni sipariş yeni fiyattan',(function()use($BP,$UN,$ad,$v,$prices,$p0){$BP($ad,['percent'=>'20']);$c=new C;$c->tok('menu.php');$r=$c->P('create_table_order',['table_id'=>2,'customer_name'=>'Yeni','items'=>'{"1":1}']);$n=(float)$prices()[1];$UN($ad);return $r['s']==200&&$r['j']['total']==$n&&$n>$p0[1]&&(float)$v('select total_amount from table_orders where id='.(int)$r['j']['order_id'])==$n;})());
$pg=$ad->req('GET','admin/index.php')['b'];ok('panelde toplu fiyat formu',$clean($pg)&&strpos($pg,'id="bulkDialog"')!==false&&strpos($pg,'id="bulkUndoBtn"')!==false);
// fiyat gecmisi: tablo kendiliginden olusur, her degisiklik yazilir
$pdo->exec('drop table if exists fiyat_gecmisi');$FG=fn($c,$d=[])=>$c->req('GET','admin/fiyat_gecmisi.php',$d);$hc=fn($w='1=1')=>(int)$v("select count(*) from fiyat_gecmisi where $w");
$gx=new C;ok('geçmiş misafire kapalı',strpos($FG($gx)['r'],'login.php')!==false);$r=$FG($q);ok('geçmiş müşteriye kapalı',$r['s']!=200&&strpos($r['b'],'price-log')===false,$r['s']);
$BP($ad,['percent'=>'10']);ok('tablo ilk zamda oluşur, tüm ürünler yazılır',$hc()==count($p0)&&(int)$v('select count(distinct batch) from fiyat_gecmisi')==1&&$v('select admin_name from fiyat_gecmisi limit 1')==$v("select full_name from users where email='admin@fareninevi.com'"));
ok('eski ve yeni fiyat doğru',(function()use($pdo,$p0,$prices){$c=$prices();foreach($pdo->query('select * from fiyat_gecmisi')->fetchAll() as $h)if($h['old_price']!==$p0[$h['menu_item_id']]||$h['new_price']!==$c[$h['menu_item_id']])return false;return true;})());
$UN($ad);ok('geri alma da yazılır',$hc("kind='geri'")==count($p0)&&$v("select summary from fiyat_gecmisi where kind='geri' limit 1")=='Geri alındı: Tüm ürünlere %10 zam');
$h0=$hc();$BP($ad,['percent'=>'0.01']);$BP($ad,['percent'=>'x']);ok('reddedilen işlem yazılmaz',$hc()==$h0);
$it2=['name'=>'Geçmişli <b>x</b>']+$it;$M2=fn($d)=>$ad->P('admin_menu_action',$d+['action'=>'save']);$M2($it2);$hid=(int)$v("select id from menu_items where name like 'Geçmişli%'");ok('yeni ürün değişiklik sayılmaz',$hid>0&&$hc()==$h0);
$M2(['id'=>$hid,'price'=>'99,50']+$it2);ok('fiyatı aynı kalan düzenleme yazılmaz',$hc()==$h0);$M2(['id'=>$hid,'price'=>'120']+$it2);ok('tek ürün değişikliği yazılır',$hc("kind='tekil' and menu_item_id=$hid and old_price=99.50 and new_price=120")==1&&$hc()==$h0+1);
$ad->P('admin_menu_action',['action'=>'delete','id'=>$hid]);$pg=$FG($ad);ok('geçmiş sayfası ve kaçış',$pg['s']==200&&$clean($pg['b'])&&substr_count($pg['b'],'price-log__item')==3&&strpos($pg['b'],'Geçmişli &lt;b&gt;x&lt;/b&gt;')!==false&&strpos($pg['b'],'<b>x</b>')===false&&strpos($pg['b'],'+%20,6')!==false,$pg['s']);
ok('ürün ve tür süzgeci',substr_count($FG($ad,['urun'=>$hid])['b'],'price-log__item')==1&&substr_count($FG($ad,['tur'=>'geri'])['b'],'price-log__item')==1&&substr_count($FG($ad,['urun'=>1,'tur'=>'tekil'])['b'],'price-log__item')==0);
$b=$FG($ad,['urun'=>'1 or 1=1','tur'=>"x'",'sayfa'=>'-5']);ok('bozuk süzgeç',$b['s']==200&&$clean($b['b']));$b=$FG($ad,['urun'=>['a'],'sayfa'=>['b']]);ok('dizi süzgeç',$b['s']==200&&$clean($b['b']));
$pdo->exec("create trigger tt_fiyat before update on menu_items for each row begin if new.id=9 then signal sqlstate '45000' set message_text='test'; end if; end");$h1=$hc();$BP($ad);$pdo->exec('drop trigger tt_fiyat');ok('geri sarılan işlem geçmişe yazılmaz',$hc()==$h1);
for($i=0;$i<20;$i++)$pdo->exec("insert into fiyat_gecmisi(batch,menu_item_id,item_name,old_price,new_price,kind) values('t$i',1,'A',10,11,'tekil')");$b1=$FG($ad)['b'];$b2=$FG($ad,['sayfa'=>2])['b'];ok('sayfalama',substr_count($b1,'price-log__item')==20&&strpos($b1,'Daha eski')!==false&&substr_count($b2,'price-log__item')==3&&strpos($b2,'Daha yeni')!==false&&strpos($b2,'Daha eski')===false);
ok('panelde ve defterde bağlantı',strpos($ad->req('GET','admin/index.php')['b'],'href="fiyat_gecmisi.php"')!==false&&strpos($ad->req('GET','admin/kazanc.php')['b'],'href="fiyat_gecmisi.php"')!==false);ok('fiyatlar başa döndü',$prices()===$p0);
$pdo->exec('drop table if exists fiyat_gecmisi');
// dun verilen siparis bugun kapaninca bugunun kazancina yazilir
$reset();$KZ=fn($d=[])=>$ad->req('GET','admin/kazanc.php',['ajax'=>1]+$d)['j'];$LS=fn()=>$ad->P('admin_order_action',['action'=>'list'])['j'];$yd=date('Y-m-d',strtotime('-1 day'));
$c=new C;$c->tok('menu.php');$o1=$c->P('create_table_order',['table_id'=>2,'customer_name'=>'Dün','items'=>'{"1":2}'])['j'];$pdo->exec("update table_orders set created_at=now()-interval 1 day,bill_requested_at=now()-interval 1 day where id={$o1['order_id']}");
$k0=$KZ();$y0=$KZ(['date'=>$yd]);$l0=$LS();$r=$ad->P('admin_order_action',['action'=>'close','table_id'=>2,'force'=>1]);$k1=$KZ();$y1=$KZ(['date'=>$yd]);$l1=$LS();
ok('dünkü sipariş bugün kapanınca bugüne yazılır',$r['s']==200&&$o1['total']>0&&abs($k1['summary']['today']['total']-$k0['summary']['today']['total']-$o1['total'])<0.01&&$k1['summary']['today']['count']==$k0['summary']['today']['count']+1,$r['b']);
ok('dünün kazancı değişmez',$y1['selected']==$y0['selected']);ok('paneldeki bugün tutarı da artar',abs($l1['sales_today']-$l0['sales_today']-$o1['total'])<0.01&&$l1['closed_today']==$l0['closed_today']+1);
ok('grafik, ürün ve döküm aynı tutarı gösterir',abs(array_sum(array_column($k1['series'],'total'))-$k1['selected']['total'])<0.01&&abs(array_sum(array_column($k1['categories'],'total'))-$k1['selected']['total'])<0.01&&$k1['recent'][0]['id']==$o1['order_id']&&$k1['recent'][0]['date']==date('d.m.Y'));
ok('sipariş saati korunur',$v("select date(created_at) from table_orders where id={$o1['order_id']}")==$yd);
$pdo->exec("update table_orders set bill_requested_at=null where id={$o1['order_id']}");ok('eski kapanmış fiş sipariş gününde kalır',abs($KZ(['date'=>$yd])['selected']['total']-$y0['selected']['total']-$o1['total'])<0.01);
$reset();
echo "$n test, $bad hata".PHP_EOL;
exit($bad ? 1 : 0);
