<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'erreur'=>'Méthode non autorisée']); exit; }
$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 20000) { http_response_code(413); echo json_encode(['ok'=>false,'erreur'=>'Demande trop longue']); exit; }
$d = json_decode($raw, true);
if (!is_array($d)) { http_response_code(400); echo json_encode(['ok'=>false,'erreur'=>'Demande illisible']); exit; }
$numero = trim((string)($d['numero'] ?? ''));
$texte = trim((string)($d['texte'] ?? ''));
$nom = trim((string)($d['nom'] ?? ''));
$telephone = trim((string)($d['telephone'] ?? ''));
$email = trim((string)($d['email'] ?? ''));
$telNorm = preg_replace('/[\s.\-()]/', '', $telephone);
if (!preg_match('/^VTC-\d{8}-\d{4}$/', $numero) || $texte === '' || $nom === '' || !preg_match('/^(?:\+33|0033|0)[1-9]\d{8}$/', (string)$telNorm) || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
  http_response_code(422); echo json_encode(['ok'=>false,'erreur'=>'Nom, téléphone ou e-mail invalide']); exit;
}

const ENTREPRISE = 'Lyon Transport';
const TELEPHONE_ENTREPRISE = '06 44 07 14 40';
const LOGO_URL = 'https://vtc.lyon-transport.fr/favicon.png';
const SITE_URL = 'https://vtc.lyon-transport.fr/';
const MENTION_TVA = 'TVA non applicable, art. 293 B du CGI — auto-entrepreneur';

