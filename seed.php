<?php
$c=require __DIR__.'/config.php'; $db=new PDO($c['dsn'],$c['user'],$c['password']);
foreach(['farmer'=>'Demo Farmer','ngo'=>'NGO Reviewer','insurer'=>'Insurance Officer','government'=>'Regional Analyst'] as $r=>$n){$s=$db->prepare('INSERT IGNORE INTO users(name,email,password,role) VALUES(?,?,?,?)');$s->execute([$n,"$r@example.test",password_hash('Demo@12345',PASSWORD_DEFAULT),$r]);} echo "Demo accounts created.\n";
