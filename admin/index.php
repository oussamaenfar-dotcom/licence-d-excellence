<?php
require __DIR__ . '/../config.php';
session_start();

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

/* ---- Déconnexion ---- */
if (isset($_GET['logout'])) { $_SESSION = []; session_destroy(); header('Location: index.php'); exit; }

/* ---- Connexion ---- */
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if (hash_equals(ADMIN_USER, $_POST['user'] ?? '') && hash_equals(ADMIN_PASS, $_POST['pass'] ?? '')) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['csrf']  = bin2hex(random_bytes(16));
        header('Location: index.php'); exit;
    }
    $err = 'Identifiant ou mot de passe incorrect.';
}
$logged = !empty($_SESSION['admin']);

/* ---- Actions (traiter / rouvrir / supprimer) ---- */
if ($logged && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(403); exit('Jeton invalide'); }
    $id = (int)($_POST['id'] ?? 0);
    $pdo = db();
    switch ($_POST['action']) {
        case 'traitee':
            $pdo->prepare("UPDATE questions SET statut='traitee', traitee_le=NOW(), note_interne=? WHERE id=?")
                ->execute([trim($_POST['note'] ?? '') ?: null, $id]); break;
        case 'nouvelle':
            $pdo->prepare("UPDATE questions SET statut='nouvelle', traitee_le=NULL WHERE id=?")->execute([$id]); break;
        case 'supprimer':
            $pdo->prepare('DELETE FROM questions WHERE id=?')->execute([$id]); break;
    }
    header('Location: index.php?' . http_build_query(array_filter(['f' => $_GET['f'] ?? '', 'q' => $_GET['q'] ?? '']))); exit;
}

