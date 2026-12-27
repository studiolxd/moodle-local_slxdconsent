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
 * What each buyer accepted before paying: list and download.
 *
 * @package    local_slxdconsent
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$download = optional_param('download', '', PARAM_ALPHA);
admin_externalpage_setup('local_slxdconsent_consents');

$table = new \local_slxdconsent\output\consents_table(new \core\url('/local/slxdconsent/index.php'), $download);
if ($table->is_downloading()) {
    $table->out(0, false);
    exit;
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('consents', 'local_slxdconsent'));
$table->out(50, true);
echo $OUTPUT->footer();
