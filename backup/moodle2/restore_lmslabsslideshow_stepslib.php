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
 * Defines the structure of the lmslabsslideshow activity restore steps.
 *
 * @package     mod_lmslabsslideshow
 * @copyright   2025 National Corporate Training Pty Ltd (https://nct.net.au/) <believe@nct.net.au>
 * @author      LMSACE Dev Team <lmsace.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores the structure of a lmslabsslideshow activity.
 */
class restore_lmslabsslideshow_activity_structure_step extends restore_activity_structure_step {
    /**
     * Defines the restore paths.
     *
     * @return array
     */
    protected function define_structure() {
        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('lmslabsslideshow', '/activity/lmslabsslideshow');
        $paths[] = new restore_path_element('lmslabsslideshow_voiceover', '/activity/lmslabsslideshow/voiceovers/voiceover');
        $paths[] = new restore_path_element('lmslabsslideshow_extra_slide', '/activity/lmslabsslideshow/extra_slides/extra_slide');

        if ($userinfo) {
            $paths[] = new restore_path_element(
                'lmslabsslideshow_completion',
                '/activity/lmslabsslideshow/lmslabsslideshowviews/lmslabsslideshow_completion'
            );
        }

        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restores the lmslabsslideshow record.
     *
     * @param array|stdClass $data Backup data
     * @return void
     */
    public function process_lmslabsslideshow($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;

        $data->course = $this->get_courseid();

        $newitemid = $DB->insert_record('lmslabsslideshow', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Restores a voiceover record.
     *
     * @param array|stdClass $data Backup data
     * @return void
     */
    protected function process_lmslabsslideshow_voiceover($data) {
        global $DB;

        $data = (object)$data;
        $data->lmslabsslideshowid = $this->get_new_parentid('lmslabsslideshow');
        $data->timecreated = $data->timecreated ?? time();
        $data->timemodified = $data->timemodified ?? time();

        $DB->insert_record('lmslabsslideshow_voiceovers', $data);
    }

    /**
     * Restores a video or poster slide record.
     *
     * @param array|stdClass $data Backup data
     * @return void
     */
    protected function process_lmslabsslideshow_extra_slide($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->lmslabsslideshowid = $this->get_new_parentid('lmslabsslideshow');
        $data->timecreated = $data->timecreated ?? time();
        $data->timemodified = $data->timemodified ?? time();

        $newitemid = $DB->insert_record('lmslabsslideshow_extra_slides', $data);
        // Pass true so Moodle maps the old itemid -> new itemid for file restore
        // (slideposterimages and slidevideofiles use extra_slide.id as itemid).
        $this->set_mapping('lmslabsslideshow_extra_slide', $oldid, $newitemid, true);
    }

    /**
     * Restores a slide view progress record.
     *
     * @param array|stdClass $data Backup data
     * @return void
     */
    protected function process_lmslabsslideshow_completion($data) {
        global $DB;

        $data = (object)$data;
        $data->instanceid = $this->get_new_parentid('lmslabsslideshow');
        $data->userid = $this->get_mappingid('user', $data->userid);

        if ($data->userid) {
            $DB->insert_record('lmslabsslideshow_completion', $data);
        }
    }

    /**
     * Restores the activity files.
     *
     * @return void
     */
    protected function after_execute() {
        $this->add_related_files('mod_lmslabsslideshow', 'intro', null);
        $this->add_related_files('mod_lmslabsslideshow', 'slideimages', 'lmslabsslideshow');
        $this->add_related_files('mod_lmslabsslideshow', 'slidevoiceovers', 'lmslabsslideshow');
        // Restore poster images and uploaded video files; itemid maps via lmslabsslideshow_extra_slide mapping.
        $this->add_related_files('mod_lmslabsslideshow', 'slideposterimages', 'lmslabsslideshow_extra_slide');
        $this->add_related_files('mod_lmslabsslideshow', 'slidevideofiles', 'lmslabsslideshow_extra_slide');
    }
}
