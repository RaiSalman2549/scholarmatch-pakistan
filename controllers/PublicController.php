<?php
declare(strict_types=1);
function handle_public_post(string $page): void {
    check_csrf($_POST);
    if ($page==='contact') {
        rate_limit('contact',5,3600);
        if (scalar_input($_POST,'website')!=='') throw new InvalidArgumentException('Unable to submit this inquiry.');
        $v=[]; foreach (['name'=>100,'email'=>190,'subject'=>160,'message'=>5000] as $key=>$max) { $v[$key]=scalar_input($_POST,$key); if (mb_strlen($v[$key])<2 || mb_strlen($v[$key])>$max) throw new InvalidArgumentException('Please check your ' . $key . '.'); }
        if (!filter_var($v['email'],FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
        db()->prepare('INSERT INTO contact_inquiries (name,email,subject,message) VALUES (?,?,?,?)')->execute(array_values($v));
        flash('Your inquiry has been received. The administrator can review it securely.'); redirect('contact');
    }
    if ($page==='login') {
        rate_limit('login-ip',20,900); $email=mb_strtolower(scalar_input($_POST,'email')); rate_limit('login-account',5,900,$email);
        $q=db()->prepare('SELECT * FROM admin_users WHERE email=? AND active=1'); $q->execute([$email]); $u=$q->fetch();
        $password=password_input($_POST,'password');
        if (!$u || !password_verify($password,$u['password_hash'])) throw new InvalidArgumentException('The email or password is incorrect.');
        clear_login_attempts($email);
        session_regenerate_id(true); $_SESSION['admin_id']=$u['id']; $_SESSION['last_active']=time(); $_SESSION['csrf']=bin2hex(random_bytes(32));
        if (password_needs_rehash($u['password_hash'],PASSWORD_DEFAULT)) db()->prepare('UPDATE admin_users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$u['id']]);
        activity('Signed in'); redirect('admin');
    }
    throw new InvalidArgumentException('Unsupported form submission.');
}
