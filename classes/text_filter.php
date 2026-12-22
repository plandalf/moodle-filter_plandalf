<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Render Plandalf tags in filtered HTML.
 *
 * @package    filter_plandalf
 * @copyright  2026 Mitchell Flindell
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace filter_plandalf;

/**
 * Process only text, preserving the original HTML outside matched tags.
 */
final class text_filter extends \core_filters\text_filter {
    /** @var array Accepted fields per tag. */
    private const FIELDS = [
        'checkout' => ['slug', 'label', 'frame', 'mode', 'size', 'timer'],
        'embed' => ['slug', 'mode'],
        'timer' => ['slug', 'frame'],
    ];

    /**
     * Leave titles and other plain strings alone.
     *
     * @param string $text Plain text.
     * @param array $options Filter options.
     * @return string
     */
    public function filter_stage_string(string $text, array $options): string {
        return $text;
    }

    /**
     * Replace valid tags in formatted text.
     *
     * @param string $text HTML input.
     * @param array $options Filter options.
     * @return string
     */
    public function filter($text, array $options = []) {
        if (!is_string($text) || !str_contains($text, '{')) {
            return $text;
        }
        // Consume quoted attributes as a unit, even if they contain a greater-than sign.
        $attributes = <<<'REGEX'
        (?:[^"'>]++|"[^"]*"|'[^']*')*
        REGEX;
        $tag = '\{(?:[^<{}]++|</?span\b' . $attributes . '>)*\}';
        $pattern = '~<!--.*?(?:-->|$)'
            . '|<(script|style|textarea)\b' . $attributes . '>.*?(?:</\1\s*>|$)'
            . '|<p>\s*(' . $tag . ')\s*</p>'
            . '|<(/?)(pre|code)\b' . $attributes . '>'
            . '|<[a-z!/?]' . $attributes . '(?:>|$)'
            . '|(' . $tag . ')~is';
        $depth = 0;
        return preg_replace_callback($pattern, function ($match) use (&$depth) {
            global $OUTPUT;
            if (!empty($match[4])) {
                $depth = max(0, $depth + ($match[3] === '/' ? -1 : 1));
            }
            if ($depth) {
                return $match[0];
            }
            $tag = $match[5] ?? $match[2] ?? '';
            if ($tag === '') {
                return $match[0];
            }
            $context = $this->parse($tag);
            if (!$context) {
                return $match[0];
            }
            $html = trim($OUTPUT->render_from_template('filter_plandalf/element', $context));
            if (!empty($match[2]) && isset($context['button'])) {
                return '<p>' . $html . '</p>';
            }
            return $html;
        }, $text) ?? $text;
    }

    /**
     * Require a complete sequence of unique quoted fields.
     *
     * @param string $tag Original tag.
     * @return array Template context or an empty array for invalid input.
     */
    private function parse(string $tag): array {
        $depth = 0;
        $plain = preg_replace_callback('~</?span\b[^<>]*>~i', function ($match) use (&$depth) {
            $depth += $match[0][1] === '/' ? -1 : 1;
            return $depth < 0 ? '<' : '';
        }, $tag);
        if ($depth || str_contains($plain, '<')) {
            return [];
        }
        $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = str_replace("\u{00a0}", ' ', substr($plain, 1, -1));
        if (!preg_match('/^plandalf-(checkout|embed|timer)\s/', $plain, $head)) {
            return [];
        }
        $kind = $head[1];
        $rest = trim(substr($plain, strlen($head[0])));
        $field = <<<'REGEX'
        /^([a-z]+)\s*=\s*(?:"([^"]*)"|'([^']*)'|“([^”]*)”|‘([^’]*)’)(?:\s+|$)/u
        REGEX;
        $values = [];
        while ($rest !== '') {
            if (
                !preg_match($field, $rest, $pair) || isset($values[$pair[1]])
                    || !in_array($pair[1], self::FIELDS[$kind], true)
            ) {
                return [];
            }
            $values[$pair[1]] = trim(end($pair));
            $rest = substr($rest, strlen($pair[0]));
        }
        return output::context($kind, $values);
    }
}
