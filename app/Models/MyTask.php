<?php
namespace App\Models;

use App\Core\Model;

/**
 * Personal task inbox — aggregates workflow tasks + SOP/training/CAPA due items.
 */
class MyTask extends Model
{
    public function forUser(int $userId): array
    {
        $tasks = [];

        // Pending SOP signoffs
        try {
            $s = $this->db->prepare(
                "SELECT ss.id, ss.sop_number, ss.sop_version, ss.sop_title, ss.due_date, ss.status
                 FROM sop_signoffs ss
                 WHERE ss.user_id=? AND ss.status='pending'
                 ORDER BY ss.due_date IS NULL, ss.due_date ASC, ss.id DESC
                 LIMIT 50"
            );
            $s->execute([$userId]);
            foreach ($s->fetchAll() as $r) {
                $overdue = !empty($r['due_date']) && $r['due_date'] < date('Y-m-d');
                $tasks[] = [
                    'type' => 'sop_signoff',
                    'priority' => $overdue ? 'high' : 'medium',
                    'title' => 'SOP signoff: ' . ($r['sop_number'] ?: '') . ' ' . ($r['sop_title'] ?: ''),
                    'detail' => 'v' . ($r['sop_version'] ?: '?') . ($overdue ? ' — overdue' : ''),
                    'due_date' => $r['due_date'],
                    'url' => \App\Core\Url::to('sop_signoff_edit', ['id' => $r['id']]),
                ];
            }
        } catch (\Throwable $e) {
        }

        // Overdue / due training matrix rows
        try {
            $s = $this->db->prepare(
                "SELECT tm.id, tm.training_title, tm.due_date, tm.status, tm.requirement_type
                 FROM training_matrix tm
                 WHERE tm.user_id=? AND tm.status IN ('pending','overdue','due')
                   AND tm.status<>'void'
                 ORDER BY tm.due_date IS NULL, tm.due_date ASC
                 LIMIT 50"
            );
            $s->execute([$userId]);
            foreach ($s->fetchAll() as $r) {
                $overdue = !empty($r['due_date']) && $r['due_date'] < date('Y-m-d');
                $tasks[] = [
                    'type' => 'training_matrix',
                    'priority' => $overdue ? 'high' : 'medium',
                    'title' => 'Training: ' . ($r['training_title'] ?: 'Requirement'),
                    'detail' => ($r['requirement_type'] ?? '') . ($overdue ? ' — overdue' : ''),
                    'due_date' => $r['due_date'],
                    'url' => \App\Core\Url::to('training_matrix_edit', ['id' => $r['id']]),
                ];
            }
        } catch (\Throwable $e) {
            // Fallback status set
            try {
                $s = $this->db->prepare(
                    "SELECT tm.id, tm.training_title, tm.due_date, tm.status
                     FROM training_matrix tm
                     WHERE tm.user_id=? AND tm.status NOT IN ('completed','void','cancelled')
                       AND (tm.due_date IS NULL OR tm.due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY))
                     ORDER BY tm.due_date IS NULL, tm.due_date ASC LIMIT 50"
                );
                $s->execute([$userId]);
                foreach ($s->fetchAll() as $r) {
                    $overdue = !empty($r['due_date']) && $r['due_date'] < date('Y-m-d');
                    $tasks[] = [
                        'type' => 'training_matrix',
                        'priority' => $overdue ? 'high' : 'low',
                        'title' => 'Training: ' . ($r['training_title'] ?: 'Requirement'),
                        'detail' => $overdue ? 'Overdue' : 'Due within 30 days',
                        'due_date' => $r['due_date'],
                        'url' => \App\Core\Url::to('training_matrix_edit', ['id' => $r['id']]),
                    ];
                }
            } catch (\Throwable $e2) {
            }
        }

        // Open CAPAs assigned to user
        try {
            $scope = \App\Helpers\Auth::siteScopeSql('site_id');
            $s = $this->db->prepare(
                "SELECT id, capa_number, title, due_date, status, priority
                 FROM capas
                 WHERE assigned_to=? AND status NOT IN ('closed','void','completed')
                   AND {$scope['sql']}
                 ORDER BY due_date IS NULL, due_date ASC LIMIT 30"
            );
            $s->execute(array_merge([$userId], $scope['params']));
            foreach ($s->fetchAll() as $r) {
                $overdue = !empty($r['due_date']) && $r['due_date'] < date('Y-m-d');
                $tasks[] = [
                    'type' => 'capa',
                    'priority' => $overdue || ($r['priority'] ?? '') === 'critical' ? 'high' : (($r['priority'] ?? '') === 'high' ? 'high' : 'medium'),
                    'title' => 'CAPA ' . $r['capa_number'] . ': ' . ($r['title'] ?: ''),
                    'detail' => ($r['status'] ?? '') . ($overdue ? ' — overdue' : ''),
                    'due_date' => $r['due_date'],
                    'url' => \App\Core\Url::to('capa_view', ['id' => $r['id']]),
                ];
            }
        } catch (\Throwable $e) {
        }

        // Workflow tasks assigned to user
        try {
            $scope = \App\Helpers\Auth::siteScopeSql('site_id');
            $s = $this->db->prepare(
                "SELECT id, task_number, title, due_date, status, priority, record_type, record_id
                 FROM workflow_tasks
                 WHERE assigned_to=? AND status IN ('open','in_progress')
                   AND {$scope['sql']}
                 ORDER BY due_date IS NULL, due_date ASC LIMIT 50"
            );
            $s->execute(array_merge([$userId], $scope['params']));
            foreach ($s->fetchAll() as $r) {
                $overdue = !empty($r['due_date']) && $r['due_date'] < date('Y-m-d');
                $prio = $r['priority'] ?? 'medium';
                $url = \App\Core\Url::to('workflow_task_view', ['id' => $r['id']]);
                // Phase 1B.1: qualification workflow tasks open the dossier directly.
                if (($r['record_type'] ?? '') === 'qualification' && (int)($r['record_id'] ?? 0) > 0) {
                    $url = \App\Core\Url::to('qualification_view', ['id' => (int)$r['record_id']]);
                }
                $tasks[] = [
                    'type' => 'workflow_task',
                    'priority' => ($overdue || $prio === 'critical' || $prio === 'high') ? 'high' : ($prio === 'low' ? 'low' : 'medium'),
                    'title' => $r['task_number'] . ': ' . ($r['title'] ?: ''),
                    'detail' => ($r['status'] ?? '') . ($overdue ? ' — overdue' : ''),
                    'due_date' => $r['due_date'],
                    'url' => $url,
                ];
            }
        } catch (\Throwable $e) {
        }

        usort($tasks, static function ($a, $b) {
            $p = ['high' => 0, 'medium' => 1, 'low' => 2];
            $pa = $p[$a['priority']] ?? 9;
            $pb = $p[$b['priority']] ?? 9;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return strcmp((string)($a['due_date'] ?? '9999'), (string)($b['due_date'] ?? '9999'));
        });

        return $tasks;
    }

    public function counts(int $userId): array
    {
        $tasks = $this->forUser($userId);
        $high = 0;
        foreach ($tasks as $t) {
            if (($t['priority'] ?? '') === 'high') {
                $high++;
            }
        }
        return ['total' => count($tasks), 'high' => $high];
    }
}
