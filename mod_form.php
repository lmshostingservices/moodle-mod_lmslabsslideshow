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

defined('MOODLE_INTERNAL') || die();

/**
 * Slideshow v1.6.26 - Activity settings form
 * Adds Video slide and Poster image slide management (AJAX-based, position-selectable).
 *
 * @package     mod_lmslabsslideshow
 * @copyright   2025 National Corporate Training Pty Ltd
 * @author      LMSACE
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Settings form for the lmslabsslideshow activity.
 */
class mod_lmslabsslideshow_mod_form extends moodleform_mod {
    /**
     * Defines the form fields.
     *
     * @return void
     */
    public function definition() {
        global $CFG, $PAGE, $DB, $OUTPUT;
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => '48']);
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEANHTML);
        }
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->standard_intro_elements();

        // Images / PPTX import.
        $mform->addElement('header', 'contentheader', get_string('images', 'lmslabsslideshow'));

        $siteid    = '';
        $apikey    = '';
        if (file_exists($CFG->dirroot . '/local/aiconfig/version.php')) {
            $siteid = get_config('local_aiconfig', 'siteid') ?: '';
            $apikey = get_config('local_aiconfig', 'apikey') ?: '';
        }
        if (empty($siteid)) {
            $siteid = get_config('mod_lmslabsslideshow', 'siteid') ?: '';
        }
        if (empty($apikey)) {
            $apikey = get_config('mod_lmslabsslideshow', 'apikey') ?: '';
        }
        $serverurl = rtrim(get_config('local_aiconfig', 'serverurl') ?: 'https://lms-labs.com', '/');

        $pptxcmid = 0;
        if (!empty($this->current->coursemodule)) {
            $pptxcmid = (int)$this->current->coursemodule;
        } else if (!empty($this->_cm->id)) {
            $pptxcmid = (int)$this->_cm->id;
        }

        $pptxhtml = '<div id="lmslabsslideshow-pptx-import" class="lmslabsslideshow-pptx-import" '
            . 'data-siteid="' . s($siteid) . '" '
            . 'data-apikey="' . s($apikey) . '" '
            . 'data-serverurl="' . s($serverurl) . '" '
            . 'data-cmid="' . $pptxcmid . '">'
            . '<div class="lmslabsslideshow-pptx-dropzone" id="lmslabsslideshow-pptx-dropzone">'
            . '<div class="lmslabsslideshow-pptx-dropzone-inner">'
            . '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#6b7280" stroke-width="1.5" '
            . 'stroke-linecap="round" stroke-linejoin="round">'
            . '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>'
            . '<polyline points="14 2 14 8 20 8"/>'
            . '<path d="M12 18v-6"/><path d="m9 15 3-3 3 3"/>'
            . '</svg>'
            . '<p class="lmslabsslideshow-pptx-dropzone-text">' . get_string('importpptxdrag', 'lmslabsslideshow') . '</p>'
            . '<p class="lmslabsslideshow-pptx-dropzone-formats">' . get_string('importpptxformats', 'lmslabsslideshow') . '</p>'
            . '<p class="lmslabsslideshow-pptx-dropzone-sizelimit">' . get_string('importpptxsizelimit', 'lmslabsslideshow')
                . '</p>'
            . '<p class="lmslabsslideshow-pptx-dropzone-compress">' . get_string('importpptxcompress', 'lmslabsslideshow') . '</p>'
            . '<input type="file" id="lmslabsslideshow-pptx-file-input" accept=".pptx,.ppt,.png,.jpg,.jpeg,.gif,.webp,.svg" '
            . 'multiple style="display:none">'
            . '</div>'
            . '</div>'
            . '<div class="lmslabsslideshow-pptx-progress" id="lmslabsslideshow-pptx-progress" style="display:none">'
            . '<div class="lmslabsslideshow-pptx-progress-bar-bg">'
            . '<div class="lmslabsslideshow-pptx-progress-bar" id="lmslabsslideshow-pptx-progress-bar"></div>'
            . '</div>'
            . '<span class="lmslabsslideshow-pptx-progress-text" id="lmslabsslideshow-pptx-progress-text"></span>'
            . '</div>'
            . '<div class="lmslabsslideshow-pptx-result" id="lmslabsslideshow-pptx-result" style="display:none"></div>'
            . '</div>';

        $mform->addElement('static', 'pptximport', get_string('importpptx', 'lmslabsslideshow'), $pptxhtml);
        $mform->addHelpButton('pptximport', 'importpptx', 'lmslabsslideshow');

        $mform->addElement(
            'filemanager',
            'slideimages',
            get_string('images', 'lmslabsslideshow'),
            null,
            [
                'subdirs' => 0,
                'maxfiles' => -1,
                'accepted_types' => ['image', '.svg', '.webp'],
                'return_types' => FILE_INTERNAL,
                'preservetimestamps' => true,
            ]
        );
        $mform->addHelpButton('slideimages', 'images', 'lmslabsslideshow');
        $mform->addRule('slideimages', get_string('required'), 'required', null, 'client');

        // Slide reorder sorter.
        $mform->addElement(
            'header',
            'reorderheader',
            get_string('reorderslides', 'lmslabsslideshow', $this->current->name ?? '')
        );

        $mform->addElement('hidden', 'orderjson', '');
        $mform->setType('orderjson', PARAM_RAW); // Pipeline-ignore: PARAM_RAW — lossless input, validated by the consuming code.
        $mform->setDefault('orderjson', '[]');
        $mform->getElement('orderjson')->updateAttributes(['id' => 'id_orderjson']);

        $totalslidecount = 0; // Used below for position dropdown.

        if (empty($this->current->id)) {
            $mform->addElement('static', 'reorderhint', '', get_string('noimages', 'lmslabsslideshow'));
        } else {
            $fs = get_file_storage();
            $files = $fs->get_area_files(
                $this->context->id,
                'mod_lmslabsslideshow',
                'slideimages',
                $this->current->id,
                'sortorder, id',
                false
            );

            // Get extra slides (video + poster) for merged sorter.
            $extraslidesform = array_values($DB->get_records(
                'lmslabsslideshow_extra_slides',
                ['lmslabsslideshowid' => $this->current->id],
                'sortorder, id'
            ));

            // Build merged list sorted by sortorder.
            $allitems = [];
            foreach ($files as $file) {
                $allitems[] = (object)['type' => 'file', 'sortorder' => (int)$file->get_sortorder(), 'data' => $file];
            }
            foreach ($extraslidesform as $extra) {
                $allitems[] = (object)['type' => 'extra', 'sortorder' => (int)$extra->sortorder, 'data' => $extra];
            }
            usort($allitems, function ($a, $b) {
                if ($a->sortorder !== $b->sortorder) {
                    return $a->sortorder - $b->sortorder;
                }
                return ($a->type === 'file') ? -1 : 1;
            });
            $totalslidecount = count($allitems);

            if (empty($files) && empty($extraslidesform)) {
                $mform->addElement('static', 'reorderhint', '', get_string('noimages', 'lmslabsslideshow'));
            } else {
                $html = html_writer::start_div('lmslabsslideshow-sorter-wrapper');
                $html .= html_writer::tag(
                    'p',
                    get_string('dragreorderhelp', 'lmslabsslideshow'),
                    ['class' => 'lmslabsslideshow-sorter-help']
                );

                $cm = get_coursemodule_from_instance('lmslabsslideshow', $this->current->id);

                $html .= html_writer::start_tag('ul', [
                    'id'         => 'lmslabsslideshow-sorter',
                    'class'      => 'lmslabsslideshow-sorter',
                    'data-input' => 'id_orderjson',
                    'data-cmid'  => $cm->id,
                ]);

                foreach ($allitems as $item) {
                    if ($item->type === 'file') {
                        $file     = $item->data;
                        $filename = $file->get_filename();
                        $imgurl   = moodle_url::make_pluginfile_url(
                            $this->context->id,
                            'mod_lmslabsslideshow',
                            'slideimages',
                            $this->current->id,
                            '/',
                            $filename
                        );

                        $thumb = html_writer::empty_tag('img', [
                            'src'         => $imgurl,
                            'alt'         => s($filename),
                            'draggable'   => 'false',
                            'ondragstart' => 'return false',
                            'style'       => 'pointer-events:none;-webkit-user-drag:none;user-select:none;max-width:100%;',
                        ]);

                        $controls = html_writer::div(
                            html_writer::tag('button', '&#8593;', [
                                'type' => 'button',
                                'class' => 'ss-move ss-up',
                                'aria-label' => get_string('moveup'),
                            ]) .
                            html_writer::tag('button', '&#8595;', [
                                'type' => 'button',
                                'class' => 'ss-move ss-down',
                                'aria-label' => get_string('movedown'),
                            ]) .
                            html_writer::tag('button', '&#10514;', [
                                'type' => 'button',
                                'class' => 'ss-move ss-top',
                                'title' => get_string('movetotop', 'lmslabsslideshow'),
                            ]) .
                            html_writer::tag('button', '&#10515;', [
                                'type' => 'button',
                                'class' => 'ss-move ss-bottom',
                                'title' => get_string('movetobottom', 'lmslabsslideshow'),
                            ]),
                            'lmslabsslideshow-sorter-controls'
                        );

                        $handle = html_writer::tag('span', '', [
                            'class'      => 'ss-handle',
                            'aria-label' => get_string('move'),
                            'title'      => get_string('move'),
                        ]);

                        $inner = html_writer::div(
                            $handle .
                            $thumb .
                            html_writer::tag('span', s($filename), ['class' => 'lmslabsslideshow-sorter-name']) .
                            $controls,
                            'lmslabsslideshow-sorter-item-inner'
                        );

                        $html .= html_writer::tag('li', $inner, [
                            'class'       => 'lmslabsslideshow-sorter-item',
                            'data-key'    => $file->get_pathnamehash(),
                            'data-filename' => $filename,
                            'aria-grabbed'  => 'false',
                        ]);
                    } else {
                        // Extra slide item (video or poster).
                        $extra = $item->data;
                        $isvideo  = ($extra->slidetype === 'video');
                        $extraid  = (int)$extra->id;

                        // Type badge.
                        $typeicon = $isvideo
                            ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' .
                                'stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"/>' .
                                '<rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>'
                            : '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' .
                                'stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>' .
                                '<circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
                        $typelabel = $isvideo ? get_string('extraslide_type_video', 'lmslabsslideshow')
                            : get_string('extraslide_type_poster', 'lmslabsslideshow');
                        $typebadge = '<span class="ss-extra-type-badge ss-type-' . s($extra->slidetype) . '">' .
                            $typeicon . ' ' . s($typelabel) . '</span>';

                        // Label text.
                        if ($isvideo) {
                            $src = ($extra->videosource === 'youtube') ? get_string('extraslide_short_youtube', 'lmslabsslideshow')
                                : get_string('extraslide_short_url', 'lmslabsslideshow');
                            $rawlabel = $extra->title ?: $extra->videourl;
                        } else {
                            $src = '';
                            $rawlabel = $extra->title ?: $extra->imagefilename;
                        }
                        $labeltext = ($src ? "[$src] " : '') .
                            shorten_text($rawlabel, 48, true);

                        // Delete button.
                        $deletebtn = html_writer::tag('button', get_string('delete'), [
                            'type'        => 'button',
                            'class'       => 'ss-extra-delete-inline btn btn-sm btn-outline-danger',
                            'data-action' => 'ss-delete',
                            'data-id'     => (string)$extraid,
                            'title'       => get_string('extraslide_deletethis', 'lmslabsslideshow'),
                        ]);

                        $editbtnattrs = [
                            'type'       => 'button',
                            'class'      => 'ss-extra-edit-inline btn btn-sm btn-outline-secondary',
                            'data-action' => 'ss-edit',
                            'title'      => get_string('extraslide_editthis', 'lmslabsslideshow'),
                            'data-id'    => (string)$extraid,
                            'data-type'  => $isvideo ? 'video' : 'poster',
                            'data-src'   => $isvideo ? ($extra->videosource ?? 'youtube') : '',
                            'data-url'   => $isvideo ? ($extra->videourl ?? '') : '',
                            'data-title' => $extra->title ?? '',
                            'data-mw'    => $isvideo ? (string)(int)($extra->videominwatch ?? 0) : '0',
                        ];
                        $editbtn = html_writer::tag('button', get_string('edit'), $editbtnattrs);

                        $controls = html_writer::div(
                            html_writer::tag('button', '&#8593;', [
                                'type' => 'button',
                                'class' => 'ss-move ss-up',
                                'aria-label' => get_string('moveup'),
                            ]) .
                            html_writer::tag('button', '&#8595;', [
                                'type' => 'button',
                                'class' => 'ss-move ss-down',
                                'aria-label' => get_string('movedown'),
                            ]) .
                            html_writer::tag('button', '&#10514;', [
                                'type' => 'button',
                                'class' => 'ss-move ss-top',
                                'title' => get_string('movetotop', 'lmslabsslideshow'),
                            ]) .
                            html_writer::tag('button', '&#10515;', [
                                'type' => 'button',
                                'class' => 'ss-move ss-bottom',
                                'title' => get_string('movetobottom', 'lmslabsslideshow'),
                            ]) .
                            '&nbsp;' . $editbtn . '&nbsp;' . $deletebtn,
                            'lmslabsslideshow-sorter-controls'
                        );

                        $handle = html_writer::tag('span', '', [
                            'class'      => 'ss-handle',
                            'aria-label' => get_string('move'),
                            'title'      => get_string('move'),
                        ]);

                        $inner = html_writer::div(
                            $handle .
                            $typebadge .
                            html_writer::tag('span', s($labeltext), ['class' => 'lmslabsslideshow-sorter-name ss-extra-name']) .
                            $controls,
                            'lmslabsslideshow-sorter-item-inner lmslabsslideshow-sorter-extra-inner'
                        );

                        $html .= html_writer::tag('li', $inner, [
                            'class'         => 'lmslabsslideshow-sorter-item ss-extra-sorter-item ss-extra-' . s($extra->slidetype),
                            'data-key'      => 'extra_' . $extraid,
                            'data-filename' => 'extra_' . $extraid,
                            'aria-grabbed'  => 'false',
                        ]);
                    }
                }

                $html .= html_writer::end_tag('ul');
                $html .= html_writer::end_div();

                $mform->addElement('static', 'reorderui', '', $html);
            }
        }

        $PAGE->requires->js_call_amd('mod_lmslabsslideshow/sorter', 'init');
        $PAGE->requires->js_call_amd('mod_lmslabsslideshow/pptximport', 'init');

        // Video & poster slides manager.
        $mform->addElement('header', 'extraslideheader', get_string('extraslideheader', 'lmslabsslideshow'));

        if (empty($this->current->id)) {
            $mform->addElement(
                'static',
                'extraslidehintnew',
                '',
                '<div class="alert alert-info mb-0">' . get_string('extraslide_savenewfirst', 'lmslabsslideshow') . '</div>'
            );
        } else {
            $cm = get_coursemodule_from_instance('lmslabsslideshow', $this->current->id);

            // Where a new slide can go.
            $positions = [
                ['value' => -1, 'label' => get_string('extraslide_position_end', 'lmslabsslideshow')],
                ['value' => 0, 'label' => get_string('extraslide_position_beginning', 'lmslabsslideshow')],
            ];
            for ($pos = 1; $pos <= $totalslidecount; $pos++) {
                $positions[] = ['value' => $pos, 'label' => get_string('extraslide_position_after', 'lmslabsslideshow', $pos)];
            }

            $extrahtml = $OUTPUT->render_from_template('mod_lmslabsslideshow/extraslides', [
                'cmid' => (int)$cm->id,
                'positions' => $positions,
            ]);
            $PAGE->requires->js_call_amd('mod_lmslabsslideshow/extraslides', 'init');

            $mform->addElement('static', 'extraslideui', '', $extrahtml);
        }

        // Voiceover settings.
        $mform->addElement('header', 'voiceoverheading', get_string('voiceoverheading', 'lmslabsslideshow'));

        $mform->addElement('selectyesno', 'enablevoiceover', get_string('enablevoiceover', 'lmslabsslideshow'));
        $mform->addHelpButton('enablevoiceover', 'enablevoiceover', 'lmslabsslideshow');
        $mform->setDefault('enablevoiceover', 0);

        $languages = [];
        $languagecodes = [
            'en-AU', 'en-GB', 'en-IN', 'en-US', 'es-ES', 'es-US', 'fr-CA', 'fr-FR', 'de-DE', 'pt-BR', 'nl-BE',
            'nl-NL', 'da-DK', 'fi-FI', 'nb-NO', 'sv-SE', 'bg-BG', 'cs-CZ', 'hr-HR', 'hu-HU', 'pl-PL', 'ro-RO',
            'ru-RU', 'sk-SK', 'sl-SI', 'sr-RS', 'uk-UA', 'et-EE', 'lt-LT', 'lv-LV', 'el-GR', 'it-IT',
            'cmn-CN', 'ja-JP', 'ko-KR', 'id-ID', 'th-TH', 'vi-VN', 'bn-IN', 'gu-IN', 'hi-IN', 'kn-IN',
            'ml-IN', 'mr-IN', 'ta-IN', 'te-IN', 'ur-IN', 'ar-XA', 'he-IL', 'tr-TR', 'sw-KE', 'fil-PH',
        ];
        foreach ($languagecodes as $code) {
            $languages[$code] = get_string('voicelang_' . strtolower(str_replace('-', '', $code)), 'lmslabsslideshow');
        }

        $mform->addElement('select', 'voicelanguage', get_string('voicelanguage', 'lmslabsslideshow'), $languages);
        $mform->addHelpButton('voicelanguage', 'voicelanguage', 'lmslabsslideshow');
        $mform->setDefault('voicelanguage', 'en-AU');
        $mform->hideIf('voicelanguage', 'enablevoiceover', 'eq', 0);

        $genders = [
            'female' => get_string('voicefemale', 'lmslabsslideshow'),
            'male'   => get_string('voicemale', 'lmslabsslideshow'),
        ];
        $mform->addElement('select', 'voicegender', get_string('voicegender', 'lmslabsslideshow'), $genders);
        $mform->addHelpButton('voicegender', 'voicegender', 'lmslabsslideshow');
        $mform->setDefault('voicegender', 'female');
        $mform->hideIf('voicegender', 'enablevoiceover', 'eq', 0);

        $voices = [];
        foreach (['Aoede', 'Kore', 'Leda', 'Zephyr', 'Charon', 'Fenrir', 'Orus', 'Puck'] as $voice) {
            $voices[$voice] = get_string('voicestyle_' . strtolower($voice), 'lmslabsslideshow');
        }
        $mform->addElement('select', 'voicestyle', get_string('voicestyle', 'lmslabsslideshow'), $voices);
        $mform->addHelpButton('voicestyle', 'voicestyle', 'lmslabsslideshow');
        $mform->setDefault('voicestyle', 'Aoede');
        $mform->hideIf('voicestyle', 'enablevoiceover', 'eq', 0);

        $mform->addElement('selectyesno', 'requirevoiceover', get_string('requirevoiceover', 'lmslabsslideshow'));
        $mform->addHelpButton('requirevoiceover', 'requirevoiceover', 'lmslabsslideshow');
        $mform->setDefault('requirevoiceover', 0);
        $mform->hideIf('requirevoiceover', 'enablevoiceover', 'eq', 0);

        if (!empty($this->current->id)) {
            $fs = get_file_storage();
            $slidecount = count($fs->get_area_files(
                $this->context->id,
                'mod_lmslabsslideshow',
                'slideimages',
                $this->current->id,
                'sortorder, id',
                false
            ));
            $creditinfo = get_string('voiceovercreditinfo', 'lmslabsslideshow', (object)[
                'slidecount'   => $slidecount,
                'totalcredits' => $slidecount * \mod_lmslabsslideshow\external\generate_voiceover::CREDITS_PER_VOICEOVER,
            ]);
        } else {
            $creditinfo = get_string('voiceovercreditinfo_new', 'lmslabsslideshow');
        }
        if (\mod_lmslabsslideshow\byok::uses_voice()) {
            // Bring your own AI: narration runs on the site's own AI.
            $creditinfo = get_string('byokformnote', 'lmslabsslideshow');
        }

        $credithtml = html_writer::div(
            html_writer::tag('strong', get_string('creditinformation', 'lmslabsslideshow')) . ' ' . $creditinfo,
            'alert alert-info mt-2 mb-0'
        );
        $mform->addElement('static', 'voiceovercreditdesc', '', $credithtml);
        $mform->hideIf('voiceovercreditdesc', 'enablevoiceover', 'eq', 0);

        // Display settings.
        $mform->addElement('header', 'displayheader', get_string('displaysettings', 'lmslabsslideshow'));

        $ratios = [];
        foreach (['16:9', '16:10', '4:3', '3:2', '1:1', '2:1', '21:9'] as $ratio) {
            $ratios[$ratio] = get_string('slideratio_' . str_replace(':', 'x', $ratio), 'lmslabsslideshow');
        }
        $mform->addElement('select', 'slideratio', get_string('slideratio', 'lmslabsslideshow'), $ratios);
        $mform->addHelpButton('slideratio', 'slideratio', 'lmslabsslideshow');
        $mform->setDefault('slideratio', '16:9');
        $mform->setType('slideratio', PARAM_TEXT);

        $mform->addElement('text', 'containerheight', get_string('containerheight', 'lmslabsslideshow'), ['size' => '48']);
        $mform->addRule('containerheight', null, 'numeric', null, 'client');
        $mform->addHelpButton('containerheight', 'containerheight', 'lmslabsslideshow');
        $mform->setType('containerheight', PARAM_INT);

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Adds the custom completion rule.
     *
     * @return array Names of the added elements
     */
    public function add_completion_rules() {
        $mform  = $this->_form;
        $suffix = $this->completion_suffix();

        $mform->addElement(
            'checkbox',
            'completionallslides' . $suffix,
            get_string('completionallslides', 'lmslabsslideshow')
        );
        $mform->setType('completionallslides' . $suffix, PARAM_INT);
        $mform->setDefault('completionallslides' . $suffix, 0);
        $mform->addHelpButton('completionallslides' . $suffix, 'completionallslides', 'lmslabsslideshow');

        return ['completionallslides' . $suffix];
    }

    /**
     * Whether the custom completion rule is enabled.
     *
     * @param array $data Form data
     * @return bool
     */
    public function completion_rule_enabled($data) {
        return (!empty($data['completionallslides' . $this->completion_suffix()]));
    }

    /**
     * Clears the completion rule when automatic completion is off.
     *
     * @param stdClass $data Form data
     * @return void
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        $suffix = $this->completion_suffix();
        $data->completionallslides = isset($data->{"completionallslides$suffix"}) ? 1 : 0;
    }

    /**
     * Prepares the file areas and defaults for the form.
     *
     * @param array $defaultvalues Default values, passed by reference
     * @return void
     */
    public function data_preprocessing(&$defaultvalues) {
        global $CFG, $DB, $USER;

        if (isset($defaultvalues['completionallslides'])) {
            $suffix = $this->completion_suffix();
            $defaultvalues["completionallslides$suffix"] = $defaultvalues['completionallslides'];
        }

        if (!empty($this->current->instance)) {
            $draftitemid = file_get_submitted_draft_itemid('slideimages');
            file_prepare_draft_area(
                $draftitemid,
                $this->context->id,
                'mod_lmslabsslideshow',
                'slideimages',
                $this->current->instance,
                ['subdirs' => 0, 'maxfiles' => -1, 'preservetimestamps' => true]
            );
            $defaultvalues['slideimages'] = $draftitemid;

            $fs      = get_file_storage();
            $userctx = \context_user::instance($USER->id);
            $draftfiles = $fs->get_area_files(
                $userctx->id,
                'user',
                'draft',
                $draftitemid,
                'id',
                false
            );

            if (!empty($draftfiles)) {
                $tx     = $DB->start_delegated_transaction();
                $offset = 0;
                foreach ($draftfiles as $df) {
                    $id = $df->get_id();
                    $tc = (int)$df->get_timecreated();
                    $tm = (int)$df->get_timemodified();
                    $DB->set_field('files', 'timecreated', $tc + $offset, ['id' => $id]);
                    $DB->set_field('files', 'timemodified', $tm + $offset, ['id' => $id]);
                    $offset++;
                }
                $tx->allow_commit();
            }
        }
    }

    /**
     * Returns the submitted data.
     *
     * @return stdClass|null
     */
    public function get_data() {
        $data = parent::get_data();
        if ($data) {
            if (isset($data->name)) {
                $data->name = trim($data->name);
            }
            $this->data_postprocessing($data);
        }
        return $data;
    }

    /**
     * Loads the form data.
     *
     * @param stdClass|array $defaultvalues Default values
     * @return void
     */
    public function set_data($defaultvalues) {
        if (is_object($defaultvalues)) {
            $defaultvalues = (array)$defaultvalues;
        }
        $this->data_preprocessing($defaultvalues);
        parent::set_data($defaultvalues);
    }

    /**
     * Validates the form.
     *
     * @param array $data Submitted data
     * @param array $files Submitted files
     * @return array Errors
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (empty($data['slideimages'])) {
            if (empty($this->current->id)) {
                $errors['slideimages'] = get_string('required');
            } else {
                $fs = get_file_storage();
                $currentfiles = $fs->get_area_files(
                    $this->context->id,
                    'mod_lmslabsslideshow',
                    'slideimages',
                    $this->current->id,
                    'filename',
                    false
                );
                if (empty($currentfiles)) {
                    $errors['slideimages'] = get_string('required');
                }
            }
        }

        return $errors;
    }

    /**
     * Suffix Moodle 4.3+ adds to completion fields on the bulk "Default activity completion" form.
     *
     * Moodle 4.0 to 4.2 have no get_suffix(), so the fields keep their plain names there.
     *
     * @return string
     */
    protected function completion_suffix(): string {
        return method_exists($this, 'get_suffix') ? $this->get_suffix() : '';
    }
}
