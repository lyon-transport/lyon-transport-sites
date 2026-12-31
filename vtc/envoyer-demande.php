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
$destinataire = 'basseler2001@yahoo.com';
$expediteur = 'no-reply@lyon-transport.fr';
$sujet = 'Demande VTC ' . $numero;
$entetes = "From: Lyon Transport VTC <" . $expediteur . ">\r\n";
if ($email !== '') $entetes .= 'Reply-To: ' . $email . "\r\n";
$entetes .= "Content-Type: text/plain; charset=utf-8\r\n";
$ok = mail($destinataire, $sujet, $texte, $entetes, '-f' . $expediteur);
if (!$ok) { http_response_code(502); echo json_encode(['ok'=>false,'erreur'=>'Le serveur de messagerie a refusé l\'envoi']); exit; }
$confirmation = false;
if ($email !== '') {
  $corps = "Bonjour " . $nom . ",\n\nVotre demande VTC " . $numero . " a bien été transmise au chauffeur. Il vous confirmera la réservation et le prix définitif.\n\n" . $texte . "\n\nLyon Transport VTC — 06 44 07 14 40";
  $confirmation = mail($email, 'Confirmation de votre demande VTC ' . $numero, $corps, $entetes, '-f' . $expediteur);
}
echo json_encode(['ok'=>true,'confirmation'=>$confirmation]);
