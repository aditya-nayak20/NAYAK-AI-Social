<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try{
 $q=db()->query("SELECT m.id AS media_job_id,m.output_filename,p.title AS project_title,c.id AS channel_id,c.name AS channel_name,c.platform,r.reviewed_at FROM orchestrator_video_final_reviews r JOIN orchestrator_media_jobs m ON m.id=r.media_job_id JOIN projects p ON p.id=m.project_id JOIN channels c ON c.id=p.channel_id WHERE r.decision='approved' AND m.status='rendered' AND m.output_filename REGEXP '^render_[a-f0-9]{20}\\.mp4$' ORDER BY r.reviewed_at DESC LIMIT 100");
 json_response(['ready_for_manual_publishing_preparation'=>$q->fetchAll(),'automatic_uploads_enabled'=>false,'note'=>'Approval is not permission to publish; platform-specific authorization and a separate upload action are required.']);
}catch(Throwable $e){server_error($e);}
