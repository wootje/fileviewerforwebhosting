<?php
declare(strict_types=1);
// FileViewer 2.0.3 – read-only public file browser.
// Optional: point this to a dedicated directory outside the web root.
const FV_ROOT = __DIR__;
const FV_VERSION = '2.0.3';
const FV_RESERVED = ['index.php','data.php','stats.php','count_file.txt','ip.txt','logo.png','icons','fv-assets','readme-fileviewer.txt','cgi-bin','phpinfo.php','documentation.txt','icon.php','graph.js','chart.js','filter.php','thumbs.db','desktop.ini','web.config','composer.json','composer.lock','package.json','package-lock.json','id_rsa','id_ed25519','passwd','shadow','credentials','secrets'];
const FV_BLOCKED = ['php','php3','php4','php5','php7','php8','phtml','phar','phps','cgi','fcgi','pl','asp','aspx','jsp','shtml','htaccess','htpasswd','env','ini','conf','cfg','config','yaml','yml','toml','cnf','properties','key','pem','p12','pfx','jks','keystore','kdbx','ovpn','sqlite','sqlite3','db','db3','sql','log','bak','bkp','backup','old','orig','swp','inc','psd1'];
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; media-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
function esc(string $s): string {return htmlspecialchars($s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');}
// Host is display-only, never used for links, redirects or filesystem paths.
function browserTitle(): string {
    foreach (['HTTP_HOST', 'SERVER_NAME'] as $key) {
        $host = $_SERVER[$key] ?? '';
        if (!is_string($host) || strlen($host) > 260) continue;
        if (preg_match('/^\[([0-9a-f:.]+)\](?::[0-9]{1,5})?$/iD', $host, $m)
            && filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) return '['.strtolower($m[1]).']';
        $host = strtolower(rtrim(preg_replace('/:[0-9]{1,5}$/D', '', $host), '.'));
        if ($host !== '' && strlen($host) <= 253 && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) return $host;
    }
    return 'FileViewer';
}
// Consistent local line icons; no external resources or user-controlled markup.
function actionIcon(string $type): string {
    $paths = [
        'folder' => '<path d="M3 19V5a2 2 0 0 1 2-2h4l3 3h7a2 2 0 0 1 2 2v2M3 19l3-9h16l-3 9Z"/>',
        'view' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'link' => '<path d="M10 13.5a4 4 0 0 0 5.7.2l4-4a4 4 0 0 0-5.7-5.7l-2.2 2.2M14 10.5a4 4 0 0 0-5.7-.2l-4 4a4 4 0 0 0 5.7 5.7l2.2-2.2"/>',
        'download' => '<path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'error' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6m0 4h.01"/>',
    ];
    return '<svg class="action-icon icon-'.$type.'" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$paths[$type].'</svg>';
}
function fail(int $code, string $msg): never {http_response_code($code); header('Content-Type: text/plain; charset=UTF-8'); exit($msg);}
function param(string $key,string $default=''): string {if (!isset($_GET[$key])) return $default; if (!is_string($_GET[$key])) fail(400,'Invalid parameter.'); return $_GET[$key];}
function url(array $params=[]): string {return 'index.php'.($params ? '?'.http_build_query($params,'','&',PHP_QUERY_RFC3986) : '');}
function extension(string $name): string {
    $low=strtolower($name);
    foreach (['tar.gz','tar.bz2','tar.xz','tar.zst'] as $compound) if (str_ends_with($low,'.'.$compound)) return $compound;
    return strtolower(pathinfo($name, PATHINFO_EXTENSION));
}
function visible(string $name): bool {
    if ($name==='' || $name[0]==='.' || str_contains($name,'\\') || preg_match('/[\x00-\x1f\x7f]/',$name) || !preg_match('//u',$name)) return false;
    $low=strtolower($name);
    if (in_array($low,FV_RESERVED,true)) return false;
    if (preg_match('/(?:^|[._-])(secret[s]?|credential[s]?|password[s]?|private[-_]?key|id_rsa|id_ed25519)(?:[._-]|$)/i',$name)) return false;
    // Also reject dangerous double extensions and PHP handler variants.
    foreach (explode('.', $low) as $part) if (in_array($part,FV_BLOCKED,true) || preg_match('/^php\d*$/D',$part)) return false;
    return !str_ends_with($name,'~');
}
function resolve(string $relative, string $root): string {
    if (strlen($relative)>4096) fail(400,'Path too long.');
    $path=$root;
    if ($relative==='') return $path;
    foreach (explode('/',$relative) as $part) {
        if (!visible($part)) fail(404,'Not found.');
        $path.=DIRECTORY_SEPARATOR.$part;
        if (is_link($path)) fail(404,'Not found.');
    }
    $real=realpath($path);
    if ($real===false || !str_starts_with($real,$root.DIRECTORY_SEPARATOR)) fail(404,'Not found.');
    return $real;
}
function bytes(int $n): string {$v=(float)$n;foreach(['B','KiB','MiB','GiB','TiB','PiB'] as $unit){if($v<1024||$unit==='PiB')return ($unit==='B'?(string)$n:number_format($v,1,'.',',')).' '.$unit;$v/=1024;}return (string)$n;}
function countVisit(bool $increment): ?int {
    $path=__DIR__.'/count_file.txt';
    if (is_link($path)) return null;
    $fp=@fopen($path,'c+'); if (!$fp) return null;
    if (!flock($fp,$increment?LOCK_EX:LOCK_SH)) {fclose($fp);return null;}
    $raw=trim((string)fread($fp,64)); $n=ctype_digit($raw)?max(0,(int)$raw):0;
    if ($increment && $n<PHP_INT_MAX) {++$n; rewind($fp); if(!ftruncate($fp,0)||fwrite($fp,(string)$n)===false||!fflush($fp)) $n=null;}
    flock($fp,LOCK_UN); fclose($fp); return $n;
}
function serve(string $path, bool $preview): never {
    if (!is_file($path)||!is_readable($path)) fail(404,'Not found.');
    $name=basename($path); $ext=extension($name);
    $safe=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp','avif'=>'image/avif','mp4'=>'video/mp4','m4v'=>'video/mp4','webm'=>'video/webm','ogv'=>'video/ogg','mp3'=>'audio/mpeg','wav'=>'audio/wav','ogg'=>'audio/ogg','oga'=>'audio/ogg','opus'=>'audio/ogg','flac'=>'audio/flac','m4a'=>'audio/mp4','aac'=>'audio/aac'];
    $mime='application/octet-stream'; $inline=false;
    if ($preview && isset($safe[$ext]) && function_exists('finfo_open')) {
        $detected=(new finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($detected===$safe[$ext] || ($ext==='wav' && $detected==='audio/x-wav') || (in_array($ext,['ogg','oga','opus','ogv'],true)&&$detected==='application/ogg') || ($ext==='m4a'&&in_array($detected,['audio/x-m4a','video/mp4'],true))) {$mime=$safe[$ext];$inline=true;}
    }
    $fp=@fopen($path,'rb'); if(!$fp) fail(404,'Not found.');
    $st=fstat($fp); if(!$st || ($st['mode'] & 0170000)!==0100000){fclose($fp);fail(404,'Not found.');}
    $size=$st['size']; $start=0; $end=$size-1;
    $range=isset($_SERVER['HTTP_IF_RANGE'])?'':($_SERVER['HTTP_RANGE']??'');
    if ($range!=='' && ($_SERVER['REQUEST_METHOD']??'GET')==='GET') {
        if ($size===0 || !preg_match('/^bytes=(\d{0,19})-(\d{0,19})$/D',$range,$m) || ($m[1]===''&&$m[2]==='')) {fclose($fp);header('Content-Range: bytes */'.$size);fail(416,'Invalid range.');}
        if($m[1]==='') {$start=max(0,$size-(int)$m[2]);} else {$start=(int)$m[1]; if($m[2]!=='')$end=min($end,(int)$m[2]);}
        if($start>$end||$start>=$size||fseek($fp,$start)!==0){fclose($fp);header('Content-Range: bytes */'.$size);fail(416,'Invalid range.');}
        http_response_code(206);header("Content-Range: bytes $start-$end/$size");
    }
    $fallback=preg_replace('/[^a-zA-Z0-9._-]/','_',$name) ?: 'download';
    header("Content-Security-Policy: default-src 'none'; sandbox; frame-ancestors 'none'");
    header('Content-Type: '.$mime);
    header('Content-Disposition: '.($inline?'inline':'attachment').'; filename="'.$fallback.'"; filename*=UTF-8\'\''.rawurlencode($name));
    header('Accept-Ranges: bytes'); header('Content-Length: '.max(0,$end-$start+1));
    if (($_SERVER['REQUEST_METHOD']??'GET')==='HEAD') {fclose($fp);exit;}
    @ini_set('zlib.output_compression','0'); while(ob_get_level()>0){if(!@ob_end_clean())break;}
    $remaining=$end-$start+1;
    while($remaining>0 && !connection_aborted()){ $chunk=fread($fp,min(262144,$remaining)); if($chunk===false||$chunk==='')break; echo $chunk; $remaining-=strlen($chunk); }
    fclose($fp);exit;
}
$method=$_SERVER['REQUEST_METHOD']??'GET'; if(!in_array($method,['GET','HEAD'],true)){header('Allow: GET, HEAD');fail(405,'Method not allowed.');}
$root=realpath(FV_ROOT); if($root===false||$root===DIRECTORY_SEPARATOR)fail(500,'Invalid root configuration.');
if(isset($_GET['download'])||isset($_GET['view'])){ $preview=!isset($_GET['download']);serve(resolve(param($preview?'view':'download'),$root),$preview); }
$types=require __DIR__.'/fv-assets/types.php'; $extMap=[];
foreach($types as $group=>$info)foreach(explode(' ',$info[2]) as $ext)$extMap[$ext]=$group;
$dir=param('dir');$path=resolve($dir,$root); if(!is_dir($path)||!is_readable($path))fail(404,'Folder not found.');
$q=trim(param('q')); if(strlen($q)>240||!preg_match('//u',$q))fail(400,'Invalid search.');
$sort=param('sort','name'); if(!in_array($sort,['name','type','size','date'],true))$sort='name';
$order=param('order','asc');if($order!=='desc')$order='asc';
$limit=(int)param('limit','100');if(!in_array($limit,[50,100,200],true))$limit=100;
$page=max(1,(int)param('page','1'));$filter=param('type');if($filter!==''&&$filter!=='folder'&&$filter!=='file'&&!isset($types[$filter]))$filter='';
$rows=[];$folders=0;$files=0;
try {
    $it=new FilesystemIterator($path,FilesystemIterator::SKIP_DOTS);
    foreach($it as $entry){$name=$entry->getFilename();if(!visible($name)||$entry->isLink())continue;
        $folder=$entry->isDir();if(!$folder&&!$entry->isFile())continue;
        $ext=$folder?'':extension($name);$group=$folder?'folder':($extMap[$ext]??'file');
        $folder?++$folders:++$files;
        if($q!==''&&stripos($name,$q)===false)continue;
        if($filter!==''&&$group!==$filter&& !($filter==='file'&&!$folder))continue;
        $rows[]=['name'=>$name,'folder'=>$folder,'ext'=>$ext,'group'=>$group,'size'=>$sort==='size'&&!$folder?$entry->getSize():null,'date'=>$sort==='date'?$entry->getMTime():null];
    }
} catch(RuntimeException $e){fail(500,'Folder could not be read.');}
usort($rows,static function($a,$b)use($sort,$order){if($a['folder']!==$b['folder'])return $a['folder']?-1:1;$v=match($sort){'size'=>($a['size']??0)<=>($b['size']??0),'date'=>($a['date']??0)<=>($b['date']??0),'type'=>strnatcasecmp($a['ext'],$b['ext']),default=>strnatcasecmp($a['name'],$b['name'])};if(!$v)$v=strnatcasecmp($a['name'],$b['name'])?:strcmp($a['name'],$b['name']);return $order==='desc'?-$v:$v;});
$total=count($rows);$pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);$shown=array_slice($rows,($page-1)*$limit,$limit);unset($rows);
$state=['dir'=>$dir,'q'=>$q,'type'=>$filter,'sort'=>$sort,'order'=>$order,'limit'=>$limit];
$visits=countVisit($method==='GET' && $dir==='' && $q==='' && $filter==='' && !isset($_GET['page']) && !isset($_GET['sort']));
$parent=$dir===''?'':(str_contains($dir,'/')?substr($dir,0,strrpos($dir,'/')):'');
$previewExt=explode(' ','jpg jpeg png gif webp avif mp4 m4v webm ogv mp3 wav ogg oga opus flac m4a aac');
header('Content-Type: text/html; charset=UTF-8');
if($method==='HEAD')exit;
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=esc(browserTitle())?></title><link rel="icon" href="logo.png"><link rel="stylesheet" href="fv-assets/style.css?v=<?=FV_VERSION?>"></head><body>
<header><div class="shell bar"><a class="brand" href="index.php"><img src="logo.png" alt="" width="28" height="28"> FileViewer</a><span class="muted">Read-only file browser</span></div></header>
<main class="shell"><nav class="crumb" aria-label="Current folder"><a href="index.php">Home</a><?php $acc='';if($dir!=='')foreach(explode('/',$dir) as $part):$acc.=($acc===''?'':'/').$part;?><span>/</span><a href="<?=esc(url(['dir'=>$acc]))?>"><?=esc($part)?></a><?php endforeach;?></nav>
<form method="get" action="index.php" class="toolbar"><input type="hidden" name="dir" value="<?=esc($dir)?>"><input type="hidden" name="sort" value="<?=esc($sort)?>"><input type="hidden" name="order" value="<?=esc($order)?>"><label class="search">Search <input name="q" type="search" placeholder="Name in this folder" value="<?=esc($q)?>" maxlength="240"></label><label>Type <select name="type"><option value="">All types</option><option value="folder" <?=$filter==='folder'?'selected':''?>>Folders</option><option value="file" <?=$filter==='file'?'selected':''?>>All files</option><?php foreach($types as $key=>$info):?><option value="<?=esc($key)?>" <?=$filter===$key?'selected':''?>><?=esc($info[0])?></option><?php endforeach;?></select></label><label>Rows <select name="limit"><?php foreach([50,100,200] as $n):?><option <?=$limit===$n?'selected':''?>><?=$n?></option><?php endforeach;?></select></label><button type="submit">Apply</button><a class="btn secondary" href="<?=esc(url(['dir'=>$dir]))?>">Reset</a></form>
<div class="summary"><div><?php if($dir!==''):?><a class="btn secondary" href="<?=esc(url(['dir'=>$parent]))?>">↑ Up</a><?php endif;?> <strong><?=number_format($folders)?> folders · <?=number_format($files)?> files</strong> <span class="muted">· <?=number_format($total)?> matching</span></div><div class="pager"><?php if($page>1):?><a class="btn secondary" href="<?=esc(url($state+['page'=>$page-1]))?>">‹ Prev</a><?php endif;?><span>Page <?=$page?> / <?=$pages?></span><?php if($page<$pages):?><a class="btn secondary" href="<?=esc(url($state+['page'=>$page+1]))?>">Next ›</a><?php endif;?></div></div>
<div class="table-wrap"><table><thead><tr><?php foreach(['name'=>'Name','type'=>'Type','size'=>'Size','date'=>'Modified'] as $key=>$label):$next=$sort===$key&&$order==='asc'?'desc':'asc';?><th scope="col" class="<?=esc($key)?>"><a href="<?=esc(url(array_replace($state,['sort'=>$key,'order'=>$next])))?>"><?=esc($label)?><?=$sort===$key?($order==='asc'?' ↑':' ↓'):''?></a></th><?php endforeach;?><th scope="col" class="actions">Action</th></tr></thead><tbody>
<?php if(!$shown):?><tr><td colspan="5" class="empty">No matching files or folders.</td></tr><?php endif;foreach($shown as $row):$name=$row['name'];$relative=($dir===''?'':$dir.'/').$name;$full=$path.DIRECTORY_SEPARATOR.$name;$folder=$row['folder'];$group=$row['group'];$icon=$folder?'folder.png':($types[$group][1]??'file.png');$size=$folder?0:($row['size']??@filesize($full));$date=$row['date']??@filemtime($full);$href=url([$folder?'dir':'download'=>$relative]);?>
<tr><td class="name"><a class="filename" href="<?=esc($href)?>"><img src="fv-assets/icons/<?=esc($icon)?>" width="22" height="22" alt="" loading="lazy"><span><?=esc($name)?></span></a></td><td class="type"><?=esc($folder?'Folder':($row['ext']!==''?strtoupper($row['ext']):'File'))?></td><td class="size"><?=$folder?'—':($size===false?'—':esc(bytes($size)))?></td><td class="date"><?=$date===false?'—':esc(date('Y-m-d H:i',$date))?></td><td class="actions"><div class="action-group">
<?php if($folder):?>
<a class="icon-btn" href="<?=esc($href)?>" aria-label="Open <?=esc($name)?>" title="Open folder"><?=actionIcon('folder')?></a>
<?php else:?>
<?php if(in_array($row['ext'],$previewExt,true)):?><a class="icon-btn" href="<?=esc(url(['view'=>$relative]))?>" target="_blank" rel="noopener" aria-label="View <?=esc($name)?>" title="View"><?=actionIcon('view')?></a><?php endif;?>
<button hidden class="icon-btn copy-btn" type="button" data-copy-url="<?=esc($href)?>" aria-label="Copy link to <?=esc($name)?>" title="Copy link"><?=actionIcon('link')?><?=actionIcon('check')?><?=actionIcon('error')?></button>
<a class="icon-btn download-btn" href="<?=esc($href)?>" aria-label="Download <?=esc($name)?>" title="Download"><?=actionIcon('download')?></a>
<?php endif;?></div></td></tr>
<?php endforeach;?></tbody></table></div>
<footer><span>FileViewer <?=FV_VERSION?> · <?=$visits===null?'Counter unavailable':'Visitors: '.number_format($visits)?></span><span><?=number_format($total===0?0:($page-1)*$limit+1)?>–<?=number_format(min($page*$limit,$total))?> of <?=number_format($total)?></span></footer></main><span id="copy-status" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></span><script src="fv-assets/app.js?v=<?=FV_VERSION?>" defer></script></body></html>
