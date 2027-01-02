<?php
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'error'=>'Méthode non autorisée']); exit; }
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) $in = $_POST;
function s($v,$max=500){ $v=is_scalar($v)?trim((string)$v):''; return mb_substr($v,0,$max,'UTF-8'); }
function h($v){ return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function eur($n){ return number_format((float)$n,2,',',' ').' €'; }
$ref=s($in['ref']??'',40); if($ref==='') $ref='M-'.date('ymdHis');
$depart=s($in['depart']??''); $arrivee=s($in['arrivee']??'');
$type=s($in['type']??''); $poids=s($in['poids']??'',100); $date=s($in['date']??'',50); $heure=s($in['heure']??'',50);
$precisions=s($in['precisions']??'',2000); $nom=s($in['nom']??'',200); $tel=s($in['tel']??'',50);
$email=s($in['email']??'',200);
$distance=isset($in['distance'])&&is_numeric($in['distance'])?(float)$in['distance']:null;
$peage=isset($in['peage'])&&is_numeric($in['peage'])&&(float)$in['peage']>0?(float)$in['peage']:null;
if($depart===''||$arrivee===''||$nom===''||$tel===''||$distance===null||$distance<=0||!filter_var($email,FILTER_VALIDATE_EMAIL)){
  http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Informations incomplètes']); exit;
}
$transport=$distance<=15?49:($distance<=50?49+($distance-15)*2.20:($distance<=150?126+($distance-50)*1.60:286+($distance-150)*1.20)); $total=$transport+($peage??0);
$distTxt=rtrim(rtrim(number_format($distance,1,',',' '),'0'),',').' km';
$peageTxt=$peage===null?'En supplément, à confirmer (hors péage)':eur($peage);
$totalTxt=eur($total).($peage===null?' hors péage':' péage compris');
$rows=[
 ['Référence du devis',$ref],['Nom',$nom],['Téléphone',$tel],['E-mail',$email],
 ['Enlèvement',$depart],['Livraison',$arrivee],['Distance estimée',$distTxt],
 ['Type de marchandise',$type!==''?$type:'À préciser'],['Poids / volume',$poids!==''?$poids:'À préciser'],
 ['Date souhaitée',$date!==''?$date:'À préciser'],['Heure souhaitée',$heure!==''?$heure:'À préciser'],
 ['Tarif','Grille dégressive hors péage : 49 € jusqu’à 15 km, puis 2,20 €/km de 15 à 50 km, 1,60 €/km de 50 à 150 km, 1,20 €/km au-delà de 150 km'],
 ['Transport',eur($transport)],['Péage',$peageTxt],['Total estimé',$totalTxt],
];
if($precisions!=='') $rows[]=['Précisions',$precisions];
$rows[]=['TVA','TVA non applicable, art. 293 B du CGI (auto-entrepreneur)'];
function buildMail($title,$intro,$rows,$ref){
  $trs=''; $txt=$title."\n\n".$intro."\n\n";
  foreach($rows as $r){ $trs.='<tr><td style="padding:10px 14px;border-bottom:1px solid #333;color:#d4af37;font-weight:bold;width:38%;vertical-align:top">'.h($r[0]).'</td><td style="padding:10px 14px;border-bottom:1px solid #333;color:#f5f5f5;vertical-align:top">'.nl2br(h($r[1])).'</td></tr>'; $txt.=$r[0].' : '.$r[1]."\n"; }
  $html='<!doctype html><html lang="fr"><body style="margin:0;background:#111;font-family:Arial,Helvetica,sans-serif">'
  .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#111;padding:24px 0"><tr><td align="center">'
  .'<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:#050505;border:1px solid #d4af37;border-radius:14px;overflow:hidden">'
  .'<tr><td style="padding:26px;text-align:center;border-bottom:2px solid #d4af37"><img src="https://marchandises.lyon-transport.fr/img1.webp" alt="Lyon Transport Marchandises" width="150" style="max-width:150px;height:auto;display:block;margin:0 auto 12px">'
  .'<div style="color:#d4af37;font-size:24px;font-weight:bold;letter-spacing:1px">LYON TRANSPORT MARCHANDISES</div>'
  .'<div style="color:#ddd;margin-top:6px">Transport de marchandises à Lyon et en France</div>'
  .'<div style="margin-top:10px"><a href="tel:+33644071440" style="color:#d4af37;text-decoration:none;font-weight:bold">06 44 07 14 40</a></div></td></tr>'
  .'<tr><td style="padding:26px"><h1 style="color:#fff;font-size:21px;margin:0 0 12px">'.h($title).'</h1>'
  .'<p style="color:#ddd;line-height:1.6;margin:0 0 18px">'.h($intro).'</p>'
  .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #333;border-radius:10px;overflow:hidden;background:#0d0d0d">'.$trs.'</table>'
  .'<p style="color:#bbb;line-height:1.6;margin:18px 0 0">Tarif dégressif hors péage : 49 € jusqu’à 15 km, puis 2,20 €/km de 15 à 50 km, 1,60 €/km de 50 à 150 km, 1,20 €/km au-delà de 150 km. TVA non applicable, art. 293 B du CGI (auto-entrepreneur). Le montant du péage, lorsqu\'il n\'est pas indiqué, sera confirmé avant la course.</p>'
  .'<p style="color:#ddd;line-height:1.6">Pour toute question, contactez Lyon Transport Marchandises au <a href="tel:+33644071440" style="color:#d4af37">06 44 07 14 40</a> ou à <a href="mailto:contact@lyon-transport.fr" style="color:#d4af37">contact@lyon-transport.fr</a>.</p>'
  .'</td></tr><tr><td style="padding:18px 26px;background:#0d0d0d;border-top:1px solid #d4af37;color:#999;font-size:13px;text-align:center">Lyon Transport Marchandises — Référence '.h($ref).' — <a href="https://marchandises.lyon-transport.fr/" style="color:#d4af37">marchandises.lyon-transport.fr</a></td></tr>'
  .'</table></td></tr></table></body></html>';
  $txt.="\nTarif dégressif hors péage : 49 € jusqu’à 15 km, puis 2,20 €/km de 15 à 50 km, 1,60 €/km de 50 à 150 km, 1,20 €/km au-delà de 150 km.\nTVA non applicable, art. 293 B du CGI (auto-entrepreneur).\n\nLyon Transport Marchandises\n06 44 07 14 40\ncontact@lyon-transport.fr\nhttps://marchandises.lyon-transport.fr/\n";
  return [$html,$txt];
}
function sendMail($to,$subject,$html,$txt,$replyTo,$replyName){
  $boundary='ltm_'.bin2hex(random_bytes(12));
  $headers=['From: Lyon Transport Marchandises <contact@lyon-transport.fr>','Reply-To: '.($replyName!==''?$replyName.' ':'').'<'.$replyTo.'>','MIME-Version: 1.0','Content-Type: multipart/alternative; boundary="'.$boundary.'"','X-Mailer: PHP/'.phpversion()];
  $body="--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n$txt\r\n--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n$html\r\n--$boundary--";
  $enc='=?UTF-8?B?'.base64_encode($subject).'?=';
  return mail($to,$enc,$body,implode("\r\n",$headers),'-fcontact@lyon-transport.fr');
}
[$htmlAdmin,$txtAdmin]=buildMail('Nouvelle demande de devis marchandises','Une nouvelle demande de devis vient d\'être envoyée depuis le site marchandises. Voici le détail complet de la demande :',$rows,$ref);
$okAdmin=sendMail('basseler2001@yahoo.com','Devis marchandises '.$ref.' — '.$depart.' → '.$arrivee,$htmlAdmin,$txtAdmin,$email,$nom);
if(!$okAdmin){ http_response_code(502); echo json_encode(['ok'=>false,'error'=>'Envoi impossible']); exit; }
[$htmlClient,$txtClient]=buildMail('Confirmation de votre demande de devis','Bonjour '.$nom.', merci pour votre demande. Nous l\'avons bien reçue et nous revenons vers vous rapidement pour confirmer la disponibilité et le tarif définitif. Voici le récapitulatif de votre devis :',$rows,$ref);
$okClient=sendMail($email,'Confirmation de votre devis marchandises '.$ref,$htmlClient,$txtClient,'contact@lyon-transport.fr','Lyon Transport Marchandises');
echo json_encode(['ok'=>true,'ref'=>$ref,'confirmation'=>$okClient]);
