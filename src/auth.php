<?php
declare(strict_types=1);
// Telegram production verification key. No bot token is required.
const TELEGRAM_PUBLIC = 'e7bf03a2fa4602af4580703d88dda5bb59f32ed8b02a56c187fe7d34caed242d';

function authorized(string $raw, string $bot, string $owner, string $public): bool {
    if (!preg_match('/^[1-9][0-9]{0,18}$/D', $bot) || !preg_match('/^[1-9][0-9]{0,18}$/D', $owner)) return false;
    if (!$raw || strlen($raw)>8192) return false;
    $fields=[];
    foreach (explode('&',$raw) as $pair) {
        $parts=explode('=',$pair,2);
        if (count($parts)!==2) return false;
        [$name,$value]=array_map('urldecode',$parts);
        if (!preg_match('/^[a-zA-Z0-9_]+$/D',$name) || isset($fields[$name]) || preg_match('/[\r\n]/',$value)) return false;
        $fields[$name]=$value;
    }
    $date=$fields['auth_date']??'';
    if (!preg_match('/^[0-9]{10}$/D',$date) || time()-(int)$date>600 || (int)$date>time()+30) return false;
    $sig=base64_decode(strtr($fields['signature']??'','-_','+/'),true);
    if ($sig===false || strlen($sig)!==SODIUM_CRYPTO_SIGN_BYTES) return false;
    unset($fields['signature'],$fields['hash']);
    ksort($fields,SORT_STRING);
    $lines=[$bot.':WebAppData'];
    foreach ($fields as $key=>$value) $lines[]=$key.'='.$value;
    if (!sodium_crypto_sign_verify_detached($sig,implode("\n",$lines),$public)) return false;
    $user=json_decode($fields['user']??'',true,8);
    return is_int($user['id']??null) && (string)$user['id']===$owner;
}
