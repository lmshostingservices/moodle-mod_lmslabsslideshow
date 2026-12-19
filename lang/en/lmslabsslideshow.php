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
 * mod_lmslabsslideshow file.
 *
 * @package    mod_lmslabsslideshow
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activitycompleted'] = 'Activity completed';
$string['aisettings'] = 'AI Settings';
$string['aisettingsdesc'] = 'Configure AI Grader connection for voiceover generation.';
$string['apikey'] = 'API Key';
$string['apikeydesc'] = 'Your AI Grader API Key for authentication.';
$string['byok_needvision'] = 'Reading the text on a slide needs either LMS Labs credentials or Vision set to your own AI under Bring your own AI. You can also type the narration for this slide yourself.';
$string['byok_said'] = 'Your AI said: {$a}';
$string['byokformnote'] = 'Narration runs on your site\'s own AI, so no LMS Labs credits are used.';
$string['byokownvoice'] = 'Narrated by your own AI. No LMS Labs credits are used.';
$string['centralconfig_fallback'] = '(Fallback: Central Config takes priority)';
$string['centralconfig_installed'] = '<strong>AI Grader Central Config is installed.</strong><br>Site ID and API key are managed centrally. <a href="{$a}">Configure central settings</a>';
$string['centralconfig_recommended'] = '<strong>Recommended: install AI Grader Central Config</strong><br>Set the Site ID and API key once for all AI Grader plugins. <a href="{$a}" target="_blank" rel="noopener">Learn more</a>';
$string['completionallslides'] = 'Student must view all slides';
$string['completionallslides_help'] = 'User should reach the end of slide to finish this activity.';
$string['completiondetail:reachend'] = 'Reach the end of the slideshow to complete.';
$string['completionerrormarking'] = 'Error updating completion status';
$string['containerheight'] = 'Maximum height (optional)';
$string['containerheight_help'] = 'Set an optional maximum height in pixels to cap the slideshow size on large screens. Leave empty or 0 for no limit. The aspect ratio will still be maintained.';
$string['creditinformation'] = 'Credit information:';
$string['displaysettings'] = 'Display Settings';
$string['dragreorderhelp'] = 'Drag the tiles to set the order. Changes are saved when you submit.';
$string['enablevoiceover'] = 'Enable AI voiceover';
$string['enablevoiceover_help'] = 'When enabled, AI will read the text on each slide image aloud using Google Chirp 3 HD voices. Text is automatically extracted from slide images using OCR. Each slide voiceover costs 5 AI credits to generate.';
$string['error_api'] = 'The LMS Labs service returned an error (HTTP {$a}).';
$string['error_apinotconfigured'] = 'The LMS Labs connection is not set up. Install AI Grader Central Config, or enter the Site ID and API key in the plugin settings.';
$string['error_filestorage'] = 'The file could not be saved: {$a}';
$string['error_filetoolarge'] = 'The file is larger than 10 MB.';
$string['error_invalidfile'] = 'The file could not be read.';
$string['error_nocontext'] = 'A course module or course is needed.';
$string['error_slidenotfound'] = 'Slide not found.';
$string['error_voiceovernotenabled'] = 'Voiceover is not turned on for this slideshow.';
$string['extraslide_addposter'] = 'Add Poster Image Slide';
$string['extraslide_addposterbtn'] = 'Add poster slide';
$string['extraslide_addvideo'] = 'Add Video Slide';
$string['extraslide_addvideobtn'] = 'Add video slide';
$string['extraslide_delete_confirm'] = 'Delete this slide?';
$string['extraslide_deletethis'] = 'Delete this slide';
$string['extraslide_editposter'] = 'Edit poster slide';
$string['extraslide_editthis'] = 'Edit this slide';
$string['extraslide_editvideo'] = 'Edit video slide';
$string['extraslide_existing'] = 'Current Video & Poster Slides';
$string['extraslide_imagefile'] = 'Image file';
$string['extraslide_imagefilehint'] = '(PNG, JPG, GIF or WebP, max 10 MB)';
$string['extraslide_minwatch_custom'] = 'Custom (enter seconds below)';
$string['extraslide_minwatch_full'] = 'Must watch the full video';
$string['extraslide_minwatch_none'] = 'No requirement — student can navigate away immediately';
$string['extraslide_minwatch_seconds'] = 'Must watch at least {$a} seconds';
$string['extraslide_needimage'] = 'Please choose an image.';
$string['extraslide_needurl'] = 'Please enter a URL.';
$string['extraslide_none'] = 'No video or poster slides yet.';
$string['extraslide_position'] = 'Insert position';
$string['extraslide_position_after'] = 'After slide {$a}';
$string['extraslide_position_beginning'] = 'At the beginning (before all slides)';
$string['extraslide_position_end'] = 'At the end (after all slides)';
$string['extraslide_postertitlehint'] = 'Label shown below the image';
$string['extraslide_preview'] = 'Preview';
$string['extraslide_saved'] = 'Saved. Reloading...';
$string['extraslide_savenewfirst'] = 'Save this activity first, then re-open it to add video or poster slides.';
$string['extraslide_saving'] = 'Saving...';
$string['extraslide_seconds'] = 'Seconds';
$string['extraslide_short_url'] = 'URL';
$string['extraslide_short_youtube'] = 'YouTube';
$string['extraslide_source_upload'] = 'Upload video file';
$string['extraslide_source_url'] = 'Direct video URL (MP4/WebM)';
$string['extraslide_source_youtube'] = 'YouTube URL';
$string['extraslide_titleoptional'] = 'Title (optional)';
$string['extraslide_toolarge'] = 'The file is too large (max 10 MB).';
$string['extraslide_type_poster'] = 'Poster image';
$string['extraslide_type_video'] = 'Video';
$string['extraslide_videosource'] = 'Video source';
$string['extraslide_videotitlehint'] = 'Shown below the video player';
$string['extraslide_videourl'] = 'Video URL (MP4, WebM or direct link)';
$string['extraslide_watchrequirement'] = 'Watch requirement';
$string['extraslide_youtubeurl'] = 'YouTube URL';
$string['extraslideheader'] = 'Video & Poster Slides';
$string['extraslideheader_help'] = 'Add video slides (YouTube, direct URL, or uploaded file) or poster image slides at any position in the slide sequence. Video slides can require students to watch a minimum amount before advancing.';
$string['generatevoiceovers'] = 'Generate Voiceovers';
$string['images'] = 'Slideshow Images';
$string['images_help'] = 'Upload the images for the slideshow. You can drag and drop multiple files at once. The order of images can be managed in the file manager by dragging them. All images are assumed to be 16:9 aspect ratio.';
$string['importpptx'] = 'Import PowerPoint';
$string['importpptx_help'] = 'Upload a PowerPoint (.pptx) file to automatically convert each slide into an image. The images will be added to the slideshow. You can also drag and drop image files directly into the drop zone.';
$string['importpptxbutton'] = 'Upload PowerPoint File';
$string['importpptxcompress'] = 'File too large? In PowerPoint, click any image > Picture Format > Compress Pictures > uncheck "Apply only to this picture" > select Web (150 ppi) > OK, then save.';
$string['importpptxconverting'] = 'Converting slides...';
$string['importpptxdrag'] = 'Drag & drop a PowerPoint file or images here, or click to browse';
$string['importpptxerror'] = 'Error converting PowerPoint file';
$string['importpptxformats'] = 'Accepted: .pptx, .ppt, .png, .jpg, .jpeg, .gif, .webp, .svg';
$string['importpptxsizelimit'] = 'Maximum file size: 30 MB';
$string['importpptxsuccess'] = '{$a} slides imported successfully';
$string['importpptxuploading'] = 'Uploading images to file manager...';
$string['intro'] = 'Description';
$string['invalidcoursemodule'] = 'Invalid course module id used.';
$string['lmslabsslideshow:addinstance'] = 'Add a new slideshow';
$string['lmslabsslideshow:manage'] = 'Manage slideshow';
$string['lmslabsslideshow:view'] = 'View slideshow';
$string['moduleinstancemissing'] = 'Module instance is missing.';
$string['modulename'] = 'AI Slideshow with Voiceover';
$string['modulename_help'] = 'AI Slideshow with Voiceover creates narrated slide presentations from uploaded images, PowerPoint files, YouTube videos, or direct video links, with optional AI-generated spoken narration.

