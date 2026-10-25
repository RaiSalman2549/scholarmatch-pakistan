<?php
declare(strict_types=1);
function handle_admin_post(string $page): void {
    $user=require_admin(); check_csrf($_POST); $action=scalar_input($_POST,'action');
    if ($action==='logout') { activity('Signed out'); $_SESSION=[]; session_regenerate_id(true); flash('You have been signed out.'); redirect('login'); }
    if ($page==='admin-edit' && $action==='save') { ScholarshipService::save($_POST,$_FILES['logo'] ?? null); flash('Scholarship saved.'); redirect('admin-scholarships'); }
    if ($page==='admin-scholarships' && in_array($action,['archive','restore','delete'],true)) {
        $id=(int)scalar_input($_POST,'id'); $s=Scholarship::find($id,true); if (!$s) throw new InvalidArgumentException('Record not found.');
        if ($action==='delete') { if ($s['record_status']!=='archived') throw new InvalidArgumentException('Archive the record before deleting it permanently.'); activity('Deleted scholarship: ' . $s['name']); db()->prepare('DELETE FROM scholarships WHERE id=?')->execute([$id]); }
        else { db()->prepare('UPDATE scholarships SET record_status=? WHERE id=?')->execute([$action==='archive' ? 'archived' : 'active',$id]); activity(ucfirst($action) . 'd scholarship',$id); }
        flash('Scholarship ' . ($action==='delete' ? 'deleted.' : ($action==='archive' ? 'archived.' : 'restored.'))); redirect('admin-scholarships');
    }
    if ($page==='admin-inquiries' && $action==='read') { db()->prepare('UPDATE contact_inquiries SET is_read=1 WHERE id=?')->execute([(int)scalar_input($_POST,'id')]); activity('Marked inquiry as read'); flash('Inquiry marked as read.'); redirect('admin-inquiries'); }
    if ($page==='admin-settings' && $action==='settings') {
        $weights=[]; foreach (app_config()['weights'] as $key=>$value) { $raw=scalar_input($_POST,'weight_' . $key); if (!ctype_digit($raw) || (int)$raw>100) throw new InvalidArgumentException('Weights must be whole numbers from 0 to 100.'); $weights[$key]=(int)$raw; }
        if (array_sum($weights)!==100) throw new InvalidArgumentException('Matching weights must add up to 100.');
        $q=db()->prepare('INSERT INTO system_settings (setting_key,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)');
        $q->execute(['matching_weights',json_encode($weights)]); $q->execute(['ai_enabled',empty($_POST['ai_enabled']) ? '0' : '1']); activity('Updated AI and matching settings'); flash('Settings updated.'); redirect('admin-settings');
    }
    if ($page==='admin-settings' && $action==='password') {
        $q=db()->prepare('SELECT password_hash FROM admin_users WHERE id=?'); $q->execute([$user['id']]);
        if (!password_verify(password_input($_POST,'current_password'),$q->fetchColumn())) throw new InvalidArgumentException('Current password is incorrect.');
        $password=password_input($_POST,'new_password'); if (strlen($password)<12 || strlen($password)>72 || $password!==password_input($_POST,'confirm_password')) throw new InvalidArgumentException('Use a matching password between 12 and 72 bytes.');
        db()->prepare('UPDATE admin_users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$user['id']]); session_regenerate_id(true); activity('Changed password'); flash('Your password has been changed.'); redirect('admin-settings');
    }
    if ($page==='admin-settings' && $action==='provider') {
        $name=scalar_input($_POST,'provider_name'); $website=scalar_input($_POST,'provider_website');
        if (mb_strlen($name)<2 || mb_strlen($name)>190 || !safe_url($website) || strlen($website)>1000) throw new InvalidArgumentException('Enter a provider name and valid official website.');
        $logo=UploadService::store($_FILES['provider_logo'] ?? []);
        try { db()->prepare('INSERT INTO providers (name,website,logo) VALUES (?,?,?)')->execute([$name,$website,$logo]); }
        catch (PDOException $ex) {
            if ($logo) @unlink(ROOT . '/public/' . $logo);
            if ((int)($ex->errorInfo[1] ?? 0)===1062) throw new InvalidArgumentException('A provider with this name already exists. Choose it in the scholarship editor.');
            throw $ex;
        }
        activity('Added provider: ' . $name); flash('Provider added.'); redirect('admin-settings');
    }
    if ($page==='admin-settings' && $action==='document') {
        $name=scalar_input($_POST,'document_name'); if (mb_strlen($name)<2 || mb_strlen($name)>190) throw new InvalidArgumentException('Enter a document name between 2 and 190 characters.');
        try { db()->prepare('INSERT INTO required_documents (name) VALUES (?)')->execute([$name]); }
        catch (PDOException $ex) {
            if ((int)($ex->errorInfo[1] ?? 0)===1062) throw new InvalidArgumentException('A document option with this name already exists. Choose it in the scholarship editor.');
            throw $ex;
        }
        activity('Added document option'); flash('Document option added.'); redirect('admin-settings');
    }
    throw new InvalidArgumentException('Unsupported admin action.');
}
