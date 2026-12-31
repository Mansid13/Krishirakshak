<?php
session_start(); $cfg=require dirname(__DIR__).'/config.php';
function out($x,$code=200){http_response_code($code);header('Content-Type: application/json');echo json_encode($x);exit;}
function fail($m,$c=400){out(['error'=>$m],$c);}
try{$db=new PDO($cfg['dsn'],$cfg['user'],$cfg['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}catch(Throwable $e){fail('Database unavailable. Import schema.sql and check config.php.',503);}
$a=$_GET['action']??'me'; $u=$_SESSION['user']??null; $p=$_POST;
if($a==='me'){$_SESSION['csrf']??=bin2hex(random_bytes(24));out(['user'=>$u,'csrf'=>$_SESSION['csrf']]);}
if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf']??'!',$_SERVER['HTTP_X_CSRF_TOKEN']??''))fail('Refresh the page and try again.',403);
if($a==='login' && $_SERVER['REQUEST_METHOD']==='POST'){$s=$db->prepare('SELECT * FROM users WHERE email=?');$s->execute([$p['email']??'']);$v=$s->fetch();if(!$v||!password_verify($p['password']??'',$v['password']))fail('Invalid credentials',401);session_regenerate_id(true);unset($v['password']);$_SESSION['user']=$v;out(['user'=>$v]);}
if(!$u)fail('Sign in first',401);
if($a==='logout' && $_SERVER['REQUEST_METHOD']==='POST'){session_destroy();out(['ok'=>true]);}
function claim($db,$u,$id){$s=$db->prepare('SELECT * FROM claims WHERE id=?');$s->execute([$id]);$v=$s->fetch();if(!$v||($u['role']==='farmer'&&$v['user_id']!=$u['id'])||$u['role']==='government')fail('Not available',404);return $v;}
require __DIR__.'/insurance.php';
require __DIR__.'/extras.php';
if(in_array($a,['chat','notifications','read_notifications'],true))extras($a);
if(in_array($a,['insurance','rate','apply','issue','premium','link','pay','appeal','resolve']))insurance($a);
if($a==='list'){if($u['role']==='government'){out(['regions'=>$db->query('SELECT district,status,COUNT(*) total FROM claims GROUP BY district,status')->fetchAll()]);}$s=$db->prepare('SELECT id,crop,district,status,incident_date,duplicate_flag,created_at FROM claims'.($u['role']==='farmer'?' WHERE user_id=?':'').' ORDER BY id DESC');$s->execute($u['role']==='farmer'?[$u['id']]:[]);out(['claims'=>$s->fetchAll()]);}
if($a==='detail'||$a==='photo'){$v=claim($db,$u,(int)($_GET['id']??0));if($a==='photo'){$f=dirname(__DIR__).'/storage/'.$v['photo'];if(!is_file($f))fail('Missing photo',404);header('Content-Type: '.mime_content_type($f));header('X-Content-Type-Options: nosniff');readfile($f);exit;}$s=$db->prepare('SELECT status,remarks,created_at FROM reviews WHERE claim_id=? ORDER BY id');$s->execute([$v['id']]);unset($v['photo'],$v['photo_hash'],$v['token']);out(['claim'=>$v,'history'=>$s->fetchAll()]);}
if($_SERVER['REQUEST_METHOD']!=='POST')fail('Method not allowed',405);
if($a==='submit'&&$u['role']==='farmer'){
foreach(['crop','district','incident','incident_date','area','description','token'] as $k)if(empty($p[$k]))fail('Missing '.$k);if(!is_numeric($p['area'])||$p['area']<=0||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$p['incident_date'])||$p['incident_date']>date('Y-m-d'))fail('Invalid area or date');
$s=$db->prepare('SELECT id FROM claims WHERE token=? AND user_id=?');$s->execute([$p['token'],$u['id']]);if($id=$s->fetchColumn())out(['id'=>$id]);
$f=$_FILES['photo']??null;if(!$f||$f['error']||$f['size']>5000000||!is_uploaded_file($f['tmp_name']))fail('Upload a photo under 5 MB');$mime=mime_content_type($f['tmp_name']);if(!in_array($mime,['image/jpeg','image/png','image/webp']))fail('JPEG, PNG or WebP only');$hash=hash_file('sha256',$f['tmp_name']);$s=$db->prepare('SELECT COUNT(*) FROM claims WHERE photo_hash=?');$s->execute([$hash]);$dup=(int)$s->fetchColumn()>0;$file=bin2hex(random_bytes(20));if(!move_uploaded_file($f['tmp_name'],dirname(__DIR__).'/storage/'.$file))fail('Cannot save photo');
$lat=$p['lat']??'';$lng=$p['lng']??'';if(!is_numeric($lat)||!is_numeric($lng)||abs((float)$lat)>90||abs((float)$lng)>180){$lat=$lng=null;}
$s=$db->prepare('INSERT INTO claims(user_id,token,crop,district,incident,incident_date,area,description,lat,lng,device_time,photo,photo_hash,duplicate_flag) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');$s->execute([$u['id'],$p['token'],$p['crop'],$p['district'],$p['incident'],$p['incident_date'],$p['area'],$p['description'],$lat,$lng,$p['device_time']??'',$file,$hash,(int)$dup]);out(['id'=>$db->lastInsertId()]);}
$v=claim($db,$u,(int)($p['id']??0));
if($a==='review'){$next=$p['status']??'';$allowed=match($u['role']){'ngo'=>$v['status']==='Submitted'?['Verified','Correction requested']:[],'insurer'=>$v['status']==='Verified'?['Approved','Rejected']:[],'farmer'=>$v['status']==='Correction requested'?['Submitted']:[],default=>[]};if(!in_array($next,$allowed)||!trim($p['remarks']??''))fail('Invalid transition or missing remarks');$db->beginTransaction();if($next==='Verified'||$next==='Approved'){$st=q('SELECT s.*,p.insured,p.area policy_area FROM settlements s JOIN policies p ON p.id=s.policy_id WHERE s.claim_id=? FOR UPDATE',[$v['id']])->fetch();if(!$st){$db->rollBack();fail('Link an active matching policy before verification');}if($next==='Verified'){ $damage=num('damage',0,100);q('UPDATE settlements SET damage=? WHERE claim_id=?',[$damage,$v['id']]);}else{if($st['damage']===null){$db->rollBack();fail('Damage assessment required');}q('SELECT id FROM policies WHERE id=? FOR UPDATE',[$st['policy_id']]);$used=q("SELECT COALESCE(SUM(s.amount),0) FROM settlements s JOIN claims c ON c.id=s.claim_id WHERE s.policy_id=? AND c.status='Approved'",[$st['policy_id']])->fetchColumn();$max=min(max(0,$st['insured']-$used),round($st['insured']*$v['area']/$st['policy_area']*$st['damage']/100,2));$amount=num('amount',0,$max);q('UPDATE settlements SET amount=? WHERE claim_id=?',[$amount,$v['id']]);}}$s=$db->prepare('UPDATE claims SET status=? WHERE id=? AND status=?');$s->execute([$next,$v['id'],$v['status']]);if(!$s->rowCount()){$db->rollBack();fail('Claim changed; refresh',409);}$s=$db->prepare('INSERT INTO reviews(claim_id,user_id,status,remarks) VALUES(?,?,?,?)');$s->execute([$v['id'],$u['id'],$next,$p['remarks']]);$db->commit();out(['ok'=>true]);}
if($a==='weather'||$a==='ai'){

    if(!in_array($u['role'],['farmer','ngo','insurer']))
        fail('Forbidden',403);

    if($a==='weather'){

        if($v['lat']===null)
            fail('GPS required');

        $url='https://archive-api.open-meteo.com/v1/archive?'
            .http_build_query([
                'latitude'=>$v['lat'],
                'longitude'=>$v['lng'],
                'start_date'=>$v['incident_date'],
                'end_date'=>$v['incident_date'],
                'daily'=>'precipitation_sum,temperature_2m_max,wind_speed_10m_max',
                'timezone'=>'auto'
            ]);

        $raw=@file_get_contents(
            $url,
            false,
            stream_context_create([
                'http'=>['timeout'=>15]
            ])
        );

        $j=json_decode($raw?:'',true);

        if(!isset($j['daily']))
            fail('Historical weather unavailable for this date');

        $value=json_encode($j['daily']);
        $col='weather';

    }else{

        $key=getenv('GROQ_API_KEY');

        if(!$key || !function_exists('curl_init'))
            fail('Configure Groq API key and PHP cURL first');

        $f=dirname(__DIR__).'/storage/'.$v['photo'];

        if(!is_file($f))
            fail('Crop photograph not found',404);

        $mime=mime_content_type($f);
        $lang = [
    'en' => 'English',
    'hi' => 'Hindi',
    'mr' => 'Marathi'
][$p['lang'] ?? 'en'] ?? 'English';
        $image=base64_encode(file_get_contents($f));

        $body=[
            'model'=>'qwen/qwen3.8-27b',
            'messages'=>[
                [
                    'role'=>'user',
                    'content'=>[
                        [
                            'type'=>'text',
                            'text'=>'Analyse this crop photograph.
Respond entirely in '.$lang.'.
Translate all headings and explanations into '.$lang.'.
Use simple language that farmers can understand.

                            Crop: '.$v['crop'].'

                            Provide:
                            1. Visible crop condition.
                            2. Visible signs of damage.
                            3. Possible causes of damage.
                            4. Estimated visible severity:
                               Low, Moderate or High.
                            5. Uncertainty and limitations.
                            6. Recommendations for field verification.

                            Do not invent observations.
                            Do not determine insurance eligibility
                            or compensation.
                            This is an advisory assessment
                            requiring human verification.'
                        ],
                        [
                            'type'=>'image_url',
                            'image_url'=>[
                                'url'=>'data:'.$mime.';base64,'.$image
                            ]
                        ]
                    ]
                ]
            ],
            'max_completion_tokens'=>2048
        ];

        $ch=curl_init(
            'https://api.groq.com/openai/v1/chat/completions'
        );

        curl_setopt_array($ch,[
            CURLOPT_POST=>true,
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_TIMEOUT=>60,
            CURLOPT_HTTPHEADER=>[
                'Authorization: Bearer '.$key,
                'Content-Type: application/json'
            ],
            CURLOPT_POSTFIELDS=>json_encode($body)
        ]);

        $raw=curl_exec($ch);
        $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);
        $error=curl_error($ch);

        curl_close($ch);

        if($status!==200 || $raw===false){
            error_log('Groq Vision HTTP '.$status.' '.$error);
            fail('AI image analysis unavailable (HTTP '.$status.')',502);
        }

        $j=json_decode($raw,true);

        $value=$j['choices'][0]['message']['content']??'';

        if(!$value)
            fail('No image assessment received',502);

        $col='assessment';
    }

    $s=$db->prepare("UPDATE claims SET $col=? WHERE id=?");

    $s->execute([$value,$v['id']]);

    out(['ok'=>true]);
}

fail('Action not allowed',403);