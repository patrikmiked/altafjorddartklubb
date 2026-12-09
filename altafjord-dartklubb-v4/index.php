<?php
declare(strict_types=1);
function esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$defaults=json_decode(file_get_contents(__DIR__.'/defaults.json'),true,512,JSON_THROW_ON_ERROR);
$labels=json_decode(file_get_contents(__DIR__.'/labels.json'),true,512,JSON_THROW_ON_ERROR);
$dir=getenv('ALTAFJORD_DATA_DIR'); $hash=getenv('ALTAFJORD_PASSWORD_HASH');
$ready=$dir && $hash && is_dir($dir) && is_writable($dir) && realpath($dir) && !str_starts_with(realpath($dir).'/',realpath($_SERVER['DOCUMENT_ROOT']).'/');
$file=$ready ? rtrim($dir,'/').'/content.json' : null;
$data=$defaults;
if($file && is_file($file)){ $saved=json_decode(file_get_contents($file),true); if(is_array($saved)) foreach($defaults as $k=>$v) if(isset($saved[$k]) && is_string($saved[$k])) $data[$k]=$saved[$k]; }
header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY');
function logoUrl(array $data): string { return preg_match('/^[a-f0-9]{32}$/D',$data['logo_id']) ? '?logo='.$data['logo_id'] : 'logo.webp'; }
if(isset($_GET['logo'])){ $id=$_GET['logo']; if(!$ready || !is_string($id) || !preg_match('/^[a-f0-9]{32}$/D',$id) || !is_file($dir.'/logo-'.$id)){http_response_code(404);exit;} $path=$dir.'/logo-'.$id; $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path); if(!in_array($mime,['image/png','image/jpeg','image/webp'],true)){http_response_code(404);exit;} header('Content-Type: '.$mime); readfile($path);exit; }
if(!isset($_GET['admin'])){ require __DIR__.'/site.php'; exit; }
$https=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off');
$local=in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true) && PHP_SAPI==='cli-server';
if(!$https && !$local){http_response_code(403);exit('Administrasjon krever HTTPS.');}
ini_set('session.use_strict_mode','1'); session_set_cookie_params(['httponly'=>true,'secure'=>$https,'samesite'=>'Strict']); session_start();
$_SESSION['csrf']??=bin2hex(random_bytes(32)); $message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))){http_response_code(403);exit('Ugyldig forespørsel.');}
 $action=$_POST['action']??'';
 if($action==='logout'){session_destroy();header('Location: ?admin=1');exit;}
 if($action==='login' && $ready){
  if(password_verify((string)($_POST['password']??''),$hash)){session_regenerate_id(true);$_SESSION['auth']=true;header('Location: ?admin=1');exit;}
  sleep(2);$message='Feil passord.';
 }
 if($action==='save' && $ready && !empty($_SESSION['auth'])){
  $next=[];foreach($defaults as $k=>$v){$value=$k==='logo_id'?$data[$k]:($_POST[$k]??null);if(!is_string($value)||strlen($value)>20000){http_response_code(400);exit('Ugyldig tekst.');}$next[$k]=$value;}
  foreach(['accent','background','text_color','muted_color','card_color','header_color','section_color'] as $k) if(!preg_match('/^#[a-fA-F0-9]{6}$/D',$next[$k])){http_response_code(400);exit('Ugyldig farge.');}
  foreach(['facebook','instagram'] as $k) if($next[$k]!=='' && (!filter_var($next[$k],FILTER_VALIDATE_URL)||parse_url($next[$k],PHP_URL_SCHEME)!=='https')){http_response_code(400);exit('Bruk en gyldig HTTPS-lenke.');}
  foreach(['about','news','events','member','contact'] as $k) if(!in_array($next['show_'.$k],['0','1'],true)){http_response_code(400);exit('Ugyldig valg.');}
  if(trim($next['club_name'])==='' || trim($next['site_title'])===''){http_response_code(400);exit('Navn og tittel må fylles ut.');}
  if(!empty($_POST['reset_logo'])) $next['logo_id']='';
  $upload=$_FILES['logo']??null;
  if($upload && $upload['error']!==UPLOAD_ERR_NO_FILE){if($upload['error']!==UPLOAD_ERR_OK || $upload['size']>5000000 || !is_uploaded_file($upload['tmp_name'])){http_response_code(400);exit('Logo må være under 5 MB.');} $info=@getimagesize($upload['tmp_name']); $mime=(new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']); if(!$info || !in_array($mime,['image/png','image/jpeg','image/webp'],true) || $info[0]>4096 || $info[1]>4096){http_response_code(400);exit('Velg PNG, JPEG eller WebP, maks 4096 piksler.');} $id=bin2hex(random_bytes(16)); if(!move_uploaded_file($upload['tmp_name'],$dir.'/logo-'.$id)){http_response_code(500);exit('Kunne ikke lagre logo.');} chmod($dir.'/logo-'.$id,0600);$next['logo_id']=$id;}
  $tmp=tempnam($dir,'save-');if($tmp && file_put_contents($tmp,json_encode($next,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR))!==false && rename($tmp,$file)){chmod($file,0600);$data=$next;$message='Endringene er publisert.';}else{$message='Kunne ikke lagre.';if($tmp && is_file($tmp))unlink($tmp);}
 }
}
?>
<!doctype html><html lang="nb"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administrasjon – <?=esc($data['club_name'])?></title><style>body{background:#080f19;color:#f4f4ef;font:16px/1.6 system-ui;margin:0}main{max-width:760px;margin:auto;padding:24px}img{width:80px;border-radius:50%}label{display:block;margin-top:20px;font-weight:bold}input,textarea,select{box-sizing:border-box;width:100%;padding:12px;background:#111e2a;color:white;border:1px solid #64748b;border-radius:8px;font:inherit}textarea{min-height:100px}button{background:#e7c57b;color:#101820;border:0;border-radius:8px;padding:12px 20px;font:inherit;font-weight:bold;margin-top:18px;cursor:pointer}a{color:#e7c57b}p{color:#b9c6ce}</style><main><img src="<?=esc(logoUrl($data))?>" alt="Klubbens logo"><h1>Administrasjon</h1><a href="./">Se nettsiden</a><p role="status"><?=esc($message)?></p>
<?php if(!$ready): ?><p>Administrasjon er ikke konfigurert. Se installasjonsveiledningen.</p>
<?php elseif(empty($_SESSION['auth'])): ?><form method="post"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><input type="hidden" name="action" value="login"><label for="password">Passord</label><input id="password" name="password" type="password" autocomplete="current-password" required><button>Logg inn</button></form>
<?php else: ?><p>Endre teksten og trykk Lagre og publiser. Endringene blir synlige for alle på samme adresse.</p><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><input type="hidden" name="action" value="save"><h2>Klubbinnstillinger</h2><?php foreach(['club_name'=>'Klubbnavn','site_title'=>'Nettsidens tittel','short_name'=>'Kortnavn i meny','slogan'=>'Slagord / sted','accent'=>'Detaljfarge','background'=>'Bakgrunnsfarge','facebook'=>'Facebook-lenke','instagram'=>'Instagram-lenke'] as $k=>$label): ?><label for="<?=esc($k)?>"><?=esc($label)?></label><input id="<?=esc($k)?>" name="<?=esc($k)?>" type="<?=in_array($k,['accent','background'])?'color':'text'?>" value="<?=esc($data[$k])?>"><?php endforeach; ?><label for="logo">Ny logo</label><input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"><label><input style="width:auto" type="checkbox" name="reset_logo" value="1"> Bruk original logo</label><h2>Nettsidens innhold</h2><p>Bruk {klubbnavn} i tekstfelt for automatisk navnebytte.</p><?php foreach($labels as $k=>$label): ?><label for="<?=esc($k)?>"><?=esc($label)?></label><textarea id="<?=esc($k)?>" name="<?=esc($k)?>"><?=esc($data[$k])?></textarea><?php endforeach; ?><h2>Menyer, overskrifter og knapper</h2><?php foreach(json_decode(file_get_contents(__DIR__.'/interface.json'),true) as $k=>$label): ?><label for="<?=esc($k)?>"><?=esc($label)?> (<?=esc($k)?>)</label><input id="<?=esc($k)?>" name="<?=esc($k)?>" value="<?=esc($data[$k])?>"><?php endforeach; ?><h2>Synlige seksjoner</h2><?php foreach(['about'=>'Om klubben','news'=>'Nyheter','events'=>'Turneringer','member'=>'Medlemskap','contact'=>'Kontakt'] as $k=>$label): ?><label><?=esc($label)?></label><select name="show_<?=esc($k)?>"><option value="1" <?=$data['show_'.$k]==='1'?'selected':''?>>Vis</option><option value="0" <?=$data['show_'.$k]==='0'?'selected':''?>>Skjul</option></select><?php endforeach; ?><h2>Flere designfarger</h2><?php foreach(['text_color'=>'Tekst','muted_color'=>'Brødtekst','card_color'=>'Kort','header_color'=>'Toppmeny','section_color'=>'Alternative seksjoner'] as $k=>$label): ?><label><?=esc($label)?></label><input type="color" name="<?=esc($k)?>" value="<?=esc($data[$k])?>"><?php endforeach; ?><button>Lagre og publiser</button></form><form method="post"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><button name="action" value="logout">Logg ut</button></form><?php endif; ?></main></html>
