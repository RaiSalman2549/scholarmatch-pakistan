<?php
declare(strict_types=1);

/** Deterministic, source-grounded guidance. No database writes or profile storage. */
final class GuidanceService {
    public static function prepare(string $question, mixed $history = [], mixed $language = 'auto'): array {
        if (!is_string($language) || !in_array($language, ['auto','en','ur-Latn'], true)) throw new InvalidArgumentException('Choose Auto, English or Roman Urdu.');
        $question=trim($question);
        if (mb_strlen($question)<2 || mb_strlen($question)>1000) throw new InvalidArgumentException('Please ask a question between 2 and 1,000 characters.');
        if (!is_array($history) || !array_is_list($history) || count($history)>6 || count($history)%2!==0) throw new InvalidArgumentException('Please start a new conversation and try again.');
        $clean=[];
        foreach ($history as $index=>$message) {
            $role=$index%2===0 ? 'user' : 'assistant';
            if (!is_array($message) || ($message['role'] ?? '')!==$role || !is_string($message['content'] ?? null) || mb_strlen($message['content'])>($role==='user'?1000:1800)) throw new InvalidArgumentException('Invalid conversation history. Please start a new chat.');
            $clean[]=['role'=>$role,'content'=>trim($message['content'])];
        }
        foreach (array_merge([['content'=>$question]],$clean) as $message) {
            if (preg_match('/\b\d{5}[- ]?\d{7}[- ]?\d\b|\b(?:\+?92|0)3\d{2}[- ]?\d{7}\b|[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i',$message['content'])) throw new InvalidArgumentException('Please remove CNIC, phone numbers and email addresses. Start a new chat if an earlier message contains them.');
        }
        if ($language==='auto') {
            $language=self::isRomanUrdu($question) ? 'ur-Latn' : 'en';
            if ($language==='en' && !preg_match('/\b(please|could|should|which|explain|how|what|where|when|tell)\b/i',$question)) {
                foreach (array_reverse($clean) as $message) if ($message['role']==='user') { $language=self::isRomanUrdu($message['content'])?'ur-Latn':'en'; break; }
            }
        }
        return ['question'=>$question,'history'=>$clean,'language'=>$language];
    }

    private static function isRomanUrdu(string $text): bool {
        return (bool)preg_match('/[\x{0600}-\x{06ff}]|\b(mujhe|mujhay|mera|meri|mere|kya|kaise|kes[ey]|kon|kaunsa|kaunsi|konsi|chahiye|chaheye|batao|batayein|btao|bta|hai|hain|hoon|hun|hu|karna|karein|krna|kro|kardo|kitn[aiye]|kab|liye|milay|milegi|pais[ae]|nahi|nahin|shukriya|salam|assalam|aoa|iske|uske|inka|unka|ka|ke|ki|mein|aap)\b/iu',$text);
    }

    private static function normal(string $text): string {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',mb_strtolower($text)) ?? '');
    }

    public static function rank(string $question, array $records): array {
        $query=self::normal($question);
        $stop=explode(' ','the and for with from about tell more please scholarship scholarships programme program programmes university pakistan need based merit financial aid funding documents document eligibility eligible requirements deadline dates date application apply benefits benefit fees income marks criteria explain details information what how which where when show find mujhe mera meri kya hai hain ka ke ki ko mein aur liye chahiye batao iske uske inka unka');
        $tokens=array_values(array_diff(array_unique(explode(' ',$query)),$stop));
        $aliases=['hec'=>'higher education commission','lums'=>'lahore university of management','nust'=>'national university of sciences','iba'=>'institute of business administration','giki'=>'ghulam ishaq','aku'=>'aga khan','beef'=>'balochistan education endowment','pbm'=>'pakistan bait ul mal','nop'=>'national outreach'];
        $ranked=[];
        foreach ($records as $record) {
            $name=self::normal($record['name']); $haystack=$name.' '.self::normal($record['provider_name']); $score=0;
            if ($name!=='' && str_contains($query,$name)) $score+=100;
            foreach ($tokens as $token) if (mb_strlen($token)>=3 && preg_match('/\b'.preg_quote($token,'/').'\b/u',$haystack)) $score+=8;
            foreach ($aliases as $alias=>$expansion) if (preg_match('/\b'.preg_quote($alias,'/').'\b/u',$query) && str_contains($haystack,$expansion)) $score+=14;
            if ($score>0) {
                foreach (['need','merit','outreach','coastal','honhaar','tops','yohsin','gilgit'] as $specific) if (str_contains($query,$specific) && str_contains($name,$specific)) $score+=5;
                $ranked[]=['score'=>$score,'record'=>$record];
            }
        }
        usort($ranked,fn($a,$b)=>($b['score']<=>$a['score']) ?: strcmp($a['record']['name'],$b['record']['name']));
        if (count($ranked)>1 && $ranked[0]['score']>=$ranked[1]['score']+5) return [$ranked[0]['record']];
        return array_column(array_slice($ranked,0,3),'record');
    }

