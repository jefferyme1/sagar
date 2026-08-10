<?php
/**
 * Workflow step indicator.
 * Expects: $workflowSteps = [['key'=>'customer','label'=>'Customer'], ...], $workflowCurrent (key)
 */
$workflowSteps = $workflowSteps ?? [];
$workflowCurrent = $workflowCurrent ?? '';
$reachedCurrent = false;
?>
<ol class="workflow-steps" aria-label="Form steps">
<?php foreach ($workflowSteps as $i => $step):
    $key = (string)($step['key'] ?? $i);
    $label = (string)($step['label'] ?? $key);
    $isCurrent = $key === $workflowCurrent;
    if ($isCurrent) {
        $reachedCurrent = true;
    }
    $cls = $isCurrent ? 'is-current' : (!$reachedCurrent ? 'is-done' : '');
?>
  <li class="workflow-steps__item <?= e($cls) ?>" <?= $isCurrent ? 'aria-current="step"' : '' ?>>
    <span class="workflow-steps__num" aria-hidden="true"><?= (int)$i + 1 ?></span>
    <span><?= e($label) ?></span>
  </li>
<?php endforeach; ?>
</ol>
