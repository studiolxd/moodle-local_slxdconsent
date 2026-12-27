# Purchase consents (local_slxdconsent)

[Castellano](README.es.md)

Moodle local plugin that keeps proof of what a buyer accepts before paying for a course: the terms and conditions and,
for digital content, that they want to start at once and lose the right of withdrawal when they do.

It stores who, what, when and the exact text accepted. It does not draw them: the page that takes the payment
(a theme or another plugin) does.

## Requirements

Moodle 4.5 to 5.3.

## Installation

Copy the plugin to `local/slxdconsent` and visit Site administration > Notifications. Nothing is asked for until one of
the two settings is on.

## Settings

Site administration > Plugins > Local plugins > Purchase consents.

- **Terms and conditions**: address of the terms. When empty, they are not asked for.
- **Right of withdrawal**: whether to ask for the second statement.

The texts are language strings (`statement_terms`, `statement_withdrawal`), which can be customised.

## For the page that takes the payment

1. Show `\local_slxdconsent\consent::statements()`: `name`, `text` (HTML) and `checkbox` of each one: an
   unticked checkbox when it is true; otherwise, a sentence beside the button that pays.
2. Before paying, call the web service `local_slxdconsent_record` (AJAX) with `component`, `paymentarea`, `itemid` (those
   of the payment) and `accepted` (the names). It fails unless every statement is accepted. The text stored is the
   server's, not the browser's.
3. To confirm it by email once enrolled: `consent::get_for_enrolment($userid, $courseid)`.

## The records

Site administration > Reports > Purchase consents: list and download. Capability `local/slxdconsent:view` (managers).
They are exported and deleted with the user's data (Moodle's privacy API).

## Licence

GNU GPL v3 or later. © 2026 Studio LXD
