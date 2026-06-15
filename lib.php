<?php
/* ============================================================
   GEST'IMMO — Bibliothèque commune (sécurité, SEO, markdown,
   en-tête/pied de page partagés). Incluse par toutes les pages.
   ============================================================ */
require_once __DIR__ . '/db.php';

/* ---------------- Session sécurisée ---------------- */
function boot_session() {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name(SESSION_NAME);
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'secure' => $secure, 'samesite' => 'Lax',
    ]);
    session_start();
}

/* ---------------- Échappement HTML ---------------- */
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* ---------------- Protection CSRF ---------------- */
function csrf_token(){
    boot_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(){ return '<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'; }
function csrf_check(){
    boot_session();
    $t = $_POST['csrf'] ?? '';
    if (!$t || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(400); exit('Requête invalide (jeton de sécurité manquant).');
    }
}

/* ---------------- Authentification ---------------- */
function current_admin(){ boot_session(); return $_SESSION['admin'] ?? null; }
function require_login(){ if (!current_admin()){ header('Location: /admin/login.php'); exit; } }
function login_attempt($user, $pass){
    $st = db()->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
    $st->execute([$user]);
    $a = $st->fetch();
    if ($a && password_verify($pass, $a['password_hash'])){
        boot_session();
        session_regenerate_id(true);
        $_SESSION['admin'] = ['id'=>(int)$a['id'], 'username'=>$a['username']];
        return true;
    }
    return false;
}
function do_logout(){
    boot_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------------- Anti-bruteforce du login (par IP, persistant) ----------------
   Le compteur en session était contournable (il suffit de ne pas renvoyer le
   cookie). On limite donc par IP via un petit fichier, indépendant de la session. */
function _login_throttle_file(){
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
    return sys_get_temp_dir() . '/gimmo_lg_' . hash('sha256', $ip);
}
function login_blocked(){
    $f = _login_throttle_file();
    if (!is_file($f)) return false;
    $d = json_decode(@file_get_contents($f), true);
    if (!is_array($d)) return false;
    if ((time() - ($d['first'] ?? 0)) > 900) return false; // fenêtre de 15 min expirée
    return ($d['count'] ?? 0) >= 10;                        // max 10 essais / 15 min
}
function login_register_fail(){
    $f = _login_throttle_file();
    $d = is_file($f) ? json_decode(@file_get_contents($f), true) : null;
    if (!is_array($d) || (time() - ($d['first'] ?? 0)) > 900) $d = ['first'=>time(), 'count'=>0];
    $d['count'] = ($d['count'] ?? 0) + 1;
    @file_put_contents($f, json_encode($d), LOCK_EX);
    usleep(300000); // 0,3 s : ralentit nettement un bruteforce
}
function login_reset_throttle(){ $f = _login_throttle_file(); if (is_file($f)) @unlink($f); }

/* ---------------- Slugs & dates ---------------- */
function slugify($s){
    $s = (string)$s;
    if (function_exists('iconv')) { $t=@iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s); if($t!==false) $s=$t; }
    $s = strtolower($s);
    $s = preg_replace('/[^a-z0-9]+/','-',$s);
    $s = trim($s,'-');
    return $s !== '' ? substr($s,0,190) : 'article';
}
function unique_slug($base, $ignore_id = 0){
    $base = slugify($base); $slug = $base; $i = 2;
    while (true) {
        $st = db()->prepare('SELECT id FROM articles WHERE slug = ? AND id <> ? LIMIT 1');
        $st->execute([$slug, $ignore_id]);
        if (!$st->fetch()) return $slug;
        $slug = $base.'-'.$i; $i++;
    }
}
function fr_date($dt){
    if (!$dt) return '';
    $ts = strtotime($dt);
    $mois = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    return (int)date('j',$ts).' '.$mois[(int)date('n',$ts)].' '.date('Y',$ts);
}
function reading_time($md){
    $w = str_word_count(strip_tags((string)$md));
    return max(1, (int)round($w/200));
}
function article_url($slug){ return SITE_URL.'/blog/'.$slug; }

/* ---------------- Markdown -> HTML (sous-ensemble sûr) ---------------- */
function md_safe_url($u){
    $u = trim((string)$u);
    if ($u === '') return '';
    if (preg_match('#^(https?://|mailto:|/|\#)#i', $u)) return $u;          // absolus/ancres
    if (preg_match('#^[a-z0-9._\-/]+(\?[a-z0-9=&._\-/%]*)?$#i', $u)) return $u; // relatifs simples
    return ''; // rejette javascript:, data:, etc.
}
function md_inline($s){
    // code en ligne
    $s = preg_replace_callback('/`([^`]+)`/', function($m){ return '<code>'.$m[1].'</code>'; }, $s);
    // images ![alt](src)
    $s = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function($m){
        $u = md_safe_url($m[2]); return $u ? '<img src="'.$u.'" alt="'.$m[1].'" loading="lazy">' : '';
    }, $s);
    // liens [texte](url)
    $s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function($m){
        $u = md_safe_url($m[2]); if(!$u) return $m[1];
        $ext = preg_match('#^https?://#i',$u) ? ' target="_blank" rel="noopener noreferrer"' : '';
        return '<a href="'.$u.'"'.$ext.'>'.$m[1].'</a>';
    }, $s);
    $s = preg_replace('/\*\*([^*]+)\*\*/','<strong>$1</strong>',$s);   // gras
    $s = preg_replace('/(?<!\*)\*([^*\s][^*]*)\*(?!\*)/','<em>$1</em>',$s); // italique *
    $s = preg_replace('/_([^_]+)_/','<em>$1</em>',$s);                 // italique _
    return $s;
}
function md_to_html($text){
    $text = str_replace(["\r\n","\r"], "\n", (string)$text);
    $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');  // neutralise tout HTML brut saisi
    $lines = explode("\n", $text);
    $n = count($lines); $i = 0; $out = []; $para = [];
    $flush = function() use (&$para, &$out){
        if ($para){ $out[] = '<p>'.md_inline(implode(' ', $para)).'</p>'; $para = []; }
    };
    while ($i < $n){
        $raw = $lines[$i]; $t = trim($raw);
        if (preg_match('/^```/', $t)){                 // bloc de code
            $flush(); $code=[]; $i++;
            while ($i<$n && !preg_match('/^```/', trim($lines[$i]))){ $code[]=$lines[$i]; $i++; }
            $i++; $out[]='<pre><code>'.implode("\n",$code).'</code></pre>'; continue;
        }
        if ($t === ''){ $flush(); $i++; continue; }
        if (preg_match('/^(#{1,6})\s+(.*)$/', $t, $m)){ $flush(); $l=strlen($m[1]); $out[]='<h'.$l.'>'.md_inline(trim($m[2])).'</h'.$l.'>'; $i++; continue; }
        if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $t)){ $flush(); $out[]='<hr>'; $i++; continue; }
        if (preg_match('/^>\s?(.*)$/', $t)){           // citation
            $flush(); $bq=[];
            while ($i<$n && preg_match('/^>\s?(.*)$/', trim($lines[$i]), $mm)){ $bq[]=$mm[1]; $i++; }
            $out[]='<blockquote>'.md_inline(implode(' ',$bq)).'</blockquote>'; continue;
        }
        if (preg_match('/^[-*+]\s+(.*)$/', $t)){        // liste à puces
            $flush(); $items=[];
            while ($i<$n && preg_match('/^[-*+]\s+(.*)$/', trim($lines[$i]), $mm)){ $items[]='<li>'.md_inline($mm[1]).'</li>'; $i++; }
            $out[]='<ul>'.implode('',$items).'</ul>'; continue;
        }
        if (preg_match('/^\d+\.\s+(.*)$/', $t)){        // liste numérotée
            $flush(); $items=[];
            while ($i<$n && preg_match('/^\d+\.\s+(.*)$/', trim($lines[$i]), $mm)){ $items[]='<li>'.md_inline($mm[1]).'</li>'; $i++; }
            $out[]='<ol>'.implode('',$items).'</ol>'; continue;
        }
        if (preg_match('/^!\[([^\]]*)\]\(([^)\s]+)\)$/', $t, $m)){  // image seule -> figure
            $flush(); $u=md_safe_url($m[2]);
            if ($u) $out[]='<figure class="article-figure"><img src="'.$u.'" alt="'.$m[1].'" loading="lazy"></figure>';
            $i++; continue;
        }
        $para[] = $t; $i++;
    }
    $flush();
    return implode("\n", $out);
}

