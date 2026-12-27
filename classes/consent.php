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

namespace local_slxdconsent;

/**
 * What a buyer accepts before paying: the statements shown and the record of their acceptance.
 *
 * The page that takes the payment (a theme, another plugin) shows statements() and, before paying, calls the web service
 * local_slxdconsent_record, which stores the text this class gives, never one sent by the browser.
 *
 * @package    local_slxdconsent
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class consent {
    /** @var string The table. */
    public const TABLE = 'local_slxdconsent';

    /** @var string The terms and conditions. */
    public const TERMS = 'terms';

    /** @var string Starting at once, knowing that the right of withdrawal is lost. */
    public const WITHDRAWAL = 'withdrawal';

    /**
     * The statements a buyer has to accept, in the current language.
     *
     * The terms are accepted by paying: a sentence beside the button that pays. Losing the right of withdrawal takes an
     * express consent: a checkbox, unticked.
     *
     * @return array[] name, text (HTML) and checkbox (whether the buyer has to tick it), in order.
     */
    public static function statements(): array {
        $statements = [];
        $url = trim((string) get_config('local_slxdconsent', 'termsurl'));
        if ($url !== '') {
            $statements[] = [
                'name' => self::TERMS,
                'text' => get_string('statement_terms', 'local_slxdconsent', (new \core\url($url))->out()),
                'checkbox' => false,
            ];
        }
        if (get_config('local_slxdconsent', 'withdrawal')) {
            $statements[] = [
                'name' => self::WITHDRAWAL,
                'text' => get_string('statement_withdrawal', 'local_slxdconsent'),
                'checkbox' => true,
            ];
        }
        return $statements;
    }

    /**
     * Stores that a user accepts every statement for a payment.
     *
     * @param int $userid
     * @param string $component Component of what is paid.
     * @param string $paymentarea
     * @param int $itemid
     * @param string[] $accepted Names of the statements accepted.
     * @return int The record's id.
     * @throws \core\exception\moodle_exception When one is missing or there is nothing to pay with that id.
     */
    public static function record(int $userid, string $component, string $paymentarea, int $itemid, array $accepted): int {
        global $DB;
        $statements = self::statements();
        if (!$statements || array_diff(array_column($statements, 'name'), $accepted)) {
            throw new \core\exception\moodle_exception('missingstatement', 'local_slxdconsent');
        }
        // It throws if there is no such payment.
        \core_payment\helper::get_payable($component, $paymentarea, $itemid);

        $course = str_starts_with($component, 'enrol_')
            ? $DB->get_record_sql(
                'SELECT c.id, c.fullname FROM {course} c JOIN {enrol} e ON e.courseid = c.id WHERE e.id = :id',
                ['id' => $itemid]
            )
            : false;
        return $DB->insert_record(self::TABLE, (object) [
            'userid' => $userid,
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'courseid' => $course ? $course->id : 0,
            'coursename' => $course ? $course->fullname : null,
            'statements' => json_encode($statements, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'lang' => current_language(),
            'timecreated' => time(),
        ]);
    }

    /**
     * What a user accepted last for the enrolment that is active in a course.
     *
     * @param int $userid
     * @param int $courseid
     * @return \stdClass|null The record, its statements as a list of names; null if the user is not enrolled by it.
     */
    public static function get_for_enrolment(int $userid, int $courseid): ?\stdClass {
        global $DB;
        $records = $DB->get_records_sql(
            "SELECT c.*
               FROM {local_slxdconsent} c
               JOIN {enrol} e ON e.id = c.itemid AND e.courseid = c.courseid
               JOIN {user_enrolments} ue ON ue.enrolid = e.id AND ue.userid = c.userid
              WHERE c.userid = :userid AND c.courseid = :courseid AND c.component = " . $DB->sql_concat("'enrol_'", 'e.enrol') . "
           ORDER BY c.id DESC",
            ['userid' => $userid, 'courseid' => $courseid],
            0,
            1
        );
        $record = reset($records);
        if (!$record) {
            return null;
        }
        $record->names = array_column(json_decode($record->statements, true), 'name');
        return $record;
    }

    /**
     * The texts of a record, as plain text.
     *
     * @param string $statements The record's JSON.
     * @return string One statement per line.
     */
    public static function plain_text(string $statements): string {
        return implode("\n", array_map(
            fn(array $statement) => trim(html_to_text($statement['text'], 0)),
            json_decode($statements, true) ?: []
        ));
    }
}
