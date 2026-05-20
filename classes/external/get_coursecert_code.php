<?php
namespace local_cert_api\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;

class get_coursecert_code extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters([
            'userid'   => new external_value(PARAM_INT, 'User ID'),
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
        ]);
    }

    public static function execute($userid, $courseid) {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'userid'   => $userid,
            'courseid' => $courseid,
        ]);

        $userid   = (int)$params['userid'];
        $courseid = (int)$params['courseid'];

        // 1) Najdi všechny mod_coursecertificate instance v kurzu (jejich template.
        $templsql = "SELECT cc.template
                       FROM {coursecertificate} cc
                      WHERE cc.course = :courseid
                        AND cc.template IS NOT NULL";
        $templids = $DB->get_fieldset_sql($templsql, ['courseid' => $courseid]);

        if (empty($templids)) {
            return [
                'status'  => 'notfound',
                'message' => 'No coursecertificate templates found for this course.'
            ];
        }

        // 2) Najdi NEJNOVĚJŠÍ vydaný certifikát pro daného usera v tool_certificate_issues.
        list($insql, $inparams) = $DB->get_in_or_equal($templids, SQL_PARAMS_NAMED);

        $sql = "SELECT i.id AS issueid, i.code, i.templateid, i.timecreated
                  FROM {tool_certificate_issues} i
                 WHERE i.userid = :userid
                   AND i.templateid $insql
              ORDER BY i.timecreated DESC";

        $params = array_merge(['userid' => $userid], $inparams);

        $issues = $DB->get_records_sql($sql, $params, 0, 1);
        $issue  = $issues ? reset($issues) : null;

        if (!$issue) {
            return [
                'status'  => 'notfound',
                'message' => 'No issued course certificate for this user/course.'
            ];
        }

        // 3) Výstup
        return [
            'status'     => 'ok',
            'userid'     => $userid,
            'courseid'   => $courseid,
            'issueid'    => (int)$issue->issueid,
            'templateid' => (int)$issue->templateid,
            'code'       => (string)$issue->code,
            'timecreated'=> (int)$issue->timecreated,
        ];
    }

    public static function execute_returns() {
        return new external_single_structure([
            'status'     => new external_value(PARAM_RAW, 'ok|notfound'),
            'userid'     => new external_value(PARAM_INT, 'User ID', VALUE_OPTIONAL),
            'courseid'   => new external_value(PARAM_INT, 'Course ID', VALUE_OPTIONAL),
            'issueid'    => new external_value(PARAM_INT, 'Issue ID', VALUE_OPTIONAL),
            'templateid' => new external_value(PARAM_INT, 'Certificate template ID', VALUE_OPTIONAL),
            'code'       => new external_value(PARAM_RAW, 'Verification code', VALUE_OPTIONAL),
            'timecreated'=> new external_value(PARAM_INT, 'Timestamp', VALUE_OPTIONAL),
            'message'    => new external_value(PARAM_RAW, 'Message', VALUE_OPTIONAL),
        ]);
    }
}
