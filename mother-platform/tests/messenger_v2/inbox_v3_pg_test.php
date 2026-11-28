<?php
// Command 1040: PostgreSQL 16 staging test (real concurrent connections, sample data). Mirrors the exact SQL of ChatOwner::swap/guard, ChatController::threads ordering and the follow-up clearing.
// Run:  php inbox_v3_pg_test.php   (needs a Postgres on PGHOST/PGPORT; the test creates and drops its own database "inbox_v3_test")
$H=getenv('PGHOST')?:'/tmp/pgst'; $P=getenv('PGPORT')?:'5544';
function pdo($db){global $H,$P; $p=new PDO("pgsql:host=$H;port=$P;dbname=$db",'postgres',''); $p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION); return $p;}
if (($argv[1]??'')==='claim') { // worker: wait for the start time, then try to take thread $argv[2] as user $argv[3] exactly like ChatOwner::swap
  $p=pdo('inbox_v3_test'); while(microtime(true)<(float)$argv[4]) usleep(100);
  $n=$p->prepare("update chat_threads set assigned_to=?, assigned_at=now(), assign_ver=assign_ver+1 where id=? and assigned_to is null and (send_lock_until is null or send_lock_until < now())")->execute([$argv[3],$argv[2]]);
  $st=$p->prepare("update chat_threads set assigned_to=assigned_to where id=? and assigned_to=?"); $st->execute([$argv[2],$argv[3]]);
  echo $st->rowCount()?'WON':'LOST'; exit; }
$f=0;$n=0;$ck=function($ok,$l) use(&$f,&$n){$n++; echo ($ok?'PASS ':'FAIL ').$l."\n"; if(!$ok)$f++;};
$a=pdo('postgres'); $a->exec("drop database if exists inbox_v3_test"); $a->exec("create database inbox_v3_test"); $p=pdo('inbox_v3_test');
$p->exec("create table chat_threads(id serial primary key,name text,status text default 'open',awaiting_reply boolean default false,awaiting_since timestamp,last_customer_message_at timestamp,last_at timestamp,last_dir text,unread int default 0,assigned_to int,assigned_at timestamp,assign_ver int default 0,needs_human boolean,handoff_at timestamp,ai_paused boolean default false,intent text,follow_up_at timestamp,follow_up_note text,follow_up_set_at timestamp,send_lock_until timestamp,send_lock_tok text,reopened_at timestamp)");
$p->exec("create table chat_follow_events(id serial primary key,thread_id int,event text,due_at timestamp,reason text,note text,user_id int,user_name text,created_at timestamp default now())");
$ins=$p->prepare("insert into chat_threads(name,status,awaiting_reply,awaiting_since,last_customer_message_at,last_at,last_dir) values(?,?,?,?,?,?,?)");
$m=fn($x)=>date('Y-m-d H:i:s',time()-$x*60);
// sample: A old unanswered(120m), B unanswered (30m), C unanswered (5m), D waiting for customer, E closed
foreach([['A old','open','t',$m(120),$m(120),$m(120),'in'],['B mid','open','t',$m(30),$m(30),$m(30),'in'],['C new','new','t',$m(5),$m(5),$m(5),'in'],['D wait','waiting','f',null,$m(200),$m(10),'out'],['E done','resolved','f',null,$m(400),$m(300),'out']] as $r) $ins->execute($r);
$ORD="order by case when status <> 'resolved' and awaiting_reply then 1 when status <> 'resolved' and (status='waiting' or coalesce(needs_human,false)) then 2 when status <> 'resolved' then 3 else 4 end, coalesce(last_customer_message_at,last_at) desc, id desc";
$SLA="order by case when status <> 'resolved' and awaiting_reply then 1 when status <> 'resolved' and (status='waiting' or coalesce(needs_human,false)) then 2 when status <> 'resolved' then 3 else 4 end, case when status <> 'resolved' and awaiting_reply then coalesce(awaiting_since,last_customer_message_at,last_at) end asc nulls last, id desc";
$names=fn($o)=>implode(',',array_map(fn($r)=>$r['name'][0],$p->query("select name from chat_threads $o")->fetchAll(PDO::FETCH_ASSOC)));
$ck($names($ORD)==='C,B,A,D,E','Inbox: newest customer message first (C,B,A), then waiting-for-customer, then closed: '.$names($ORD));
$ck($names($SLA)==='A,B,C,D,E','SLA list: longest waiting first (A,B,C): '.$names($SLA));
// reading / status change / bot message must not reorder
$p->exec("update chat_threads set unread=0 where id=1"); $p->exec("update chat_threads set status='open' where id=3"); $p->exec("update chat_threads set last_at=now(), last_dir='out' where id=1"); // bot reply moves last_at only
$ck($names($ORD)==='C,B,A,D,E','Reading, status change and a bot message do not reorder: '.$names($ORD));
// new customer message on the old chat lifts it
$p->exec("update chat_threads set last_customer_message_at=now(), last_at=now(), awaiting_reply=true, awaiting_since=coalesce(awaiting_since,now()), last_dir='in' where id=1");
$ck($names($ORD)==='A,C,B,D,E','New customer message on the old chat A lifts it to the top: '.$names($ORD));
$ck($names($SLA)==='A,B,C,D,E','SLA keeps A first (its wait started earlier, the new message did not reset it)');
// race: two agents press Receive at the same moment, 60 rounds, each round two OS processes
$wins=['both'=>0,'none'=>0,'one'=>0];
for($i=0;$i<60;$i++){ $p->exec("insert into chat_threads(name,status,awaiting_reply,last_customer_message_at,last_at) values('R$i','new',true,now(),now())"); $id=(int)$p->query("select max(id) from chat_threads")->fetchColumn(); $t=microtime(true)+0.35; $pr=[];
  foreach([101,202] as $u){ $pr[$u]=proc_open([PHP_BINARY,__FILE__,'claim',$id,$u,$t],[1=>['pipe','w'],2=>['pipe','w']],$pp[$u]); }
  $out=[]; foreach($pr as $u=>$h){ $out[$u]=stream_get_contents($pp[$u][1]); proc_close($h); }
  $w=array_count_values($out)['WON']??0; $wins[$w==1?'one':($w==2?'both':'none')]++; $own=$p->query("select assigned_to from chat_threads where id=$id")->fetchColumn();
  if($w!=1||!in_array($own,[101,202])) echo "round $i: ".json_encode($out)." owner=$own\n"; }
