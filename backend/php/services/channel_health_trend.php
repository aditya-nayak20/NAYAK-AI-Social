<?php
declare(strict_types=1);
/** Phase 98: deterministic trend from comparable saved snapshots only. */
function channel_health_trend(array $scores):array{
 $valid=[];
 foreach($scores as $s){if($s!==null && is_numeric($s))$valid[]=(int)$s;}
 if(count($valid)<2)return ['trend'=>'insufficient_data','delta'=>null,'latest_score'=>$valid[0]??null,'previous_score'=>$valid[1]??null,'compared_snapshots'=>count($valid),'note'=>'At least two scored snapshots for the same channel and window are required.'];
 $delta=$valid[0]-$valid[1];
 $direction=$delta>=5?'improving':($delta<=-5?'declining':'stable');
 return ['trend'=>$direction,'delta'=>$delta,'latest_score'=>$valid[0],'previous_score'=>$valid[1],'compared_snapshots'=>2,'note'=>'Compares the two latest scored manual snapshots for the same channel and observation window; 5-point threshold.'];
}
