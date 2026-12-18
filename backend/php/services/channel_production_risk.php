<?php
declare(strict_types=1);
/** Phase 99: transparent rule-based risk indicators, NOT predictive ML. */
require_once __DIR__.'/channel_health_trend.php';
function channel_production_risk(array $snapshots):array{
 $scored=array_values(array_filter($snapshots,static fn(array $s):bool=>isset($s['score'])&&is_numeric($s['score'])));
 if(count($scored)<2)return ['level'=>'unknown','signals'=>['insufficient_scored_snapshots'],'recommended_action'=>'Record at least two manual health snapshots at separate times; do not infer risk from missing data.','method'=>'rules_v1','predictive_model'=>false];
 $latest=$scored[0];$previous=$scored[1];
 $trend=channel_health_trend([(int)$latest['score'],(int)$previous['score']]);
 $signals=[];
 if((int)$latest['score']<65)$signals[]='low_latest_health_score';
 if($trend['trend']==='declining')$signals[]='recent_score_decline';
 if((int)($latest['failed_tasks']??0)>0)$signals[]='failed_tasks_observed';
 if((int)($latest['activity_overdue']??0)>0)$signals[]='stale_execution_checkpoints';
 if((int)($latest['runtime_overdue']??0)>0)$signals[]='long_running_tasks';
 $level=in_array('low_latest_health_score',$signals,true)||count($signals)>=3?'high':(count($signals)>0?'watch':'low');
 $action=$level==='high'?'Manually inspect failed tasks, worker checkpoints and provider calls before any retry; confirm external effects.':($level==='watch'?'Review channel task history and worker logs; monitor future manual snapshots.':'Continue routine monitoring and human content review; low operational risk does not imply YouTube compliance.');
 return ['level'=>$level,'signals'=>$signals,'recommended_action'=>$action,'method'=>'rules_v1','predictive_model'=>false,'trend'=>$trend['trend'],'score_delta'=>$trend['delta']];
}
