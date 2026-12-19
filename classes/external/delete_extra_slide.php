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
 * mod_lmslabsslideshow - Delete an extra slide (video or poster).
 *
 * @package    mod_lmslabsslideshow
 * @copyright  2026 AI Grader
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_lmslabsslideshow\external;

defined('MOODLE_INTERNAL') || die();

global $CFG;
if (class_exists('\core_external\external_api')) {
    if (!class_exists('\mod_lmslabsslideshow\external\des_external_api')) {
        class_alias('\core_external\external_api', '\mod_lmslabsslideshow\external\des_external_api');
        class_alias(
            '\core_external\external_function_parameters',
            '\mod_lmslabsslideshow\external\des_external_function_parameters'
        );
        class_alias('\core_external\external_single_structure', '\mod_lmslabsslideshow\external\des_external_single_structure');
        class_alias('\core_external\external_value', '\mod_lmslabsslideshow\external\des_external_value');
    }
} else {
    require_once($CFG->libdir . '/externallib.php');
    if (!class_exists('\mod_lmslabsslideshow\external\des_external_api')) {
        class_alias('\external_api', '\mod_lmslabsslideshow\external\des_external_api');
        class_alias('\external_function_parameters', '\mod_lmslabsslideshow\external\des_external_function_parameters');
        class_alias('\external_single_structure', '\mod_lmslabsslideshow\external\des_external_single_structure');
        class_alias('\external_value', '\mod_lmslabsslideshow\external\des_external_value');
    }
}

/**
 * Web service: delete a video or poster slide.
 */
class delete_extra_slide extends des_external_api {
    /**
     * Describes the parameters of execute().
     *
     * @return des_external_function_parameters
     */
    public static function execute_parameters(): des_external_function_parameters {
        return new des_external_function_parameters([
            'cmid' => new des_external_value(PARAM_INT, 'Course module ID'),
            'id'   => new des_external_value(PARAM_INT, 'Extra slide ID to delete'),
        ]);
    }

    /**
     * Deletes a video or poster slide.
     *
     * @param int $cmid Course module id
     * @param int $id Extra slide id
     * @return array
     */
    public static function execute(int $cmid, int $id): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'id'   => $id,
        ]);

        $cm = get_coursemodule_from_id('lmslabsslideshow', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/lmslabsslideshow:manage', $context);

        $record = $DB->get_record(
            'lmslabsslideshow_extra_slides',
            ['id' => $params['id'], 'lmslabsslideshowid' => $cm->instance]
        );
        if (!$record) {
            return ['success' => false, 'message' => get_string('error_slidenotfound', 'lmslabsslideshow')];
        }

        // Delete associated files.
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_lmslabsslideshow', 'slideposterimages', $record->id);
        $fs->delete_area_files($context->id, 'mod_lmslabsslideshow', 'slidevideofiles', $record->id);

        // Delete DB record.
        $DB->delete_records('lmslabsslideshow_extra_slides', ['id' => $record->id]);

        return ['success' => true, 'message' => ''];
    }

    /**
     * Describes the result of execute().
     *
     * @return des_external_single_structure
     */
    public static function execute_returns(): des_external_single_structure {
        return new des_external_single_structure([
            'success' => new des_external_value(PARAM_BOOL, 'Success'),
            'message' => new des_external_value(PARAM_TEXT, 'Error message if any', VALUE_DEFAULT, ''),
        ]);
    }
}
