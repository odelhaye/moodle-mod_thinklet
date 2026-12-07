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
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle. If not, see <http://www.gnu.org/licenses/>.

/**
 * Export a Thinklet for review as a standalone HTML document.
 *
 * @package    mod_thinklet
 * @copyright  2026 Olivier Delhaye
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
require('../../config.php');

$id = required_param('id', PARAM_INT);
$cm = get_coursemodule_from_id('thinklet', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$thinklet = $DB->get_record('thinklet', ['id' => $cm->instance], '*', MUST_EXIST);
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/thinklet:manageblocks', $context);
$PAGE->set_context($context);
$PAGE->set_url('/mod/thinklet/export.php', ['id' => $cm->id]);

$blocks = $DB->get_records('thinklet_blocks', ['thinkletid' => $thinklet->id], 'sortorder ASC, id ASC');
$fs = get_file_storage();
$missingfiles = false;

// Only embed raster images from this activity's own file areas. Do not fetch external URLs.
$rendertext = static function($text, $format, $area, $itemid) use ($context, $fs, &$missingfiles) {
    $text = format_text($text ?? '', $format ?? FORMAT_HTML, [
        'context' => $context, 'filter' => false, 'para' => false,
    ]);
    $text = preg_replace_callback('~(["\'])@@PLUGINFILE@@/([^"\']+)\1~',
        static function($match) use ($context, $fs, $area, $itemid, &$missingfiles) {
            $path = rawurldecode(html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $path = explode('?', $path, 2)[0];
            $filename = basename($path);
            $filepath = '/' . ltrim(dirname($path) === '.' ? '' : dirname($path) . '/', '/');
            $file = $fs->get_file($context->id, 'mod_thinklet', $area, $itemid, $filepath, $filename);
            $allowed = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'audio/mpeg', 'audio/mp3'];
            if ($file && !$file->is_directory() && in_array($file->get_mimetype(), $allowed, true)) {
                return $match[1] . 'data:' . $file->get_mimetype() . ';base64,' . base64_encode($file->get_content()) . $match[1];
            }
            $missingfiles = true;
            return $match[1] . '#' . $match[1];
        }, $text);
    return $text;
};

$types = ['stimulus', 'qcm', 'roc', 'openquestion', 'reveal', 'transition'];
$field = static function($label, $value, $html = false) {
    if ($value === null || $value === '') {
        return '';
    }
    return '<div class="field"><h3>' . s($label) . '</h3><div>' . ($html ? $value : nl2br(s((string)$value))) . '</div></div>';
};
$body = '<h1>' . s(format_string($thinklet->name)) . '</h1>';
$body .= $field(get_string('modulename', 'thinklet'), $rendertext($thinklet->intro, $thinklet->introformat, 'intro', 0), true);
$number = 0;
foreach ($blocks as $block) {
    $number++;
    $options = json_decode($block->optionsjson ?? '') ?: new stdClass();
    $type = $block->type;
    $typename = in_array($type, $types, true) ? get_string($type, 'thinklet') : $type;
    $body .= '<section><h2>' . $number . '. ' . s($typename) . ' — ' . s(format_string($block->title ?? '')) . '</h2>';
    if ($type === 'reveal') {
        $body .= $field(get_string('leadtext', 'thinklet'), $rendertext($options->leadtext ?? '',
            $options->leadtextformat ?? FORMAT_HTML, 'blocklead', $block->id), true);
    }
    $body .= $field(get_string('content', 'thinklet'), $rendertext($block->content,
        $block->contentformat, 'blockcontent', $block->id), true);
    if ($type === 'qcm') {
        $selection = ($options->selectiontype ?? 'multiple') === 'single' ? 'selectiontypesingle' : 'selectiontypemultiple';
        $body .= $field(get_string('selectiontype', 'thinklet'), get_string($selection, 'thinklet'));
        $body .= $field(get_string('choices', 'thinklet'), $options->choices ?? '');
    }
    if ($type === 'openquestion') {
        $body .= $field(get_string('initialtext', 'thinklet'), $options->initialtext ?? '');
        $body .= $field(get_string('threshold', 'thinklet'), $options->threshold ?? 40);
    }
    if (in_array($type, ['qcm', 'roc', 'openquestion', 'reveal'], true)) {
        $default = $type === 'openquestion' ? 'showpossiblesolution' : ($type === 'reveal' ? 'showmore' : 'showfeedback');
        $body .= $field(get_string('buttontext', 'thinklet'), $options->buttontext ?? get_string($default, 'thinklet'));
    }
    if (in_array($type, ['qcm', 'roc', 'openquestion'], true)) {
        $body .= $field(get_string('feedback', 'thinklet'), $rendertext($options->feedback ?? '',
            $options->feedbackformat ?? FORMAT_HTML, 'blockfeedback', $block->id), true);
    }
    if (in_array($type, ['stimulus', 'transition'], true)) {
        $body .= $field(get_string('buttonurl', 'thinklet'), $options->buttonurl ?? '');
        if (!empty($options->buttonurl)) {
            $body .= $field(get_string('buttonnewwindow', 'thinklet'), get_string(!empty($options->buttonnewwindow) ? 'yes' : 'no'));
            $body .= $field(get_string('resumebuttontext', 'thinklet'),
                $options->resumeButtonText ?? get_string('resumebuttondefault', 'thinklet'));
        }
        if ($type === 'stimulus') {
            $body .= $field(get_string('enablereturncourse', 'thinklet'), get_string(!empty($options->returncourse) ? 'yes' : 'no'));
            if (!empty($options->returncourse)) {
                $body .= $field(get_string('returncoursetext', 'thinklet'),
                    $options->returncoursetext ?? get_string('returncourse', 'thinklet'));
            }
        }
        $next = $options->buttontext ?? get_string('continue', 'thinklet');
    } else {
        $next = trim($options->nextbuttontext ?? '') ?: get_string('continue', 'thinklet');
    }
    $body .= $field(get_string('nextbuttontext', 'thinklet'), $next);
    $body .= '</section>';
}
$notice = '<p class="notice">' . s(get_string('exportnotice', 'thinklet')) . '</p>';
if ($missingfiles) {
    $notice .= '<p class="notice">' . s(get_string('exportmissingfiles', 'thinklet')) . '</p>';
}
$lang = s(str_replace('_', '-', current_language()));
$html = '<!doctype html><html lang="' . $lang . '"><head><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<title>' . s(format_string($thinklet->name)) . '</title>'
    . '<style>body{font:16px/1.55 system-ui,sans-serif;max-width:900px;margin:2rem auto;padding:0 1rem;color:#222}'
    . 'section{border-top:1px solid #bbb;padding:1rem 0}h2{font-size:1.3rem}h3{font-size:1rem;margin-bottom:.3rem}'
    . '.field{margin:1rem 0}.field h3{color:#0057b8}.field>div{color:#222}img{max-width:100%;height:auto}.notice{background:#f1f3f5;padding:1rem}'
    . '@media print{body{max-width:none}section{break-inside:avoid}}</style></head><body>' . $notice . $body . '</body></html>';
$filename = clean_filename('thinklet-' . $id . '.html');
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $html;
