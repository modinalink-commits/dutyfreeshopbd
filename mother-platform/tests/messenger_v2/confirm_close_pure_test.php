<?php namespace App\Support { class WhatsApp{} } namespace {
require '/tmp/wt/mother-platform/overlay/app/Support/OrderConfirmReply.php';
use App\Support\OrderConfirmReply as R;
$yes=['কনফার্ম করছি','কনফার্ম করছি।','জি কনফার্ম করছি স্যার','Confirm','confirmed','অর্ডার কনফার্ম করলাম','ji confirm korchi','কনফার্ম করেছি 🙏','হ্যাঁ কনফার্ম'];
$no=['কনফার্ম করছি কিন্তু ঠিকানা বদলাবো','কনফার্ম করবো না','confirm korchi na','অর্ডার বাতিল','কনফার্ম করছি, কবে পাবো?','108213 কনফার্ম','ok','হ্যাঁ','change address confirm','কনফার্ম করার আগে একটা প্রশ্ন','','কনফার্ম করছি দাম কত'];
$bad=0; foreach($yes as $t) if(!R::isTypedConfirm($t)){echo "FAIL yes: $t\n";$bad++;} foreach($no as $t) if(R::isTypedConfirm($t)){echo "FAIL no: $t\n";$bad++;}
echo $bad?"bad=$bad\n":"all ".(count($yes)+count($no))." ok\n"; }
