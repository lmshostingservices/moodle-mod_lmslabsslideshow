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
 * Slideshow - Generate voiceover for a single slide
 * Uses OCR to extract text from slide image, then routes through
 * EssayGraderAI API for Chirp 3 HD TTS with centralized billing.
 *
 * @package    mod_lmslabsslideshow
 * @copyright  2025 AI Grader
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_lmslabsslideshow\external;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/externallib.php');
require_once($CFG->libdir . '/filelib.php');

if (class_exists('\core_external\external_api')) {
    class_alias('\core_external\external_api', '\mod_lmslabsslideshow\external\vo_external_api');
    class_alias('\core_external\external_function_parameters', '\mod_lmslabsslideshow\external\vo_external_function_parameters');
    class_alias('\core_external\external_single_structure', '\mod_lmslabsslideshow\external\vo_external_single_structure');
    class_alias('\core_external\external_value', '\mod_lmslabsslideshow\external\vo_external_value');
} else {
    class_alias('\external_api', '\mod_lmslabsslideshow\external\vo_external_api');
    class_alias('\external_function_parameters', '\mod_lmslabsslideshow\external\vo_external_function_parameters');
    class_alias('\external_single_structure', '\mod_lmslabsslideshow\external\vo_external_single_structure');
    class_alias('\external_value', '\mod_lmslabsslideshow\external\vo_external_value');
}

use context_module;

/**
 * Web service: generate the voiceover for one slide.
 */
class generate_voiceover extends vo_external_api {
    /**
     * @var int LMS Labs credits charged per generated voiceover.
     */
    const CREDITS_PER_VOICEOVER = 5;

    /**
     * Describes the parameters of execute().
     *
     * @return vo_external_function_parameters
     */
    public static function execute_parameters(): vo_external_function_parameters {
        return new vo_external_function_parameters([
            'cmid' => new vo_external_value(PARAM_INT, 'Course module ID'),
            'filename' => new vo_external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW — lossless input, validated by the consuming code.
                'Slide image filename'
            ),
            'customtext' => new vo_external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW — lossless input, validated by the consuming code.
                'Custom voiceover text (optional, skips OCR if provided)',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Generates the voiceover for one slide.
     *
     * @param int $cmid Course module id
     * @param string $filename Slide image file name
     * @param string $customtext Narration text to use instead of the slide's text
     * @return array
     */
    public static function execute(int $cmid, string $filename, string $customtext = ''): array {
        global $CFG, $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'filename' => $filename,
            'customtext' => $customtext,
        ]);

        $cm = get_coursemodule_from_id('lmslabsslideshow', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/lmslabsslideshow:manage', $context);

        $lmslabsslideshow = $DB->get_record('lmslabsslideshow', ['id' => $cm->instance], '*', MUST_EXIST);

        if (empty($lmslabsslideshow->enablevoiceover)) {
            return [
                'success' => false,
                'audioContent' => '',
                'audioType' => '',
                'duration' => 0,
                'ocrtext' => '',
                'error' => get_string('error_voiceovernotenabled', 'lmslabsslideshow'),
            ];
        }

        $aiconfiglib = $CFG->dirroot . '/local/aiconfig/lib.php';
        if (file_exists($aiconfiglib)) {
            require_once($aiconfiglib);
        }

        if (function_exists('local_aiconfig_get_siteid')) {
            $siteid = local_aiconfig_get_siteid('mod_lmslabsslideshow');
        } else {
            $siteid = trim(get_config('mod_lmslabsslideshow', 'siteid') ?? '');
        }
        if (function_exists('local_aiconfig_get_apikey')) {
            $apikey = local_aiconfig_get_apikey('mod_lmslabsslideshow');
        } else {
            $apikey = trim(get_config('mod_lmslabsslideshow', 'apikey') ?? '');
        }

        // Bring your own AI: narration runs on the site's own AI, so LMS Labs credentials are optional.
        $byok = \mod_lmslabsslideshow\byok::uses_voice();
        if ((empty($siteid) || empty($apikey)) && !$byok) {
            return [
                'success' => false,
                'audioContent' => '',
                'audioType' => '',
                'duration' => 0,
                'ocrtext' => '',
                'error' => get_string('error_apinotconfigured', 'lmslabsslideshow'),
            ];
        }

        $fs = get_file_storage();
        $file = $fs->get_file($context->id, 'mod_lmslabsslideshow', 'slideimages', $lmslabsslideshow->id, '/', $params['filename']);
        if (!$file) {
            return [
                'success' => false,
                'audioContent' => '',
                'audioType' => '',
                'duration' => 0,
                'ocrtext' => '',
                'error' => get_string('error_slidenotfound', 'lmslabsslideshow'),
            ];
        }

        $existing = $DB->get_record('lmslabsslideshow_voiceovers', [
            'lmslabsslideshowid' => $lmslabsslideshow->id,
            'filename' => $params['filename'],
        ]);

        $providedtext = trim($params['customtext']);
        $usetext = '';

        if (!empty($providedtext)) {
            $usetext = $providedtext;
        } else if ($existing && !empty($existing->customtext)) {
            $usetext = trim($existing->customtext);
        }

        $voiceid = self::get_chirp_voice_id($lmslabsslideshow->voicelanguage ?: 'en-AU', $lmslabsslideshow->voicestyle ?: 'Aoede');

        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 180, 'CURLOPT_RETURNTRANSFER' => true, 'CURLOPT_SSL_VERIFYPEER' => true]);
        $curl->setHeader(['Content-Type: application/json', 'Accept: application/json']);

