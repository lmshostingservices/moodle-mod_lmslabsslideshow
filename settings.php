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
 * Slideshow - Admin settings
 *
 * Note: Site ID and API Key are managed via AI Grader Central Config (local_aiconfig).
 * These fallback settings are only used if Central Config is not installed.
 *
 * @package    mod_lmslabsslideshow
 * @copyright  2025 AI Grader
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $centralconfigurl = new moodle_url('/admin/settings.php', ['section' => 'local_aiconfig']);
    $centralconfiginstalled = file_exists($CFG->dirroot . '/local/aiconfig/version.php');

    if ($centralconfiginstalled) {
        $settings->add(new admin_setting_heading(
            'mod_lmslabsslideshow/centralconfig_notice',
            '',
            html_writer::div(
                get_string('centralconfig_installed', 'mod_lmslabsslideshow', $centralconfigurl->out()),
                'alert alert-success'
            )
        ));
    } else {
        $settings->add(new admin_setting_heading(
            'mod_lmslabsslideshow/centralconfig_notice',
            '',
            html_writer::div(
                get_string('centralconfig_recommended', 'mod_lmslabsslideshow', 'https://lms-labs.com/docs/ai-central-config'),
                'alert alert-warning'
            )
        ));
    }

    $settings->add(new admin_setting_heading(
        'mod_lmslabsslideshow/aiheading',
        get_string('aisettings', 'mod_lmslabsslideshow'),
        get_string('aisettingsdesc', 'mod_lmslabsslideshow')
    ));

    $settings->add(new admin_setting_configtext(
        'mod_lmslabsslideshow/siteid',
        get_string('siteid', 'mod_lmslabsslideshow'),
        get_string('siteiddesc', 'mod_lmslabsslideshow')
            . ($centralconfiginstalled ? ' ' . get_string('centralconfig_fallback', 'mod_lmslabsslideshow') : ''),
        ''
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'mod_lmslabsslideshow/apikey',
        get_string('apikey', 'mod_lmslabsslideshow'),
        get_string('apikeydesc', 'mod_lmslabsslideshow')
            . ($centralconfiginstalled ? ' ' . get_string('centralconfig_fallback', 'mod_lmslabsslideshow') : ''),
        ''
    ));
}
