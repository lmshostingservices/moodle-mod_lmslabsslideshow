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
 * mod_lmslabsslideshow - Save (create or update) an extra slide (video or poster).
 *
 * @package    mod_lmslabsslideshow
 * @copyright  2026 AI Grader
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_lmslabsslideshow\external;

defined('MOODLE_INTERNAL') || die();

global $CFG;
if (class_exists('\core_external\external_api')) {
    if (!class_exists('\mod_lmslabsslideshow\external\ses_external_api')) {
        class_alias('\core_external\external_api', '\mod_lmslabsslideshow\external\ses_external_api');
        class_alias(
            '\core_external\external_function_parameters',
            '\mod_lmslabsslideshow\external\ses_external_function_parameters'
        );
        class_alias('\core_external\external_single_structure', '\mod_lmslabsslideshow\external\ses_external_single_structure');
        class_alias('\core_external\external_value', '\mod_lmslabsslideshow\external\ses_external_value');
    }
} else {
    require_once($CFG->libdir . '/externallib.php');
    if (!class_exists('\mod_lmslabsslideshow\external\ses_external_api')) {
        class_alias('\external_api', '\mod_lmslabsslideshow\external\ses_external_api');
        class_alias('\external_function_parameters', '\mod_lmslabsslideshow\external\ses_external_function_parameters');
        class_alias('\external_single_structure', '\mod_lmslabsslideshow\external\ses_external_single_structure');
        class_alias('\external_value', '\mod_lmslabsslideshow\external\ses_external_value');
    }
}

/**
 * Web service: add or update a video or poster slide.
 */
