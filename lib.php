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
 * Library of functions for the lmslabsslideshow module.
 *
 * @package     mod_lmslabsslideshow
 * @copyright   2025 National Corporate Training Pty Ltd (https://nct.net.au/) <believe@nct.net.au>
 * @author      LMSACE Dev Team <lmsace.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Get ordered image slides for a lmslabsslideshow — by stored_file::sortorder, id.
 *
 * @param int $lmslabsslideshowid
 * @param int $contextid
 * @return stored_file[]
 */
function lmslabsslideshow_get_ordered_slides($lmslabsslideshowid, $contextid) {
    $fs = get_file_storage();
    $files = $fs->get_area_files($contextid, 'mod_lmslabsslideshow', 'slideimages', $lmslabsslideshowid, 'sortorder, id', false);
    return $files ?: [];
}

/**
 * Apply an ordered list of identifiers to the lmslabsslideshow filearea and extra slides table.
 *
 * Accepts a mixed array containing:
 *   - pathnamehash or filename strings for image files
 *   - "extra_NNN" strings for extra slides (video/poster)
 *
 * Each item's position in the array becomes its new sortorder.
 * Unmentioned image files are appended preserving current order.
 *
 * @param int   $contextid   Module context id
 * @param int   $lmslabsslideshowid Slideshow instance id (filearea itemid)
 * @param array $ids         Ordered list of keys
 */
function lmslabsslideshow_apply_order_ids(int $contextid, int $lmslabsslideshowid, array $ids): void {
    global $DB;
    $fs = get_file_storage();

    // Separate extra_NNN keys from file keys, preserving full-array positions.
    $extraupdates  = []; // ExtraId => position_in_full_array.
    $fileidsbypos  = []; // Position_in_full_array => key (hash or filename).
    foreach ($ids as $pos => $id) {
        if (!is_string($id) || $id === '') {
            continue;
        }
        if (strpos($id, 'extra_') === 0) {
            $extraid = (int)substr($id, 6);
            if ($extraid > 0) {
                $extraupdates[$extraid] = $pos;
            }
        } else {
            $fileidsbypos[$pos] = $id;
        }
    }

    // Update extra slide sortorders.
    if (!empty($extraupdates)) {
        foreach ($extraupdates as $extraid => $sortorder) {
            $DB->set_field(
                'lmslabsslideshow_extra_slides',
                'sortorder',
                $sortorder,
                ['id' => $extraid, 'lmslabsslideshowid' => $lmslabsslideshowid]
            );
        }
    }

    // Get all image files.
    $files = $fs->get_area_files($contextid, 'mod_lmslabsslideshow', 'slideimages', $lmslabsslideshowid, 'sortorder, id', false);
    if (empty($files)) {
        return;
    }

    $byhash = [];
    $byname = [];
    foreach ($files as $f) {
        $byhash[$f->get_pathnamehash()] = $f;
        $byname[$f->get_filename()][]   = $f;
    }

    $seen          = [];
    $positionedfiles = []; // Full-array position => stored_file.
    foreach ($fileidsbypos as $pos => $id) {
        if (isset($byhash[$id])) {
            $sf = $byhash[$id];
            $h  = $sf->get_pathnamehash();
            if (!isset($seen[$h])) {
                $positionedfiles[$pos] = $sf;
                $seen[$h] = true;
            }
        } else if (isset($byname[$id]) && !empty($byname[$id])) {
            foreach ($byname[$id] as $sf) {
                $h = $sf->get_pathnamehash();
                if (!isset($seen[$h])) {
                    $positionedfiles[$pos] = $sf;
                    $seen[$h] = true;
                    break;
                }
            }
        }
    }

    // Append unmentioned files at the end.
    $nextpos = count($ids);
    foreach ($files as $f) {
        $h = $f->get_pathnamehash();
        if (!isset($seen[$h])) {
            $positionedfiles[$nextpos++] = $f;
            $seen[$h] = true;
        }
    }

    // Apply sortorders using full-array positions.
    $transaction = $DB->start_delegated_transaction();
    foreach ($positionedfiles as $pos => $sf) {
        if ((int)$sf->get_sortorder() !== $pos) {
            $sf->set_sortorder($pos);
        }
    }
    $transaction->allow_commit();
}

/**
 * Return the next available sortorder for a new slide (max + 1 across all slide types).
 *
 * @param int $lmslabsslideshowid
 * @param int $contextid
 * @return int
 */
function lmslabsslideshow_get_next_sortorder(int $lmslabsslideshowid, int $contextid): int {
    global $DB;
    $fs = get_file_storage();

    $maxfile = -1;
    $files = $fs->get_area_files($contextid, 'mod_lmslabsslideshow', 'slideimages', $lmslabsslideshowid, 'sortorder DESC', false);
    if (!empty($files)) {
        $first   = reset($files);
        $maxfile = (int)$first->get_sortorder();
    }

    $maxextra = (int)$DB->get_field_sql(
        'SELECT COALESCE(MAX(sortorder), -1) FROM {lmslabsslideshow_extra_slides} WHERE lmslabsslideshowid = :sid',
        ['sid' => $lmslabsslideshowid]
    );

    return max($maxfile, $maxextra) + 1;
}

/**
 * Shift all slides (image files + extra slides) at sortorder >= $atposition up by 1.
 * Call before inserting a new slide at $atposition.
 *
 * @param int $lmslabsslideshowid
 * @param int $contextid
 * @param int $atposition   Slides at this sortorder and above get incremented
 */
function lmslabsslideshow_shift_slides_up(int $lmslabsslideshowid, int $contextid, int $atposition): void {
    global $DB;
    $fs = get_file_storage();

    // Shift image files.
    $files = $fs->get_area_files(
        $contextid,
        'mod_lmslabsslideshow',
        'slideimages',
        $lmslabsslideshowid,
        'sortorder DESC, id',
        false
    );
    if (!empty($files)) {
        $tx = $DB->start_delegated_transaction();
        foreach ($files as $f) {
            if ((int)$f->get_sortorder() >= $atposition) {
                $f->set_sortorder((int)$f->get_sortorder() + 1);
            }
        }
        $tx->allow_commit();
    }

    // Shift extra slides.
    $DB->execute(
        'UPDATE {lmslabsslideshow_extra_slides} SET sortorder = sortorder + 1
          WHERE lmslabsslideshowid = :sid AND sortorder >= :pos',
        ['sid' => $lmslabsslideshowid, 'pos' => $atposition]
    );
}

/**
 * Convert a YouTube watch/short URL to an embeddable URL with JS API enabled.
 * Returns '' if the URL cannot be parsed.
 *
 * @param string $url
 * @return string
 */
function lmslabsslideshow_youtube_embed_url(string $url): string {
    $id = '';
    if (preg_match('/[?&]v=([a-zA-Z0-9_-]{11})/', $url, $m)) {
        $id = $m[1];
    } else if (preg_match('/youtu\.be\/([a-zA-Z0-9_-]{11})/', $url, $m)) {
        $id = $m[1];
    } else if (preg_match('/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/', $url, $m)) {
        $id = $m[1];
    } else if (preg_match('/youtube\.com\/shorts\/([a-zA-Z0-9_-]{11})/', $url, $m)) {
        $id = $m[1];
    }
    if (empty($id)) {
        return '';
    }
    return 'https://www.youtube.com/embed/' . $id . '?enablejsapi=1&rel=0';
}

/**
 * Return a MIME type for a video filename based on extension.
 *
 * @param string $filename
 * @return string
 */
function lmslabsslideshow_video_mime_type(string $filename): string {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $types = [
        'mp4'  => 'video/mp4',
        'webm' => 'video/webm',
        'ogg'  => 'video/ogg',
        'ogv'  => 'video/ogg',
        'mov'  => 'video/quicktime',
    ];
    return $types[$ext] ?? 'video/mp4';
}


/**
 * Adds a new lmslabsslideshow instance.
 *
 * @param stdClass $lmslabsslideshow Form data
 * @param mod_lmslabsslideshow_mod_form|null $mform The form
 * @return int The new instance id
 */
function lmslabsslideshow_add_instance(stdClass $lmslabsslideshow, $mform) {
    global $DB;

    $lmslabsslideshow->timemodified = time();

    $lmslabsslideshow->id = $DB->insert_record('lmslabsslideshow', $lmslabsslideshow);

    $context = \context_module::instance($lmslabsslideshow->coursemodule);

    // Slide images arrive as a draft area from the edit form. Activities created another way
    // (web services, generators, course copy tools) have none, so leave the file area as it is.
    if (!empty($lmslabsslideshow->slideimages)) {
        file_save_draft_area_files(
            $lmslabsslideshow->slideimages,
            $context->id,
            'mod_lmslabsslideshow',
            'slideimages',
            $lmslabsslideshow->id,
            ['subdirs' => 0, 'maxfiles' => -1, 'preservetimestamps' => true]
        );
    }

    $ids = [];
    if (!empty($lmslabsslideshow->orderjson)) {
        $raw = json_decode($lmslabsslideshow->orderjson, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($raw)) {
            foreach ($raw as $entry) {
                if (is_array($entry) && !empty($entry['filename'])) {
                    $ids[] = (string)$entry['filename'];
                } else if (is_string($entry)) {
                    $ids[] = $entry;
                }
            }
        }
    }

    if (empty($ids) && !empty($lmslabsslideshow->slideseq) && is_array($lmslabsslideshow->slideseq)) {
        asort($lmslabsslideshow->slideseq, SORT_NUMERIC);
        $ids = array_keys($lmslabsslideshow->slideseq);
    }

    if (!empty($ids)) {
        lmslabsslideshow_apply_order_ids($context->id, $lmslabsslideshow->id, $ids);
    }

    return $lmslabsslideshow->id;
}


/**
 * Updates an existing lmslabsslideshow instance.
 *
 * @param stdClass $lmslabsslideshow Form data
 * @param mod_lmslabsslideshow_mod_form|null $mform The form
 * @return bool True on success
 */
function lmslabsslideshow_update_instance(stdClass $lmslabsslideshow, $mform) {
    global $DB;
    $lmslabsslideshow->timemodified = time();
    $lmslabsslideshow->id = (int)$lmslabsslideshow->instance;

    $context = \context_module::instance($lmslabsslideshow->coursemodule);
    $fs = get_file_storage();

    $beforefiles = $fs->get_area_files(
        $context->id,
        'mod_lmslabsslideshow',
        'slideimages',
        $lmslabsslideshow->id,
        'sortorder, id',
        false
    );
    $ajaxorder = array_map(static fn($f) => $f->get_filename(), $beforefiles);

    // Slide images arrive as a draft area from the edit form. Activities created another way
    // (web services, generators, course copy tools) have none, so leave the file area as it is.
    if (!empty($lmslabsslideshow->slideimages)) {
        file_save_draft_area_files(
            $lmslabsslideshow->slideimages,
            $context->id,
            'mod_lmslabsslideshow',
            'slideimages',
            $lmslabsslideshow->id,
            ['subdirs' => 0, 'maxfiles' => -1, 'preservetimestamps' => true]
        );
    }

    $seq = [];
    if (!empty($lmslabsslideshow->orderjson)) {
        $decoded = json_decode($lmslabsslideshow->orderjson, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            foreach ($decoded as $k) {
                if (is_string($k) && $k !== '') {
                    $seq[] = $k;
                }
            }
        }
    }
    if (empty($seq) && !empty($ajaxorder)) {
        $seq = $ajaxorder;
    }

    if (!empty($seq)) {
        lmslabsslideshow_apply_order_ids($context->id, $lmslabsslideshow->id, $seq);
    }

    $DB->update_record('lmslabsslideshow', $lmslabsslideshow);
    return true;
}


/**
 * Deletes a lmslabsslideshow instance with its files and records.
 *
 * @param int $id Slideshow instance id
 * @return bool True on success
 */
function lmslabsslideshow_delete_instance($id) {
    global $DB;
    if (!$lmslabsslideshow = $DB->get_record('lmslabsslideshow', ['id' => $id])) {
        return false;
    }
    $cm = get_coursemodule_from_instance('lmslabsslideshow', $id, $lmslabsslideshow->course, false, MUST_EXIST);
    $context = context_module::instance($cm->id);
    $fs = get_file_storage();

    // Delete image and voiceover files.
    $fs->delete_area_files($context->id, 'mod_lmslabsslideshow', 'slideimages', $id);
    $fs->delete_area_files($context->id, 'mod_lmslabsslideshow', 'slidevoiceovers', $id);

    // Delete extra slide associated files.
    $extraslides = $DB->get_records('lmslabsslideshow_extra_slides', ['lmslabsslideshowid' => $id]);
    foreach ($extraslides as $extra) {
        $fs->delete_area_files($context->id, 'mod_lmslabsslideshow', 'slideposterimages', $extra->id);
        $fs->delete_area_files($context->id, 'mod_lmslabsslideshow', 'slidevideofiles', $extra->id);
    }

    $DB->delete_records('lmslabsslideshow_extra_slides', ['lmslabsslideshowid' => $id]);
    $DB->delete_records('lmslabsslideshow_voiceovers', ['lmslabsslideshowid' => $id]);
    $DB->delete_records('lmslabsslideshow_completion', ['instanceid' => $id]);
    $DB->delete_records('lmslabsslideshow', ['id' => $id]);
    return true;
}

/**
 * Serves the lmslabsslideshow's files.
 *
 * @param stdClass $course Course record
 * @param stdClass $cm Course module record
 * @param context $context Module context
 * @param string $filearea File area
 * @param array $args Remaining path arguments
 * @param bool $forcedownload Whether to force download
 * @param array $options Additional send_file options
 * @return bool False if the file was not found, otherwise the file is sent
 */
function lmslabsslideshow_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {

    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }

    $allowed = ['slideimages', 'slidevoiceovers', 'slideposterimages', 'slidevideofiles'];
    if (!in_array($filearea, $allowed)) {
        return false;
    }

    // The learner must be able to open this activity: enrolled (or guest access) in its course,
    // the activity visible to them, and allowed to view slideshows in this context.
    require_course_login($course, true, $cm);
    require_capability('mod/lmslabsslideshow:view', $context);

    if (count($args) < 2) {
        return false;
    }
    $itemid = (int)array_shift($args);
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    // Slide images and voiceovers are filed under the slideshow instance id; poster and video files
    // under an extra slide that must belong to this slideshow.
    if ($filearea === 'slideimages' || $filearea === 'slidevoiceovers') {
        if ($itemid !== (int)$cm->instance) {
            return false;
        }
    } else {
        global $DB;
        if (!$DB->record_exists('lmslabsslideshow_extra_slides', ['id' => $itemid, 'lmslabsslideshowid' => $cm->instance])) {
            return false;
        }
    }

    $fs   = get_file_storage();
    $file = $fs->get_file($context->id, 'mod_lmslabsslideshow', $filearea, $itemid, $filepath, $filename);

    if (!$file || $file->is_directory()) {
        return false;
    }

    // For videos, allow byte-range requests so seeking works in browsers.
    if ($filearea === 'slidevideofiles') {
        send_stored_file($file, 0, 0, false, $options);
    } else {
        send_stored_file($file, 0, 0, $forcedownload, $options);
    }
}

