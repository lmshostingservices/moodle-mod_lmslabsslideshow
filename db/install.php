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
 * Install steps for mod_lmslabsslideshow.
 *
 * @package    mod_lmslabsslideshow
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Move every activity from mod_slideshow to this plugin.
 *
 * AI Slideshow with Voiceover was called mod_slideshow before version 2.0.0. On a
 * site that still has the old plugin, each old activity becomes an activity of this
 * plugin in the same place, with the same course module id, so its completion,
 * logs, permissions and links by id stay as they are. Slides, voiceovers, videos and
 * learner progress move with it. The old plugin is left empty and can be uninstalled.
 *
 * @return bool
 */
function xmldb_lmslabsslideshow_install() {
    global $DB;

    $dbman = $DB->get_manager();
    $oldmodule = $DB->get_record('modules', ['name' => 'slideshow']);
    $newmodule = $DB->get_record('modules', ['name' => 'lmslabsslideshow']);

    foreach (['mod_slideshow', 'slideshow'] as $oldplugin) {
        $oldconfig = (array) get_config($oldplugin);
        unset($oldconfig['version']);
        foreach ($oldconfig as $name => $value) {
            set_config($name, $value, 'mod_lmslabsslideshow');
        }
    }

    if (!$oldmodule || !$newmodule || !$dbman->table_exists('slideshow')) {
        return true;
    }

    $transaction = $DB->start_delegated_transaction();

    // Activities.
    $instancemap = [];
    $records = $DB->get_recordset('slideshow');
    foreach ($records as $record) {
        $oldid = $record->id;
        unset($record->id);
        $instancemap[$oldid] = $DB->insert_record('lmslabsslideshow', $record);
    }
    $records->close();

    // Voiceovers, learner progress and video or poster slides.
    $copychildren = function (string $oldtable, string $newtable, string $oldfield, string $newfield)
 use ($DB, $dbman, $instancemap): array {
        $idmap = [];
        if (!$dbman->table_exists($oldtable)) {
            return $idmap;
        }
        $rows = $DB->get_recordset($oldtable);
        foreach ($rows as $row) {
            if (!isset($instancemap[$row->$oldfield])) {
                continue;
            }
            $oldid = $row->id;
            $parent = $instancemap[$row->$oldfield];
            unset($row->id, $row->$oldfield);
            $row->$newfield = $parent;
            $idmap[$oldid] = $DB->insert_record($newtable, $row);
        }
        $rows->close();
        return $idmap;
    };
    $copychildren('slideshow_voiceovers', 'lmslabsslideshow_voiceovers', 'slideshowid', 'lmslabsslideshowid');
    $copychildren('slideshow_completion', 'lmslabsslideshow_completion', 'instanceid', 'instanceid');
    $extramap = $copychildren('slideshow_extra_slides', 'lmslabsslideshow_extra_slides', 'slideshowid', 'lmslabsslideshowid');

    // Point the course modules at the new activities. Their ids and contexts stay the same.
    $courseids = [];
    $cms = $DB->get_recordset('course_modules', ['module' => $oldmodule->id]);
    foreach ($cms as $cm) {
        if (!isset($instancemap[$cm->instance])) {
            continue;
        }
        $DB->update_record('course_modules', (object) [
            'id' => $cm->id,
            'module' => $newmodule->id,
            'instance' => $instancemap[$cm->instance],
        ]);
        $courseids[$cm->course] = $cm->course;
    }
    $cms->close();

    // Files: the slide images and voiceovers belong to the activity, the videos and
    // posters to their slide.
    $fs = get_file_storage();
    $files = $DB->get_recordset_select('files', 'component = ? AND filename <> ?', ['mod_slideshow', '.']);
    foreach ($files as $filerecord) {
        $itemid = $filerecord->itemid;
        if (in_array($filerecord->filearea, ['slideimages', 'slidevoiceovers'])) {
            $itemid = $instancemap[$itemid] ?? null;
        } else if (in_array($filerecord->filearea, ['slidevideofiles', 'slideposterimages'])) {
            $itemid = $extramap[$itemid] ?? null;
        }
        if ($itemid === null) {
            continue;
        }
        $file = $fs->get_file_instance($filerecord);
        if (
            !$fs->file_exists(
                $filerecord->contextid,
                'mod_lmslabsslideshow',
                $filerecord->filearea,
                $itemid,
                $filerecord->filepath,
                $filerecord->filename
            )
        ) {
            $fs->create_file_from_storedfile(['component' => 'mod_lmslabsslideshow', 'itemid' => $itemid], $file);
        }
        $file->delete();
    }
    $files->close();

    // Calendar events.
    $events = $DB->get_recordset('event', ['modulename' => 'slideshow']);
    foreach ($events as $event) {
        if (isset($instancemap[$event->instance])) {
            $DB->update_record('event', (object) [
                'id' => $event->id,
                'modulename' => 'lmslabsslideshow',
                'instance' => $instancemap[$event->instance],
            ]);
        }
    }
    $events->close();

    // Permission overrides and role definitions.
    $caps = $DB->get_recordset_select('role_capabilities', $DB->sql_like('capability', '?'), ['mod/slideshow:%']);
    foreach ($caps as $cap) {
        $cap->capability = 'mod/lmslabsslideshow:' . substr($cap->capability, strlen('mod/slideshow:'));
        if (
            !$DB->record_exists('role_capabilities', ['contextid' => $cap->contextid, 'roleid' => $cap->roleid,
                'capability' => $cap->capability])
        ) {
            unset($cap->id);
            $DB->insert_record('role_capabilities', $cap);
        }
    }
    $caps->close();

    // The moved activities are now this plugin's, so the old plugin keeps none of them.
    foreach (['slideshow_voiceovers', 'slideshow_completion', 'slideshow_extra_slides'] as $oldtable) {
        if ($dbman->table_exists($oldtable)) {
            $field = $oldtable === 'slideshow_completion' ? 'instanceid' : 'slideshowid';
            foreach (array_chunk(array_keys($instancemap), 500) as $chunk) {
                $DB->delete_records_list($oldtable, $field, $chunk);
            }
        }
    }
    foreach (array_chunk(array_keys($instancemap), 500) as $chunk) {
        $DB->delete_records_list('slideshow', 'id', $chunk);
    }

    $transaction->allow_commit();

    foreach ($courseids as $courseid) {
        rebuild_course_cache($courseid, true);
    }

    return true;
}