function echapper(string $valeur): string {
  return htmlspecialchars($valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function lignesHtml(string $texte): string {
  $html = '';
  $lignes = preg_split('/\r\n|\r|\n/', $texte) ?: [];
  $index = 0;
  foreach ($lignes as $ligne) {
    $ligne = trim($ligne);
    if ($ligne === '') { continue; }
    $fond = ($index % 2 === 0) ? '#ffffff' : '#faf6ee';
    if (preg_match('/^([^:]{2,70}?)\s*:\s*(.+)$/u', $ligne, $m) && stripos($m[1], 'http') === false) {
      $estPrix = stripos($m[1], 'prix') !== false;
      if ($estPrix) { $fond = '#5c0a12'; }
      $couleurLibelle = $estPrix ? '#d9b45b' : '#5c0a12';
      $couleurValeur = $estPrix ? '#ffffff' : '#2b2320';
      $poids = $estPrix ? '700' : '600';
      $html .= '<tr style="background:' . $fond . ';">'
        . '<td style="padding:11px 16px;border-bottom:1px solid #eadfc8;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.45;color:' . $couleurLibelle . ';font-weight:700;width:38%;vertical-align:top;">' . echapper(trim($m[1])) . '</td>'
        . '<td style="padding:11px 16px;border-bottom:1px solid #eadfc8;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.45;color:' . $couleurValeur . ';font-weight:' . $poids . ';vertical-align:top;">' . echapper(trim($m[2])) . '</td></tr>';
    } else {
      $html .= '<tr style="background:' . $fond . ';"><td colspan="2" style="padding:11px 16px;border-bottom:1px solid #eadfc8;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:#2b2320;">' . echapper($ligne) . '</td></tr>';
    }
    $index++;
  }
  return $html;
}

function construireHtml(string $titre, string $introduction, string $numero, string $texte, string $expediteur): string {
  return '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . echapper($titre) . ' — ' . ENTREPRISE . '</title></head>'
    . '<body style="margin:0;padding:0;background:#f3ede2;">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3ede2;padding:28px 12px;"><tr><td align="center">'
    . '<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="width:100%;max-width:640px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 8px 30px rgba(60,10,18,.16);">'
    . '<tr><td style="background:#5c0a12;padding:26px 30px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
    . '<td width="78" valign="middle"><img src="' . LOGO_URL . '" width="64" height="69" alt="Logo Lyon Transport VTC" style="display:block;width:64px;height:auto;border:2px solid #c9a24b;border-radius:50%;background:#ffffff;"></td>'
    . '<td valign="middle" style="font-family:Georgia,serif;color:#ffffff;"><div style="font-size:28px;line-height:1.15;font-weight:700;letter-spacing:.4px;">Lyon Transport</div>'
    . '<div style="font-family:Arial,Helvetica,sans-serif;font-size:13px;letter-spacing:2.2px;text-transform:uppercase;color:#d9b45b;margin-top:5px;">Chauffeur VTC à Lyon</div></td>'
    . '<td valign="middle" align="right" style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6;color:#ffffff;"><a href="tel:+33644071440" style="color:#ffffff;text-decoration:none;font-weight:700;">' . TELEPHONE_ENTREPRISE . '</a><br><a href="mailto:' . echapper($expediteur) . '" style="color:#e8d5a8;text-decoration:none;">' . echapper($expediteur) . '</a></td>'
    . '</tr></table></td></tr>'
    . '<tr><td style="height:5px;background:#c9a24b;font-size:0;line-height:0;">&nbsp;</td></tr>'
    . '<tr><td style="padding:30px 30px 8px;font-family:Arial,Helvetica,sans-serif;">'
    . '<div style="display:inline-block;background:#f7ecd2;color:#5c0a12;border:1px solid #d9b45b;border-radius:999px;padding:6px 13px;font-size:13px;font-weight:700;">Demande n° ' . echapper($numero) . '</div>'
    . '<h1 style="font-family:Georgia,serif;font-size:27px;line-height:1.25;color:#5c0a12;margin:16px 0 10px;">' . echapper($titre) . '</h1>'
    . '<p style="font-size:15px;line-height:1.65;color:#4a3f3a;margin:0 0 22px;">' . echapper($introduction) . '</p>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #eadfc8;border-radius:10px;overflow:hidden;">' . lignesHtml($texte) . '</table>'
    . '<p style="font-size:14px;line-height:1.6;color:#5c0a12;background:#faf6ee;border-left:4px solid #c9a24b;padding:12px 15px;margin:20px 0 24px;"><strong>Prix hors péage :</strong> le prix indiqué ne comprend pas les éventuels frais de péage, qui restent à la charge du client.</p>'
    . '</td></tr>'
    . '<tr><td style="background:#3d060c;padding:24px 30px;text-align:center;font-family:Arial,Helvetica,sans-serif;color:#e8d5a8;font-size:13px;line-height:1.7;">'
    . '<div style="font-family:Georgia,serif;font-size:18px;color:#ffffff;font-weight:700;">Lyon Transport</div>'
    . 'Chauffeur VTC à Lyon &nbsp;·&nbsp; <a href="tel:+33644071440" style="color:#ffffff;text-decoration:none;">' . TELEPHONE_ENTREPRISE . '</a> &nbsp;·&nbsp; <a href="mailto:' . echapper($expediteur) . '" style="color:#e8d5a8;text-decoration:none;">' . echapper($expediteur) . '</a><br>'
    . '<a href="' . SITE_URL . '" style="color:#d9b45b;text-decoration:none;">vtc.lyon-transport.fr</a><br>'
    . '<span style="color:#cbbfa9;">' . MENTION_TVA . '</span>'
    . '</td></tr></table></td></tr></table></body></html>';
}

function piedTexte(string $expediteur): string {
  return "\n\n--\nLyon Transport — Chauffeur VTC à Lyon\nTéléphone : " . TELEPHONE_ENTREPRISE . "\nE-mail : " . $expediteur . "\nSite : " . SITE_URL . "\n" . MENTION_TVA . "\nPrix hors péage.";
}

function envoyerEmailHtml(string $destinataire, string $sujet, string $texte, string $html, string $expediteur, string $repondreA): bool {
  $frontiere = '=_' . bin2hex(random_bytes(16));
  $entetes = [
    'From: Lyon Transport VTC <' . $expediteur . '>',
    'MIME-Version: 1.0',
    'Content-Type: multipart/alternative; boundary="' . $frontiere . '"',
    'X-Mailer: Lyon Transport VTC',
  ];
  if ($repondreA !== '') { $entetes[] = 'Reply-To: ' . $repondreA; }
  $corps = '--' . $frontiere . "\r\n"
    . "Content-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
    . chunk_split(base64_encode($texte))
    . '--' . $frontiere . "\r\n"
    . "Content-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
    . chunk_split(base64_encode($html))
    . '--' . $frontiere . "--\r\n";
  return mail($destinataire, $sujet, $corps, implode("\r\n", $entetes), '-f' . $expediteur);
}

$destinataire = 'basseler2001@yahoo.com';
$expediteur = 'contact@lyon-transport.fr';
$sujet = 'Demande VTC ' . $numero;
$introduction = 'Une nouvelle demande de réservation vient d’être reçue depuis le site VTC. Voici le détail complet de la demande :';
$texteChauffeur = $introduction . "\n\n" . $texte . piedTexte($expediteur);
$htmlChauffeur = construireHtml('Nouvelle demande VTC', $introduction, $numero, $texte, $expediteur);
$ok = envoyerEmailHtml($destinataire, $sujet, $texteChauffeur, $htmlChauffeur, $expediteur, $email);
if (!$ok) { http_response_code(502); echo json_encode(['ok'=>false,'erreur'=>'Le serveur de messagerie a refusé l’envoi']); exit; }

$confirmation = false;
if ($email !== '') {
  $introductionClient = 'Bonjour ' . $nom . ', votre demande VTC ' . $numero . ' a bien été transmise au chauffeur. Il vous recontactera très vite pour confirmer votre course. Voici le récapitulatif de votre demande :';
  $texteClient = $introductionClient . "\n\n" . $texte . piedTexte($expediteur);
  $htmlClient = construireHtml('Confirmation de votre demande VTC', $introductionClient, $numero, $texte, $expediteur);
  $confirmation = envoyerEmailHtml($email, 'Confirmation de votre demande VTC ' . $numero, $texteClient, $htmlClient, $expediteur, $expediteur);
}
echo json_encode(['ok'=>true,'confirmation'=>$confirmation]);