class save_extra_slide extends ses_external_api {
    /**
     * Describes the parameters of execute().
     *
     * @return ses_external_function_parameters
     */
    public static function execute_parameters(): ses_external_function_parameters {
        return new ses_external_function_parameters([
            'cmid'          => new ses_external_value(PARAM_INT, 'Course module ID'),
            'id'            => new ses_external_value(PARAM_INT, 'Extra slide ID (0 = create new)', VALUE_DEFAULT, 0),
            'slidetype'     => new ses_external_value(PARAM_ALPHA, 'Slide type: video or poster', VALUE_DEFAULT, 'video'),
            'title'         => new ses_external_value(PARAM_TEXT, 'Optional title', VALUE_DEFAULT, ''),
            'videosource'   => new ses_external_value(PARAM_ALPHA, 'Source: youtube, url, or upload', VALUE_DEFAULT, 'youtube'),
            'videourl'      => new ses_external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW — lossless input, validated by the consuming code.
                'YouTube or direct video URL',
                VALUE_DEFAULT,
                ''
            ),
            'videominwatch' => new ses_external_value(PARAM_INT, '0=none, -1=full video, N=min seconds', VALUE_DEFAULT, 0),
            'position'      => new ses_external_value(PARAM_INT, 'Sortorder to insert at (-1=end)', VALUE_DEFAULT, -1),
            'imagebase64'   => new ses_external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW — lossless input, validated by the consuming code.
                'Base64-encoded poster image',
                VALUE_DEFAULT,
                ''
            ),
            'imagefilename' => new ses_external_value(PARAM_FILE, 'Poster image filename', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Adds or updates a video or poster slide.
     *
     * @param int $cmid Course module id
     * @param int $id Extra slide id, 0 for a new slide
     * @param string $slidetype Slide type (video or poster)
     * @param string $title Slide title
     * @param string $videosource Video source (youtube, url or upload)
     * @param string $videourl Video URL
     * @param int $videominwatch Minimum watch requirement
     * @param int $position Insert position for a new slide
     * @param string $imagebase64 Poster image as base64
     * @param string $imagefilename Poster image file name
     * @return array
     */
    public static function execute(
        int $cmid,
        int $id,
        string $slidetype,
        string $title,
        string $videosource,
        string $videourl,
        int $videominwatch,
        int $position,
        string $imagebase64,
        string $imagefilename
    ): array {
        global $DB, $USER, $CFG;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid'          => $cmid,
            'id'            => $id,
            'slidetype'     => $slidetype,
            'title'         => $title,
            'videosource'   => $videosource,
            'videourl'      => $videourl,
            'videominwatch' => $videominwatch,
            'position'      => $position,
            'imagebase64'   => $imagebase64,
            'imagefilename' => $imagefilename,
        ]);

        $cm = get_coursemodule_from_id('lmslabsslideshow', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/lmslabsslideshow:manage', $context);

        require_once(__DIR__ . '/../../lib.php');

        $lmslabsslideshowid = $cm->instance;
        $now = time();
        $slidetype = in_array($params['slidetype'], ['video', 'poster']) ? $params['slidetype'] : 'video';
        $videosource = in_array($params['videosource'], ['youtube', 'url', 'upload']) ? $params['videosource'] : 'youtube';
        $videourl = clean_param($params['videourl'], PARAM_URL);
        $videominwatch = (int)$params['videominwatch'];
        $title = trim($params['title']);
        $position = (int)$params['position'];

        // Determine sortorder.
        if ($params['id'] > 0) {
            // Editing: keep existing sortorder.
            $existing = $DB->get_record(
                'lmslabsslideshow_extra_slides',
                ['id' => $params['id'], 'lmslabsslideshowid' => $lmslabsslideshowid],
                '*',
                MUST_EXIST
            );
            $sortorder = (int)$existing->sortorder;
        } else {
            // New slide — insert at position.
            if ($position < 0) {
                // Append at end.
                $sortorder = lmslabsslideshow_get_next_sortorder($lmslabsslideshowid, $context->id);
            } else {
                // Shift all slides at sortorder >= position up by 1.
                lmslabsslideshow_shift_slides_up($lmslabsslideshowid, $context->id, $position);
                $sortorder = $position;
            }
        }

        // Handle poster image upload.
        $storedimagefilename = '';
        if ($slidetype === 'poster' && !empty($params['imagebase64']) && !empty($params['imagefilename'])) {
            $decoded = base64_decode($params['imagebase64'], true);
            if ($decoded !== false && strlen($decoded) <= 20 * 1024 * 1024) {
                $safename = clean_filename($params['imagefilename']);
                $fs = get_file_storage();
                // Store in slideposterimages filearea
                // Use a temp itemid = 0 first, then update after insert.
                $storedimagefilename = $safename;
            }
        }

        // Save or update DB record.
        if ($params['id'] > 0) {
            $record = $existing;
            $record->slidetype     = $slidetype;
            $record->title         = $title;
            $record->videosource   = $slidetype === 'video' ? $videosource : '';
            $record->videourl      = $slidetype === 'video' ? $videourl : '';
            $record->videominwatch = $slidetype === 'video' ? $videominwatch : 0;
            $record->timemodified  = $now;
            if (!empty($storedimagefilename)) {
                $record->imagefilename = $storedimagefilename;
            }
            $DB->update_record('lmslabsslideshow_extra_slides', $record);
            $newid = $record->id;
        } else {
            $record = new \stdClass();
            $record->lmslabsslideshowid   = $lmslabsslideshowid;
            $record->sortorder     = $sortorder;
            $record->slidetype     = $slidetype;
            $record->title         = $title;
            $record->videosource   = $slidetype === 'video' ? $videosource : '';
            $record->videourl      = $slidetype === 'video' ? $videourl : '';
            $record->videominwatch = $slidetype === 'video' ? $videominwatch : 0;
            $record->imagefilename = $storedimagefilename;
            $record->timecreated   = $now;
            $record->timemodified  = $now;
            $newid = $DB->insert_record('lmslabsslideshow_extra_slides', $record);
        }

        // Save poster image file (now that we have the ID as itemid).
        if ($slidetype === 'poster' && !empty($params['imagebase64']) && !empty($params['imagefilename'])) {
            $decoded = base64_decode($params['imagebase64'], true);
            if ($decoded !== false && strlen($decoded) <= 20 * 1024 * 1024) {
                $safename = clean_filename($params['imagefilename']);
                $fs = get_file_storage();
                $existingfile = $fs->get_file($context->id, 'mod_lmslabsslideshow', 'slideposterimages', $newid, '/', $safename);
                if ($existingfile) {
                    $existingfile->delete();
                }
                $filerecord = (object)[
                    'contextid' => $context->id,
                    'component' => 'mod_lmslabsslideshow',
                    'filearea'  => 'slideposterimages',
                    'itemid'    => $newid,
                    'filepath'  => '/',
                    'filename'  => $safename,
                    'userid'    => $USER->id,
                    'timecreated'  => $now,
                    'timemodified' => $now,
                ];
                try {
                    $fs->create_file_from_string((array)$filerecord, $decoded);
                    $DB->set_field('lmslabsslideshow_extra_slides', 'imagefilename', $safename, ['id' => $newid]);
                } catch (\Exception $e) {
                    // Image save failed — not fatal.
                    debugging('Extra slide image not saved: ' . $e->getMessage(), DEBUG_DEVELOPER);
                }
            }
        }

        return ['success' => true, 'id' => $newid, 'message' => ''];
    }

    /**
     * Describes the result of execute().
     *
     * @return ses_external_single_structure
     */
    public static function execute_returns(): ses_external_single_structure {
        return new ses_external_single_structure([
            'success' => new ses_external_value(PARAM_BOOL, 'Success'),
            'id'      => new ses_external_value(PARAM_INT, 'ID of the created/updated extra slide'),
            'message' => new ses_external_value(PARAM_TEXT, 'Error message if any', VALUE_DEFAULT, ''),
        ]);
    }
}
