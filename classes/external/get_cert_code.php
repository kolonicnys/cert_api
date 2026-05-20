<?php
namespace local_cert_api\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;

class get_cert_code extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters([
            'userid'   => new external_value(PARAM_INT, 'User ID'),
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
        ]);
    }

    public static function execute($userid, $courseid) {
        global $DB, $CFG;

        $params = self::validate_parameters(self::execute_parameters(), [
            'userid'   => $userid,
            'courseid' => $courseid
        ]);

        $userid   = (int)$params['userid'];
        $courseid = (int)$params['courseid'];

        // SIMPLECERT – vezmi nejnovější issue (LIMIT 1).
        $sqlsc = "SELECT si.id, si.code, si.timecreated
                    FROM {simplecertificate_issues} si
                    JOIN {simplecertificate} s ON s.id = si.certificateid
                WHERE si.userid = :u AND s.course = :c
                ORDER BY si.timecreated DESC";
        $sc = $DB->get_records_sql($sqlsc, ['u'=>$userid,'c'=>$courseid], 0, 1);

        if ($sc) {
            $rec = reset($sc);

        // SimpleCertificate má oficiální downloader přes wmsendfile.php s parametrem 'code'
        // viz zdroják: mod/simplecertificate/wmsendfile.php (required_param('code') -> get_record -> send_certificate_file)
        // https://github.com/bozoh/moodle-mod_simplecertificate/blob/master/wmsendfile.php
        $download = $CFG->wwwroot . "/mod/simplecertificate/wmsendfile.php?code=" . urlencode($rec->code);

            return [
                'status'      => 'ok',
                'userid'      => $userid,
                'courseid'    => $courseid,
                'issueid'     => (int)$rec->id,
                'code'        => (string)$rec->code,
                'downloadurl' => $download
            ];
        }

        // 3) Nic nenalezeno.
        return [
            'status'  => 'notfound',
            'message' => 'No certificate found for given user/course.'
        ];
    }

    public static function execute_returns() {
        return new external_single_structure([
            'status'      => new external_value(PARAM_RAW, 'ok|notfound'),
            'userid'      => new external_value(PARAM_INT, 'User ID', VALUE_OPTIONAL),
            'courseid'    => new external_value(PARAM_INT, 'Course ID', VALUE_OPTIONAL),
            'issueid'     => new external_value(PARAM_INT, 'Issue ID', VALUE_OPTIONAL),
            'code'        => new external_value(PARAM_RAW, 'Certificate code', VALUE_OPTIONAL),
            'downloadurl' => new external_value(PARAM_RAW, 'Download URL (customcert)', VALUE_OPTIONAL),
            'message'     => new external_value(PARAM_RAW, 'Message', VALUE_OPTIONAL),
        ]);
    }
}