/**
 * List of features supported in lmslabsslideshow module.
 *
 * @param string $feature FEATURE_xx constant
 * @return mixed True or false, a purpose string, or null if unknown
 */
function lmslabsslideshow_supports($feature) {
    if (defined('FEATURE_MOD_PURPOSE') && $feature === FEATURE_MOD_PURPOSE) {
        return MOD_PURPOSE_CONTENT;
    }

    switch ($feature) {
        case FEATURE_GROUPS:
            return false;
        case FEATURE_GROUPINGS:
            return false;
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        case FEATURE_COMPLETION_HAS_RULES:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
            return false;
        case FEATURE_GRADE_OUTCOMES:
            return false;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        default:
            return null;
    }
}

/**
 * Adds completion rule details to the course module info.
 *
 * @param stdClass $coursemodule Course module record
 * @return cached_cm_info|false
 */
function lmslabsslideshow_get_coursemodule_info($coursemodule) {
    global $DB;

    $dbparams = ['id' => $coursemodule->instance];
    $fields = 'id, name, intro, introformat, containerheight, completionallslides, enablevoiceover, requirevoiceover, timemodified';
    if (!$lmslabsslideshow = $DB->get_record('lmslabsslideshow', $dbparams, $fields)) {
        return false;
    }

    $result = new cached_cm_info();
    $result->name = $lmslabsslideshow->name;

    if ($coursemodule->showdescription) {
        $result->content = format_module_intro('lmslabsslideshow', $lmslabsslideshow, $coursemodule->id, false);
    }

    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $result->customdata['customcompletionrules']['completionallslides'] = $lmslabsslideshow->completionallslides;
    }
    return $result;
}

