<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
require dirname(__DIR__).'/src/auth.php';
require dirname(__DIR__).'/src/tasks.php';
function fail(int $code): never {
    http_response_code($code);
    exit('{}');
}
if ($_SERVER['REQUEST_METHOD']!=='POST') fail(405);
if (strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json') fail(415);
try {
    $raw=file_get_contents('php://input',false,null,0,24577);
    if (strlen($raw)>24576) fail(413);
    $input=json_decode($raw,true,10,JSON_THROW_ON_ERROR);
    if (!is_string($input['auth']??null) || !authorized($input['auth'],(string)getenv('TASK_BOT_ID'),(string)getenv('TASK_OWNER_ID'),hex2bin(TELEGRAM_PUBLIC))) fail(403);
    echo json_encode(taskList(json_encode($input['data']??null,JSON_THROW_ON_ERROR)),JSON_THROW_ON_ERROR);
} catch (DomainException $e) { fail(409); }
catch (InvalidArgumentException|JsonException $e) { fail(422); }
catch (Throwable $e) { fail(503); }
