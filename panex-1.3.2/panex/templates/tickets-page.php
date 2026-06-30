<?php defined('ABSPATH') || exit;
$tickets = isset($tickets) ? $tickets : array();
$departments = isset($departments) ? $departments : array();
$priorities = isset($priorities) ? $priorities : array();
$obj = isset($obj) ? $obj : null;
?>
<div class="pnx-card">
    <div class="pnx-card-header">
        <h3 class="pnx-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            تیکت‌های پشتیبانی
        </h3>
        <button class="pnx-btn pnx-btn-primary pnx-btn-sm" onclick="showNewTicketForm()">+ تیکت جدید</button>
    </div>

    <div id="pnx-new-ticket-form" style="display:none;background:var(--pnx-bg);border-radius:var(--pnx-radius-sm);padding:20px;margin-bottom:20px;">
        <div class="pnx-form-group">
            <label>عنوان تیکت</label>
            <input type="text" id="pnx-ticket-title" class="pnx-input" placeholder="موضوع تیکت خود را وارد کنید">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="pnx-form-group">
                <label>دپارتمان</label>
                <select id="pnx-ticket-dept" class="pnx-select">
                    <?php foreach ($departments as $key => $label): ?>
                        <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="pnx-form-group">
                <label>اولویت</label>
                <select id="pnx-ticket-priority" class="pnx-select">
                    <?php foreach ($priorities as $key => $label): ?>
                        <option value="<?php echo $key; ?>" <?php echo $key === 'normal' ? 'selected' : ''; ?>><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="pnx-form-group">
            <label>متن تیکت</label>
            <textarea id="pnx-ticket-message" class="pnx-input" rows="5" placeholder="مشکل یا درخواست خود را با جزئیات توضیح دهید"></textarea>
        </div>
        <div class="pnx-form-group">
            <label>فایل ضمیمه (اختیاری - حداکثر ۱۰ مگابایت)</label>
            <input type="file" id="pnx-ticket-file" accept=".jpg,.jpeg,.png,.pdf,.zip,.doc,.docx" style="font-size:13px;">
            <span id="pnx-ticket-file-name" style="font-size:11px;color:var(--pnx-text-muted);margin-right:8px;"></span>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="button" class="pnx-btn pnx-btn-primary" onclick="submitNewTicket(this)">ارسال تیکت</button>
            <button type="button" class="pnx-btn pnx-btn-cancel-red" onclick="document.getElementById('pnx-new-ticket-form').style.display='none'">انصراف</button>
        </div>
    </div>

    <?php if (empty($tickets)): ?>
        <div class="pnx-empty">
            <div class="pnx-empty-icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>
            <h3>هیچ تیکتی ثبت نشده</h3>
            <p>برای ارتباط با تیم پشتیبانی، یک تیکت جدید ایجاد کنید.</p>
        </div>
    <?php else: ?>
        <div class="pnx-table-wrap">
            <table class="pnx-table">
                <thead>
                    <tr><th>عنوان</th><th>دپارتمان</th><th>اولویت</th><th>وضعیت</th><th>پاسخ‌ها</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $t):
                        $s_class = $t->status === 'closed' ? 'completed' : ($t->status === 'open' ? 'pending' : 'processing');
                    ?>
                        <tr>
                            <td data-label="عنوان" style="font-weight:600;"><?php echo esc_html($t->title); ?></td>
                            <td data-label="دپارتمان"><?php echo $obj ? $obj->department_label($t->department) : $t->department; ?></td>
                            <td data-label="اولویت"><span class="pnx-status pnx-status-<?php echo $t->priority === 'urgent' ? 'cancelled' : ($t->priority === 'high' ? 'pending' : 'processing'); ?>"><?php echo $obj ? $obj->priority_label($t->priority) : $t->priority; ?></span></td>
                            <td data-label="وضعیت"><span class="pnx-status pnx-status-<?php echo $s_class; ?>"><?php echo $obj ? $obj->status_label($t->status) : $t->status; ?></span></td>
                            <td data-label="پاسخ‌ها" style="text-align:center;font-weight:600;"><?php echo (int) $t->reply_count; ?></td>
                            <td data-label="عملیات">
                                <button class="pnx-btn pnx-btn-outline pnx-btn-sm" onclick="viewTicket(<?php echo $t->id; ?>)">مشاهده</button>
                                <?php if ($t->status !== 'closed'): ?>
                                    <button class="pnx-btn pnx-btn-cancel-red pnx-btn-sm" onclick="closeTicket(<?php echo $t->id; ?>)">بستن</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div id="pnx-ticket-modal" style="display:none;position:fixed;inset:0;z-index:999;backdrop-filter:blur(4px);overflow-y:auto;padding:20px;" onclick="if(event.target===this)closeTicketModal()">
    <div style="max-width:700px;margin:20px auto;background:var(--pnx-card);border-radius:var(--pnx-radius);padding:24px;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);" onclick="event.stopPropagation()">
        <div id="pnx-ticket-modal-content"></div>
    </div>
</div>
