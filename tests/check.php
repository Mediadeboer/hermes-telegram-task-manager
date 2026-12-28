<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/src/auth.php';
function check(bool $ok, string $test): void {
    if (!$ok) throw new RuntimeException($test);
    echo "PASS $test\n";
}
$pair=sodium_crypto_sign_keypair();
$public=sodium_crypto_sign_publickey($pair);
$sign=static function(int $date) use ($pair): string {
    $user=json_encode(['id'=>73]);
    $msg="42:WebAppData\nauth_date=$date\nuser=$user";
    $sig=sodium_crypto_sign_detached($msg,sodium_crypto_sign_secretkey($pair));
    return http_build_query(['user'=>$user,'auth_date'=>$date,'signature'=>sodium_bin2base64($sig,SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING)]);
};
$raw=$sign(time());
check(authorized($raw,'42','73',$public),'valid signed data');
check(!authorized($raw,'42','74',$public),'wrong owner');
check(!authorized($raw,'43','73',$public),'wrong bot');
check(!authorized($raw,'42','73',hex2bin(TELEGRAM_PUBLIC)),'untrusted signer');
check(!authorized($sign(time()-650),'42','73',$public),'expired');
check(!authorized($raw.'&user=73','42','73',$public),'duplicate field');
// Use a new private directory. Never open the installed database.
$dir=sys_get_temp_dir().'/tasks-'.bin2hex(random_bytes(12));
mkdir($dir,0700);
mkdir($dir.'/data',0700);
mkdir($dir.'/src',0700);
copy(dirname(__DIR__).'/src/tasks.php',$dir.'/src/tasks.php');
require $dir.'/src/tasks.php';
function callTask(array $req): array {return taskList(json_encode($req,JSON_THROW_ON_ERROR));}
$add=['op'=>'add','title'=>'Check installation','project'=>'Release','due'=>'','state'=>'open','priority'=>1,'request'=>bin2hex(random_bytes(16))];
$rows=callTask($add);
check(count($rows)===1 && callTask($add)===$rows,'idempotent add');
$edit=['op'=>'save','state'=>'done']+$rows[0];
check(callTask($edit)[0]['version']===2,'version increment');
try { callTask($edit); check(false,'stale update'); } catch (DomainException $e) {check(true,'conflict');}
try { callTask(['due'=>'2027-02-29']+$edit); check(false,'invalid date'); } catch (InvalidArgumentException $e) {check(true,'invalid date');}
check(callTask(['op'=>'list'])[0]['state']==='done','read after conflict');
