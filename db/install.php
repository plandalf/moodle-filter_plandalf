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
 * Enable the filter at installation.
 *
 * @package    filter_plandalf
 * @copyright  2026 Mitchell Flindell
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Enable new installations without resetting later administrator choices.
 */
function xmldb_filter_plandalf_install(): void {
    global $CFG;
    require_once($CFG->libdir . '/filterlib.php');
    filter_set_global_state('plandalf', TEXTFILTER_ON);
}
