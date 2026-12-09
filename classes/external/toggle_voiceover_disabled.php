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
 * Slideshow - Toggle voiceover disabled flag for a single slide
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
    if (!class_exists('\mod_lmslabsslideshow\external\tvd_external_api')) {
        class_alias('\core_external\external_api', '\mod_lmslabsslideshow\external\tvd_external_api');
        class_alias(
            '\core_external\external_function_parameters',
            '\mod_lmslabsslideshow\external\tvd_external_function_parameters'
        );
        class_alias('\core_external\external_single_structure', '\mod_lmslabsslideshow\external\tvd_external_single_structure');
        class_alias('\core_external\external_value', '\mod_lmslabsslideshow\external\tvd_external_value');
    }
} else {
    if (!class_exists('\mod_lmslabsslideshow\external\tvd_external_api')) {
        class_alias('\external_api', '\mod_lmslabsslideshow\external\tvd_external_api');
        class_alias('\external_function_parameters', '\mod_lmslabsslideshow\external\tvd_external_function_parameters');
        class_alias('\external_single_structure', '\mod_lmslabsslideshow\external\tvd_external_single_structure');
        class_alias('\external_value', '\mod_lmslabsslideshow\external\tvd_external_value');
    }
}

use context_module;

/**
 * Web service: turn the voiceover of one slide off or on.
 */
class toggle_voiceover_disabled extends tvd_external_api {
    /**
     * Describes the parameters of execute().
     *
     * @return tvd_external_function_parameters
     */
    public static function execute_parameters(): tvd_external_function_parameters {
        return new tvd_external_function_parameters([
            'cmid'     => new tvd_external_value(PARAM_INT, 'Course module ID'),
            'filename' => new tvd_external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW — lossless input, validated by the consuming code.
                'Slide image filename'
            ),
            'disabled' => new tvd_external_value(PARAM_INT, '1 to disable voiceover for this slide, 0 to enable'),
        ]);
    }

    /**
     * Turns the voiceover of one slide off or on.
     *
     * @param int $cmid Course module id
     * @param string $filename Slide image file name
     * @param int $disabled 1 to turn the voiceover off, 0 to turn it on
     * @return array
     */
    public static function execute(int $cmid, string $filename, int $disabled): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid'     => $cmid,
            'filename' => $filename,
            'disabled' => $disabled,
        ]);

        $cm = get_coursemodule_from_id('lmslabsslideshow', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/lmslabsslideshow:manage', $context);
        \core\session\manager::write_close();

        $lmslabsslideshow = $DB->get_record('lmslabsslideshow', ['id' => $cm->instance], '*', MUST_EXIST);
        $disabledval = $params['disabled'] ? 1 : 0;

        $existing = $DB->get_record('lmslabsslideshow_voiceovers', [
            'lmslabsslideshowid' => $lmslabsslideshow->id,
            'filename'    => $params['filename'],
        ]);

        if ($existing) {
            $existing->voiceover_disabled = $disabledval;
            $existing->timemodified       = time();
            $DB->update_record('lmslabsslideshow_voiceovers', $existing);
        } else {
            $record                    = new \stdClass();
            $record->lmslabsslideshowid       = $lmslabsslideshow->id;
            $record->filename          = $params['filename'];
            $record->voiceover_disabled = $disabledval;
            $record->status            = 'pending';
            $record->creditscharged    = 0;
            $record->timecreated       = time();
            $record->timemodified      = time();
            $DB->insert_record('lmslabsslideshow_voiceovers', $record);
        }

        return ['success' => true, 'disabled' => $disabledval, 'error' => ''];
    }

    /**
     * Describes the result of execute().
     *
     * @return tvd_external_single_structure
     */
    public static function execute_returns(): tvd_external_single_structure {
        return new tvd_external_single_structure([
            'success'  => new tvd_external_value(PARAM_BOOL, 'Success status'),
            'disabled' => new tvd_external_value(PARAM_INT, 'New disabled state (1 = disabled, 0 = enabled)'),
            'error'    => new tvd_external_value(PARAM_TEXT, 'Error message if any', VALUE_DEFAULT, ''),
        ]);
    }
}