Teachers upload images (PNG, JPG, JPEG, GIF, WebP,
    SVG) or import PowerPoint files. Video slides can embed a YouTube URL or a direct MP4/WebM link. Poster slides are standalone image slides inserted at any position. All slide types are reordered by drag-and-drop or arrow buttons in the slide manager.

Video slides support a watch requirement: None (student can skip), Full video (must watch to end), or a minimum number of seconds. The Next button is disabled until the requirement is met.

AI voiceover narration is available for image slides only and uses Google Chirp 3 HD text-to-speech.';
$string['modulename_link'] = 'mod/lmslabsslideshow/view';
$string['modulenameplural'] = 'AI Slideshows with Voiceover';
$string['movetobottom'] = 'Move to bottom';
$string['movetotop'] = 'Move to top';
$string['next'] = 'Next';
$string['noimages'] = 'No images uploaded yet.';
$string['noinstances'] = 'There are no slideshows in this course yet.';
$string['pluginadministration'] = 'Slideshow administration';
$string['pluginname'] = 'AI Slideshow with Voiceover';
$string['posterslide_alt'] = 'Poster slide {$a}';
$string['pptx_conversionfailed'] = 'The conversion failed.';
$string['pptx_converted'] = 'Conversion done. Uploading {$a} slide(s) to Slideshow images...';
$string['pptx_imagesadded'] = '{$a} image(s) added. Scroll down to check Slideshow images.';
$string['pptx_imagesaddedfailed'] = '{$a->done} of {$a->total} images added ({$a->errors} failed). Scroll down to check Slideshow images.';
$string['pptx_networkerror'] = 'Network error during the conversion. Please try again.';
$string['pptx_noslides'] = 'The conversion returned no slides. Try a different file.';
$string['pptx_nosupported'] = 'No supported files found. Use .pptx, .ppt or image files.';
$string['pptx_notconfigured'] = 'The LMS Labs Site ID and API key are not set up. Please configure them in the plugin settings.';
$string['pptx_sending'] = 'Sending the presentation to LMS Labs for conversion...';
$string['pptx_slidesadded'] = '{$a} slide(s) added. Scroll down to check Slideshow images, then save.';
$string['pptx_slidesaddedfailed'] = '{$a->done} of {$a->total} slides uploaded ({$a->errors} failed). Scroll down to check Slideshow images.';
$string['pptx_toolarge'] = 'The file is too large ({$a} MB). The maximum is 30 MB. To make it smaller in PowerPoint: click any image, then Picture Format > Compress Pictures, untick "Apply only to this picture", choose Web (150 ppi), click OK and save.';
$string['pptx_uploadingfile'] = 'Uploading {$a}...';
$string['pptx_uploadingimages'] = 'Uploading images to the file manager...';
$string['pptx_uploadingslide'] = 'Uploading slide {$a->current} of {$a->total}...';
$string['previous'] = 'Previous';
$string['privacy:metadata:completion'] = 'How far each learner has got through each slideshow.';
$string['privacy:metadata:completion:completion'] = 'Whether the learner has reached the end.';
$string['privacy:metadata:completion:slidecount'] = 'How many slides the slideshow had.';
$string['privacy:metadata:completion:timecreated'] = 'When the learner first opened the slideshow.';
$string['privacy:metadata:completion:timemodified'] = 'When the learner last moved through the slideshow.';
$string['privacy:metadata:completion:userid'] = 'The learner.';
$string['privacy:metadata:completion:viewed'] = 'How many slides the learner has viewed.';
$string['privacy:metadata:lmslabs'] = 'When a teacher imports a PowerPoint or generates a voiceover, the slide is sent to the LMS Labs service (lms-labs.com) to convert or narrate it. No learner data is sent.';
$string['privacy:metadata:lmslabs:siteid'] = 'The site\'s LMS Labs site ID, used to charge credits.';
$string['privacy:metadata:lmslabs:slideimage'] = 'The slide image or PowerPoint file.';
$string['privacy:metadata:lmslabs:slidetext'] = 'The text to narrate.';
$string['regeneratevoiceovers'] = 'Regenerate Voiceovers';
$string['reorderslides'] = 'Re-order slides: {$a}';
$string['requirevoiceover'] = 'Require voiceover to finish';
$string['requirevoiceover_help'] = 'When enabled, students must listen to the entire voiceover narration on each slide before the Next button becomes available. This ensures students engage with the audio content.';
$string['siteid'] = 'Site ID';
$string['siteiddesc'] = 'Your AI Grader Site ID for credit-based voiceover generation.';
$string['slideimage_alt'] = 'Slide image';
$string['slideratio'] = 'Slide aspect ratio';
$string['slideratio_16x10'] = '16:10 — Widescreen (Keynote / laptop)';
$string['slideratio_16x9'] = '16:9 — Widescreen (PowerPoint default)';
$string['slideratio_1x1'] = '1:1 — Square (Instagram / social)';
$string['slideratio_21x9'] = '21:9 — Cinematic ultra-wide';
$string['slideratio_2x1'] = '2:1 — Ultra-wide panoramic';
$string['slideratio_3x2'] = '3:2 — Photo (DSLR standard)';
$string['slideratio_4x3'] = '4:3 — Standard (classic PowerPoint)';
$string['slideratio_help'] = 'Choose the aspect ratio that matches your slide images. The slideshow container will resize to exactly match the selected ratio. Common ratios: 16:9 (widescreen presentations), 4:3 (classic slides), 3:2 (photos), 1:1 (square images). If your images don\'t match the selected ratio, they will be fitted inside the container without cropping.';
$string['video_watched'] = 'Video watched — you may now continue';
$string['video_watchprompt_full'] = 'Watch the full video to continue';
$string['video_watchprompt_seconds'] = 'Watch at least {$a} seconds to continue';
$string['vo_alldone'] = 'Done. {$a->generated} generated, {$a->errors} errors.';
$string['vo_error'] = 'Error';
$string['vo_errorcount'] = '{$a} errors';
$string['vo_failed'] = 'Failed';
$string['vo_generate'] = 'Generate';
$string['vo_generateall'] = 'Generate all voiceovers ({$a} slides)';
$string['vo_generating'] = 'Generating...';
$string['vo_notgenerated'] = 'Not generated';
$string['vo_paneldesc'] = 'Add voiceover text for each slide below. You can paste your own text or leave it blank to extract the text from the image automatically.';
$string['vo_paneldesc_credits'] = 'Each slide costs 5 credits.';
$string['vo_panelheading'] = 'AI Voiceover';
$string['vo_pause'] = 'Pause voiceover';
$string['vo_pending'] = 'Pending';
$string['vo_play'] = 'Play voiceover';
$string['vo_ready'] = 'Ready';
$string['vo_readycount'] = 'Ready ({$a->ready}/{$a->total} slides)';
$string['vo_regenerate'] = 'Regenerate';
$string['vo_reloadhint'] = 'Reload the page to play the new voiceovers';
$string['vo_reloadpage'] = 'Reload page';
$string['vo_retry'] = 'Retry';
$string['vo_savetext'] = 'Save text';
$string['vo_skipped'] = 'Skipped';
$string['vo_skippedtitle'] = 'Voiceover skipped. Click to turn it back on.';
$string['vo_skiptitle'] = 'Skip the voiceover for this slide';
$string['vo_slidelabel'] = 'Slide {$a}';
$string['vo_slidepreview'] = 'Slide {$a} preview';
$string['vo_slideprogress'] = 'Slide {$a->current} of {$a->total}...';
$string['vo_textplaceholder'] = 'Paste or type voiceover text for this slide. Leave blank to read the text from the image (OCR).';
$string['voicefemale'] = 'Female';
$string['voicegender'] = 'Voice gender';
$string['voicegender_help'] = 'Choose whether the AI voiceover uses a male or female voice.';
$string['voicelang_arxa'] = 'Arabic';
$string['voicelang_bgbg'] = 'Bulgarian';
$string['voicelang_bnin'] = 'Bengali';
$string['voicelang_cmncn'] = 'Mandarin Chinese';
$string['voicelang_cscz'] = 'Czech';
$string['voicelang_dadk'] = 'Danish';
$string['voicelang_dede'] = 'German';
$string['voicelang_elgr'] = 'Greek';
$string['voicelang_enau'] = 'English (Australian)';
$string['voicelang_engb'] = 'English (British)';
$string['voicelang_enin'] = 'English (Indian)';
$string['voicelang_enus'] = 'English (American)';
$string['voicelang_eses'] = 'Spanish (Spain)';
$string['voicelang_esus'] = 'Spanish (US)';
$string['voicelang_etee'] = 'Estonian';
$string['voicelang_fifi'] = 'Finnish';
$string['voicelang_filph'] = 'Filipino';
$string['voicelang_frca'] = 'French (Canadian)';
$string['voicelang_frfr'] = 'French (France)';
$string['voicelang_guin'] = 'Gujarati';
$string['voicelang_heil'] = 'Hebrew';
$string['voicelang_hiin'] = 'Hindi';
$string['voicelang_hrhr'] = 'Croatian';
$string['voicelang_huhu'] = 'Hungarian';
$string['voicelang_idid'] = 'Indonesian';
$string['voicelang_itit'] = 'Italian';
$string['voicelang_jajp'] = 'Japanese';
$string['voicelang_knin'] = 'Kannada';
$string['voicelang_kokr'] = 'Korean';
$string['voicelang_ltlt'] = 'Lithuanian';
$string['voicelang_lvlv'] = 'Latvian';
$string['voicelang_mlin'] = 'Malayalam';
$string['voicelang_mrin'] = 'Marathi';
$string['voicelang_nbno'] = 'Norwegian';
$string['voicelang_nlbe'] = 'Dutch (Belgium)';
$string['voicelang_nlnl'] = 'Dutch (Netherlands)';
$string['voicelang_plpl'] = 'Polish';
$string['voicelang_ptbr'] = 'Portuguese (Brazil)';
$string['voicelang_roro'] = 'Romanian';
$string['voicelang_ruru'] = 'Russian';
$string['voicelang_sksk'] = 'Slovak';
$string['voicelang_slsi'] = 'Slovenian';
$string['voicelang_srrs'] = 'Serbian';
$string['voicelang_svse'] = 'Swedish';
$string['voicelang_swke'] = 'Swahili';
$string['voicelang_tain'] = 'Tamil';
$string['voicelang_tein'] = 'Telugu';
$string['voicelang_thth'] = 'Thai';
$string['voicelang_trtr'] = 'Turkish';
$string['voicelang_ukua'] = 'Ukrainian';
$string['voicelang_urin'] = 'Urdu';
$string['voicelang_vivn'] = 'Vietnamese';
$string['voicelanguage'] = 'Voiceover language';
$string['voicelanguage_help'] = 'Select the language for the AI voiceover narration. The voice will speak in the selected language using Google Chirp 3 HD technology.';
$string['voicemale'] = 'Male';
$string['voiceovercomplete'] = 'Voiceover complete';
$string['voiceovercreditinfo'] = 'Credit usage: 5 credits per slide voiceover. This slideshow has {$a->slidecount} slides, so generating voiceovers will use {$a->totalcredits} credits total.';
$string['voiceovercreditinfo_new'] = 'Credit usage: 5 credits per slide voiceover. Credits will be charged when you save the activity with voiceover enabled.';
$string['voiceovererror'] = 'Voiceover generation error';
$string['voiceovergenerating'] = 'Generating voiceovers...';
$string['voiceoverheading'] = 'AI Voiceover Settings';
$string['voiceoverlistening'] = 'Listen to voiceover to continue';
$string['voiceoverpaneltitle'] = 'AI Voiceover Status';
$string['voiceoverplaying'] = 'Playing voiceover...';
$string['voiceoverprogress'] = '{$a->done} of {$a->total} slides processed';
$string['voiceoverready'] = 'Voiceovers ready';
$string['voiceoverresult'] = 'Generated: {$a->generated}, Skipped (no text): {$a->skipped}, Errors: {$a->errors}. Credits used: {$a->credits}.';
$string['voiceoverskipped'] = 'No text found on slide';
$string['voiceoverstatuserror'] = 'Some voiceovers failed to generate. Try regenerating.';
$string['voiceoverstatusgenerating'] = 'Generating voiceovers, please wait...';
$string['voiceoverstatusnone'] = 'Voiceovers not yet generated. Click Generate to create voiceovers for all slides.';
$string['voiceoverstatusready'] = 'All voiceovers are ready. Students will hear narration on each slide.';
$string['voicestyle'] = 'Voice style';
$string['voicestyle_aoede'] = 'Aoede (warm, female)';
$string['voicestyle_charon'] = 'Charon (deep, male)';
$string['voicestyle_fenrir'] = 'Fenrir (strong, male)';
$string['voicestyle_help'] = 'Choose a specific voice character for the voiceover. Each voice has a unique tone and style. Female voices: Aoede (warm), Kore (clear), Leda (gentle), Zephyr (bright). Male voices: Charon (deep), Fenrir (strong), Orus (smooth), Puck (friendly).';
$string['voicestyle_kore'] = 'Kore (clear, female)';
$string['voicestyle_leda'] = 'Leda (gentle, female)';
$string['voicestyle_orus'] = 'Orus (smooth, male)';
$string['voicestyle_puck'] = 'Puck (friendly, male)';
$string['voicestyle_zephyr'] = 'Zephyr (bright, female)';
