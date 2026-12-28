<?php
declare(strict_types=1);
// Private module outside public_html. The web entry point authenticates the owner first.
function taskList(string $input): array {
    if (strlen($input)>8192) throw new InvalidArgumentException();
    $req=json_decode($input,true,8,JSON_THROW_ON_ERROR);
    $op=$req['op']??null;
    if(!in_array($op,['list','add','save'],true)) throw new InvalidArgumentException();
    umask(0077);
    if(!is_dir(dirname(__DIR__).'/data')) throw new RuntimeException();
    $db=new PDO('sqlite:'.dirname(__DIR__).'/data/tasks.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec('PRAGMA synchronous=FULL');
    $db->exec('CREATE TABLE IF NOT EXISTS tasks(id INTEGER PRIMARY KEY, title TEXT NOT NULL, project TEXT NOT NULL, due TEXT NOT NULL, priority INTEGER NOT NULL, state TEXT NOT NULL, version INTEGER NOT NULL DEFAULT 1, request TEXT UNIQUE NOT NULL)');
    $db->beginTransaction();
    if ($op!=='list') {
        $str=static function($field,$len)use($req){
            $v=$req[$field]??null;
            if(!is_string($v)||preg_match_all('/./us',$v)>$len||preg_match('/[[:cntrl:]]/u',$v))throw new InvalidArgumentException();
            return trim($v);
        };
        $title=$str('title',240); $project=$str('project',64); $due=$str('due',10);
        $priority=$req['priority']??null; $state=$req['state']??null;
        if(!preg_match('/\S/u',$title)||!in_array($priority,[0,1],true)||!in_array($state,['open','waiting','done','archive'],true))throw new InvalidArgumentException();
        if($due!=='' && (!preg_match('/^([1-9]\d{3})-(\d{2})-(\d{2})$/D',$due,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1])))throw new InvalidArgumentException();
        $args=[$title,$project,$due,$priority,$state];
        if($op==='add') {
            $key=$str('request',64);
            if(!preg_match('/^[a-zA-Z0-9-]{16,64}$/D',$key))throw new InvalidArgumentException();
            $q=$db->prepare('INSERT INTO tasks(title,project,due,priority,state,request) VALUES(?,?,?,?,?,?) ON CONFLICT(request) DO NOTHING');
            $q->execute([...$args,$key]);
            $duplicate=!$q->rowCount();
            if($duplicate){
                $q=$db->prepare('SELECT title,project,due,priority,state FROM tasks WHERE request=?'); $q->execute([$key]);
                if($q->fetch(PDO::FETCH_NUM)!==$args)throw new DomainException();
            }
        } else {
            foreach(['id','version'] as $f)if(!is_int($req[$f]??null)||$req[$f]<1)throw new InvalidArgumentException();
            $q=$db->prepare('UPDATE tasks SET title=?,project=?,due=?,priority=?,state=?,version=version+1 WHERE id=? AND version=?');
            $q->execute([...$args,$req['id'],$req['version']]);
            if(!$q->rowCount())throw new DomainException();
        }
    }
    $rows=$db->query("SELECT id,title,project,due,priority,state,version FROM tasks ORDER BY priority DESC,due='',due,id DESC")->fetchAll();
    $db->commit();
    return $rows;
}
if(PHP_SAPI==='cli' && realpath($_SERVER['SCRIPT_FILENAME'])===__FILE__){
    try{
        $result=taskList(stream_get_contents(STDIN,8193));
        $id=$argv[1]??'';
        if($id!=='')$result=array_values(array_filter($result,fn($row)=>(string)$row['id']===$id));
        echo json_encode($result,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),PHP_EOL;
    } catch(Throwable $e){fwrite(STDERR,$e instanceof DomainException?"Conflict\n":"Request failed\n");exit(1);}
    exit;
}