<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
function reply(int $code,array $data): never {http_response_code($code);echo json_encode($data);exit;}
$private=dirname(__DIR__,2).'/private';$file=$private.'/config.php';$c=is_file($file)?require $file:[];
$enabled=!empty($c['enabled']) && !empty($c['sitekey']) && !empty($c['secret']) && is_file($private.'/vendor/autoload.php') && extension_loaded('curl');
if($_SERVER['REQUEST_METHOD']==='GET')reply(200,['enabled'=>$enabled,'sitekey'=>$enabled?$c['sitekey']:'']);
if($_SERVER['REQUEST_METHOD']!=='POST')reply(405,['message'=>'Method not allowed.']);
if(!$enabled)reply(503,['message'=>'Online enquiries are not yet enabled. Please email us.']);
if((int)($_SERVER['CONTENT_LENGTH']??0)>16000)reply(413,['message'=>'Enquiry too large.']);
function field(string $k,int $max): string {$v=$_POST[$k]??'';if(!is_string($v)||strlen($v)>$max||str_contains($v,"\0"))reply(400,['message'=>'Please check your enquiry details.']);return trim($v);}
$ip=$_SERVER['REMOTE_ADDR']??'unknown';$rate=$private.'/rate';if(!is_dir($rate)&&!mkdir($rate,0700,true))reply(503,['message'=>'Please email us instead.']);$fp=fopen($rate.'/'.hash('sha256',$ip),'c+');if(!$fp||!flock($fp,LOCK_EX))reply(503,['message'=>'Please email us instead.']);$times=json_decode(stream_get_contents($fp),true)?:[];$times=array_values(array_filter($times,fn($t)=>is_int($t)&&$t>time()-900));if(count($times)>=5){fclose($fp);reply(429,['message'=>'Too many attempts. Please try later.']);}$times[]=time();ftruncate($fp,0);rewind($fp);fwrite($fp,json_encode($times));fclose($fp);
if(field('website',120)!=='')reply(400,['message'=>'Unable to submit enquiry.']);
$name=field('name',120);$business=field('business',120);$email=field('email',254);$phone=field('phone',120);$interest=field('interest',120);$message=field('message',3000);$allowed=['General enquiry','4-week trial','Discovery call','Call handling','Admin support','Starter package','Growth package','Scale package'];
if(!$name||!$message||!filter_var($email,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$name.$email)||!in_array($interest,$allowed,true))reply(400,['message'=>'Please check your required fields.']);
$token=field('cf-turnstile-response',2048);if(!$token)reply(400,['message'=>'Please complete the security check.']);
$ch=curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['secret'=>$c['secret'],'response'=>$token]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);$result=json_decode((string)curl_exec($ch),true);curl_close($ch);if(empty($result['success']))reply(400,['message'=>'Security check failed. Please try again.']);
require $private.'/vendor/autoload.php';try{$m=new PHPMailer\PHPMailer\PHPMailer(true);$m->isSMTP();$m->Host=$c['smtp_host'];$m->Port=(int)$c['smtp_port'];$m->SMTPAuth=true;$m->Username=$c['smtp_user'];$m->Password=$c['smtp_password'];$m->SMTPSecure=$c['smtp_encryption'];$m->CharSet='UTF-8';$m->setFrom($c['from'],'Omnio website');$m->addAddress($c['recipient']);$m->addReplyTo($email,$name);$m->Subject='Website enquiry: '.$interest;$m->Body="Name: $name\nBusiness: $business\nEmail: $email\nPhone: $phone\nInterest: $interest\n\n$message";$m->send();reply(200,['message'=>'Thank you. Your enquiry has been sent.']);}catch(Throwable $e){error_log('Omnio contact delivery failed');reply(502,['message'=>'Unable to send. Please contact us by email.']);}
