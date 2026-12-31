<?php
function extras($a){global $db,$u,$p,$cfg;
if($a==='chat'){

    if($_SERVER['REQUEST_METHOD']!=='POST')
        fail('Method not allowed',405);

    $msg = trim($p['message'] ?? '');

    if(!$msg || strlen($msg)>4000)
        fail('Enter a question under 4000 bytes');

    $key = getenv('GROQ_API_KEY');

    if(!$key || !function_exists('curl_init'))
        fail('Configure Groq API key and PHP cURL first');

    if(time()-($_SESSION['last_chat']??0)<3)
        fail('Please wait a few seconds',429);

    $_SESSION['last_chat'] = time();

    $lang = [
        'en'=>'English',
        'hi'=>'Hindi',
        'mr'=>'Marathi'
    ][$p['lang']??'en'] ?? 'English';

    $body = [
        'model' => 'openai/gpt-oss-120b',
        'messages' => [
            [
                'role' => 'system',
                'content' => 'You are Krishirakshak, an educational crop insurance AI assistant.
                Reply in '.$lang.'.
                Help farmers understand crop insurance, crop damage,
                claim submission, policies and compensation.
                Explain the Krishirakshak demo workflow:
                Government sets rates, farmer applies for insurance,
                insurer issues policy, simulated premium activates policy,
                farmer submits evidence, NGO verifies damage,
                insurer approves and records simulated payment.
                Use simple language.
                Never promise real compensation, request credentials
                or claim access to private records.
                Explain that demo rules are not official insurance rules.'
            ],
            [
                'role' => 'user',
                'content' => $msg
            ]
        ],
        'max_completion_tokens' => 2048
    ];

    $ch = curl_init(
        'https://api.groq.com/openai/v1/chat/completions'
    );

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer '.$key,
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($body)
    ]);

    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if($status !== 200 || $raw === false){
        error_log('Groq HTTP '.$status.' '.$error);
        fail('Groq AI service unavailable (HTTP '.$status.')',502);
    }

    $j = json_decode($raw, true);

    $reply = $j['choices'][0]['message']['content'] ?? '';

    if(!$reply)
        fail('No response received from Groq',502);

    out(['reply'=>$reply]);
}
$events=[];$r=$u['role'];$uid=$u['id'];
function ev(&$events,$key,$type,$ref,$date){$events[]=['key'=>$key,'type'=>$type,'ref'=>$ref,'date'=>$date];}
if($r==='farmer'){
 foreach(q('SELECT r.id,r.status,r.created_at,c.id claim_id FROM reviews r JOIN claims c ON c.id=r.claim_id WHERE c.user_id=? ORDER BY r.id DESC LIMIT 100',[$uid])->fetchAll() as $x)ev($events,'review-'.$x['id'],$x['status'],'KR-'.$x['claim_id'],$x['created_at']);
 foreach(q("SELECT id,status,start_date FROM policies WHERE user_id=? AND status IN ('Issued','Active')",[$uid])->fetchAll() as $x)ev($events,'policy-'.$x['id'].'-'.$x['status'],$x['status'],'Policy #'.$x['id'],$x['start_date']);
 foreach(q("SELECT s.claim_id,s.paid_at FROM settlements s JOIN claims c ON c.id=s.claim_id WHERE c.user_id=? AND s.payment_status='Paid'",[$uid])->fetchAll() as $x)ev($events,'paid-'.$x['claim_id'],'Payment completed','KR-'.$x['claim_id'],$x['paid_at']);
 foreach(q('SELECT id,claim_id,created_at FROM grievances WHERE user_id=? AND resolution IS NOT NULL',[$uid])->fetchAll() as $x)ev($events,'resolved-'.$x['id'],'Grievance resolved','KR-'.$x['claim_id'],$x['created_at']);
}elseif($r==='ngo'||$r==='insurer'){
 $status=$r==='ngo'?'Submitted':'Verified';foreach(q('SELECT id,created_at FROM claims WHERE status=? ORDER BY id DESC LIMIT 100',[$status])->fetchAll() as $x)ev($events,'queue-'.$status.'-'.$x['id'],'Review required','KR-'.$x['id'],$x['created_at']);
 if($r==='insurer'){foreach(q("SELECT id,start_date FROM policies WHERE status='Applied'")->fetchAll() as $x)ev($events,'apply-'.$x['id'],'Policy application','Policy #'.$x['id'],$x['start_date']);foreach(q('SELECT id,claim_id,created_at FROM grievances WHERE resolution IS NULL')->fetchAll() as $x)ev($events,'appeal-'.$x['id'],'Grievance pending','KR-'.$x['claim_id'],$x['created_at']);}
}else{foreach(q("SELECT district,COUNT(*) total,MAX(created_at) latest FROM claims WHERE status IN ('Submitted','Verified') AND created_at < NOW()-INTERVAL 7 DAY GROUP BY district")->fetchAll() as $x)ev($events,'delay-'.sha1($x['district'].$x['total'].$x['latest']),'Overdue claims',$x['district'].' · '.$x['total'],$x['latest']);}
if($a==='read_notifications'){if($_SERVER['REQUEST_METHOD']!=='POST')fail('Method not allowed',405);foreach($events as $x)q('INSERT IGNORE INTO notification_reads(user_id,event_key) VALUES(?,?)',[$uid,$x['key']]);out(['ok'=>true]);}
$read=q('SELECT event_key FROM notification_reads WHERE user_id=?',[$uid])->fetchAll(PDO::FETCH_COLUMN);foreach($events as &$x)$x['read']=in_array($x['key'],$read,true);unset($x);usort($events,fn($a,$b)=>strcmp($b['date'],$a['date']));out(['events'=>$events]);
}
