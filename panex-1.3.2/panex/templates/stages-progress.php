<?php defined('ABSPATH') || exit;
$stage_keys = isset($stage_keys) ? $stage_keys : array();
$current_stage = isset($current_stage) ? $current_stage : '';
$stages_data = isset($stages_data) ? $stages_data : array();
// stage_labels comes from the caller
$stage_labels = isset($stage_labels) ? $stage_labels : array();
?>
<div class="pnx-stepper">
    <h3 class="pnx-stepper-title">مراحل ارسال سفارش</h3>
    <div class="pnx-stepper-grid">
        <?php foreach ($stage_keys as $i => $sk):
            $is_done = isset($stages_data[$sk]);
            $is_current = $sk === $current_stage;
            $label = isset($stage_labels[$sk]) ? $stage_labels[$sk] : $sk;
            $time = isset($stages_data[$sk]['time']) ? $stages_data[$sk]['time'] : '';
            $ts = $time ? Panex::format_date_persian($time) : '';
            $note = isset($stages_data[$sk]['note']) ? $stages_data[$sk]['note'] : '';
            $cls = $is_done ? 'done' : ($is_current ? 'current' : 'pending');
        ?>
        <div class="pnx-step <?php echo $cls; ?>">
            <?php if ($i > 0): ?>
            <div class="pnx-step-line"></div>
            <?php endif; ?>
            <div class="pnx-step-dot">
                <?php if ($is_done): ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                <?php elseif ($is_current): ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="6"/></svg>
                <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/></svg>
                <?php endif; ?>
            </div>
            <div>
                <div class="pnx-step-label"><?php echo esc_html($label); ?></div>
                <?php if ($note): ?>
                <div class="pnx-step-desc"><?php echo esc_html($note); ?></div>
                <?php endif; ?>
                <?php if ($ts): ?>
                <div class="pnx-step-date"><?php echo $ts; ?></div>
                <?php endif; ?>
            </div>
            <div class="pnx-step-mobile-line"></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
