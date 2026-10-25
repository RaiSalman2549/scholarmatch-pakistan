<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__) . '/includes/bootstrap.php';
if ((int)db()->query('SELECT COUNT(*) FROM admin_users')->fetchColumn()>0) { fwrite(STDERR,"An administrator already exists. Change passwords in Admin Settings.\n"); exit(1); }
fwrite(STDOUT,"Administrator email: "); $email=mb_strtolower(trim((string)fgets(STDIN)));
if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190) { fwrite(STDERR,"Invalid email.\n"); exit(1); }
fwrite(STDOUT,"Choose a unique password (12–72 characters). Input may be visible in this terminal.\nPassword: "); $password=rtrim((string)fgets(STDIN),"\r\n");
fwrite(STDOUT,"Confirm password: "); $confirm=rtrim((string)fgets(STDIN),"\r\n");
if (strlen($password)<12 || strlen($password)>72 || $password!==$confirm) { fwrite(STDERR,"Passwords must match and be 12–72 characters.\n"); exit(1); }
db()->prepare('INSERT INTO admin_users (email,password_hash) VALUES (?,?)')->execute([$email,password_hash($password,PASSWORD_DEFAULT)]);
unset($password,$confirm); echo "Administrator created. Sign in and manage your account in Admin Settings. No default password is installed.\n";