    public static function respond(array $input, array $records): array {
        $roman=$input['language']==='ur-Latn';
        $say=fn(string $en,string $ur)=>$roman?$ur:$en;
        $question=$input['question']; $q=mb_strtolower($question);
        $intent=match(true) {
            (bool)preg_match('/\b(document|documents|transcript|checklist|kaghaz|income proof)\b/u',$q)=>'documents',
            (bool)preg_match('/\b(deadline|deadlines|closing|closed|open|dates|last date|kab)\b/u',$q)=>'deadlines',
            (bool)preg_match('/\b(apply|application|procedure|process|form|darkhwast)\b/u',$q)=>'apply',
            (bool)preg_match('/\b(eligible|eligibility|criteria|qualify|marks|cgpa|income|requirements|requirement|score)\b/u',$q)=>'eligibility',
            (bool)preg_match('/\b(compare|comparison|save|saved|favourite|favorites)\b/u',$q)=>'compare',
            (bool)preg_match('/\b(benefits|benefit|fees|fee|cover|coverage|amount|kitna|kitni)\b/u',$q)=>'benefits',
            (bool)preg_match('/\b(need[ -]?based|financial help|financial support|fees nahi|pais[ae])\b/u',$q)=>'need',
            (bool)preg_match('/\bmerit\b/u',$q)=>'merit',
            default=>'overview'
        };
        $selected=self::rank($question,$records);
        $isFollowup=(bool)preg_match('/\b(its|it|this programme|that programme|iske|uske|inka|unka)\b|^(?:and |aur )?(?:documents?|deadline|eligibility|benefits|requirements)(?:\s+(?:kya|kab|kaise|chahiye|hai|hain|please))*[?!.]*$|^what (?:about (?:documents|deadlines|eligibility)|is (?:the )?deadline)[?!.]*$|^how (?:do|can) i apply[?!.]*$/iu',$q);
        if (!$selected && $isFollowup && in_array($intent,['documents','apply','eligibility','benefits','deadlines'],true) && !preg_match('/\b(all|any|different|other|sab|sabhi)\b/i',$q)) {
            foreach (array_reverse($input['history']) as $message) if ($message['role']==='user' && ($previous=self::rank($message['content'],$records))) { $selected=$previous; break; }
        }
        $actions=[]; $suggestions=[];
        $action=function(string $label,string $page,array $params=[]) use (&$actions) { $actions[]=['label'=>$label,'url'=>page_url($page,$params)]; };
        if ($selected) {
            $intro=count($selected)>1 ? $say('I found several relevant programmes. Choose a card to check the exact programme.','Is naam se kuch relevant programmes mile hain. Exact programme dekhne ke liye neeche card kholein.') : $say('Here is what the catalogue records for '.$selected[0]['name'].'.',$selected[0]['name'].' ke liye catalogue mein yeh maloomat hai.');
            $parts=[$intro];
            foreach ($selected as $record) {
                $detail=match($intent) {
                    'documents'=>$say('Recorded documents: ','Recorded documents: ').(names($record['documents'])==='All / not restricted' ? $say('The checklist has not been recorded.','Checklist abhi record nahi hui.') : names($record['documents'])),
                    'deadlines'=>($record['closing_date'] ? $say('Recorded closing date: ','Recorded closing date: ').date_label($record['closing_date']) : $say('No confirmed closing date is recorded.','Confirmed closing date record nahi hui.')).' '.$say('Status: ','Status: ').$record['status'],
                    'apply'=>$record['procedure_text'] ?: $say('Open the official source to check the current application procedure.','Current application process official source se check karein.'),
                    'benefits'=>$record['benefits'],
                    'eligibility'=>$say('Education: ','Education: ').names($record['education_levels'])."\n".$say('Domicile: ','Domicile: ').names($record['domiciles'])."\n".$say('Minimum marks: ','Minimum marks: ').($record['min_marks']!==null ? $record['min_marks'].'%' : $say('not recorded','record nahi hue'))."\n".$say('Household income ceiling: ','Ghar ki income limit: ').($record['income_limit']!==null ? money($record['income_limit']) : $say('not recorded','record nahi hui')),
                    default=>$record['short_description']."\n".$say('Support: ','Support: ').$record['benefits']
                };
                $parts[]=(count($selected)>1 ? $record['name']."\n" : '').$detail;
            }
            $parts[]=$say('Confirm the current call and full requirements with the linked official provider.','Current call aur tamam sharaait linked official provider se confirm karein. Programme ki asal recorded details English mein di gayi hain.');
            $answer=implode("\n\n",$parts);
            $name=$selected[0]['name'];
            $suggestions=$roman ? ["$name ke documents kya hain?","$name ki deadline kya hai?","$name ke liye apply kaise karein?"] : ["What documents does $name require?","What is the deadline for $name?","How do I apply for $name?"];
            if ($intent==='eligibility') $action($say('Check my eligibility','Meri eligibility check karein'),'matcher');
        } elseif (in_array($intent,['need','merit'],true)) {
            $needle=$intent==='need'?'Need-based':'Merit-based';
            $selected=array_slice(array_values(array_filter($records,fn($record)=>strcasecmp($record['type_name'],$needle)===0)),0,3);
            $answer=$say('Here are starting points for '.$needle.' support. These are programme references, not a confirmation that applications are open. Use the matcher to check your studies, domicile and recorded financial requirements.',$needle.' support ke liye yeh programmes explore kar sakte hain. Yeh programme references hain; applications open hone ki tasdeeq nahi. Apni studies, domicile aur financial requirements check karne ke liye matcher use karein.');
            $action($say('Find my matches','Mere matches dhoondein'),'matcher');
            $action($say('Browse '.$needle,'Saare '.$needle.' programmes'),'scholarships',$selected?['type'=>$selected[0]['type_id']]:[]);
            $suggestions=$roman ? ['Documents kya chahiye?','Match score kya hota hai?'] : ['What documents should I prepare?','How does the match score work?'];
        } elseif ($intent==='documents') {
            $answer=$say("A useful starting checklist\n\n• Academic transcript or result cards\n• Admission or enrolment confirmation\n• Household income evidence, where required\n• Domicile evidence, where required\n\nEach provider sets its own checklist. Tell me the programme name for its recorded documents. Submit sensitive documents only through the provider’s official process.","Documents ki starting checklist\n\n• Academic transcript ya result cards\n• Admission ya enrolment confirmation\n• Ghar ki income ka saboot, agar required ho\n• Domicile ka saboot, agar required ho\n\nHar provider ki checklist alag hoti hai. Programme ka naam batayein to uske recorded documents dikha sakta hoon. Sensitive documents sirf provider ke official process mein submit karein.");
            $suggestions=$roman ? ['HEC Need Based ke documents','LUMS NOP ke documents'] : ['Documents for HEC Need Based','Documents for LUMS NOP'];
        } elseif ($intent==='deadlines') {
            $open=array_values(array_filter($records,fn($record)=>$record['status']==='Open'));
            $selected=array_slice($open,0,3);
            $answer=$open ? $say(count($open).' programmes are marked open in the recorded catalogue. Check each provider before applying; dates can change.',count($open).' programmes catalogue mein open marked hain. Apply karne se pehle provider se confirm karein; dates badal sakti hain.') : $say('There are no verified open application windows in the current catalogue. Unknown dates are labelled “Dates unconfirmed”, so I will not guess a deadline. You can still explore programmes and check their official sources.','Current catalogue mein koi verified open application window nahi hai. Unknown dates ko “Dates unconfirmed” kaha gaya hai, is liye main deadline guess nahi karunga. Aap programmes explore karke unke official sources check kar sakte hain.');
            $action($say('Open deadline calendar','Deadline calendar kholein'),'deadlines');
            $suggestions=$roman ? ['HEC ki deadline kya hai?','Need based programmes dikhao'] : ['Check HEC deadlines','Find need-based programmes'];
        } elseif ($intent==='eligibility') {
            $answer=$say("Let’s check the requirements, not just a score.\n\nThe matcher checks education, field, domicile, academics, financial limits and other recorded conditions. A failed mandatory condition excludes a programme; missing information or an unverified cycle produces Potentially Eligible.\n\nA 100% match is not an award guarantee. Enter your details in the private four-step matcher; no name or CNIC is needed.","Sirf score nahi, requirements bhi check karein.\n\nMatcher education, field, domicile, academics, financial limits aur doosri recorded conditions check karta hai. Mandatory condition fail ho to programme exclude hota hai; information missing ya cycle unverified ho to Potentially Eligible aata hai.\n\n100% match award ki guarantee nahi. Private four-step matcher mein details dein; naam ya CNIC ki zarurat nahi.");
            $action($say('Start eligibility check','Eligibility check shuru karein'),'matcher');
            $suggestions=$roman ? ['Documents kya chahiye?','Need based scholarship chahiye'] : ['What documents should I prepare?','Find need-based scholarships'];
        } elseif ($intent==='apply') {
            $answer=$say("Your application, step by step\n\n1. Choose a programme and read its requirements.\n2. Confirm the current call and deadline on the official source.\n3. Prepare that provider’s document checklist.\n4. Apply through the provider or your institution’s financial-aid office, as instructed.\n\nScholarMatch helps you research; it does not submit applications or charge application fees. Tell me a programme name for its recorded process.","Apply karne ke steps\n\n1. Programme select karke requirements parhein.\n2. Current call aur deadline official source se confirm karein.\n3. Provider ki document checklist tayyar karein.\n4. Di gayi instructions ke mutabiq provider ya institution ke financial-aid office se apply karein.\n\nScholarMatch research mein madad karta hai; applications submit nahi karta aur application fees nahi leta. Programme ka naam batayein to uska recorded process dikha sakta hoon.");
            $action($say('Explore programmes','Programmes explore karein'),'scholarships');
            $suggestions=$roman ? ['HEC Need Based ke liye apply kaise karein?','LUMS NOP kya hai?'] : ['How do I apply for HEC Need Based?','Tell me about LUMS NOP'];
        } elseif ($intent==='compare') {
            $answer=$say('Select Save on a programme card to keep it in this browser. Select Compare on up to three cards, then open the comparison table to review benefits, requirements and dates side by side. Your saved list stays on this device.','Programme card par Save select karein taake woh is browser mein rahe. Teen tak cards par Compare select karke comparison table kholein. Benefits, requirements aur dates ek saath dekh sakte hain. Saved list isi device par rehti hai.');
            $action($say('Browse programmes','Programmes dekhein'),'scholarships');
            $action($say('My saved programmes','Mere saved programmes'),'saved');
        } elseif (preg_match('/^(thanks|thank you|shukriya)\b/iu',$q)) {
            $answer=$say('You’re welcome. Whenever you’re ready, we can explore another programme or work through your next step.','Khushi hui madad karke. Jab aap chahein, koi doosra programme explore kar sakte hain ya agla step dekh sakte hain.');
        } elseif (preg_match('/^(hi|hello|hey|salam|assalam|aoa)\b/iu',$q)) {
            $answer=$say('Hello! I can help you explore scholarship programmes, understand documents and check recorded deadlines. What would you like to work on first?','Assalam-o-alaikum! Main scholarship programmes, documents aur recorded deadlines samajhne mein madad kar sakta hoon. Aap kis cheez se shuru karna chahenge?');
        } else {
            $answer=$say('I can help with scholarship programmes in this catalogue, documents, deadlines and eligibility guidance. Mention a provider such as HEC, LUMS or NUST, or choose a question below. For a shortlist based on your studies, use the matcher.','Main is catalogue ke scholarship programmes, documents, deadlines aur eligibility guidance mein madad kar sakta hoon. HEC, LUMS ya NUST jaisa provider batayein, ya neeche sawal select karein. Apni studies ke mutabiq shortlist ke liye matcher use karein.');
            $action($say('Find my scholarship','Meri scholarship dhoondein'),'matcher');
        }
        if (!$suggestions) $suggestions=$roman ? ['Mujhe need based scholarship chahiye','Documents kya chahiye?','Kaunsi scholarships open hain?'] : ['Find need-based scholarships','What documents should I prepare?','Which scholarships are open?'];
        return ['answer'=>mb_substr($answer,0,5000),'mode'=>'Built-in guidance','language'=>$input['language'],'suggestions'=>$suggestions,'actions'=>$actions,'programmes'=>array_map(fn($record)=>['id'=>(int)$record['id'],'name'=>$record['name'],'provider'=>$record['provider_name'],'status'=>$record['status'],'type'=>$record['type_name'],'url'=>page_url('scholarship',['id'=>$record['id']])],$selected),'sources'=>array_values(array_map(fn($record)=>['title'=>$record['name'],'url'=>$record['source_url']],array_filter($selected,fn($record)=>safe_url($record['source_url']))))];
    }
}
