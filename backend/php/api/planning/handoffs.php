<?php
declare(strict_types=1);
/** Phase 128: read-only editorial handoff trace. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('POST');
require_write_token();
try {
    $sql = <<<'SQL'
SELECT e.id,e.project_id,p.title AS project_title,e.topic,e.format_type,e.language,
 e.status AS editorial_status,e.updated_at,e.planner_task_id AS expected_planner_id,
 t.id AS planner_id,t.status AS planner_status,t.updated_at AS planner_updated,
 h1.child_task_id AS expected_script_id,s.id AS script_id,s.status AS script_status,s.updated_at AS script_updated,
 h2.child_task_id AS expected_seo_id,z.id AS seo_id,z.status AS seo_status,z.updated_at AS seo_updated
FROM editorial_plans e
JOIN projects p ON p.id=e.project_id
LEFT JOIN orchestrator_tasks t ON t.id=e.planner_task_id AND t.project_id=e.project_id AND t.agent='planner'
LEFT JOIN orchestrator_task_handoffs h1 ON h1.source_task_id=t.id
LEFT JOIN orchestrator_tasks s ON s.id=h1.child_task_id AND s.project_id=e.project_id AND s.agent='script' AND h1.child_agent='script'
LEFT JOIN orchestrator_task_handoffs h2 ON h2.source_task_id=s.id
LEFT JOIN orchestrator_tasks z ON z.id=h2.child_task_id AND z.project_id=e.project_id AND z.agent='seo' AND h2.child_agent='seo'
ORDER BY e.id DESC LIMIT 100
SQL;
    $rows = db()->query($sql)->fetchAll();
    foreach ($rows as &$row) {
        $issues = [];
        if ($row['editorial_status']==='approved' && $row['expected_planner_id']===null) $issues[]='Approved plan has no planner reference';
        if ($row['editorial_status']!=='approved' && $row['expected_planner_id']!==null) $issues[]='Unapproved plan has a planner reference';
        foreach (['planner','script','seo'] as $stage) {
            if ($row['expected_'.$stage.'_id']!==null && $row[$stage.'_id']===null) $issues[]='Invalid '.$stage.' reference (missing task, wrong project or unexpected agent)';
            unset($row['expected_'.$stage.'_id']);
        }
        $row['integrity_warnings']=$issues;
    }
    unset($row);
    json_response(['plans'=>$rows,'limit'=>100,'read_only'=>true,'publishing_enabled'=>false]);
} catch (Throwable $e) { server_error($e); }
