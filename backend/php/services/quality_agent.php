<?php
declare(strict_types=1);
/** Deterministic editorial heuristics. Not a factual verifier. */
function quality_check(string $agent,string $draft): array {
 $warnings=[];$text=trim($draft);$length=mb_strlen($text);
 if($text==='')$warnings[]='Empty draft';
 if($length<($agent==='script'?180:70))$warnings[]='Draft may be too short';
 if($length>12000)$warnings[]='Draft exceeds recommended length';
 if(preg_match('/\b(guaranteed|100%|miracle|secret cure|always works|never fails)\b/i',$text))
  $warnings[]='Absolute or potentially misleading claim; verify manually';
 if(preg_match('/\b\d+(?:\.\d+)?\s*%|\b(?:study|research|scientists)\s+(?:prove|shows?|found)\b/i',$text))
  $warnings[]='Quantitative or research claim detected; verify sources';
 if($agent==='seo'&&!preg_match('/\b(?:title|description|tags?|hashtags?)\b/i',$text))
  $warnings[]='SEO sections not clearly identified';
 $score=max(0,100-count($warnings)*20);
 return ['score'=>$score,'warnings'=>$warnings,'status'=>'needs_review',
  'note'=>'Heuristic scan only. It cannot establish factual accuracy, copyright ownership, or policy compliance.'];
}