        $payload = [
            'siteId' => $siteid,
            'apiKey' => $apikey,
            'languageCode' => $lmslabsslideshow->voicelanguage ?: 'en-AU',
            'voiceId' => $voiceid,
            'voiceGender' => $lmslabsslideshow->voicegender ?: 'female',
            'creditsToUse' => self::CREDITS_PER_VOICEOVER,
        ];

        if (!empty($usetext)) {
            $payload['customText'] = $usetext;
        } else {
            $imagecontent = $file->get_content();
            $mimetype = $file->get_mimetype() ?: 'image/png';
            $imagebase64 = base64_encode($imagecontent);
            $payload['imageData'] = $imagebase64;
            $payload['mimeType'] = $mimetype;
        }

        if ($byok) {
            [$httpcode, $answer] = \mod_lmslabsslideshow\byok::voiceover($payload);
            $response = json_encode($answer);
        } else {
            $url = 'https://lms-labs.com/api/moodle/slideshow/generate-voiceover';
            $response = $curl->post($url, json_encode($payload));
            $info = $curl->get_info();
            $httpcode = isset($info['http_code']) ? $info['http_code'] : 0;
        }

        if ($httpcode < 200 || $httpcode >= 300) {
            $data = json_decode($response, true);
            $error = $data['error'] ?? get_string('error_api', 'lmslabsslideshow', $httpcode);
            self::upsert_voiceover_record(
                $DB,
                $lmslabsslideshow,
                $params['filename'],
                $file->get_contenthash(),
                '',
                $usetext,
                'error',
                0,
                $error,
            );
            return [
                'success' => false,
                'audioContent' => '',
                'audioType' => '',
                'duration' => 0,
                'ocrtext' => '',
                'error' => $error,
            ];
        }

        $data = json_decode($response, true);
        if (!$data || !isset($data['success']) || !$data['success']) {
            $error = $data['error'] ?? get_string('voiceovererror', 'lmslabsslideshow');
            self::upsert_voiceover_record(
                $DB,
                $lmslabsslideshow,
                $params['filename'],
                $file->get_contenthash(),
                '',
                $usetext,
                'error',
                0,
                $error,
            );
            return [
                'success' => false,
                'audioContent' => '',
                'audioType' => '',
                'duration' => 0,
                'ocrtext' => '',
                'error' => $error,
            ];
        }

        if (empty($data['hasText']) || empty($data['audioContent'])) {
            $ocrtext = $data['text'] ?? '';
            self::upsert_voiceover_record(
                $DB,
                $lmslabsslideshow,
                $params['filename'],
                $file->get_contenthash(),
                $ocrtext,
                $usetext,
                'skipped',
                0,
            );
            return [
                'success' => true,
                'audioContent' => '',
                'audioType' => '',
                'duration' => 0,
                'ocrtext' => $ocrtext,
                'error' => get_string('voiceoverskipped', 'lmslabsslideshow'),
            ];
        }

        $ocrtext = $data['text'] ?? '';
        $audiocontent = base64_decode($data['audioContent']);
        $duration = $data['duration'] ?? 0;

        $audiofilename = $params['filename'] . '.ogg';
        $existingaudio = $fs->get_file(
            $context->id,
            'mod_lmslabsslideshow',
            'slidevoiceovers',
            $lmslabsslideshow->id,
            '/',
            $audiofilename
        );
        if ($existingaudio) {
            $existingaudio->delete();
        }

        $filerecord = [
            'contextid' => $context->id,
            'component' => 'mod_lmslabsslideshow',
            'filearea' => 'slidevoiceovers',
            'itemid' => $lmslabsslideshow->id,
            'filepath' => '/',
            'filename' => $audiofilename,
            'timecreated' => time(),
            'timemodified' => time(),
        ];
        $storedfile = $fs->create_file_from_string($filerecord, $audiocontent);
        $audiohash = $storedfile->get_contenthash();

