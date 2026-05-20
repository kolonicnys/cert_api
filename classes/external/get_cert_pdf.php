<?php
namespace local_cert_api\external;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;

class get_cert_pdf extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters([
            'userid'   => new external_value(PARAM_INT, 'User ID'),
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
        ]);
    }

    public static function execute($userid, $courseid) {
        global $DB, $CFG;

        $params   = self::validate_parameters(self::execute_parameters(), compact('userid','courseid'));
        $userid   = (int)$params['userid'];
        $courseid = (int)$params['courseid'];

        // 1) Najdi NEJNOVĚJŠÍ SimpleCertificate issue pro daného uživatele v kurzu.
        $sql = "SELECT si.id AS issueid, si.code, si.certificateid
                  FROM {simplecertificate_issues} si
                  JOIN {simplecertificate} s ON s.id = si.certificateid
                 WHERE si.userid = :u AND s.course = :c
              ORDER BY si.timecreated DESC";
        $issue = $DB->get_record_sql($sql, ['u'=>$userid, 'c'=>$courseid], IGNORE_MULTIPLE);

        if (!$issue) {
            return [
                'status'  => 'notfound',
                'message' => 'No SimpleCertificate issue found for given user/course.'
            ];
        }

        // 2) Získáme context (CM) konkrétní instance SimpleCertificate (certificateid).
        $cm = get_coursemodule_from_instance('simplecertificate', $issue->certificateid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);

        // 3) Pokus o přímé načtení PDF ze správce souborů (file-pool).
        $fs = get_file_storage();

        // Vezmi první soubor v area: mod_simplecertificate / issue / itemid=issueid
        $files = $fs->get_area_files(
            $context->id, 'mod_simplecertificate', 'issue', $issue->issueid,
            'filename, filepath', /*includedirs*/false
        );

        if (!empty($files)) {
            $file = reset($files);
            $content = $file->get_content();
            if (self::looks_like_pdf($content)) {
                return [
                    'status'     => 'ok',
                    'userid'     => $userid,
                    'courseid'   => $courseid,
                    'issueid'    => (int)$issue->issueid,
                    'code'       => (string)$issue->code,
                    'pdf_base64' => base64_encode($content)
                ];
            }
        }

        // 4) Soubor v poolu není – zkus dovygenerovat stejně jako wmsendfile.php (get_issue_file).
        //    Viz zdroják wmsendfile.php, který používá simplecertificate->get_issue_file($issuedcert) [1](https://github.com/indicozy/customcert_public)
        require_once($CFG->dirroot.'/mod/simplecertificate/locallib.php');

        $issuedcert = $DB->get_record('simplecertificate_issues', ['id' => $issue->issueid], '*', MUST_EXIST);
        $simplecertificate = new \simplecertificate($context, null, null);
        $file = $simplecertificate->get_issue_file($issuedcert);

        if ($file) {
            $content = $file->get_content();
            if (self::looks_like_pdf($content)) {
                return [
                    'status'     => 'ok',
                    'userid'     => $userid,
                    'courseid'   => $courseid,
                    'issueid'    => (int)$issue->issueid,
                    'code'       => (string)$issue->code,
                    'pdf_base64' => base64_encode($content)
                ];
            }
        }

        // 5) Fallback – HTTP přes wmsendfile.php?code=... (stejná cesta, kterou testuješ v prohlížeči).
        $dlurl = $CFG->wwwroot . "/mod/simplecertificate/wmsendfile.php?code=" . urlencode($issue->code);
        $pdf = self::curl_get($dlurl, $meta);

        if ($pdf && self::looks_like_pdf($pdf, $meta)) {
            return [
                'status'     => 'ok',
                'userid'     => $userid,
                'courseid'   => $courseid,
                'issueid'    => (int)$issue->issueid,
                'code'       => (string)$issue->code,
                'pdf_base64' => base64_encode($pdf)
            ];
        }

        // 6) Definitivně nic.
        return [
            'status'  => 'error',
            'message' => 'Unable to load SimpleCertificate PDF (pool/gen/http)',
            'url'     => $dlurl,
            'http'    => $meta['http_code']    ?? null,
            'ctype'   => $meta['content_type'] ?? null
        ];
    }

    /** Robustní GET s přesměrováním + metadaty (pomůže diagnostikovat, proč to nejde přes HTTP). */
    private static function curl_get(string $url, ?array &$meta = null): ?string {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_SSL_VERIFYPEER => false,   // pokud máte správné CA, zvažte true
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Moodle local_cert_api)',
            CURLOPT_HTTPHEADER     => ['Accept: application/pdf,*/*']
        ]);
        $data = curl_exec($ch);
        $meta = [
            'http_code'    => curl_getinfo($ch, CURLINFO_HTTP_CODE),
            'content_type' => curl_getinfo($ch, CURLINFO_CONTENT_TYPE),
            'final_url'    => curl_getinfo($ch, CURLINFO_EFFECTIVE_URL),
            'curl_error'   => curl_error($ch),
        ];
        curl_close($ch);
        return ($data !== false) ? $data : null;
    }

    /** Detekce PDF – přes content-type nebo prefix %PDF. */
    private static function looks_like_pdf(string $data, array $meta = []): bool {
        if (!empty($meta['content_type']) && stripos((string)$meta['content_type'], 'pdf') !== false) {
            return true;
        }
        return strncmp($data, "%PDF", 4) === 0;
    }

    public static function execute_returns() {
        return new external_single_structure([
            'status'     => new external_value(PARAM_RAW, 'ok/notfound/error'),
            'userid'     => new external_value(PARAM_INT,  'User ID', VALUE_OPTIONAL),
            'courseid'   => new external_value(PARAM_INT,  'Course ID', VALUE_OPTIONAL),
            'issueid'    => new external_value(PARAM_INT,  'Issue ID', VALUE_OPTIONAL),
            'code'       => new external_value(PARAM_RAW,  'Certificate code', VALUE_OPTIONAL),
            'pdf_base64' => new external_value(PARAM_RAW,  'Base64 PDF', VALUE_OPTIONAL),
            'message'    => new external_value(PARAM_RAW,  'Error message', VALUE_OPTIONAL),
            'url'        => new external_value(PARAM_RAW,  'Last tried HTTP URL', VALUE_OPTIONAL),
            'http'       => new external_value(PARAM_INT,  'HTTP status from CURL', VALUE_OPTIONAL),
            'ctype'      => new external_value(PARAM_RAW,  'Content-Type from CURL', VALUE_OPTIONAL),
        ]);
    }
}
