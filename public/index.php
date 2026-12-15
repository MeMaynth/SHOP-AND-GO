<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function go(string $url='index.php'): never { header('Location: '.$url); exit; }
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'register') {
        $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
        if ($name && filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($pass)>=8) {
            try { $s=db()->prepare('INSERT INTO users(name,email,password) VALUES(?,?,?)');
                $s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);
                $_SESSION['user']=['id'=>(int)db()->lastInsertId(),'name'=>$name,'role'=>'customer']; go();
            } catch(PDOException $x) { $notice='Cette adresse e-mail est déjà utilisée.'; }
        } else $notice='Vérifie les champs (mot de passe : 8 caractères minimum).';
    }
    if ($action === 'login') {
        $s=db()->prepare('SELECT * FROM users WHERE email=?'); $s->execute([trim($_POST['email']??'')]); $u=$s->fetch();
        if ($u && password_verify($_POST['password']??'', $u['password'])) {
            $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'role'=>$u['role']]; go();
        } $notice='Identifiants incorrects.';
    }
    if ($action === 'add' && isset($_POST['product_id'])) {
        $id=(int)$_POST['product_id']; $_SESSION['cart'][$id]=($_SESSION['cart'][$id]??0)+1; go();
    }
    if ($action === 'qty') {
        $id=(int)$_POST['product_id']; $qty=(int)$_POST['quantity'];
        if ($qty<1) unset($_SESSION['cart'][$id]); else $_SESSION['cart'][$id]=min(20,$qty); go('?page=cart');
    }
    if ($action === 'checkout' && !empty($_SESSION['user']) && $_SESSION['cart']) {
        $pdo=db(); $pdo->beginTransaction();
        try {
            $ids=array_keys($_SESSION['cart']); $marks=implode(',',array_fill(0,count($ids),'?'));
            $s=$pdo->prepare("SELECT * FROM products WHERE active=1 AND id IN ($marks)"); $s->execute($ids); $products=$s->fetchAll();
            $total=0; foreach($products as $p) $total += $p['price']*$_SESSION['cart'][$p['id']];
            $s=$pdo->prepare('INSERT INTO orders(user_id,total) VALUES(?,?)'); $s->execute([$_SESSION['user']['id'],$total]); $oid=(int)$pdo->lastInsertId();
            $item=$pdo->prepare('INSERT INTO order_items(order_id,product_id,product_name,quantity,unit_price) VALUES(?,?,?,?,?)');
            foreach($products as $p) { $q=$_SESSION['cart'][$p['id']]; if($p['stock']<$q) throw new Exception('Stock insuffisant pour '.$p['name']);
                $item->execute([$oid,$p['id'],$p['name'],$q,$p['price']]);
                $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?')->execute([$q,$p['id']]);
            }
            $pdo->commit(); $_SESSION['cart']=[]; go('?page=orders&ok=1');
        } catch(Throwable $x) { $pdo->rollBack(); $notice=$x->getMessage(); }
    }
    if ($action==='save_product' && ($_SESSION['user']['role']??'')==='admin') {
        $s=db()->prepare('INSERT INTO products(name,description,category,price,stock,emoji) VALUES(?,?,?,?,?,?)');
        $s->execute([trim($_POST['name']),trim($_POST['description']),trim($_POST['category']),(float)$_POST['price'],(int)$_POST['stock'],trim($_POST['emoji']?:'📦')]); go('?page=admin');
    }
}
if (isset($_GET['logout'])) { session_destroy(); go(); }
$page=$_GET['page']??'home'; $user=$_SESSION['user']??null;
$cartCount=array_sum($_SESSION['cart']);
$products=db()->query('SELECT * FROM products WHERE active=1 ORDER BY id DESC')->fetchAll();
$search=trim($_GET['q']??''); $cat=$_GET['cat']??'';
if($search!=='') $products=array_values(array_filter($products,fn($p)=>stripos($p['name'].' '.$p['description'],$search)!==false));
if($cat!=='') $products=array_values(array_filter($products,fn($p)=>$p['category']===$cat));
$categories=array_unique(array_column(db()->query('SELECT category FROM products WHERE active=1')->fetchAll(),'category'));
$cartProducts=[]; $total=0;
foreach($_SESSION['cart'] as $id=>$qty) { $s=db()->prepare('SELECT * FROM products WHERE id=?'); $s->execute([$id]); if($p=$s->fetch()){ $p['qty']=$qty; $cartProducts[]=$p; $total+=$p['price']*$qty; } }
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SHOP&GO — La boutique</title><link rel="stylesheet" href="style.css"></head><body>
<header class="top"><a class="brand" href="index.php"><span>SHOP</span>&GO.</a><nav><a href="index.php">Boutique</a><a href="?page=cart">Panier <b><?= $cartCount ?></b></a><?php if($user): ?><a href="?page=orders">Mes commandes</a><?php if($user['role']==='admin'): ?><a href="?page=admin">Administration</a><?php endif ?><span>Bonjour <?=e($user['name'])?></span><a href="?logout=1">Déconnexion</a><?php else: ?><a href="?page=account">Connexion</a><?php endif ?></nav></header>
<main><?php if($notice): ?><div class="notice"><?=e($notice)?></div><?php endif ?>
<?php if($page==='home'): ?>
<section class="hero"><div><p class="eyebrow">LE BON CHOIX, AU BON MOMENT</p><h1>Tout ce qu’il te faut.<br><em>Au même endroit.</em></h1><p>Découvre notre sélection pour ton quotidien.</p><a class="btn" href="#catalogue">Explorer la boutique</a></div><div class="hero-art">🛍️<span>SHOP<br>&GO</span></div></section>
<section id="catalogue"><div class="section-head"><div><p class="eyebrow">NOTRE SÉLECTION</p><h2>Les incontournables</h2></div><form class="search"><input name="q" placeholder="Rechercher un produit…" value="<?=e($search)?>"><button>Rechercher</button></form></div><div class="filters"><a href="index.php">Tout voir</a><?php foreach($categories as $c): ?><a href="?cat=<?=urlencode($c)?>"><?=e($c)?></a><?php endforeach ?></div><div class="products"><?php foreach($products as $p): ?><article class="product"><div class="product-art"><?=e($p['emoji'])?></div><div class="product-info"><small><?=e($p['category'])?></small><h3><?=e($p['name'])?></h3><p><?=e($p['description'])?></p><div class="buy"><strong><?=number_format((float)$p['price'],2,',',' ')?> €</strong><form method="post"><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?=$p['id']?>"><button class="btn small" <?=$p['stock']<1?'disabled':''?>>Ajouter</button></form></div></div></article><?php endforeach ?></div></section>
<?php elseif($page==='account'): ?><section class="account"><div class="panel"><p class="eyebrow">BIENVENUE</p><h2>Connexion</h2><form method="post"><input type="hidden" name="action" value="login"><label>E-mail</label><input type="email" name="email" required><label>Mot de passe</label><input type="password" name="password" required><button class="btn">Se connecter</button></form></div><div class="panel"><p class="eyebrow">NOUVEAU CHEZ NOUS ?</p><h2>Créer un compte</h2><form method="post"><input type="hidden" name="action" value="register"><label>Nom</label><input name="name" required><label>E-mail</label><input type="email" name="email" required><label>Mot de passe (8 caractères minimum)</label><input type="password" name="password" minlength="8" required><button class="btn">Créer mon compte</button></form></div></section>
<?php elseif($page==='cart'): ?><section class="content"><p class="eyebrow">VOTRE SÉLECTION</p><h2>Mon panier</h2><?php if(!$cartProducts): ?><p>Ton panier est vide pour le moment.</p><a class="btn" href="index.php">Découvrir la boutique</a><?php else: ?><div class="cart-list"><?php foreach($cartProducts as $p): ?><div class="cart-row"><span><?=$p['emoji']?> <b><?=e($p['name'])?></b></span><form method="post"><input type="hidden" name="action" value="qty"><input type="hidden" name="product_id" value="<?=$p['id']?>"><input type="number" min="0" max="20" name="quantity" value="<?=$p['qty']?>"><button>Actualiser</button></form><strong><?=number_format($p['price']*$p['qty'],2,',',' ')?> €</strong></div><?php endforeach ?></div><h3 class="total">Total : <?=number_format($total,2,',',' ')?> €</h3><?php if($user): ?><form method="post"><input type="hidden" name="action" value="checkout"><button class="btn">Valider ma commande</button></form><p class="muted">Paiement de démonstration — aucun débit bancaire.</p><?php else: ?><a class="btn" href="?page=account">Connecte-toi pour commander</a><?php endif ?><?php endif ?></section>
<?php elseif($page==='orders'): ?><section class="content"><h2>Mes commandes</h2><?php if(!$user): ?><p>Connecte-toi pour consulter tes commandes.</p><?php else: if(isset($_GET['ok'])) echo '<p class="success">Commande enregistrée !</p>'; $s=db()->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC');$s->execute([$user['id']]);$orders=$s->fetchAll(); foreach($orders as $o): ?><div class="order"><b>Commande #<?=$o['id']?></b><span><?=e($o['status'])?></span><strong><?=number_format($o['total'],2,',',' ')?> €</strong><small><?=e($o['created_at'])?></small></div><?php endforeach; if(!$orders) echo '<p>Aucune commande pour le moment.</p>'; endif ?></section>
<?php elseif($page==='admin' && ($user['role']??'')==='admin'): ?><section class="content"><p class="eyebrow">ESPACE ADMINISTRATEUR</p><h2>Ajouter un produit</h2><form class="admin-form" method="post"><input type="hidden" name="action" value="save_product"><input name="name" placeholder="Nom" required><input name="category" placeholder="Catégorie" required><input name="price" type="number" step=".01" min="0" placeholder="Prix" required><input name="stock" type="number" min="0" placeholder="Stock" required><input name="emoji" placeholder="Emoji"><textarea name="description" placeholder="Description" required></textarea><button class="btn">Ajouter le produit</button></form><h2>Commandes récentes</h2><?php foreach(db()->query('SELECT orders.*,users.name FROM orders JOIN users ON users.id=orders.user_id ORDER BY orders.id DESC')->fetchAll() as $o): ?><div class="order"><b>#<?=$o['id']?> · <?=e($o['name'])?></b><span><?=e($o['status'])?></span><strong><?=number_format($o['total'],2,',',' ')?> €</strong></div><?php endforeach ?></section>
<?php else: ?><section class="content"><h2>Page indisponible</h2><a href="index.php">Retour à la boutique</a></section><?php endif ?></main><footer>SHOP&GO · Boutique de démonstration · Fait pour apprendre et créer.</footer></body></html>