        if (!empty($providedtext)) {
            self::upsert_voiceover_record(
                $DB,
                $lmslabsslideshow,
                $params['filename'],
                $file->get_contenthash(),
                $ocrtext,
                $providedtext,
                'ready',
                $duration,
                '',
                $byok ? 0 : 1,
                $audiohash,
            );
        } else {
            self::upsert_voiceover_record(
                $DB,
                $lmslabsslideshow,
                $params['filename'],
                $file->get_contenthash(),
                $ocrtext,
                '',
                'ready',
                $duration,
                '',
                $byok ? 0 : 1,
                $audiohash,
            );
        }

        return [
            'success' => true,
            'audioContent' => $data['audioContent'],
            'audioType' => $data['audioType'] ?? 'audio/ogg',
            'duration' => (float)$duration,
            'ocrtext' => $ocrtext,
            'error' => '',
        ];
    }

    /**
     * Inserts or updates the voiceover record of a slide.
     *
     * @param \moodle_database $DB Database
     * @param stdClass $lmslabsslideshow Slideshow record
     * @param string $filename Slide image file name
     * @param string $contenthash Slide image content hash
     * @param string $ocrtext Text read from the slide
     * @param string $customtext Custom narration text
     * @param string $status Voiceover status
     * @param int|float $duration Audio duration in seconds
     * @param string $error Error text
     * @param int $credits Credits charged
     * @param string $audiohash Audio content hash
     * @return stdClass The saved record
     */
    private static function upsert_voiceover_record(
        $DB,
        $lmslabsslideshow,
        $filename,
        $contenthash,
        $ocrtext,
        $customtext,
        $status,
        $duration,
        $error = '',
        $credits = 0,
        $audiohash = '',
    ) {
        $existing = $DB->get_record('lmslabsslideshow_voiceovers', [
            'lmslabsslideshowid' => $lmslabsslideshow->id,
            'filename' => $filename,
        ]);

        $record = new \stdClass();
        $record->lmslabsslideshowid = $lmslabsslideshow->id;
        $record->filename = $filename;
        $record->contenthash = $contenthash;
        $record->ocrtext = $ocrtext;
        $record->customtext = $customtext;
        $record->voicelanguage = $lmslabsslideshow->voicelanguage;
        $record->voicegender = $lmslabsslideshow->voicegender;
        $record->voicestyle = $lmslabsslideshow->voicestyle;
        $record->duration = $duration;
        $record->status = $status;
        $record->audiohash = $audiohash;
        $record->errortext = $error;
        $record->creditscharged = $credits;
        $record->timemodified = time();

        if ($existing) {
            $record->id = $existing->id;
            $record->creditscharged = $existing->creditscharged + $credits;
            $DB->update_record('lmslabsslideshow_voiceovers', $record);
        } else {
            $record->timecreated = time();
            $DB->insert_record('lmslabsslideshow_voiceovers', $record);
        }

        return $record;
    }

    /**
     * Builds the Chirp 3 HD voice id for a language and voice.
     *
     * @param string $languagecode Language code
     * @param string $voicename Voice name
     * @return string
     */
    private static function get_chirp_voice_id(string $languagecode, string $voicename): string {
        $languagemappings = [
            'zh-CN' => 'cmn-CN',
            'zh-TW' => 'cmn-TW',
            'zh-HK' => 'yue-HK',
            'nb-NO' => 'no-NO',
            'fil-PH' => 'fil-PH',
        ];

        $mappedcode = $languagemappings[$languagecode] ?? $languagecode;
        return "{$mappedcode}-Chirp3-HD-{$voicename}";
    }

    /**
     * Describes the result of execute().
     *
     * @return vo_external_single_structure
     */
    public static function execute_returns(): vo_external_single_structure {
        return new vo_external_single_structure([
            'success' => new vo_external_value(PARAM_BOOL, 'Success status'),
            'audioContent' => new vo_external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW — lossless input, validated by the consuming code.
                'Base64 encoded audio'
            ),
            'audioType' => new vo_external_value(PARAM_TEXT, 'Audio MIME type'),
            'duration' => new vo_external_value(PARAM_FLOAT, 'Audio duration in seconds'),
            'ocrtext' => new vo_external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW — lossless input, validated by the consuming code.
                'OCR extracted text from slide',
                VALUE_DEFAULT,
                ''
            ),
            'error' => new vo_external_value(PARAM_TEXT, 'Error message if any', VALUE_DEFAULT, ''),
        ]);
    }
}
