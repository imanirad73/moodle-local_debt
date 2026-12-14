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

namespace local_debt\form;

use local_debt\fee;
use local_debt\manager;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to create or change a fee.
 *
 * Once users were charged the fee, its currency and instalments are shown but can no longer be changed.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fee_form extends \moodleform {
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;
        $fee = $this->_customdata['fee'] ?? null;
        $used = !empty($this->_customdata['used']);

        $mform->addElement('hidden', 'id', $fee->id ?? 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'name', get_string('feename', 'local_debt'), ['size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'feename', 'local_debt');

        $mform->addElement('header', 'instalmentsheader', get_string('instalments', 'local_debt'));
        $mform->setExpanded('instalmentsheader');
        if ($used) {
            $mform->addElement('static', 'usednotice', '', get_string('feeusednotice', 'local_debt'));
            $mform->addElement('static', 'currencyinfo', get_string('currency', 'local_debt'), $fee->currency);
            foreach ($fee->instalments as $i => $instalment) {
                $mform->addElement(
                    'static',
                    'instalmentinfo' . $i,
                    get_string('instalmentnumber', 'local_debt', $i + 1),
                    manager::format_amount((float) $instalment->amount, $fee->currency) . ' — ' .
                    fee::describe_due($fee, $instalment)
                );
            }
        } else {
            $mform->addElement('select', 'currency', get_string('currency', 'local_debt'), manager::get_currency_menu());
            $mform->setDefault('currency', manager::get_default_currency());

            $duetypes = [
                $mform->createElement('radio', 'duetype', '', get_string('duetype_fixed', 'local_debt'), fee::DUE_FIXED),
                $mform->createElement('radio', 'duetype', '', get_string('duetype_relative', 'local_debt'), fee::DUE_RELATIVE),
            ];
            $mform->addGroup($duetypes, 'duetypegroup', get_string('duetype', 'local_debt'), \html_writer::empty_tag('br'), false);
            $mform->setDefault('duetype', fee::DUE_FIXED);
            $mform->addHelpButton('duetypegroup', 'duetype', 'local_debt');

            $repeat = [
                $mform->createElement('static', 'instlabel', '', ''),
                $mform->createElement('float', 'instamount', get_string('instalmentamount', 'local_debt')),
                $mform->createElement('date_selector', 'instduedate', get_string('duedate', 'local_debt')),
                $mform->createElement('text', 'instduedays', get_string('duedays', 'local_debt'), ['size' => 5]),
            ];
            $options = [
                'instlabel' => ['default' => ''],
                'instduedate' => ['hideif' => ['duetype', 'eq', fee::DUE_RELATIVE]],
                'instduedays' => ['type' => PARAM_INT, 'default' => 0, 'hideif' => ['duetype', 'eq', fee::DUE_FIXED]],
            ];
            $count = max(1, count($fee->instalments ?? []));
            $this->repeat_elements(
                $repeat,
                $count,
                $options,
                'instalmentcount',
                'addinstalment',
                1,
                get_string('addinstalment', 'local_debt'),
                true
            );
        }

        $mform->addElement('header', 'targetheader', get_string('whopays', 'local_debt'));
        $mform->setExpanded('targetheader');
        $targets = [
            fee::TARGET_NONE => get_string('target_none', 'local_debt'),
            fee::TARGET_COHORT => get_string('target_cohort', 'local_debt'),
            fee::TARGET_COURSE => get_string('target_course', 'local_debt'),
        ];
        $mform->addElement('select', 'targettype', get_string('targettype', 'local_debt'), $targets);
        $mform->addHelpButton('targettype', 'targettype', 'local_debt');

        $mform->addElement('cohort', 'cohortid', get_string('cohort', 'cohort'), [
            'contextid' => \context_system::instance()->id,
            'multiple' => false,
        ]);
        $mform->hideIf('cohortid', 'targettype', 'neq', fee::TARGET_COHORT);

        $mform->addElement('course', 'courseid', get_string('course'), ['multiple' => false, 'includefrontpage' => false]);
        $mform->hideIf('courseid', 'targettype', 'neq', fee::TARGET_COURSE);

        $courseroles = array_intersect_key(get_all_roles(), array_flip(get_roles_for_contextlevels(CONTEXT_COURSE)));
        $roles = role_fix_names($courseroles, null, ROLENAME_ORIGINAL, true);
        $mform->addElement('select', 'roleid', get_string('role'), $roles);
        $mform->setDefault('roleid', fee::get_default_roleid());
        $mform->hideIf('roleid', 'targettype', 'neq', fee::TARGET_COURSE);

        $scopes = [
            fee::BLOCK_SITE => get_string('blockscope_site', 'local_debt'),
            fee::BLOCK_COURSE => get_string('blockscope_course', 'local_debt'),
        ];
        $mform->addElement('select', 'blockscope', get_string('blockscope', 'local_debt'), $scopes);
        $mform->addHelpButton('blockscope', 'blockscope', 'local_debt');
        $mform->hideIf('blockscope', 'targettype', 'neq', fee::TARGET_COURSE);

        $mform->addElement('header', 'latefeeheader', get_string('latefee', 'local_debt'));
        $latetypes = [
            fee::LATE_NONE => get_string('latefee_none', 'local_debt'),
            fee::LATE_FIXED => get_string('latefee_fixed', 'local_debt'),
            fee::LATE_PERCENT => get_string('latefee_percent', 'local_debt'),
        ];
        $mform->addElement('select', 'latefeetype', get_string('latefeetype', 'local_debt'), $latetypes);
        $mform->addHelpButton('latefeetype', 'latefeetype', 'local_debt');
        $mform->addElement('float', 'latefeevalue', get_string('latefeevalue', 'local_debt'));
        $mform->setDefault('latefeevalue', 0);
        $mform->hideIf('latefeevalue', 'latefeetype', 'eq', fee::LATE_NONE);
        $mform->addElement('text', 'latefeedays', get_string('latefeedays', 'local_debt'), ['size' => 5]);
        $mform->setType('latefeedays', PARAM_INT);
        $mform->setDefault('latefeedays', 0);
        $mform->addHelpButton('latefeedays', 'latefeedays', 'local_debt');
        $mform->hideIf('latefeedays', 'latefeetype', 'eq', fee::LATE_NONE);

        $mform->addElement('header', 'statusheader', get_string('status'));
        $mform->setExpanded('statusheader');
        $mform->addElement('advcheckbox', 'active', get_string('feeactive', 'local_debt'));
        $mform->setDefault('active', 1);
        $mform->addHelpButton('active', 'feeactive', 'local_debt');

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    #[\Override]
    public function definition_after_data(): void {
        parent::definition_after_data();
        $mform = $this->_form;
        if (!$mform->elementExists('instalmentcount')) {
            return;
        }
        // Number the instalments, so that each row is clearly one instalment.
        $count = (int) $mform->getElementValue('instalmentcount');
        for ($i = 0; $i < $count; $i++) {
            if ($mform->elementExists("instlabel[{$i}]")) {
                $mform->getElement("instlabel[{$i}]")->setValue(
                    \html_writer::tag('strong', get_string('instalmentnumber', 'local_debt', $i + 1))
                );
            }
        }
    }

    #[\Override]
    public function set_data($fee): void {
        $data = (array) $fee;
        if (!empty($fee->instalments)) {
            foreach (array_values($fee->instalments) as $i => $instalment) {
                $data['instamount'][$i] = (float) $instalment->amount;
                $data['instduedate'][$i] = (int) $instalment->duedate ?: time();
                $data['instduedays'][$i] = (int) $instalment->duedays;
            }
        }
        if (isset($data['latefeevalue'])) {
            $data['latefeevalue'] = (float) $data['latefeevalue'];
        }
        if (($fee->targettype ?? '') === fee::TARGET_COHORT) {
            $data['cohortid'] = $fee->targetid;
            $this->add_cohort_option((int) $fee->targetid);
        } else if (($fee->targettype ?? '') === fee::TARGET_COURSE) {
            $data['courseid'] = $fee->targetid;
        }
        unset($data['instalments']);
        parent::set_data($data);
    }

    /**
     * Makes the saved cohort selectable in the cohort field.
     *
     * The core cohort element only lists cohorts of parent contexts of its own context, which leaves out
     * system cohorts when the element works in the system context, so the saved cohort is added here.
     *
     * @param int $cohortid
     */
    protected function add_cohort_option(int $cohortid): void {
        global $DB;
        $element = $this->_form->getElement('cohortid');
        if (!$cohortid || $element->optionExists($cohortid)) {
            return;
        }
        $cohort = $DB->get_record('cohort', ['id' => $cohortid], 'id, name, contextid');
        if ($cohort) {
            $context = \context::instance_by_id($cohort->contextid);
            $element->addOption(format_string($cohort->name, true, ['context' => $context]), $cohort->id);
        }
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (trim($data['name'] ?? '') === '') {
            $errors['name'] = get_string('required');
        }
        if (empty($this->_customdata['used'])) {
            if (!manager::is_valid_currency($data['currency'] ?? '')) {
                $errors['currency'] = get_string('invalidcurrency', 'local_debt');
            }
            $amounts = $data['instamount'] ?? [];
            $any = false;
            foreach ($amounts as $i => $amount) {
                if ($amount === '' || $amount === null || (float) $amount == 0) {
                    continue;
                }
                $any = true;
                if (!is_finite((float) $amount) || (float) $amount < 0) {
                    $errors["instamount[{$i}]"] = get_string('invalidamount', 'local_debt');
                }
                if (($data['duetype'] ?? '') === fee::DUE_RELATIVE && (int) ($data['instduedays'][$i] ?? 0) < 0) {
                    $errors["instduedays[{$i}]"] = get_string('invaliddays', 'local_debt');
                }
            }
            if (!$any) {
                $errors['instamount[0]'] = get_string('noinstalments', 'local_debt');
            }
        }
        $latetype = $data['latefeetype'] ?? fee::LATE_NONE;
        if ($latetype !== fee::LATE_NONE) {
            $value = (float) ($data['latefeevalue'] ?? 0);
            if (!is_finite($value) || $value <= 0 || ($latetype === fee::LATE_PERCENT && $value > 100)) {
                $error = $latetype === fee::LATE_PERCENT ? 'invalidpercent' : 'invalidamount';
                $errors['latefeevalue'] = get_string($error, 'local_debt');
            }
            if ((int) ($data['latefeedays'] ?? 0) < 0) {
                $errors['latefeedays'] = get_string('invaliddays', 'local_debt');
            }
        }
        $targettype = $data['targettype'] ?? fee::TARGET_NONE;
        if ($targettype === fee::TARGET_COHORT && empty($data['cohortid'])) {
            $errors['cohortid'] = get_string('required');
        } else if ($targettype === fee::TARGET_COURSE) {
            if (empty($data['courseid'])) {
                $errors['courseid'] = get_string('required');
            }
            if (empty($data['roleid'])) {
                $errors['roleid'] = get_string('required');
            }
        }
        return $errors;
    }

    /**
     * Returns the submitted fee and its instalments, as fee::save() expects them.
     *
     * @return array|null [stdClass fee, array instalments], or null when not submitted or not valid.
     */
    public function get_fee(): ?array {
        $data = $this->get_data();
        if (!$data) {
            return null;
        }
        $fee = (object) [
            'id' => (int) $data->id,
            'name' => $data->name,
            'currency' => $data->currency ?? '',
            'duetype' => $data->duetype ?? fee::DUE_FIXED,
            'targettype' => $data->targettype,
            'targetid' => 0,
            'roleid' => 0,
            'active' => (int) $data->active,
            'latefeetype' => $data->latefeetype ?? fee::LATE_NONE,
            'latefeevalue' => (float) ($data->latefeevalue ?? 0),
            'latefeedays' => (int) ($data->latefeedays ?? 0),
            'blockscope' => $data->blockscope ?? fee::BLOCK_SITE,
        ];
        if ($data->targettype === fee::TARGET_COHORT) {
            $fee->targetid = (int) $data->cohortid;
        } else if ($data->targettype === fee::TARGET_COURSE) {
            $fee->targetid = (int) $data->courseid;
            $fee->roleid = (int) $data->roleid;
        }
        $instalments = [];
        foreach ($data->instamount ?? [] as $i => $amount) {
            if ((float) $amount <= 0) {
                continue;
            }
            $instalments[] = [
                'amount' => (float) $amount,
                'duedate' => (int) ($data->instduedate[$i] ?? 0),
                'duedays' => (int) ($data->instduedays[$i] ?? 0),
            ];
        }
        // Instalments fall due in order.
        $key = $fee->duetype === fee::DUE_RELATIVE ? 'duedays' : 'duedate';
        usort($instalments, fn($a, $b) => $a[$key] <=> $b[$key]);
        return [$fee, $instalments];
    }
}
