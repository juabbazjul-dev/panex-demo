<?php
defined('ABSPATH') || exit;

class Panex_File_Service {

    private $allowed_types;

    public function __construct() {
        $this->allowed_types = array(
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'pdf'  => 'application/pdf',
            'zip'  => 'application/zip',
            'rar'  => 'application/vnd.rar',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls'  => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'txt'  => 'text/plain',
            'csv'  => 'text/csv',
        );
    }

    public function get_allowed_types() {
        return $this->allowed_types;
    }

    public function get_allowed_extensions() {
        return array_keys($this->allowed_types);
    }

    public function get_max_size() {
        return 10 * 1024 * 1024;
    }

    public function is_extension_allowed($ext) {
        return isset($this->allowed_types[strtolower($ext)]);
    }

    public function validate($file_data, $file_name) {
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        if (!$this->is_extension_allowed($ext)) {
            return array('valid' => false, 'error' => 'نوع فایل مجاز نیست');
        }

        $decoded = base64_decode($file_data, true);
        if ($decoded === false) {
            return array('valid' => false, 'error' => 'فرمت فایل نامعتبر');
        }

        if (strlen($decoded) > $this->get_max_size()) {
            return array('valid' => false, 'error' => 'حجم فایل بیش از حد مجاز است');
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $detected = finfo_buffer($finfo, $decoded);
            finfo_close($finfo);
            $expected = $this->allowed_types[strtolower($ext)];
            if ($detected !== $expected) {
                return array('valid' => false, 'error' => 'محتوای فایل با پسوند مطابقت ندارد');
            }
        }

        return array('valid' => true, 'decoded' => $decoded, 'ext' => $ext);
    }

    public function save($file_data, $file_name, $subdir = 'panex-uploads') {
        $valid = $this->validate($file_data, $file_name);
        if (!$valid['valid']) return $valid;

        $upload_dir = wp_upload_dir();
        $target_dir = $upload_dir['basedir'] . '/' . $subdir;
        $target_url = $upload_dir['baseurl'] . '/' . $subdir;

        if (!file_exists($target_dir)) {
            wp_mkdir_p($target_dir);
            file_put_contents($target_dir . '/index.php', '<?php // Silence');
        }

        $safe_name = uniqid('file_') . '.' . $valid['ext'];
        $file_path = $target_dir . '/' . $safe_name;

        file_put_contents($file_path, $valid['decoded']);

        return array('valid' => true, 'path' => $file_path, 'url' => $target_url . '/' . $safe_name, 'name' => sanitize_file_name($file_name));
    }

    public function delete($file_path) {
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
}