/* ---------------- <head> optimisé SEO ---------------- */
function render_head($o){
    $title = $o['title'] ?? SITE_NAME;
    $desc  = $o['description'] ?? '';
    $canon = $o['canonical'] ?? (SITE_URL . strtok($_SERVER['REQUEST_URI'] ?? '/', '?'));
    $img   = $o['image'] ?? (SITE_URL.'/assets/logo-gestimmo.png');
    $type  = $o['type'] ?? 'website';
    $noindex = !empty($o['noindex']);
    echo "<!doctype html>\n<html lang=\"fr\">\n<head>\n";
    echo '<meta charset="utf-8">'."\n";
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">'."\n";
    echo '<title>'.e($title).'</title>'."\n";
    if ($desc) echo '<meta name="description" content="'.e($desc).'">'."\n";
    echo '<link rel="canonical" href="'.e($canon).'">'."\n";
    echo '<meta name="robots" content="'.($noindex?'noindex, nofollow':'index, follow, max-image-preview:large').'">'."\n";
    echo '<link rel="icon" type="image/x-icon" href="/assets/cle.ico">'."\n";
    echo '<meta property="og:site_name" content="'.e(SITE_NAME).'">'."\n";
    echo '<meta property="og:locale" content="fr_FR">'."\n";
    echo '<meta property="og:type" content="'.e($type).'">'."\n";
    echo '<meta property="og:title" content="'.e($title).'">'."\n";
    if ($desc) echo '<meta property="og:description" content="'.e($desc).'">'."\n";
    echo '<meta property="og:url" content="'.e($canon).'">'."\n";
    echo '<meta property="og:image" content="'.e($img).'">'."\n";
    echo '<meta name="twitter:card" content="summary_large_image">'."\n";
    echo '<meta name="twitter:title" content="'.e($title).'">'."\n";
    if ($desc) echo '<meta name="twitter:description" content="'.e($desc).'">'."\n";
    echo '<meta name="twitter:image" content="'.e($img).'">'."\n";
    if ($type === 'article') {
        if (!empty($o['published'])) echo '<meta property="article:published_time" content="'.e(date('c', strtotime($o['published']))).'">'."\n";
        if (!empty($o['modified']))  echo '<meta property="article:modified_time" content="'.e(date('c', strtotime($o['modified']))).'">'."\n";
        if (!empty($o['author']))    echo '<meta property="article:author" content="'.e($o['author']).'">'."\n";
    }
    echo '<link rel="preload" href="/assets/fonts/geist-400-latin.woff2" as="font" type="font/woff2" crossorigin>'."\n";
    echo '<script>document.documentElement.style.visibility=\'hidden\'</script>'."\n"; // anti-FOUC
    echo '<link rel="stylesheet" href="/assets/fonts.css">'."\n";
    echo '<link rel="stylesheet" href="/assets/styles.css?v=5">'."\n";
    echo '<link rel="stylesheet" href="/assets/blog.css?v=1">'."\n";
    echo '<script>document.documentElement.style.visibility=\'visible\'</script>'."\n"; // révèle après le CSS
    if (!empty($o['jsonld'])) {
        echo '<script type="application/ld+json">'.json_encode($o['jsonld'], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>'."\n";
    }
    echo "</head>\n";
}

/* ---------------- En-tête du site (identique au reste) ---------------- */
function site_header($active=''){
    $a = function($k) use ($active){ return $active===$k ? ' nav-active' : ''; };
    ?>
<header class="header"><div class="wrap inner">
  <a class="brand" href="/"><img src="/assets/logo-gestimmo.png" alt="GEST'IMMO"></a>
  <nav class="nav">
    <div class="nav-item has-menu">
      <a href="/pages/investir-neuf.html" class="nav-link">Investir</a>
      <div class="mega">
        <span class="mega-h">Acheter · Investir</span>
        <a href="/pages/investir-neuf.html">Immobilier neuf<i>›</i></a>
        <a href="/pages/investir-ancien.html">Immobilier ancien<i>›</i></a>
        <a href="/pages/viager.html">Viager occupé &amp; libre<i>›</i></a>
      </div>
    </div>
    <div class="nav-item has-menu">
      <a href="/pages/vendre.html" class="nav-link">Vendre</a>
      <div class="mega">
        <span class="mega-h">Vendre · Estimer</span>
        <a href="/pages/vendre.html">Vendre un bien<i>›</i></a>
        <a href="/pages/estimation.html">Estimer mon bien<i>›</i></a>
      </div>
    </div>
    <div class="nav-item has-menu">
      <a href="/pages/gestion-locative.html" class="nav-link">Gestion</a>
      <div class="mega">
        <span class="mega-h">Gérer mon bien</span>
        <a href="/pages/gestion-locative.html">Gestion locative complète<i>›</i></a>
        <a href="/pages/gestion-technique.html">Gestion technique<i>›</i></a>
        <a href="/pages/services-a-la-carte.html">Services à la carte<i>›</i></a>
        <a href="/pages/syndic.html">Syndic à la carte<i>›</i></a>
      </div>
    </div>
    <a href="/pages/assurances.html" class="nav-link">Assurances</a>
    <a href="/blog" class="nav-link<?= $a('blog') ?>">Actualités</a>
    <a href="/pages/a-propos.html" class="nav-link">À propos</a>
  </nav>
  <div class="header-cta">
    <a href="/pages/contact.html" class="btn btn-ghost btn-sm">Être rappelé</a>
    <a href="/pages/vendre.html" class="btn btn-primary btn-sm">Estimer mon bien</a>
  </div>
  <button class="menu-trigger btn btn-ghost btn-sm">Menu</button>
</div></header>
<?php
}

/* ---------------- Pied de page du site ---------------- */
function site_footer(){
    ?>
<footer class="footer"><div class="wrap">
  <div class="top">
    <div class="brand-block">
      <div class="logo"><img src="/assets/logo-gestimmo.png" alt="GEST'IMMO"></div>
      <p><?= e(SITE_TAGLINE) ?>. 12 expertises sous un même toit pour protéger et valoriser votre patrimoine.</p>
    </div>
    <div>
      <h6>Investir</h6>
      <ul>
        <li><a href="/pages/investir-neuf.html">Immobilier neuf</a></li>
        <li><a href="/pages/investir-ancien.html">Immobilier ancien</a></li>
        <li><a href="/pages/viager.html">Viager</a></li>
        <li><a href="/pages/vendre.html">Vendre un bien</a></li>
      </ul>
    </div>
    <div>
      <h6>Gestion</h6>
      <ul>
        <li><a href="/pages/gestion-locative.html">Gestion locative</a></li>
        <li><a href="/pages/gestion-technique.html">Gestion technique</a></li>
        <li><a href="/pages/services-a-la-carte.html">Services à la carte</a></li>
        <li><a href="/pages/syndic.html">Syndic à la carte</a></li>
      </ul>
    </div>
    <div>
      <h6>Le réseau</h6>
      <ul>
        <li><a href="/blog">Actualités</a></li>
        <li><a href="/pages/a-propos.html">À propos</a></li>
        <li><a href="/pages/assurances.html">Assurances</a></li>
        <li><a href="/pages/contact.html">Contact</a></li>
      </ul>
    </div>
  </div>
  <div class="bottom">
    <div>© <?= date('Y') ?> <?= e(SITE_NAME) ?> · Tous droits réservés</div>
    <div class="legal">
      <a href="/blog">Actualités</a>
      <a href="/pages/bareme-honoraires.html">Barème d'honoraires</a>
      <a href="/pages/mentions-legales.html">Mentions légales</a>
    </div>
  </div>
</div></footer>
<script defer src="/assets/ui.js?v=2"></script>
<?php
}
