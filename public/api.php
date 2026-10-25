<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
try {
    $action=scalar_input($_GET,'action'); $method=$_SERVER['REQUEST_METHOD'];
    if ($method==='GET' && $action==='scholarships') {
        $data=Scholarship::search($_GET); ob_start(); foreach ($data['items'] as $s) require ROOT . '/includes/card.php'; $data['html']=ob_get_clean(); json_response($data);
    }
    if ($method!=='POST') json_response(['error'=>'Unsupported request.'],405);
    $d=request_data(); check_csrf($d);
    if ($action==='match') {
        rate_limit('match',30,300); $profile=ProfileValidator::validate($d);
        $lookups=Scholarship::lookups();
        foreach (['education_id'=>'education_levels','field_id'=>'fields_of_study','domicile_id'=>'domiciles','province_id'=>'domiciles','type_id'=>'scholarship_types','institution_provider_id'=>'providers'] as $key=>$table) if ($profile[$key]!==null && !in_array((int)$profile[$key],array_map('intval',array_column($lookups[$table],'id')),true)) throw new InvalidArgumentException('An eligibility option is invalid.');
        $weights=json_decode(setting('matching_weights',json_encode(app_config()['weights'])),true);
        $result=(new MatchingService($weights))->match(Scholarship::allActive(),$profile);
        // No profile is written to database or session. Results are returned only to this request.
        ob_start(); require ROOT . '/includes/results.php'; $html=ob_get_clean(); json_response(['html'=>$html,'total'=>$result['total']]);
    }
    if ($action==='assistant') { rate_limit('assistant',10,600); json_response(AIService::answer(scalar_input($d,'question'),$d['history'] ?? [],$d['language'] ?? 'auto')); }
    json_response(['error'=>'Endpoint not found.'],404);
} catch (DomainException $ex) { json_response(['error'=>$ex->getMessage()],in_array($ex->getCode(),[403,419,429]) ? $ex->getCode() : 400); }
catch (InvalidArgumentException|JsonException $ex) { json_response(['error'=>$ex->getMessage()],422); }
catch (Throwable $ex) { error_log((string)$ex); json_response(['error'=>'The service is temporarily unavailable. Please try again.'],503); }
