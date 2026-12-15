<?php
require_once __DIR__ . '/../config/database.php';
$email = 'admin@shopandgo.test';
$check = db()->prepare('SELECT id FROM users WHERE email = ?');
$check->execute([$email]);
if (!$check->fetch()) {
    $q = db()->prepare('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)');
    $q->execute(['Administrateur', $email, password_hash('Admin123!', PASSWORD_DEFAULT), 'admin']);
}
echo "Compte admin prêt : admin@shopandgo.test / Admin123!\n";
