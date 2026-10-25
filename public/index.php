<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
$page=is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';
$titles=['home'=>'Find the funding for your next chapter','scholarships'=>'Explore scholarships','scholarship'=>'Scholarship details','matcher'=>'Find your scholarship match','results'=>'Your scholarship matches','compare'=>'Compare scholarships','saved'=>'Saved scholarships','deadlines'=>'Deadline calendar','how-it-works'=>'How ScholarMatch works','about'=>'About ScholarMatch Pakistan','faq'=>'Frequently asked questions','contact'=>'Get in touch','privacy'=>'Privacy policy','disclaimer'=>'Scholarship disclaimer','login'=>'Administrator sign in','admin'=>'Overview','admin-scholarships'=>'Scholarship management','admin-edit'=>'Scholarship editor','admin-inquiries'=>'Contact inquiries','admin-settings'=>'Settings','admin-logs'=>'Activity log','404'=>'Page not found','403'=>'Access denied','500'=>'Service unavailable'];
if (!isset($titles[$page])) { $page='404'; http_response_code(404); }
if (in_array($page,['404','403','500'],true)) http_response_code((int)$page);
$isAdmin=str_starts_with($page,'admin'); $title=$titles[$page]; $error=null;
$descriptions=[
    'home'=>'Discover scholarship programmes across Pakistan and find support that fits your studies. Free eligibility matching, official sources and private shortlists.',
    'scholarships'=>'Search Pakistan scholarship programmes by provider, domicile, subject, education level and funding type. Compare eligibility and check official sources.',
    'matcher'=>'Find your scholarship shortlist using academic and eligibility criteria. A private four-step form with no registration or identity documents.',
    'results'=>'Understand your scholarship recommendations, match scores, missing information and mandatory eligibility requirements.',
    'compare'=>'Compare up to three scholarship programmes side by side: requirements, benefits, documents, dates and official sources.',
    'saved'=>'Return to the scholarship programmes saved in this browser and plan your next steps without creating an account.',
    'deadlines'=>'Explore scholarship deadlines on a monthly calendar and check application status with official providers.',
    'how-it-works'=>'Learn how ScholarMatch checks eligibility, scores recorded criteria and explains your scholarship shortlist.',
    'about'=>'Learn about ScholarMatch Pakistan, an independent academic project helping undergraduate students research educational funding.',
    'faq'=>'Answers about scholarship eligibility, private matching, saved programmes, verification and the guidance assistant.',
    'contact'=>'Send a scholarship inquiry or report outdated programme information to the ScholarMatch administrator.',
    'privacy'=>'Read how ScholarMatch handles matcher profiles, local saved lists, contact inquiries, sessions and optional AI questions.',
    'disclaimer'=>'Understand the limits of scholarship matching, source verification and provider application information.'
];
$metaDescription=$descriptions[$page] ?? $title . ' at ScholarMatch Pakistan.';
try {
    if ($isAdmin) $user=require_admin();
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        try { if ($isAdmin) { require ROOT . '/controllers/AdminController.php'; handle_admin_post($page); } else { require ROOT . '/controllers/PublicController.php'; handle_public_post($page); } }
        catch (InvalidArgumentException|DomainException $ex) { $error=$ex->getMessage(); http_response_code(in_array($ex->getCode(),[403,419,429]) ? $ex->getCode() : 422); }
    }
    $lookups=Scholarship::lookups();
    if ($page==='scholarship') { $s=Scholarship::find((int)($_GET['id'] ?? 0)); if (!$s) { $page='404'; $title=$titles[$page]; http_response_code(404); } else $title=$s['name']; }
    $canonicalUrl=page_url($page,$page==='scholarship' ? ['id'=>$s['id']] : []);
    if ($page==='scholarship') $metaDescription=$s['short_description'];
    ob_start();
    $view=match($page) {'home'=>'home','scholarships'=>'listing','scholarship'=>'detail','matcher','results'=>'matcher','saved','compare'=>'collections','deadlines'=>'deadlines','contact','login'=>'forms','admin'=>'dashboard','admin-scholarships'=>'scholarships','admin-edit'=>'edit','admin-inquiries'=>'inquiries','admin-settings'=>'settings','admin-logs'=>'logs',default=>'information'};
    require ROOT . ($isAdmin ? '/admin/' : '/includes/pages/') . $view . '.php';
    $content=ob_get_clean(); require ROOT . ($isAdmin ? '/admin/layout.php' : '/includes/layout.php');
} catch (Throwable $ex) {
    if (ob_get_level()) ob_end_clean(); error_log((string)$ex); http_response_code(503);
    $page='500'; $title='Service temporarily unavailable'; $isAdmin=false; $lookups=[];
    ob_start(); require ROOT . '/includes/pages/information.php'; $content=ob_get_clean(); require ROOT . '/includes/layout.php';
}
