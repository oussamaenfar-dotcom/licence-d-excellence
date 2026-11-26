<?php
/* Reçoit le formulaire de contact et l'enregistre dans MySQL */
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

function out(bool $ok, string $msg, int $code = 200): void {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Méthode non autorisée.', 405);

/* Anti-spam : champ caché rempli = robot */
if (!empty($_POST['website'])) out(true, 'Merci !');

$nom     = trim($_POST['name']    ?? '');
$email   = trim($_POST['email']   ?? '');
$sujet   = trim($_POST['sujet']   ?? '');
$message = trim($_POST['message'] ?? '');

$sujets = ['Modalités d’accès', 'Programme et modules', 'Débouchés', 'Autre question'];
if (!in_array($sujet, $sujets, true)) $sujet = 'Autre question';

if ($nom === '' || mb_strlen($nom) > 120)              out(false, 'Veuillez saisir votre nom.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL))        out(false, 'Adresse e-mail invalide.', 422);
if ($message === '' || mb_strlen($message) > 3000)     out(false, 'Votre message est vide ou trop long.', 422);

try {
    $pdo = db();
    $ip  = $_SERVER['REMOTE_ADDR'] ?? null;

    /* Limite : 5 messages / 10 min par adresse IP */
    $chk = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE ip = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)');
    $chk->execute([$ip]);
    if ((int)$chk->fetchColumn() >= 5) out(false, 'Trop de messages. Réessayez dans quelques minutes.', 429);

    $st = $pdo->prepare('INSERT INTO questions (nom, email, sujet, message, ip) VALUES (?,?,?,?,?)');
    $st->execute([$nom, $email, $sujet, $message, $ip]);
    out(true, 'Merci ! Votre question a bien été enregistrée, la faculté vous répondra par e-mail.');
} catch (Throwable $e) {
    out(false, 'Erreur serveur. Vérifiez que MySQL est démarré et que la base est importée.', 500);
}
