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

namespace local_slxdconsent\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_slxdconsent\consent;

/**
 * Privacy provider of local_slxdconsent. The records are in the system context.
 *
 * @package    local_slxdconsent
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(consent::TABLE, [
            'userid' => 'privacy:metadata:userid',
            'coursename' => 'privacy:metadata:coursename',
            'statements' => 'privacy:metadata:statements',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata');
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        if ($DB->record_exists(consent::TABLE, ['userid' => $userid])) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context() instanceof \core\context\system) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_slxdconsent}', []);
        }
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        if (!self::has_system_context($contextlist)) {
            return;
        }
        $consents = [];
        foreach ($DB->get_records(consent::TABLE, ['userid' => $contextlist->get_user()->id], 'id') as $record) {
            $consents[] = (object) [
                'course' => (string) $record->coursename,
                'statements' => consent::plain_text($record->statements),
                'timecreated' => transform::datetime($record->timecreated),
            ];
        }
        if ($consents) {
            writer::with_context(\core\context\system::instance())->export_data(
                [get_string('pluginname', 'local_slxdconsent')],
                (object) ['consents' => $consents]
            );
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context instanceof \core\context\system) {
            $DB->delete_records(consent::TABLE);
        }
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        if (self::has_system_context($contextlist)) {
            $DB->delete_records(consent::TABLE, ['userid' => $contextlist->get_user()->id]);
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        if ($userlist->get_context() instanceof \core\context\system) {
            $DB->delete_records_list(consent::TABLE, 'userid', $userlist->get_userids());
        }
    }

    /**
     * Whether the approved contexts include the system context.
     *
     * @param approved_contextlist $contextlist
     * @return bool
     */
    private static function has_system_context(approved_contextlist $contextlist): bool {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \core\context\system) {
                return true;
            }
        }
        return false;
    }
}
