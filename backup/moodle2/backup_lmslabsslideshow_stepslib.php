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
 * Defines the structure of the lmslabsslideshow activity backup steps.
 *
 * @package     mod_lmslabsslideshow
 * @copyright   2025 National Corporate Training Pty Ltd (https://nct.net.au/) <believe@nct.net.au>
 * @author      LMSACE Dev Team <lmsace.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Defines the backup structure of a lmslabsslideshow activity.
 */
class backup_lmslabsslideshow_activity_structure_step extends backup_activity_structure_step {
    /**
     * Defines the backup structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {

        $userinfo = $this->get_setting_value('userinfo');

        $lmslabsslideshow = new backup_nested_element('lmslabsslideshow', ['id'], [
            'name', 'intro', 'introformat', 'containerheight', 'slideratio',
            'completionallslides',
            'enablevoiceover', 'voicelanguage', 'voicegender', 'voicestyle',
            'requirevoiceover', 'voiceoverstatus',
            'timemodified',
        ]);

        $voiceovers = new backup_nested_element('voiceovers');
        $voiceover = new backup_nested_element('voiceover', ['id'], [
            'lmslabsslideshowid', 'filename', 'contenthash', 'ocrtext', 'customtext',
            'voicelanguage', 'voicegender', 'voicestyle',
            'duration', 'audiohash', 'status', 'errortext', 'creditscharged',
            'timecreated', 'timemodified',
        ]);

        $lmslabsslideshow->add_child($voiceovers);
        $voiceovers->add_child($voiceover);

        // Extra slides: video slides (YouTube / direct URL / uploaded file) and poster image slides.
        $extraslides = new backup_nested_element('extra_slides');
        $extraslide = new backup_nested_element('extra_slide', ['id'], [
            'lmslabsslideshowid', 'sortorder', 'slidetype', 'title',
            'videosource', 'videourl', 'videominwatch',
            'imagefilename', 'timecreated', 'timemodified',
        ]);

        $lmslabsslideshow->add_child($extraslides);
        $extraslides->add_child($extraslide);

        $lmslabsslideshowviews = new backup_nested_element('lmslabsslideshowviews');
        $lmslabsslideshowviewscompletion = new backup_nested_element('lmslabsslideshow_completion', ['id'], [
            'instanceid', 'userid', 'slidecount', 'viewed', 'completion',
            'timecreated', 'timemodified',
        ]);

        $lmslabsslideshow->add_child($lmslabsslideshowviews);
        $lmslabsslideshowviews->add_child($lmslabsslideshowviewscompletion);

        $lmslabsslideshow->set_source_table('lmslabsslideshow', ['id' => backup::VAR_ACTIVITYID]);

        $voiceover->set_source_table('lmslabsslideshow_voiceovers', ['lmslabsslideshowid' => backup::VAR_PARENTID]);

        $extraslide->set_source_table('lmslabsslideshow_extra_slides', ['lmslabsslideshowid' => backup::VAR_PARENTID]);

        if ($userinfo) {
            $sql = 'SELECT co.* FROM {lmslabsslideshow} cc
            JOIN {lmslabsslideshow_completion} co ON co.instanceid=cc.id
            WHERE cc.id=:id';

            $lmslabsslideshowviewscompletion->set_source_sql($sql, ['id' => backup::VAR_PARENTID]);
            $lmslabsslideshowviewscompletion->annotate_ids('user', 'userid');
        }

        $lmslabsslideshow->annotate_files('mod_lmslabsslideshow', 'intro', null);
        $lmslabsslideshow->annotate_files('mod_lmslabsslideshow', 'slideimages', null);
        $lmslabsslideshow->annotate_files('mod_lmslabsslideshow', 'slidevoiceovers', null);
        // Poster images and uploaded video files are stored per extra_slide row (itemid = extra_slide.id).
        $extraslide->annotate_files('mod_lmslabsslideshow', 'slideposterimages', 'id');
        $extraslide->annotate_files('mod_lmslabsslideshow', 'slidevideofiles', 'id');

        return $this->prepare_activity_structure($lmslabsslideshow);
    }
}
