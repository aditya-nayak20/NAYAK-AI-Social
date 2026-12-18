<?php
declare(strict_types=1);
/**
 * Phase 83: transactional queue admission gate.
 * Caller MUST already have an active PDO transaction and must call this
 * immediately before inserting/requeuing a task. All writers lock the same
 * dispatch cursor row to serialize admission checks across channels.
 */
function assert_channel_queue_capacity(PDO $pdo, int $projectId): void {
 if(!$pdo->inTransaction())throw new LogicException('Queue admission requires transaction');
 $lock=$pdo->query('SELECT id FROM orchestrator_channel_dispatch_cursor WHERE id=1 FOR UPDATE')->fetchColumn();
 if($lock===false)throw new RuntimeException('Migration 023 required');
 $q=$pdo->prepare('SELECT channel_id FROM projects WHERE id=?');
 $q->execute([$projectId]);$channel=$q->fetchColumn();
 if($channel===false)throw new RuntimeException('Project not found');
 if($channel===null)return; // legacy unassigned projects
 $q=$pdo->prepare('SELECT max_queued FROM channel_agent_queue_policies WHERE channel_id=?');
 $q->execute([(int)$channel]);$limit=$q->fetchColumn();
 $limit=$limit===false?100:(int)$limit;
 $q=$pdo->prepare("SELECT COUNT(*) FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id WHERE p.channel_id=? AND t.status='queued'");
 $q->execute([(int)$channel]);
 if((int)$q->fetchColumn()>=$limit)throw new DomainException('CHANNEL_QUEUE_CAPACITY_REACHED');
}
