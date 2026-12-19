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
 * Slideshow v1.6.26 - Main view page
 * Supports image slides, video slides (YouTube / direct URL) and poster image slides.
 *
 * @package     mod_lmslabsslideshow
 * @copyright   2025 National Corporate Training Pty Ltd (https://nct.net.au/) <believe@nct.net.au>
 * @author      LMSACE Dev Team <lmsace.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once('lib.php');

$id = required_param('id', PARAM_INT);

if (!$cm = get_coursemodule_from_id('lmslabsslideshow', $id)) {
    throw new moodle_exception('invalidcoursemodule', 'lmslabsslideshow');
}

if (!$course = $DB->get_record('course', ['id' => $cm->course])) {
    throw new moodle_exception('invalidcourse', 'core');
}

$lmslabsslideshow = $DB->get_record('lmslabsslideshow', ['id' => $cm->instance]);
if (!$lmslabsslideshow) {
    throw new moodle_exception('moduleinstancemissing', 'lmslabsslideshow');
}

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/lmslabsslideshow:view', $context);

$event = \mod_lmslabsslideshow\event\course_module_viewed::create([
    'objectid' => $lmslabsslideshow->id,
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('lmslabsslideshow', $lmslabsslideshow);
$event->trigger();

$completion = new completion_info($course);
$completion->set_module_viewed($cm);

$viewedcount = 0;
$completiondata = $DB->get_record('lmslabsslideshow_completion', ['instanceid' => $lmslabsslideshow->id, 'userid' => $USER->id]);
if ($completiondata) {
    $viewedcount = (int)$completiondata->viewed;
}

$completionenabled = ($cm->completion == COMPLETION_TRACKING_AUTOMATIC && $lmslabsslideshow->completionallslides);

$fs = get_file_storage();

// Image files.
$imagefiles = $fs->get_area_files(
    $context->id,
    'mod_lmslabsslideshow',
    'slideimages',
    $lmslabsslideshow->id,
    'sortorder, id',
    false
);

// Voiceovers.
$voiceovers = [];
if (!empty($lmslabsslideshow->enablevoiceover)) {
    $vorecords = $DB->get_records('lmslabsslideshow_voiceovers', ['lmslabsslideshowid' => $lmslabsslideshow->id]);
    foreach ($vorecords as $vor) {
        $voiceovers[$vor->filename] = $vor;
    }
}

// EXTRA SLIDES (video + poster).
$extraslidesdb = $DB->get_records(
    'lmslabsslideshow_extra_slides',
    ['lmslabsslideshowid' => $lmslabsslideshow->id],
    'sortorder, id'
);

// MERGE ALL SLIDES into one list sorted by sortorder.
$allslidesraw = [];
foreach ($imagefiles as $file) {
    $allslidesraw[] = (object)[
        'type'      => 'imagefile',
        'sortorder' => (int)$file->get_sortorder(),
        'data'      => $file,
    ];
}
foreach ($extraslidesdb as $extra) {
    $allslidesraw[] = (object)[
        'type'      => 'extra',
        'sortorder' => (int)$extra->sortorder,
        'data'      => $extra,
    ];
}
usort($allslidesraw, function ($a, $b) {
    if ($a->sortorder !== $b->sortorder) {
        return $a->sortorder - $b->sortorder;
    }
    // Tiebreaker: image files before extra slides.
    return ($a->type === 'imagefile') ? -1 : 1;
});

// Build unified slides array.
$slides        = [];
$slideindex    = 0;
$imageslidecount = 0;

foreach ($allslidesraw as $slideraw) {
    // Image file slide.
    if ($slideraw->type === 'imagefile') {
        $file = $slideraw->data;
        $imageslidecount++;

        $url = \moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename()
        );
        $fname = $file->get_filename();

        $slidedata = (object)[
            'itemid'          => 'slide_item_' . $slideindex . '_' . uniqid(),
            'slidetype'       => 'image',
            'isimage'         => true,
            'isposter'        => false,
            'isvideo'         => false,
            'isvideoyt'       => false,
            'isvideodirect'   => false,
            'videohaswatchreq' => false,
            'showvoiceover'   => !empty($lmslabsslideshow->enablevoiceover),
            'imageurl'        => $url->out(false),
            'alttext'         => get_string('slideimage_alt', 'lmslabsslideshow') . ' - ' . $fname,
            'active'          => ($slideindex === 0),
            'index'           => $slideindex,
            'displayindex'    => $slideindex + 1,
            'isviewed'        => ($slideindex + 1) <= $viewedcount,
            'hasvoiceover'    => false,
            'audiourl'        => '',
            'audioduration'   => 0,
            'filename'        => $fname,
            'votext'          => '',
            'vostatus'        => 'none',
            'vodisabled'      => false,
            'videominwatch'   => 0,
            'videosource'     => '',
            'videourl'        => '',
            'videomimetype'   => '',
            'videoembedurl'   => '',
            'videowatchprompt' => '',
            'videotitle'      => '',
        ];

        if (!empty($lmslabsslideshow->enablevoiceover) && isset($voiceovers[$fname])) {
            $vo = $voiceovers[$fname];
            $slidedata->vostatus  = $vo->status;
            $slidedata->votext    = !empty($vo->customtext) ? $vo->customtext : ($vo->ocrtext ?? '');
            $slidedata->vodisabled = !empty($vo->voiceover_disabled);

            if (!$slidedata->vodisabled && $vo->status === 'ready') {
                $audiofile = $fs->get_file(
                    $context->id,
                    'mod_lmslabsslideshow',
                    'slidevoiceovers',
                    $lmslabsslideshow->id,
                    '/',
                    $fname . '.ogg'
                );
                if ($audiofile) {
                    $audiourl = \moodle_url::make_pluginfile_url(
                        $context->id,
                        'mod_lmslabsslideshow',
                        'slidevoiceovers',
                        $lmslabsslideshow->id,
                        '/',
                        $fname . '.ogg'
                    );
                    $slidedata->hasvoiceover  = true;
                    $slidedata->audiourl      = $audiourl->out(false);
                    $slidedata->audioduration = (float)$vo->duration;
                }
            }
        }

        $slides[] = $slidedata;
        $slideindex++;
        continue;
    }

    // Extra slide (video or poster).
    $extra = $slideraw->data;

    if ($extra->slidetype === 'video') {
        $videominwatch = (int)$extra->videominwatch;
        $isyt          = ($extra->videosource === 'youtube');
        $isupload      = ($extra->videosource === 'upload');
        $isdirect      = (!$isyt);

        $embedurl   = '';
        $directurl  = '';
        $mimetype   = 'video/mp4';

        if ($isyt) {
            $embedurl = lmslabsslideshow_youtube_embed_url($extra->videourl ?? '');
        } else if ($isupload) {
            // Uploaded file stored in slidevideofiles filearea.
            $vfile = null;
            if (!empty($extra->imagefilename)) {
                $vfile = $fs->get_file(
                    $context->id,
                    'mod_lmslabsslideshow',
                    'slidevideofiles',
                    $extra->id,
                    '/',
                    $extra->imagefilename
                );
            }
            if ($vfile) {
                $vurlobj  = \moodle_url::make_pluginfile_url(
                    $context->id,
                    'mod_lmslabsslideshow',
                    'slidevideofiles',
                    $extra->id,
                    '/',
                    $vfile->get_filename(),
                );
                $directurl = $vurlobj->out(false);
                $mimetype  = lmslabsslideshow_video_mime_type($vfile->get_filename());
            }
        } else {
            // Direct external URL.
            $directurl = $extra->videourl ?? '';
            // Guess mime from URL path.
            $mimetype = lmslabsslideshow_video_mime_type($extra->videourl ?? '');
        }

        // Watch prompt text.
        if ($videominwatch === 0) {
            $watchprompt = '';
        } else if ($videominwatch === -1) {
            $watchprompt = get_string('video_watchprompt_full', 'lmslabsslideshow');
        } else {
            $watchprompt = get_string('video_watchprompt_seconds', 'lmslabsslideshow', $videominwatch);
        }

        $slidedata = (object)[
            'itemid'          => 'slide_item_' . $slideindex . '_' . uniqid(),
            'slidetype'       => 'video',
            'isimage'         => false,
            'isposter'        => false,
            'isvideo'         => true,
            'isvideoyt'       => $isyt,
            'isvideodirect'   => $isdirect,
            'videohaswatchreq' => ($videominwatch !== 0),
            'showvoiceover'   => false,
            'imageurl'        => '',
            'alttext'         => '',
            'active'          => ($slideindex === 0),
            'index'           => $slideindex,
            'displayindex'    => $slideindex + 1,
            'isviewed'        => ($slideindex + 1) <= $viewedcount,
            'hasvoiceover'    => false,
            'audiourl'        => '',
            'audioduration'   => 0,
            'filename'        => '',
            'votext'          => '',
            'vostatus'        => 'none',
            'vodisabled'      => false,
            'videominwatch'   => $videominwatch,
            'videosource'     => $extra->videosource,
            'videourl'        => $directurl,
            'videomimetype'   => $mimetype,
            'videoembedurl'   => $embedurl,
            'videowatchprompt' => $watchprompt,
            'videotitle'      => $extra->title ?: '',
        ];

        $slides[] = $slidedata;
        $slideindex++;
        continue;
    }

    if ($extra->slidetype === 'poster') {
        $posterurl = '';
        if (!empty($extra->imagefilename)) {
            $posterfile = $fs->get_file(
                $context->id,
                'mod_lmslabsslideshow',
                'slideposterimages',
                $extra->id,
                '/',
                $extra->imagefilename
            );
            if ($posterfile) {
                $purlobj   = \moodle_url::make_pluginfile_url(
                    $context->id,
                    'mod_lmslabsslideshow',
                    'slideposterimages',
                    $extra->id,
                    '/',
                    $extra->imagefilename,
                );
                $posterurl = $purlobj->out(false);
            }
        }

        $slidedata = (object)[
            'itemid'          => 'slide_item_' . $slideindex . '_' . uniqid(),
            'slidetype'       => 'poster',
            'isimage'         => false,
            'isposter'        => true,
            'isvideo'         => false,
            'isvideoyt'       => false,
            'isvideodirect'   => false,
            'videohaswatchreq' => false,
            'showvoiceover'   => false,
            'imageurl'        => $posterurl,
            'alttext'         => $extra->title ?: get_string('posterslide_alt', 'lmslabsslideshow', $slideindex + 1),
            'active'          => ($slideindex === 0),
            'index'           => $slideindex,
            'displayindex'    => $slideindex + 1,
            'isviewed'        => ($slideindex + 1) <= $viewedcount,
            'hasvoiceover'    => false,
            'audiourl'        => '',
            'audioduration'   => 0,
            'filename'        => '',
            'votext'          => '',
            'vostatus'        => 'none',
            'vodisabled'      => false,
            'videominwatch'   => 0,
            'videosource'     => '',
            'videourl'        => '',
            'videomimetype'   => '',
            'videoembedurl'   => '',
            'videowatchprompt' => '',
            'videotitle'      => $extra->title ?: '',
        ];

        $slides[] = $slidedata;
        $slideindex++;
        continue;
    }
}

// Single-slide completion shortcut.
if (count($slides) == 1 && !$viewedcount && $completionenabled) {
    $params = ['instanceid' => $lmslabsslideshow->id, 'userid' => $USER->id];
    $completionrecord = $DB->get_record('lmslabsslideshow_completion', $params);

    if ($completionrecord) {
        $completionrecord->viewed      = 1;
        $completionrecord->completion  = 1;
        $completionrecord->timemodified = time();
        $DB->update_record('lmslabsslideshow_completion', $completionrecord);
    } else {
        $record             = (object)$params;
        $record->viewed     = 1;
        $record->completion = 1;
        $record->slidecount = 1;
        $record->timecreated  = time();
        $record->timemodified = time();
        $DB->insert_record('lmslabsslideshow_completion', $record);
    }

    if ($completion->is_enabled() && $completion->is_enabled($cm)) {
        $completion->update_state($cm, COMPLETION_COMPLETE, $USER->id);
    }
}

// Aspect ratio.
$slideratio    = !empty($lmslabsslideshow->slideratio) ? $lmslabsslideshow->slideratio : '16:9';
$allowedratios = ['16:9', '16:10', '4:3', '3:2', '1:1', '2:1', '21:9'];
if (!in_array($slideratio, $allowedratios)) {
    $slideratio = '16:9';
}
$ratioparts  = explode(':', $slideratio);
$ratiow      = (int)$ratioparts[0];
$ratioh      = (int)$ratioparts[1];
if ($ratiow <= 0 || $ratioh <= 0) {
    $ratiow = 16;
    $ratioh = 9;
}
$aspectvalue = $ratiow . ' / ' . $ratioh;

// Voiceover status.
$canmanage = has_capability('mod/lmslabsslideshow:manage', $context);

$voiceoverreadycount = 0;
if (!empty($lmslabsslideshow->enablevoiceover)) {
    foreach ($voiceovers as $vo) {
        if ($vo->status === 'ready') {
            $voiceoverreadycount++;
        }
    }
}

// Template context.
$templatecontext = [
    'slides'              => $slides,
    'slidecount'          => count($slides),
    'imageslidecount'     => $imageslidecount,
    'displaynav'          => count($slides) > 1,
    'labels'              => [
        'previous' => get_string('previous', 'lmslabsslideshow'),
        'next'     => get_string('next', 'lmslabsslideshow'),
        'noimages' => get_string('noimages', 'lmslabsslideshow'),
    ],
    'completionstatus'    => $completionenabled,
    'containerheight'     => $lmslabsslideshow->containerheight ?: 0,
    'slideratio'          => $slideratio,
    'aspectvalue'         => $aspectvalue,
    'enablevoiceover'     => !empty($lmslabsslideshow->enablevoiceover),
    'requirevoiceover'    => !empty($lmslabsslideshow->requirevoiceover),
    'canmanage'           => $canmanage,
    'cmid'                => $cm->id,
    'voiceoverstatus'     => $lmslabsslideshow->voiceoverstatus ?? 'none',
    'voiceoverreadycount' => $voiceoverreadycount,
    'voiceoverhasready'   => ($lmslabsslideshow->voiceoverstatus ?? 'none') === 'ready',
    // Bring your own AI: narration runs on the site's own AI, so no credits are charged.
    'ownvoice'            => \mod_lmslabsslideshow\byok::uses_voice(),
    'ownvoicetext'        => get_string('byokownvoice', 'lmslabsslideshow'),
];

$PAGE->set_url('/mod/lmslabsslideshow/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($lmslabsslideshow->name));
$PAGE->set_heading(format_string($course->fullname));


$PAGE->requires->js_call_amd('mod_lmslabsslideshow/completion', 'init', [
    'cmid'          => $cm->id,
    'slideinstance' => $cm->instance,
    'initialviewed' => $viewedcount,
]);

if (!empty($slides)) {
    $PAGE->requires->js_call_amd('mod_lmslabsslideshow/player', 'init');
}

echo $OUTPUT->header();

if (empty($slides)) {
    echo $OUTPUT->notification(get_string('noimages', 'lmslabsslideshow'));
} else {
    echo $OUTPUT->render_from_template('mod_lmslabsslideshow/lmslabsslideshow', $templatecontext);
}

echo $OUTPUT->footer();
