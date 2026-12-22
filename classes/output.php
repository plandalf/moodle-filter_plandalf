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
 * Prepare filter data and load the browser script.
 *
 * @package    filter_plandalf
 * @copyright  2026 Mitchell Flindell
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace filter_plandalf;

use core\hook\output\before_footer_html_generation;

/**
 * Shared output for all instances on the page.
 */
final class output {
    /** @var string Only HTTPS subdomains of Plandalf are usable. */
    public const HOST = '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+plandalf\.dev\z/';

    /** @var string Default SDK host. */
    public const DEFAULT_HOST = 'admin.plandalf.dev';

    /** @var bool A configured filter requested the SDK. */
    private static bool $needed = false;

    /** @var bool Prevent duplicate scripts. */
    private static bool $sent = false;

    /**
     * Build an escaped-by-template element.
     *
     * @param string $kind Tag name.
     * @param array $values Parsed fields.
     * @return array
     */
    public static function context(string $kind, array $values): array {
        $type = ['checkout' => 'button', 'embed' => 'checkout', 'timer' => 'timer'][$kind];
        $frames = $kind === 'timer' ? ['inline', 'bar', 'banner'] : ['modal', 'slideout', 'bottom', 'fullscreen'];
        $frame = $values['frame'] ?? $frames[0];
        $mode = $values['mode'] ?? (get_config('filter_plandalf', 'mode') === 'test' ? 'test' : 'live');
        if (
            ($values['slug'] ?? '') === '' || !in_array($mode, ['test', 'live'], true)
                || !in_array($frame, $frames, true)
        ) {
            return [];
        }
        self::$needed = true;
        return [
            $type => true,
            'slug' => $values['slug'],
            'mode' => $mode,
            'frame' => $frame,
            'label' => ($values['label'] ?? '') === '' ? get_string('buy', 'filter_plandalf') : $values['label'],
            'size' => $values['size'] ?? '',
            'apply' => $values['timer'] ?? '',
        ];
    }

    /**
     * Append the script once after page content.
     *
     * @param before_footer_html_generation $hook Footer event.
     */
    public static function footer(before_footer_html_generation $hook): void {
        global $CFG;
        if (self::$sent) {
            return;
        }
        $host = get_config('filter_plandalf', 'host');
        if ($host === false) {
            $host = self::DEFAULT_HOST;
        }
        if (!preg_match(self::HOST, $host) || trim($host) !== $host) {
            return;
        }
        self::$sent = true;
        if (!self::$needed && !get_config('filter_plandalf', 'sitewide')) {
            // Cached markup or a later fragment may bypass this request's filter.
            $hook->add_html(\html_writer::tag('script', '', [
                'src' => $CFG->wwwroot . '/filter/plandalf/watch.js',
                'data-host' => $host,
                'defer' => 'defer',
            ]));
            return;
        }
        $hook->add_html(\html_writer::tag('script', '', [
            'src' => 'https://' . $host . '/js/plandalf-sdk.js',
            'async' => 'async',
        ]));
    }
}
