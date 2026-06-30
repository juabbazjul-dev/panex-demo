<?php
defined('ABSPATH') || exit;

class Panex_Tickets {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('admin_init', array($this, 'ensure_tables'));
        add_action('wp_ajax_panex_create_ticket', array($this, 'create_ticket'));
        add_action('wp_ajax_panex_reply_ticket', array($this, 'reply_ticket'));
        add_action('wp_ajax_panex_close_ticket', array($this, 'close_ticket'));
        add_action('wp_ajax_panex_get_ticket', array($this, 'get_ticket_ajax'));
    }

    public function ensure_tables() {
        if (!current_user_can('manage_options')) return;
        if (get_transient('panex_tables_checked')) return;
        global $wpdb;
        $table = $wpdb->prefix . 'panex_tickets';
        $exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table));
        if ($exists !== $table) {
            if (!class_exists('Panex_Activator')) {
                $path = defined('PANEX_PATH') ? PANEX_PATH : WP_PLUGIN_DIR . '/panex/';
                require_once $path . 'includes/class-panex-activator.php';
            }
            Panex_Activator::create_tables();
        }
        set_transient('panex_tables_checked', 1, DAY_IN_SECONDS);
    }

    public function get_departments() {
        return array(
            'general' => 'عمومی',
            'technical' => 'فنی',
            'financial' => 'مالی',
            'support' => 'پشتیبانی',
            'products' => 'محصولات',
        );
    }

    public function get_priorities() {
        return array(
            'low' => 'کم',
            'normal' => 'معمولی',
            'high' => 'زیاد',
            'urgent' => 'فوری',
        );
    }

    public function status_label($status) {
        $labels = array(
            'open' => 'باز',
            'in_progress' => 'در حال بررسی',
            'answered' => 'پاسخ داده شده',
            'closed' => 'بسته شده',
        );
        return isset($labels[$status]) ? $labels[$status] : $status;
    }

    public function department_label($dept) {
        $deps = $this->get_departments();
        return isset($deps[$dept]) ? $deps[$dept] : $dept;
    }

    public function priority_label($priority) {
        $priorities = $this->get_priorities();
        return isset($priorities[$priority]) ? $priorities[$priority] : $priority;
    }

    public function active_count($user_id) {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}panex_tickets WHERE user_id = %d AND status != 'closed'",
            $user_id
        ));
    }

    private function get_tickets($user_id, $limit = 50, $offset = 0) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT t.*, (SELECT COUNT(*) FROM {$wpdb->prefix}panex_ticket_replies WHERE ticket_id = t.id) as reply_count
             FROM {$wpdb->prefix}panex_tickets t
             WHERE t.user_id = %d
             ORDER BY t.updated_at DESC
             LIMIT %d OFFSET %d",
            $user_id, $limit, $offset
        ));
    }

    private function get_ticket($ticket_id, $user_id = 0) {
        global $wpdb;
        $where = $user_id ? " AND user_id = %d" : "";
        $args = array($ticket_id);
        if ($user_id) $args[] = $user_id;
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}panex_tickets WHERE id = %d{$where}", $args
        ));
    }

    private function get_replies($ticket_id) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT r.*, u.display_name as user_name, u.user_email as user_email
             FROM {$wpdb->prefix}panex_ticket_replies r
             LEFT JOIN {$wpdb->users} u ON r.user_id = u.ID
             WHERE r.ticket_id = %d
             ORDER BY r.created_at ASC",
            $ticket_id
        ));
    }

    private function save_file($file_data, $file_name) {
        $svc = class_exists('Panex_File_Service') ? Panex::service('file') : null;
        if ($svc) {
            $result = $svc->save($file_data, $file_name, 'panex-tickets');
            if ($result['valid']) {
                return array('name' => $result['name'], 'url' => $result['url'], 'path' => $result['path']);
            }
            return false;
        }

        // Fallback
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed = array('jpg', 'jpeg', 'png', 'gif', 'pdf', 'zip', 'doc', 'docx', 'txt');
        if (!in_array($ext, $allowed)) return false;

        $decoded = base64_decode($file_data, true);
        if ($decoded === false || strlen($decoded) > 10 * 1024 * 1024) return false;

        $upload_dir = wp_upload_dir();
        $panex_dir = $upload_dir['basedir'] . '/panex-tickets';
        $panex_url = $upload_dir['baseurl'] . '/panex-tickets';

        if (!file_exists($panex_dir)) {
            wp_mkdir_p($panex_dir);
            file_put_contents($panex_dir . '/index.php', '<?php // Silence');
        }

        $safe_name = uniqid('ticket_') . '.' . $ext;
        file_put_contents($panex_dir . '/' . $safe_name, $decoded);

        return array('name' => sanitize_file_name($file_name), 'url' => $panex_url . '/' . $safe_name, 'path' => $panex_dir . '/' . $safe_name);
    }

    public function render($user) {
        $tickets = $this->get_tickets($user->ID);
        $departments = $this->get_departments();
        $priorities = $this->get_priorities();

        echo Panex::render_template('tickets-page', array(
            'tickets' => $tickets,
            'departments' => $departments,
            'priorities' => $priorities,
            'obj' => $this,
        ));

        ?>
        <style>
        .pnx-tr-reply { background:var(--pnx-bg); border-radius:var(--pnx-radius-xs); padding:16px; margin-bottom:12px; border:1px solid var(--pnx-border); }
        .pnx-tr-reply-admin { background:var(--pnx-primary-light); border-color:#e0e7ff; }
        .pnx-tr-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; font-size:12px; }
        .pnx-tr-author { font-weight:700; color:var(--pnx-text); }
        .pnx-tr-date { color:var(--pnx-text-muted); }
        .pnx-tr-text { font-size:13px; line-height:1.8; color:var(--pnx-text-light); white-space:pre-wrap; }
        .pnx-tr-files { display:flex; gap:8px; flex-wrap:wrap; margin-top:8px; }
        .pnx-tr-file { background:var(--pnx-card); border:1px solid var(--pnx-border); border-radius:8px; padding:6px 12px; font-size:11px; text-decoration:none; color:var(--pnx-primary); display:inline-flex; align-items:center; gap:4px; }
        .pnx-tr-file:hover { background:var(--pnx-primary-light); }
        @media (max-width:640px) {
            #pnx-ticket-modal .pnx-btn { width:100%; justify-content:center; margin-top:4px; }
            #pnx-ticket-modal > div { margin:10px; padding:16px; }
        }
        </style>

        <script>
        var ticketFileData = null;

        document.addEventListener('change', function(e) {
            if (e.target && e.target.id === 'pnx-ticket-file') {
                var file = e.target.files[0];
                if (!file) { ticketFileData = null; document.getElementById('pnx-ticket-file-name').textContent = ''; return; }
                if (file.size > 10 * 1024 * 1024) { alert('حداکثر حجم فایل ۱۰ مگابایت است.'); e.target.value = ''; return; }
                document.getElementById('pnx-ticket-file-name').innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle"><path d="M6 2L18 2a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="12" y2="14"/></svg> ' + file.name;
                var reader = new FileReader();
                reader.onload = function(ev) { ticketFileData = { name: file.name, data: ev.target.result.split(',')[1], type: file.type }; };
                reader.readAsDataURL(file);
            }
        });

        function showNewTicketForm() {
            var f = document.getElementById('pnx-new-ticket-form');
            if (f.style.display === 'none') {
                f.style.display = 'block';
            } else {
                f.style.display = 'none';
            }
        }

        function submitNewTicket(btn) {
            var title = document.getElementById('pnx-ticket-title').value.trim();
            var dept = document.getElementById('pnx-ticket-dept').value;
            var priority = document.getElementById('pnx-ticket-priority').value;
            var message = document.getElementById('pnx-ticket-message').value.trim();
            if (!title) { alert('لطفا عنوان تیکت را وارد کنید.'); return; }
            if (!message) { alert('لطفا متن تیکت را وارد کنید.'); return; }

            btn.disabled = true; btn.textContent = 'در حال ارسال...';

            var data = {
                action: 'panex_create_ticket',
                title: title,
                department: dept,
                priority: priority,
                message: message,
                nonce: panex_ajax.create_ticket_nonce || panex_ajax.nonce,
            };
            if (ticketFileData) {
                data.file_name = ticketFileData.name;
                data.file_data = ticketFileData.data;
                data.file_type = ticketFileData.type;
            }

            jQuery.ajax({
                url: panex_ajax.ajax_url,
                type: 'POST',
                data: data,
                success: function(res) {
                    if (res.success) { location.reload(); }
                    else { alert(res.data.message); btn.disabled = false; btn.textContent = 'ارسال تیکت'; }
                },
                error: function() { alert('خطا در ارتباط با سرور'); btn.disabled = false; btn.textContent = 'ارسال تیکت'; }
            });
        }

        function viewTicket(id) {
            jQuery.ajax({
                url: panex_ajax.ajax_url,
                type: 'POST',
                data: { action: 'panex_get_ticket', ticket_id: id, nonce: panex_ajax.get_ticket_nonce || panex_ajax.nonce },
                success: function(res) {
                    if (res.success) { showTicketModal(res.data); }
                }
            });
        }

        function showTicketModal(data) {
            var html = '<div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--pnx-border);">';
            html += '<div><h3 style="margin:0;font-size:16px;font-weight:700;">' + data.ticket.title + '</h3>';
            html += '<div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap;font-size:11px;">';
            html += '<span class="pnx-status pnx-status-' + (data.ticket.status === 'closed' ? 'completed' : 'pending') + '">' + data.status_label + '</span>';
            html += '<span class="pnx-status pnx-status-processing">' + data.dept_label + '</span>';
            html += '<span class="pnx-status pnx-status-' + (data.ticket.priority === 'urgent' ? 'cancelled' : (data.ticket.priority === 'high' ? 'pending' : 'processing')) + '">' + data.priority_label + '</span>';
            html += '</div></div>';
            html += '<button onclick="closeTicketModal()" style="background:none;border:none;cursor:pointer;color:var(--pnx-text-muted);font-size:24px;padding:4px;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>';
            html += '</div>';

            html += '<div style="margin-bottom:20px;max-height:400px;overflow-y:auto;">';
            for (var i = 0; i < data.replies.length; i++) {
                var r = data.replies[i];
                var cls = r.is_admin ? ' pnx-tr-reply-admin' : '';
                html += '<div class="pnx-tr-reply' + cls + '">';
                html += '<div class="pnx-tr-header"><span class="pnx-tr-author">' + (r.is_admin ? 'پشتیبانی' : r.user_name) + '</span><span class="pnx-tr-date">' + (r.created_at_fa || r.created_at) + '</span></div>';
                html += '<div class="pnx-tr-text">' + r.message + '</div>';
                if (r.files && r.files.length) {
                    html += '<div class="pnx-tr-files">';
                    for (var j = 0; j < r.files.length; j++) {
                        html += '<a href="' + r.files[j].url + '" target="_blank" class="pnx-tr-file" download><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle"><path d="M6 2L18 2a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="12" y2="14"/></svg> ' + r.files[j].name + '</a>';
                    }
                    html += '</div>';
                }
                html += '</div>';
            }
            html += '</div>';

            if (data.ticket.status !== 'closed') {
                html += '<div style="border-top:1px solid var(--pnx-border);padding-top:16px;">';
                html += '<textarea id="pnx-reply-message" class="pnx-input" rows="4" placeholder="پاسخ خود را بنویسید..."></textarea>';
                html += '<input type="file" id="pnx-reply-file" accept=".jpg,.jpeg,.png,.pdf,.zip,.doc,.docx" style="font-size:12px;margin-top:8px;">';
                html += '<span id="pnx-reply-file-name" style="font-size:11px;color:var(--pnx-text-muted);margin-right:8px;"></span>';
                html += '<button class="pnx-btn pnx-btn-primary" style="margin-top:8px;display:block;" onclick="submitReply(' + data.ticket.id + ', this)">ارسال پاسخ</button>';
                html += '</div>';
            } else {
                html += '<div style="text-align:center;padding:16px;background:var(--pnx-bg);border-radius:var(--pnx-radius-xs);font-size:13px;color:var(--pnx-text-muted);">این تیکت بسته شده است.</div>';
            }

            document.getElementById('pnx-ticket-modal-content').innerHTML = html;
            document.getElementById('pnx-ticket-modal').style.display = 'block';

            var replyFile = document.getElementById('pnx-reply-file');
            if (replyFile) {
                replyFile.addEventListener('change', function() {
                    var f = this.files[0];
                    document.getElementById('pnx-reply-file-name').innerHTML = f ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle"><path d="M6 2L18 2a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="12" y2="14"/></svg> ' + f.name : '';
                });
            }
        }

        function closeTicketModal() {
            document.getElementById('pnx-ticket-modal').style.display = 'none';
        }

        var replyFileData = null;

        function submitReply(ticketId, btn) {
            var message = document.getElementById('pnx-reply-message').value.trim();
            if (!message) { alert('لطفا متن پاسخ را وارد کنید.'); return; }

            var fileInput = document.getElementById('pnx-reply-file');
            var file = fileInput ? fileInput.files[0] : null;
            btn.disabled = true; btn.textContent = 'در حال ارسال...';

            if (file) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    sendReply(ticketId, message, { name: file.name, data: e.target.result.split(',')[1], type: file.type }, btn);
                };
                reader.readAsDataURL(file);
            } else {
                sendReply(ticketId, message, null, btn);
            }
        }

        function sendReply(ticketId, message, fileData, btn) {
            var data = {
                action: 'panex_reply_ticket',
                ticket_id: ticketId,
                message: message,
                nonce: panex_ajax.reply_ticket_nonce || panex_ajax.nonce,
            };
            if (fileData) {
                data.file_name = fileData.name;
                data.file_data = fileData.data;
                data.file_type = fileData.type;
            }

            jQuery.ajax({
                url: panex_ajax.ajax_url,
                type: 'POST',
                data: data,
                success: function(res) {
                    if (res.success) { viewTicket(ticketId); }
                    else { alert(res.data.message); btn.disabled = false; btn.textContent = 'ارسال پاسخ'; }
                },
                error: function() { alert('خطا در ارتباط با سرور'); btn.disabled = false; btn.textContent = 'ارسال پاسخ'; }
            });
        }

        function closeTicket(ticketId) {
            if (!confirm('آیا از بستن این تیکت اطمینان دارید؟')) return;
            jQuery.ajax({
                url: panex_ajax.ajax_url,
                type: 'POST',
                data: { action: 'panex_close_ticket', ticket_id: ticketId, nonce: panex_ajax.close_ticket_nonce || panex_ajax.nonce },
                success: function(res) {
                    if (res.success) { location.reload(); }
                    else { alert(res.data.message); }
                }
            });
        }
        </script>
        <?php
    }

    public function create_ticket() {
        $nonce = Panex::service('nonce');
        if ($nonce) {
            if (!$nonce->verify_ajax('create_ticket')) wp_send_json_error(array('message' => 'خطای امنیتی'));
        } else {
            check_ajax_referer('panex_nonce', 'nonce');
        }
        $user_id = get_current_user_id();
        if (!$user_id) wp_send_json_error(array('message' => 'لطفا وارد شوید.'));

        $title = sanitize_text_field($_POST['title']);
        $department = sanitize_text_field($_POST['department']);
        $priority = sanitize_text_field($_POST['priority']);
        $message = sanitize_textarea_field($_POST['message']);

        if (empty($title) || empty($message)) {
            wp_send_json_error(array('message' => 'عنوان و متن تیکت الزامی است.'));
        }

        $attachments = array();
        if (!empty($_POST['file_data']) && !empty($_POST['file_name'])) {
            $attachments[] = $this->save_file($_POST['file_data'], $_POST['file_name']);
        }

        global $wpdb;
        $wpdb->insert($wpdb->prefix . 'panex_tickets', array(
            'user_id' => $user_id,
            'title' => $title,
            'department' => $department,
            'priority' => $priority,
            'status' => 'open',
            'last_reply_at' => current_time('mysql'),
        ));

        $ticket_id = $wpdb->insert_id;

        if (!$ticket_id) {
            wp_send_json_error(array('message' => 'خطا در ثبت تیکت. لطفا دوباره تلاش کنید.'));
        }

        $wpdb->insert($wpdb->prefix . 'panex_ticket_replies', array(
            'ticket_id' => $ticket_id,
            'user_id' => $user_id,
            'message' => $message,
            'attachments' => maybe_serialize($attachments),
        ));

        $admin_email = get_option('admin_email');
        $user = get_userdata($user_id);
        $subject = 'تیکت جدید: ' . $title;
        $msg_body = "یک تیکت جدید توسط {$user->display_name} ثبت شده است.\n";
        $msg_body .= "عنوان: {$title}\nدپارتمان: {$department}\nاولویت: {$priority}\n\n";
        $msg_body .= admin_url('admin.php?page=panex-tickets&ticket_action=view&id=' . $ticket_id);
        wp_mail($admin_email, $subject, $msg_body);

        wp_send_json_success(array('message' => 'تیکت با موفقیت ثبت شد.', 'ticket_id' => $ticket_id));
    }

    public function reply_ticket() {
        $nonce = Panex::service('nonce');
        if ($nonce) {
            if (!$nonce->verify_ajax('reply_ticket')) wp_send_json_error(array('message' => 'خطای امنیتی'));
        } else {
            check_ajax_referer('panex_nonce', 'nonce');
        }
        $user_id = get_current_user_id();
        if (!$user_id) wp_send_json_error(array('message' => 'لطفا وارد شوید.'));

        $ticket_id = intval($_POST['ticket_id']);
        $message = sanitize_textarea_field($_POST['message']);
        if (empty($message)) wp_send_json_error(array('message' => 'متن پاسخ را وارد کنید.'));

        global $wpdb;
        $ticket = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}panex_tickets WHERE id = %d AND user_id = %d",
            $ticket_id, $user_id
        ));
        if (!$ticket) wp_send_json_error(array('message' => 'تیکت یافت نشد.'));
        if ($ticket->status === 'closed') wp_send_json_error(array('message' => 'این تیکت بسته شده است.'));

        $attachments = array();
        if (!empty($_POST['file_data']) && !empty($_POST['file_name'])) {
            $attachments[] = $this->save_file($_POST['file_data'], $_POST['file_name']);
        }

        $wpdb->insert($wpdb->prefix . 'panex_ticket_replies', array(
            'ticket_id' => $ticket_id,
            'user_id' => $user_id,
            'message' => $message,
            'attachments' => maybe_serialize($attachments),
        ));

        $wpdb->update($wpdb->prefix . 'panex_tickets',
            array('status' => 'open', 'last_reply_at' => current_time('mysql')),
            array('id' => $ticket_id)
        );

        wp_send_json_success(array('message' => 'پاسخ با موفقیت ثبت شد.'));
    }

    public function close_ticket() {
        $nonce = Panex::service('nonce');
        if ($nonce) {
            if (!$nonce->verify_ajax('close_ticket')) wp_send_json_error(array('message' => 'خطای امنیتی'));
        } else {
            check_ajax_referer('panex_nonce', 'nonce');
        }
        $user_id = get_current_user_id();
        if (!$user_id) wp_send_json_error(array('message' => 'لطفا وارد شوید.'));

        $ticket_id = intval($_POST['ticket_id']);
        global $wpdb;
        $ticket = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}panex_tickets WHERE id = %d AND user_id = %d",
            $ticket_id, $user_id
        ));
        if (!$ticket) wp_send_json_error(array('message' => 'تیکت یافت نشد.'));

        $wpdb->update($wpdb->prefix . 'panex_tickets',
            array('status' => 'closed'),
            array('id' => $ticket_id)
        );

        wp_send_json_success(array('message' => 'تیکت با موفقیت بسته شد.'));
    }

    public function get_ticket_ajax() {
        $nonce = Panex::service('nonce');
        if ($nonce) {
            if (!$nonce->verify_ajax('get_ticket')) wp_send_json_error(array('message' => 'خطای امنیتی'));
        } else {
            check_ajax_referer('panex_nonce', 'nonce');
        }
        $user_id = get_current_user_id();
        if (!$user_id) wp_send_json_error(array('message' => 'لطفا وارد شوید.'));

        $ticket_id = intval($_POST['ticket_id']);
        $ticket = $this->get_ticket($ticket_id, $user_id);
        if (!$ticket) {
            $ticket = $this->get_ticket($ticket_id);
            if (!$ticket || $ticket->user_id !== $user_id) {
                wp_send_json_error(array('message' => 'تیکت یافت نشد.'));
            }
        }

        $replies = $this->get_replies($ticket_id);
        $formatted = array();

        foreach ($replies as $r) {
            $files = $r->attachments ? maybe_unserialize($r->attachments) : array();
            if (!is_array($files)) $files = array();
            $file_list = array();
            foreach ($files as $f) {
                if (is_array($f) && isset($f['name'], $f['url'])) {
                    $file_list[] = array('name' => $f['name'], 'url' => $f['url']);
                }
            }
            $formatted[] = array(
                'id' => $r->id,
                'user_name' => $r->user_name,
                'user_email' => $r->user_email,
                'message' => nl2br(esc_html($r->message)),
                'created_at' => Panex::format_date_persian($r->created_at),
                'created_at_fa' => Panex::format_date_persian($r->created_at),
                'is_admin' => user_can($r->user_id, 'manage_options'),
                'files' => $file_list,
            );
        }

        wp_send_json_success(array(
            'ticket' => $ticket,
            'replies' => $formatted,
            'status_label' => $this->status_label($ticket->status),
            'dept_label' => $this->department_label($ticket->department),
            'priority_label' => $this->priority_label($ticket->priority),
        ));
    }
}

Panex_Tickets::get_instance();