/**
 * Describes the active custom completion rules for the course page.
 *
 * @param cm_info|stdClass $cm Course module with customdata
 * @return array Rule descriptions
 */
function mod_lmslabsslideshow_get_completion_active_rule_descriptions($cm) {
    if (
        empty($cm->customdata['customcompletionrules']['completionallslides'])
        || $cm->completion != COMPLETION_TRACKING_AUTOMATIC
    ) {
        return [];
    }

    $descriptions = [];
    if (!empty($cm->customdata['customcompletionrules']['completionallslides'])) {
        $descriptions[] = get_string('completionallslides', 'lmslabsslideshow');
    }
    return $descriptions;
}

/**
 * Legacy completion state callback: the learner has viewed every slide.
 *
 * @param stdClass $course Course record
 * @param cm_info|stdClass $cm Course module
 * @param int $userid User id
 * @param bool $type Type of comparison (or/and)
 * @param stdClass|null $lmslabsslideshow Slideshow record, unused
 * @param completion_info|null $completion Completion info, unused
 * @param course_modinfo|null $modinfo Course modinfo, unused
 * @return bool Completion state
 */
function lmslabsslideshow_get_completion_state(
    $course,
    $cm,
    $userid,
    $type,
    $lmslabsslideshow = null,
    $completion = null,
    $modinfo = null
) {
    global $DB;

    if ($lmslabsslideshow === null) {
        $lmslabsslideshow = $DB->get_record('lmslabsslideshow', ['id' => $cm->instance], '*', MUST_EXIST);
    }

    if (empty($lmslabsslideshow->completionallslides)) {
        return $type;
    }

    $progress = $DB->get_record(
        'lmslabsslideshow_completion',
        ['instanceid' => $lmslabsslideshow->id, 'userid' => $userid],
        'viewed, slidecount, completion',
        IGNORE_MISSING
    );

    if (!$progress) {
        return false;
    }

    $complete = ((int)$progress->completion === 1)
        || ((int)$progress->slidecount > 0 && (int)$progress->viewed >= (int)$progress->slidecount);

    return $complete;
}

/**
 * Provides the dashboard action for a lmslabsslideshow calendar event.
 *
 * @param calendar_event $event The event
 * @param \core_calendar\action_factory $factory Action factory
 * @param int $userid User id, 0 for the current user
 * @return \core_calendar\local\event\entities\action_interface|null
 */
function mod_lmslabsslideshow_core_calendar_provide_event_action(
    calendar_event $event,
    \core_calendar\action_factory $factory,
    $userid = 0
) {
    global $USER;

    if (empty($userid)) {
        $userid = $USER->id;
    }

    $cm = get_fast_modinfo($event->courseid, $userid)->instances['lmslabsslideshow'][$event->instance];

    $completion = new \completion_info($cm->get_course());
    $cdata = $completion->get_data($cm, false, $userid);

    if ((int)$cdata->completionstate !== COMPLETION_INCOMPLETE) {
        return null;
    }

    return $factory->create_instance(
        get_string('view'),
        new \moodle_url('/mod/lmslabsslideshow/view.php', ['id' => $cm->id]),
        1,
        true
    );
}
