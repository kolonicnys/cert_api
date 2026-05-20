<?php
namespace local_cert_api\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;

class get_coursecert_pdf extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters([
            'userid'   => new external_value(PARAM_INT, 'User ID'),
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
        ]);
    }

    
    public static function execute($userid, $courseid) {
        global $DB, $CFG;

        $params = self::validate_parameters(self::execute_parameters(), compact('userid','courseid'));
        $userid   = (int)$params['userid'];
        $courseid = (int)$params['courseid'];

        // 1) Najdi template
        $templsql = "SELECT cc.template
                    FROM {coursecertificate} cc
                    WHERE cc.course = :courseid
                        AND cc.template IS NOT NULL";
        $templids = $DB->get_fieldset_sql($templsql, ['courseid' => $courseid]);

        if (empty($templids)) {
            return ['status'=>'notfound','message'=>'No template'];
        }

        list($insql, $inparams) = $DB->get_in_or_equal($templids, SQL_PARAMS_NAMED);

        // 2) Najdi issue
        $sql = "SELECT i.id AS issueid, i.code, i.templateid, i.timecreated
                FROM {tool_certificate_issues} i
                WHERE i.userid = :userid
                AND i.templateid $insql
            ORDER BY i.timecreated DESC";

        $params = array_merge(['userid'=>$userid], $inparams);
        $issues = $DB->get_records_sql($sql, $params, 0, 1);
        $issue  = $issues ? reset($issues) : null;

        if (!$issue) {
            return ['status'=>'notfound','message'=>'No issue'];
        }

        // 3) Získej contextid šablony
        $template = $DB->get_record('tool_certificate_templates',
            ['id'=>$issue->templateid],
            'id, contextid',
            MUST_EXIST
        );

        $contextids_to_check = [
            (int)$template->contextid, // nejprve šablona
            1                          // pak úplně jistě SYSTEM context    //tady by stačilo brát jenom jedničku, protože zatím máme certifikáty v system context
        ];

        $fs = get_file_storage();

        // 4) Projdi oba contexty
        foreach ($contextids_to_check as $ctx) {

            $files = $fs->get_area_files(
                $ctx,
                'tool_certificate',
                'issues',
                $issue->issueid,
                'filename',
                false
            );

            if (!empty($files)) {
                $file = reset($files);
                $content = $file->get_content();

                if (strncmp($content, "%PDF", 4) === 0) {
                    return [
                        'status'     => 'ok',
                        'userid'     => $userid,
                        'courseid'   => $courseid,
                        'issueid'    => $issue->issueid,
                        'templateid' => $issue->templateid,
                        'contextid'  => $ctx,
                        'filename'   => $file->get_filename(),
                        'pdf_base64' => base64_encode($content)
                    ];
                }
            }
        }

        return [
            'status'   => 'error',
            'issueid'  => $issue->issueid,
            'template' => $issue->templateid,
            'context1' => $contextids_to_check[0],
            'context2' => $contextids_to_check[1],
            'message'  => 'PDF not found in file pool (checked template + system context).'
        ];
    }


    public static function execute_returns() {
        return new external_single_structure([
            'status'     => new external_value(PARAM_RAW, 'ok|notfound|error'),
            'userid'     => new external_value(PARAM_INT, 'User ID', VALUE_OPTIONAL),
            'courseid'   => new external_value(PARAM_INT, 'Course ID', VALUE_OPTIONAL),
            'issueid'    => new external_value(PARAM_INT, 'Issue ID', VALUE_OPTIONAL),
            'templateid' => new external_value(PARAM_INT, 'Template ID', VALUE_OPTIONAL),
            'code'       => new external_value(PARAM_RAW, 'Certificate code', VALUE_OPTIONAL),
            'filename'   => new external_value(PARAM_RAW, 'PDF filename', VALUE_OPTIONAL),
            'pdf_base64' => new external_value(PARAM_RAW, 'PDF (base64)', VALUE_OPTIONAL),
            'message'    => new external_value(PARAM_RAW, 'Error message', VALUE_OPTIONAL),
            'contextid'  => new external_value(PARAM_INT, 'Context used', VALUE_OPTIONAL),
        ]);
    }
}
