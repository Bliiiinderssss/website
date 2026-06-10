<?php
require_once __DIR__ . '/_guard.php';

function handle_upload($f) {
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    if (($f['size'] ?? 0) > 6 * 1024 * 1024) return ['ok'=>false,'error'=>"Image trop lourde (max 6 Mo)."];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($f['tmp_name']);
    if (!isset($allowed[$mime])) return ['ok'=>false,'error'=>"Format non supporté (JPG, PNG, WebP ou GIF)."];
    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0775, true);
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name))
        return ['ok'=>false,'error'=>"Échec de l'enregistrement de l'image."];
    return ['ok'=>true,'url'=>UPLOAD_URL . '/' . $name];
}

$id = (int)($_GET['id'] ?? 0);
$art = ['id'=>0,'title'=>'','slug'=>'','excerpt'=>'','body'=>'','cover_image'=>null,'cover_alt'=>'',
        'author'=>current_admin()['username'],'category'=>'','meta_title'=>'','meta_description'=>'','status'=>'draft'];
if ($id) {
    $st = db()->prepare("SELECT * FROM articles WHERE id = ?"); $st->execute([$id]);
    if ($row = $st->fetch()) $art = $row; else $id = 0;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title    = trim($_POST['title'] ?? '');
    $excerpt  = trim($_POST['excerpt'] ?? '');
    $body     = (string)($_POST['body'] ?? '');
    $author   = trim($_POST['author'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $metaT    = trim($_POST['meta_title'] ?? '');
    $metaD    = trim($_POST['meta_description'] ?? '');
    $coverAlt = trim($_POST['cover_alt'] ?? '');
    $slugIn   = trim($_POST['slug'] ?? '');
    $status   = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
    $cover    = $art['cover_image'];

    if ($title === '') $err = "Le titre est obligatoire.";

    if (!$err && !empty($_FILES['cover']['name']) && ($_FILES['cover']['error'] ?? 0) === UPLOAD_ERR_OK) {
        $up = handle_upload($_FILES['cover']);
        if ($up['ok']) $cover = $up['url']; else $err = $up['error'];
    }

    if (!$err) {
        $slug = unique_slug($slugIn !== '' ? $slugIn : $title, $id);
        $now  = date('Y-m-d H:i:s');
        if ($id) {
            $pub = $art['published_at'];
            if ($status === 'published' && !$pub) $pub = $now;
            db()->prepare("UPDATE articles SET slug=?,title=?,excerpt=?,body=?,cover_image=?,cover_alt=?,author=?,category=?,meta_title=?,meta_description=?,status=?,updated_at=?,published_at=? WHERE id=?")
                ->execute([$slug,$title,$excerpt,$body,$cover,$coverAlt,$author,$category,$metaT,$metaD,$status,$now,$pub,$id]);
        } else {
            $pub = $status === 'published' ? $now : null;
            db()->prepare("INSERT INTO articles (slug,title,excerpt,body,cover_image,cover_alt,author,category,meta_title,meta_description,status,created_at,updated_at,published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$slug,$title,$excerpt,$body,$cover,$coverAlt,$author,$category,$metaT,$metaD,$status,$now,$now,$pub]);
            $id = (int)db()->lastInsertId();
        }
        header('Location: /admin/edit.php?id=' . $id . '&saved=1'); exit;
    }
    $art = array_merge($art, compact('title','excerpt','body','author','category','metaT','metaD','status')
        + ['slug'=>$slugIn,'cover_image'=>$cover,'cover_alt'=>$coverAlt,'meta_title'=>$metaT,'meta_description'=>$metaD]);
}
$saved = isset($_GET['saved']);
render_head(['title' => ($id ? 'Modifier' : 'Nouvel') . ' article · Admin', 'noindex' => true]);
?>
<body class="admin-body">
<?php admin_topbar($id ? 'list' : 'new'); ?>
<main class="admin-wrap">
  <div class="admin-head">
    <h1><?= $id ? 'Modifier l\'article' : 'Nouvel article' ?></h1>
    <?php if ($id && $art['status']==='published'): ?>
      <a href="/blog/<?= e($art['slug']) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Voir en ligne ↗</a>
    <?php endif; ?>
  </div>
  <?php if ($saved): ?><div class="admin-alert ok">Article enregistré ✓</div><?php endif; ?>
  <?php if ($err): ?><div class="admin-alert ko"><?= e($err) ?></div><?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="editor">
    <?= csrf_field() ?>
    <div class="editor-grid">
      <div class="editor-main">
        <label class="f">Titre *
          <input type="text" name="title" value="<?= e($art['title']) ?>" required placeholder="Ex. : 5 conseils pour réussir son premier investissement locatif">
        </label>
        <label class="f">Chapô / résumé (affiché dans la liste + description SEO)
          <textarea name="excerpt" rows="2" maxlength="300" placeholder="Une ou deux phrases qui donnent envie de lire et résument l'article."><?= e($art['excerpt']) ?></textarea>
        </label>

        <div class="f">
          <div class="editor-toolbar" id="mdToolbar">
            <button type="button" data-md="h2">Titre</button>
            <button type="button" data-md="bold"><b>B</b></button>
            <button type="button" data-md="italic"><i>I</i></button>
            <button type="button" data-md="ul">• Liste</button>
            <button type="button" data-md="ol">1. Liste</button>
            <button type="button" data-md="quote">❝ Citation</button>
            <button type="button" data-md="link">🔗 Lien</button>
            <button type="button" data-md="img">🖼️ Image</button>
            <span class="editor-toolbar__hint">Mise en forme en Markdown</span>
          </div>
          <textarea name="body" id="mdBody" rows="20" class="editor-body" placeholder="Écris ton article ici…

## Un sous-titre

Un paragraphe avec du **gras**, de l'*italique* et un [lien](https://exemple.fr).

- un point
- un autre point"><?= e($art['body']) ?></textarea>
        </div>

        <details class="editor-preview-wrap" open>
          <summary>Aperçu</summary>
          <div class="article-body" id="mdPreview"></div>
        </details>
      </div>

      <aside class="editor-side">
        <div class="editor-box">
          <h3>Publication</h3>
          <label class="f">Statut
            <select name="status">
              <option value="draft" <?= $art['status']==='draft'?'selected':'' ?>>Brouillon (non visible)</option>
              <option value="published" <?= $art['status']==='published'?'selected':'' ?>>Publié (en ligne)</option>
            </select>
          </label>
          <button type="submit" class="btn btn-primary btn-lg" style="width:100%">Enregistrer</button>
        </div>

        <div class="editor-box">
          <h3>Image de couverture</h3>
          <?php if ($art['cover_image']): ?>
            <img class="editor-cover" src="<?= e($art['cover_image']) ?>" alt="">
          <?php endif; ?>
          <label class="f">Choisir une image (JPG, PNG, WebP — max 6 Mo)
            <input type="file" name="cover" accept="image/*">
          </label>
          <label class="f">Texte alternatif (SEO / accessibilité)
            <input type="text" name="cover_alt" value="<?= e($art['cover_alt']) ?>" placeholder="Décris l'image en quelques mots">
          </label>
        </div>

        <div class="editor-box">
          <h3>Classement</h3>
          <label class="f">Catégorie
            <input type="text" name="category" value="<?= e($art['category']) ?>" placeholder="Ex. : Investissement, Gestion, Fiscalité">
          </label>
          <label class="f">Auteur
            <input type="text" name="author" value="<?= e($art['author']) ?>">
          </label>
          <label class="f">URL personnalisée (optionnel)
            <input type="text" name="slug" value="<?= e($art['slug']) ?>" placeholder="laisser vide = généré depuis le titre">
          </label>
        </div>

        <div class="editor-box">
          <h3>Référencement (SEO)</h3>
          <label class="f">Titre SEO (optionnel)
            <input type="text" name="meta_title" value="<?= e($art['meta_title']) ?>" placeholder="Sinon le titre est utilisé">
          </label>
          <label class="f">Description SEO (optionnel)
            <textarea name="meta_description" rows="3" maxlength="300" placeholder="Sinon le chapô est utilisé"><?= e($art['meta_description']) ?></textarea>
          </label>
        </div>
      </aside>
    </div>
  </form>
</main>

<script>
/* Barre d'outils Markdown + aperçu en direct (léger, juste pour la rédaction) */
(function(){
  var ta = document.getElementById('mdBody');
  var prev = document.getElementById('mdPreview');
  var bar = document.getElementById('mdToolbar');

  function surround(before, after, placeholder){
    var s = ta.selectionStart, e = ta.selectionEnd;
    var sel = ta.value.substring(s, e) || placeholder || '';
    ta.value = ta.value.substring(0,s) + before + sel + after + ta.value.substring(e);
    ta.focus();
    ta.selectionStart = s + before.length;
    ta.selectionEnd = s + before.length + sel.length;
    render();
  }
  function linePrefix(prefix){
    var s = ta.selectionStart;
    var lineStart = ta.value.lastIndexOf('\n', s-1) + 1;
    ta.value = ta.value.substring(0,lineStart) + prefix + ta.value.substring(lineStart);
    ta.focus(); render();
  }
  bar.addEventListener('click', function(ev){
    var b = ev.target.closest('button'); if(!b) return;
    var k = b.getAttribute('data-md');
    if(k==='bold') surround('**','**','texte en gras');
    else if(k==='italic') surround('*','*','texte en italique');
    else if(k==='h2') linePrefix('## ');
    else if(k==='ul') linePrefix('- ');
    else if(k==='ol') linePrefix('1. ');
    else if(k==='quote') linePrefix('> ');
    else if(k==='link'){ var u=prompt('Adresse du lien (https://…)'); if(u) surround('[', '](' + u + ')','texte du lien'); }
    else if(k==='img'){ var u2=prompt('Adresse de l\'image (https://…)'); if(u2){ var a=prompt('Texte alternatif')||''; var s=ta.selectionStart; ta.value=ta.value.substring(0,s)+'\n!['+a+']('+u2+')\n'+ta.value.substring(s); render(); } }
  });

  // Aperçu Markdown approximatif (le rendu final exact est fait côté serveur)
  function esc(t){ return t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
  function inline(t){
    return esc(t)
      .replace(/\*\*([^*]+)\*\*/g,'<strong>$1</strong>')
      .replace(/(^|[^*])\*([^*]+)\*/g,'$1<em>$2</em>')
      .replace(/\[([^\]]+)\]\(([^)\s]+)\)/g,'<a href="$2">$1</a>');
  }
  function render(){
    var lines = ta.value.replace(/\r\n?/g,'\n').split('\n');
    var html='', para=[], i=0;
    function flush(){ if(para.length){ html+='<p>'+inline(para.join(' '))+'</p>'; para=[]; } }
    while(i<lines.length){
      var t=lines[i].trim(), m;
      if(t===''){ flush(); }
      else if(m=t.match(/^(#{1,6})\s+(.*)$/)){ flush(); var l=m[1].length; html+='<h'+l+'>'+inline(m[2])+'</h'+l+'>'; }
      else if(/^>\s?/.test(t)){ flush(); html+='<blockquote>'+inline(t.replace(/^>\s?/,''))+'</blockquote>'; }
      else if(/^[-*+]\s+/.test(t)){ flush(); var items=''; while(i<lines.length && /^[-*+]\s+/.test(lines[i].trim())){ items+='<li>'+inline(lines[i].trim().replace(/^[-*+]\s+/,''))+'</li>'; i++; } html+='<ul>'+items+'</ul>'; continue; }
      else if(/^\d+\.\s+/.test(t)){ flush(); var it2=''; while(i<lines.length && /^\d+\.\s+/.test(lines[i].trim())){ it2+='<li>'+inline(lines[i].trim().replace(/^\d+\.\s+/,''))+'</li>'; i++; } html+='<ol>'+it2+'</ol>'; continue; }
      else if(m=t.match(/^!\[([^\]]*)\]\(([^)\s]+)\)$/)){ flush(); html+='<figure class="article-figure"><img src="'+m[2]+'" alt="'+esc(m[1])+'"></figure>'; }
      else para.push(t);
      i++;
    }
    flush();
    prev.innerHTML = html || '<p style="color:#94a3b8">L\'aperçu de ton article s\'affichera ici…</p>';
  }
  ta.addEventListener('input', render);
  render();
})();
</script>
</body></html>
