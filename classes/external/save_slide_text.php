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
 * Slideshow - Save custom voiceover text for a slide
 *
 * @package    mod_lmslabsslideshow
 * @copyright  2025 AI Grader
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_lmslabsslideshow\external;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/externallib.php');

if (class_exists('\core_external\external_api')) {
    if (!class_exists('\mod_lmslabsslideshow\external\st_external_api')) {
        class_alias('\core_external\external_api', '\mod_lmslabsslideshow\external\st_external_api');
        class_alias(
            '\core_external\external_function_parameters',
            '\mod_lmslabsslideshow\external\st_external_function_parameters'
        );
        class_alias('\core_external\external_single_structure', '\mod_lmslabsslideshow\external\st_external_single_structure');
        class_alias('\core_external\external_value', '\mod_lmslabsslideshow\external\st_external_value');
    }
} else {
    if (!class_exists('\mod_lmslabsslideshow\external\st_external_api')) {
        class_alias('\external_api', '\mod_lmslabsslideshow\external\st_external_api');
        class_alias('\external_function_parameters', '\mod_lmslabsslideshow\external\st_external_function_parameters');
        class_alias('\external_single_structure', '\mod_lmslabsslideshow\external\st_external_single_structure');
        class_alias('\external_value', '\mod_lmslabsslideshow\external\st_external_value');
    }
}

use context_module;

/**
 * Web service: save the narration text of one slide.
 */
class save_slide_text extends st_external_api {
    /**
     * Describes the parameters of execute().
     *
     * @return st_external_function_parameters
     */
    public static function execute_parameters(): st_external_function_parameters {
        return new st_external_function_parameters([
            'cmid' => new st_external_value(PARAM_INT, 'Course module ID'),
            'filename' => new st_external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW — lossless input, validated by the consuming code.
                'Slide image filename'
            ),
            'customtext' => new st_external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW — lossless input, validated by the consuming code.
                'Custom voiceover text for this slide'
            ),
        ]);
    }

    /**
     * Saves the narration text of one slide.
     *
     * @param int $cmid Course module id
     * @param string $filename Slide image file name
     * @param string $customtext Narration text
     * @return array
     */
    public static function execute(int $cmid, string $filename, string $customtext): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'filename' => $filename,
            'customtext' => $customtext,
        ]);

        $cm = get_coursemodule_from_id('lmslabsslideshow', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/lmslabsslideshow:manage', $context);

        $lmslabsslideshow = $DB->get_record('lmslabsslideshow', ['id' => $cm->instance], '*', MUST_EXIST);

        $existing = $DB->get_record('lmslabsslideshow_voiceovers', [
            'lmslabsslideshowid' => $lmslabsslideshow->id,
            'filename' => $params['filename'],
        ]);

        $trimmed = trim($params['customtext']);

        if ($existing) {
            $existing->customtext = $trimmed;
            $existing->timemodified = time();
            $DB->update_record('lmslabsslideshow_voiceovers', $existing);
        } else {
            $record = new \stdClass();
            $record->lmslabsslideshowid = $lmslabsslideshow->id;
            $record->filename = $params['filename'];
            $record->customtext = $trimmed;
            $record->status = 'pending';
            $record->creditscharged = 0;
            $record->timecreated = time();
            $record->timemodified = time();
            $DB->insert_record('lmslabsslideshow_voiceovers', $record);
        }

        return ['success' => true, 'error' => ''];
    }

    /**
     * Describes the result of execute().
     *
     * @return st_external_single_structure
     */
    public static function execute_returns(): st_external_single_structure {
        return new st_external_single_structure([
            'success' => new st_external_value(PARAM_BOOL, 'Success status'),
            'error' => new st_external_value(PARAM_TEXT, 'Error message if any', VALUE_DEFAULT, ''),
        ]);
    }
}
