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
 * Privacy Subsystem implementation for mod_lmslabsslideshow.
 *
 * @package    mod_lmslabsslideshow
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_lmslabsslideshow\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: each learner's slide progress, and what is sent to LMS Labs.
 *
 * @package    mod_lmslabsslideshow
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the data this plugin stores and sends.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('lmslabsslideshow_completion', [
            'userid' => 'privacy:metadata:completion:userid',
            'slidecount' => 'privacy:metadata:completion:slidecount',
            'viewed' => 'privacy:metadata:completion:viewed',
            'completion' => 'privacy:metadata:completion:completion',
            'timecreated' => 'privacy:metadata:completion:timecreated',
            'timemodified' => 'privacy:metadata:completion:timemodified',
        ], 'privacy:metadata:completion');
        $collection->add_external_location_link('lmslabs', [
            'slideimage' => 'privacy:metadata:lmslabs:slideimage',
            'slidetext' => 'privacy:metadata:lmslabs:slidetext',
            'siteid' => 'privacy:metadata:lmslabs:siteid',
        ], 'privacy:metadata:lmslabs');
        return $collection;
    }

    /**
     * SQL that finds the activity contexts holding a user's progress.
     *
     * @return string
     */
    protected static function contexts_sql(): string {
        return "SELECT ctx.id
                  FROM {lmslabsslideshow_completion} c
                  JOIN {course_modules} cm ON cm.instance = c.instanceid
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :contextlevel
                 WHERE c.userid = :userid";
    }

    /**
     * Get the contexts holding data for a user.
     *
     * @param int $userid The user.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(self::contexts_sql(), [
            'modname' => 'lmslabsslideshow',
            'contextlevel' => CONTEXT_MODULE,
            'userid' => $userid,
        ]);
        return $contextlist;
    }

    /**
     * Get the users with data in a context.
     *
     * @param userlist $userlist The userlist to fill.
     */
    public static function get_users_in_context(userlist $userlist) {
        $instanceid = self::instance_for_context($userlist->get_context());
        if ($instanceid) {
            $userlist->add_from_sql(
                'userid',
                'SELECT userid FROM {lmslabsslideshow_completion} WHERE instanceid = :instanceid',
                ['instanceid' => $instanceid]
            );
        }
    }

    /**
     * The activity id behind a module context, if it is one of this plugin's.
     *
     * @param \context $context The context.
     * @return int|null
     */
    protected static function instance_for_context(\context $context): ?int {
        if (!$context instanceof \context_module) {
            return null;
        }
        $cm = get_coursemodule_from_id('lmslabsslideshow', $context->instanceid);
        return $cm ? (int) $cm->instance : null;
    }

    /**
     * Export a user's data.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $instanceid = self::instance_for_context($context);
            if (!$instanceid) {
                continue;
            }
            $record = $DB->get_record('lmslabsslideshow_completion', ['instanceid' => $instanceid, 'userid' => $userid]);
            if (!$record) {
                continue;
            }
            $data = helper::get_context_data($context, $contextlist->get_user());
            $data->slidecount = $record->slidecount;
            $data->viewed = $record->viewed;
            $data->completed = transform::yesno($record->completion);
            $data->timemodified = $record->timemodified ? transform::datetime($record->timemodified) : '';
            writer::with_context($context)->export_data([], $data);
        }
    }

    /**
     * Delete all data in a context.
     *
     * @param \context $context The context.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $instanceid = self::instance_for_context($context);
        if ($instanceid) {
            $DB->delete_records('lmslabsslideshow_completion', ['instanceid' => $instanceid]);
        }
    }

    /**
     * Delete a user's data in the approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $instanceid = self::instance_for_context($context);
            if ($instanceid) {
                $DB->delete_records('lmslabsslideshow_completion', ['instanceid' => $instanceid, 'userid' => $userid]);
            }
        }
    }

    /**
     * Delete data for the approved users in a context.
     *
     * @param approved_userlist $userlist The approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $instanceid = self::instance_for_context($userlist->get_context());
        if (!$instanceid || !$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $params['instanceid'] = $instanceid;
        $DB->delete_records_select('lmslabsslideshow_completion', "instanceid = :instanceid AND userid $insql", $params);
    }
}