/* ---- Données ---- */
$rows = []; $stats = ['total' => 0, 'nouvelle' => 0, 'traitee' => 0]; $dberr = '';
$f = $_GET['f'] ?? ''; $q = trim($_GET['q'] ?? '');
if ($logged) {
    try {
        $pdo = db();
        foreach ($pdo->query('SELECT statut, COUNT(*) c FROM questions GROUP BY statut') as $r) {
            $stats[$r['statut']] = (int)$r['c']; $stats['total'] += (int)$r['c'];
        }
        $sql = 'SELECT * FROM questions WHERE 1'; $par = [];
        if (in_array($f, ['nouvelle', 'traitee'], true)) { $sql .= ' AND statut=?'; $par[] = $f; }
        if ($q !== '') { $sql .= ' AND (nom LIKE ? OR email LIKE ? OR message LIKE ?)'; array_push($par, "%$q%", "%$q%", "%$q%"); }
        $st = $pdo->prepare($sql . ' ORDER BY created_at DESC'); $st->execute($par); $rows = $st->fetchAll();
    } catch (Throwable $e) { $dberr = 'Connexion à la base impossible : démarre MySQL dans XAMPP et importe le fichier SQL.'; }
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Administration – Licence d’Excellence</title>
<link rel="icon" type="image/jpeg" href="../images/logo-licence.jpg">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600&family=Playfair+Display:ital,wght@0,500;0,600;1,500&display=swap" rel="stylesheet">
<style>
:root{--ivory:#F8F3ED;--white:#fff;--ink:#142B4C;--muted:#4B5F7C;--crimson:#800F32;--champagne:#E8D3BD;--accent:#A8774C;--border:#E6D6C3;--tint:rgba(128,15,50,.08);--shadow:0 10px 30px rgba(20,43,76,.08)}
*{box-sizing:border-box}
body{margin:0;background:var(--ivory);color:var(--ink);font-family:'Plus Jakarta Sans',sans-serif;line-height:1.6}
a{color:var(--crimson)}
.container{max-width:1100px;margin:0 auto;padding:0 24px}
header{background:var(--white);border-bottom:1px solid var(--border);box-shadow:var(--shadow)}
header .container{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:84px}
.brand{display:flex;align-items:center;gap:14px;text-decoration:none;color:var(--ink)}
.brand img{height:52px}
.brand span{font-family:'Playfair Display',serif;font-size:20px;font-weight:600}
h1{font-family:'Playfair Display',serif;font-weight:500;color:var(--crimson);font-size:38px;margin:40px 0 6px}
h1 em{color:var(--accent);font-style:italic}
.eyebrow{font-size:12px;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:var(--accent)}
.btn{display:inline-block;background:var(--ink);color:#fff;border:1px solid var(--ink);border-radius:10px;padding:10px 20px;font:600 13px 'Plus Jakarta Sans',sans-serif;letter-spacing:.06em;text-decoration:none;cursor:pointer;transition:.3s}
.btn:hover{background:var(--crimson);border-color:var(--crimson)}
.btn-solid{background:var(--crimson);border-color:var(--crimson)}
.btn-solid:hover{background:#650C28;border-color:#650C28}
.btn-ghost{background:transparent;color:var(--ink)}
.btn-ghost:hover{color:#fff}
.btn-sm{padding:7px 14px;font-size:12px}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin:28px 0}
.stat{background:var(--white);border:1px solid var(--border);border-radius:16px;padding:22px 26px;box-shadow:var(--shadow)}
.stat b{display:block;font:500 40px 'Playfair Display',serif;color:var(--crimson)}
.stat small{font-size:12px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--muted)}
.toolbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:22px}
.toolbar input{flex:1;min-width:200px;padding:11px 16px;border:1px solid var(--border);border-radius:10px;background:var(--white);font:400 14px 'Plus Jakarta Sans',sans-serif;color:var(--ink)}
.toolbar input:focus,.field input:focus,textarea:focus{outline:none;border-color:var(--crimson)}
.tabs a{display:inline-block;padding:8px 16px;border-radius:999px;border:1px solid var(--border);background:var(--white);text-decoration:none;color:var(--ink);font-size:13px;font-weight:500;margin-right:6px}
.tabs a.on{background:var(--crimson);border-color:var(--crimson);color:#fff}
.card{background:var(--white);border:1px solid var(--border);border-left:4px solid var(--crimson);border-radius:16px;padding:24px 28px;margin-bottom:18px;box-shadow:var(--shadow)}
.card.done{border-left-color:var(--accent);opacity:.92}
.card-top{display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;margin-bottom:10px}
.card h3{margin:0;font:600 18px 'Playfair Display',serif;color:var(--ink)}
.meta{font-size:13px;color:var(--muted)}
.badge{display:inline-block;padding:3px 12px;border-radius:999px;font-size:11px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;background:var(--tint);color:var(--crimson)}
.badge.done{background:rgba(232,211,189,.6);color:#7a5232}
.sujet{font-size:12px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--accent);margin-bottom:6px}
.msg{white-space:pre-wrap;margin:10px 0 16px}
.actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.actions form{display:inline-flex;gap:8px;align-items:center;margin:0}
textarea{padding:8px 12px;border:1px solid var(--border);border-radius:10px;font:400 13px 'Plus Jakarta Sans',sans-serif;width:220px;height:38px;resize:vertical;color:var(--ink)}
.note{background:var(--tint);border-radius:10px;padding:8px 14px;font-size:13px;margin-bottom:12px}
.empty,.alert{background:var(--white);border:1px dashed var(--border);border-radius:16px;padding:40px;text-align:center;color:var(--muted)}
.alert{border:1px solid var(--crimson);color:var(--crimson);background:var(--tint);padding:16px 22px;text-align:left;margin-top:24px;border-radius:10px}
.login{max-width:440px;margin:70px auto;background:var(--white);border:1px solid var(--border);border-radius:16px;padding:40px;box-shadow:var(--shadow)}
.login h1{font-size:30px;margin-top:6px}
.field{margin:22px 0}
.field label{display:block;font-size:12px;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--crimson);margin-bottom:6px}
.field input{width:100%;padding:10px 2px;border:none;border-bottom:1.5px solid var(--border);background:transparent;font:400 16px 'Plus Jakarta Sans',sans-serif;color:var(--ink)}
footer{text-align:center;color:var(--muted);font-size:12px;margin:50px 0 30px}
@media(max-width:640px){.stats{grid-template-columns:1fr}h1{font-size:30px}}
</style>
</head>
<body>
<header>
  <div class="container">
    <a class="brand" href="../index.html"><img src="../images/logo-fsjp.jpg" alt="FSJES"><span>Licence d’Excellence</span></a>
    <?php if ($logged): ?><div><a class="btn btn-ghost btn-sm" href="../index.html">Voir le site</a> <a class="btn btn-sm" href="?logout=1">Déconnexion</a></div><?php endif; ?>
  </div>
</header>

<?php if (!$logged): ?>
  <div class="login">
    <span class="eyebrow">Espace administration</span>
    <h1>Connexion</h1>
    <?php if ($err): ?><div class="alert"><?= $h($err) ?></div><?php endif; ?>
    <form method="post">
      <div class="field"><label for="u">Identifiant</label><input id="u" name="user" required autofocus></div>
      <div class="field"><label for="p">Mot de passe</label><input id="p" type="password" name="pass" required></div>
      <button class="btn btn-solid" name="login" value="1">Se connecter</button>
    </form>
  </div>
<?php else: ?>
<main class="container">
  <span class="eyebrow" style="display:block;margin-top:36px">Espace administration</span>
  <h1>Questions <em>des candidats</em></h1>

  <?php if ($dberr): ?><div class="alert"><?= $h($dberr) ?></div><?php endif; ?>

  <div class="stats">
    <div class="stat"><b><?= $stats['total'] ?></b><small>Total</small></div>
    <div class="stat"><b><?= $stats['nouvelle'] ?></b><small>Nouvelles</small></div>
    <div class="stat"><b><?= $stats['traitee'] ?></b><small>Traitées</small></div>
  </div>

  <form class="toolbar" method="get">
    <div class="tabs">
      <a href="?" class="<?= $f === '' ? 'on' : '' ?>">Toutes</a>
      <a href="?f=nouvelle" class="<?= $f === 'nouvelle' ? 'on' : '' ?>">Nouvelles</a>
      <a href="?f=traitee" class="<?= $f === 'traitee' ? 'on' : '' ?>">Traitées</a>
    </div>
    <input type="hidden" name="f" value="<?= $h($f) ?>">
    <input type="search" name="q" value="<?= $h($q) ?>" placeholder="Rechercher un nom, e-mail ou mot du message…">
    <button class="btn btn-solid btn-sm">Rechercher</button>
  </form>

  <?php if (!$rows && !$dberr): ?><div class="empty">Aucune question pour le moment.</div><?php endif; ?>

  <?php foreach ($rows as $r): $done = $r['statut'] === 'traitee'; ?>
    <article class="card <?= $done ? 'done' : '' ?>">
      <div class="card-top">
        <div>
          <div class="sujet"><?= $h($r['sujet']) ?></div>
          <h3><?= $h($r['nom']) ?></h3>
          <div class="meta"><a href="mailto:<?= $h($r['email']) ?>?subject=<?= rawurlencode('Re: Licence d’Excellence – ' . $r['sujet']) ?>"><?= $h($r['email']) ?></a> · <?= $h(date('d/m/Y H:i', strtotime($r['created_at']))) ?></div>
        </div>
        <div><span class="badge <?= $done ? 'done' : '' ?>"><?= $done ? 'Traitée' : 'Nouvelle' ?></span></div>
      </div>
      <p class="msg"><?= $h($r['message']) ?></p>
      <?php if ($r['note_interne']): ?><div class="note"><strong>Note :</strong> <?= $h($r['note_interne']) ?></div><?php endif; ?>
      <div class="actions">
        <a class="btn btn-sm" href="mailto:<?= $h($r['email']) ?>?subject=<?= rawurlencode('Re: Licence d’Excellence – ' . $r['sujet']) ?>">Répondre par e-mail</a>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <?php if ($done): ?>
            <button class="btn btn-ghost btn-sm" name="action" value="nouvelle">Rouvrir</button>
          <?php else: ?>
            <textarea name="note" placeholder="Note interne (facultatif)"></textarea>
            <button class="btn btn-solid btn-sm" name="action" value="traitee">Marquer traitée</button>
          <?php endif; ?>
        </form>
        <form method="post" onsubmit="return confirm('Supprimer cette question ?')">
          <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-ghost btn-sm" name="action" value="supprimer">Supprimer</button>
        </form>
      </div>
    </article>
  <?php endforeach; ?>
</main>
<?php endif; ?>
<footer>© Licence d’Excellence – Université Cadi Ayyad · FSJES El Kelaâ des Sraghna</footer>
</body>
</html>