$ck($wins['one']===60,'Two agents press Receive together (60 rounds, 2 real connections): exactly one owner each time '.json_encode($wins));
// AI guard: needs_human/handoff must stop an AI send lock; a person-owned chat too
$p->exec("insert into chat_threads(name,status,awaiting_reply,needs_human,last_customer_message_at,last_at) values('H','open',true,true,now(),now())"); $h=(int)$p->query("select max(id) from chat_threads")->fetchColumn();
$g=fn($id)=>$p->exec("update chat_threads set send_lock_until=now()+interval '30 seconds', send_lock_tok='x' where id=$id and (send_lock_until is null or send_lock_until<now()) and assigned_to is null and (needs_human is null or needs_human=false) and handoff_at is null");
$ck($g($h)===0,'AI send lock refused for a chat in the human queue (needs_human)');
$p->exec("update chat_threads set needs_human=false where id=$h"); $p->exec("update chat_threads set assigned_to=7 where id=$h"); $ck($g($h)===0,'AI send lock refused once a person owns it');
$p->exec("update chat_threads set assigned_to=null, send_lock_until=null where id=$h"); $ck($g($h)===1,'AI send lock allowed on a normal unassigned chat (no regression)');
// message already queued before hand-off: re-check right before sending
$p->exec("insert into chat_threads(name,status,awaiting_reply,last_customer_message_at,last_at) values('Q','open',true,now(),now())"); $q=(int)$p->query("select max(id) from chat_threads")->fetchColumn();
$p->exec("update chat_threads set handoff_at=now(), needs_human=true where id=$q"); // hand-off lands after the AI queued its reply
$ck($g($q)===0,'A reply queued before the hand-off is refused at the moment of sending');
// follow-up: customer writes right before the due time -> the follow-up is cancelled and logged, nothing is sent
$p->exec("insert into chat_threads(name,status,awaiting_reply,follow_up_at,follow_up_note,follow_up_set_at,last_customer_message_at,last_at) values('F','waiting',false,now()+interval '1 minute','stock check',now()-interval '1 hour',now()-interval '1 hour',now()-interval '1 hour')"); $fu=(int)$p->query("select max(id) from chat_threads")->fetchColumn();
$p->beginTransaction(); $t=$p->query("select follow_up_at,follow_up_note from chat_threads where id=$fu")->fetch(PDO::FETCH_ASSOC);
$p->prepare("insert into chat_follow_events(thread_id,event,due_at,reason,note) values(?,?,?,?,?)")->execute([$fu,'cancelled',$t['follow_up_at'],'Customer wrote again',$t['follow_up_note']]);
$p->exec("update chat_threads set follow_up_at=null,follow_up_note=null,follow_up_set_at=null,awaiting_reply=true,status='open',last_customer_message_at=now(),last_at=now(),last_dir='in' where id=$fu"); $p->commit();
$due=$p->query("select count(*) from chat_threads where id=$fu and follow_up_at is not null and follow_up_at<=now()+interval '2 minutes'")->fetchColumn();
$ck((int)$due===0,'Customer replied just before the follow-up time: follow-up gone, nothing due'); $e=$p->query("select event,reason,note from chat_follow_events where thread_id=$fu")->fetch(PDO::FETCH_ASSOC);
$ck($e&&$e['event']==='cancelled'&&$e['reason']==='Customer wrote again'&&$e['note']==='stock check','History keeps planned time, result and the reason: '.json_encode($e));
// reopened: closed chat gets a new customer message
$p->exec("update chat_threads set reopened_at=now(), status='open', awaiting_reply=true, last_customer_message_at=now() where id=5"); $ck((int)$p->query("select count(*) from chat_threads where reopened_at is not null and status<>'resolved'")->fetchColumn()===1,'Reopened filter finds the closed chat that the customer wrote to again');
// filters
$ck((int)$p->query("select count(*) from chat_threads where status='waiting' and (awaiting_reply is null or awaiting_reply=false)")->fetchColumn()===1,'Waiting for Customer filter count');
$p->exec("update chat_threads set awaiting_since=now()-interval '40 minutes' where id=2"); $ck((int)$p->query("select count(*) from chat_threads where status<>'resolved' and awaiting_reply and coalesce(awaiting_since,last_customer_message_at)<=now()-interval '15 minutes'")->fetchColumn()>=1,'Overdue filter finds a chat waiting past the 15 minute limit');
$a->exec("select pg_terminate_backend(pid) from pg_stat_activity where datname='inbox_v3_test'"); unset($p); $a->exec("drop database inbox_v3_test");
echo $f?"FAILS $f of $n\n":"ALL $n OK\n"; exit($f?1:0);
