<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Slideshow - Generate voiceovers for all slides in a lmslabsslideshow
 * Bulk endpoint to avoid N individual HTTP calls from the browser.
 *
 * @package    mod_lmslabsslideshow
 * @copyright  2025 AI Grader
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_lmslabsslideshow\external;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/externallib.php');
require_once($CFG->libdir . '/filelib.php');

if (class_exists('\core_external\external_api')) {
    if (!class_exists('\mod_lmslabsslideshow\external\vo_external_api')) {
        class_alias('\core_external\external_api', '\mod_lmslabsslideshow\external\vo_external_api');
        class_alias(
            '\core_external\external_function_parameters',
            '\mod_lmslabsslideshow\external\vo_external_function_parameters'
        );
        class_alias('\core_external\external_single_structure', '\mod_lmslabsslideshow\external\vo_external_single_structure');
        class_alias('\core_external\external_value', '\mod_lmslabsslideshow\external\vo_external_value');
    }
} else {
    if (!class_exists('\mod_lmslabsslideshow\external\vo_external_api')) {
        class_alias('\external_api', '\mod_lmslabsslideshow\external\vo_external_api');
        class_alias('\external_function_parameters', '\mod_lmslabsslideshow\external\vo_external_function_parameters');
        class_alias('\external_single_structure', '\mod_lmslabsslideshow\external\vo_external_single_structure');
        class_alias('\external_value', '\mod_lmslabsslideshow\external\vo_external_value');
    }
}

if (!class_exists('\core_external\external_multiple_structure')) {
    if (class_exists('\external_multiple_structure')) {
        class_alias('\external_multiple_structure', '\mod_lmslabsslideshow\external\vo_external_multiple_structure');
    }
} else {
    class_alias('\core_external\external_multiple_structure', '\mod_lmslabsslideshow\external\vo_external_multiple_structure');
}

use context_module;

/**
 * Web service: generate voiceovers for every slide.
 */
class generate_all_voiceovers extends vo_external_api {
    /**
     * Describes the parameters of execute().
     *
     * @return vo_external_function_parameters
     */
    public static function execute_parameters(): vo_external_function_parameters {
        return new vo_external_function_parameters([
            'cmid' => new vo_external_value(PARAM_INT, 'Course module ID'),
        ]);
    }

    /**
     * Generates voiceovers for every slide.
     *
     * @param int $cmid Course module id
     * @return array
     */
    public static function execute(int $cmid): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), ['cmid' => $cmid]);

        $cm = get_coursemodule_from_id('lmslabsslideshow', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/lmslabsslideshow:manage', $context);

        $lmslabsslideshow = $DB->get_record('lmslabsslideshow', ['id' => $cm->instance], '*', MUST_EXIST);

        if (empty($lmslabsslideshow->enablevoiceover)) {
            return [
                'success' => false,
                'generated' => 0,
                'skipped' => 0,
                'errors' => 0,
                'totalcredits' => 0,
                'error' => get_string('error_voiceovernotenabled', 'lmslabsslideshow'),
            ];
        }

        $fs = get_file_storage();
        $files = $fs->get_area_files(
            $context->id,
            'mod_lmslabsslideshow',
            'slideimages',
            $lmslabsslideshow->id,
            'sortorder, id',
            false
        );

        $generated = 0;
        $skipped = 0;
        $errors = 0;
        $totalcredits = 0;

        $DB->set_field('lmslabsslideshow', 'voiceoverstatus', 'generating', ['id' => $lmslabsslideshow->id]);

        $voiceovers = $DB->get_records(
            'lmslabsslideshow_voiceovers',
            ['lmslabsslideshowid' => $lmslabsslideshow->id],
            '',
            'filename, customtext, voiceover_disabled',
        );
        $vomap = [];
        $vodisabledmap = [];
        foreach ($voiceovers as $vo) {
            $vomap[$vo->filename] = $vo->customtext ?? '';
            $vodisabledmap[$vo->filename] = !empty($vo->voiceover_disabled);
        }

        foreach ($files as $file) {
            $fname = $file->get_filename();
            if (!empty($vodisabledmap[$fname])) {
                $skipped++;
                continue;
            }
            $customtext = isset($vomap[$fname]) ? trim($vomap[$fname]) : '';
            $result = generate_voiceover::execute($params['cmid'], $fname, $customtext);

            if ($result['success'] && !empty($result['audioContent'])) {
                $generated++;
                $totalcredits += \mod_lmslabsslideshow\byok::uses_voice() ? 0 : generate_voiceover::CREDITS_PER_VOICEOVER;
            } else if ($result['success'] && empty($result['audioContent'])) {
                $skipped++;
            } else {
                $errors++;
            }
        }

        $status = ($errors > 0) ? 'error' : 'ready';
        $DB->set_field('lmslabsslideshow', 'voiceoverstatus', $status, ['id' => $lmslabsslideshow->id]);

        return [
            'success' => true,
            'generated' => $generated,
            'skipped' => $skipped,
            'errors' => $errors,
            'totalcredits' => $totalcredits,
            'error' => '',
        ];
    }

    /**
     * Describes the result of execute().
     *
     * @return vo_external_single_structure
     */
    public static function execute_returns(): vo_external_single_structure {
        return new vo_external_single_structure([
            'success' => new vo_external_value(PARAM_BOOL, 'Success status'),
            'generated' => new vo_external_value(PARAM_INT, 'Number of voiceovers generated'),
            'skipped' => new vo_external_value(PARAM_INT, 'Number of slides skipped (no text)'),
            'errors' => new vo_external_value(PARAM_INT, 'Number of errors'),
            'totalcredits' => new vo_external_value(PARAM_INT, 'Total credits consumed'),
            'error' => new vo_external_value(PARAM_TEXT, 'Error message if any', VALUE_DEFAULT, ''),
        ]);
    }
}
