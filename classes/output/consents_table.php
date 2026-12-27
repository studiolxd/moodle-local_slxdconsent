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

namespace local_slxdconsent\output;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/tablelib.php');

use local_slxdconsent\consent;

/**
 * Table of what each buyer accepted, which can be downloaded in any data format of the site.
 *
 * @package    local_slxdconsent
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class consents_table extends \table_sql {
    /**
     * Constructor.
     *
     * @param \core\url $baseurl
     * @param string $download Data format to download the table in, or empty to show it.
     */
    public function __construct(\core\url $baseurl, string $download = '') {
        parent::__construct('local_slxdconsent');
        $this->is_downloading($download, 'purchase-consents-' . date('Ymd'), get_string('consents', 'local_slxdconsent'));
        $this->show_download_buttons_at([TABLE_P_BOTTOM]);
        $this->define_columns(['timecreated', 'fullname', 'email', 'coursename', 'statements']);
        $this->define_headers([get_string('date'), get_string('fullname'), get_string('email'), get_string('course'),
            get_string('accepted', 'local_slxdconsent')]);
        $this->define_baseurl($baseurl);
        $this->sortable(true, 'timecreated', SORT_DESC);
        $this->no_sorting('statements');
        $this->collapsible(false);
        $names = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $this->set_sql(
            "c.*, u.email, $names",
            '{local_slxdconsent} c JOIN {user} u ON u.id = c.userid',
            '1 = 1'
        );
    }

    /**
     * When it was accepted.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_timecreated(\stdClass $row): string {
        return $this->is_downloading() ? date('Y-m-d H:i:s', (int) $row->timecreated) : userdate($row->timecreated);
    }

    /**
     * The course, as it was named then.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_coursename(\stdClass $row): string {
        return $this->is_downloading() ? (string) $row->coursename : s($row->coursename);
    }

    /**
     * The exact texts accepted.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_statements(\stdClass $row): string {
        $text = consent::plain_text($row->statements);
        return $this->is_downloading() ? $text : nl2br(s($text));
    }
}
