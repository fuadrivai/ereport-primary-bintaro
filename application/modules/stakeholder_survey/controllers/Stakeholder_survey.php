<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Stakeholder_survey extends CI_Controller
{
    private $sespre;

    function __construct()
    {
        parent::__construct();
        $this->sespre = $this->config->item('session_name_prefix');
        $this->d = array();
        $this->d['admlevel'] = $this->session->userdata($this->sespre . 'level');
        $this->d['admkonid'] = $this->session->userdata($this->sespre . 'konid');
        $this->d['url'] = 'stakeholder_survey';
        $this->load->model('stakeholder_survey/Stakeholder_survey_model', 'survey');
    }

    private function require_admin()
    {
        $level = $this->session->userdata($this->sespre . 'level');
        $account_id = (int) $this->session->userdata($this->sespre . 'id');
        $account = $account_id > 0
            ? $this->db->where('id', $account_id)->where('level', 'admin')->where('aktif', 'Y')->get('m_admin')->row_array()
            : null;
        if (
            $level !== 'admin'
            || $this->session->userdata($this->sespre . 'valid') !== true
            || !$account
            || $account['username'] !== $this->session->userdata($this->sespre . 'user')
        ) {
            show_error('Administrator access is required.', 403);
        }
    }

    private function authenticated_student_id()
    {
        $student_id = (int) $this->session->userdata($this->sespre . 'konid');
        $account_id = (int) $this->session->userdata($this->sespre . 'id');
        if (
            $this->session->userdata($this->sespre . 'valid') !== true
            || $this->session->userdata($this->sespre . 'level') !== 'siswa'
            || $student_id < 1
            || $account_id < 1
        ) {
            return null;
        }

        $account = $this->db
            ->where('id', $account_id)
            ->where('level', 'siswa')
            ->where('konid', (string) $student_id)
            ->where('aktif', 'Y')
            ->get('m_admin')
            ->row_array();
        $student_exists = $this->db->where('id', $student_id)->count_all_results('m_siswa') > 0;
        if (!$account || $account['username'] !== $this->session->userdata($this->sespre . 'user') || !$student_exists) {
            return null;
        }

        return $student_id;
    }

    private function require_student()
    {
        $student_id = $this->authenticated_student_id();
        if ($student_id === null) {
            redirect('login');
            exit;
        }
        return $student_id;
    }

    private function survey_is_open($survey)
    {
        return $this->survey->is_open($survey);
    }

    private function current_school_time()
    {
        return new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    }

    private function review_hash($value)
    {
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
        return $encoded === false ? '' : hash('sha256', $encoded);
    }

    private function text_length($value)
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    public function index()
    {
        $this->require_admin();
        $this->d['p'] = 'admin/index';
        $this->d['url'] = 'stakeholder_survey';
        $this->d['nama_form'] = 'f_stakeholder_survey';
        $this->d['tahun'] = $this->db->order_by('tahun', 'ASC')->get('tahun')->result_array();
        $this->d['classes'] = $this->db->order_by('tingkat', 'ASC')->order_by('nama', 'ASC')->get('m_kelas')->result_array();
        $this->d['surveys'] = $this->db
            ->select('s.*, t.tahun')
            ->from('stakeholder_surveys s')
            ->join('tahun t', 't.id = s.tahun_id')
            ->order_by('t.tahun', 'DESC')
            ->order_by('s.report_type', 'ASC')
            ->get()
            ->result_array();
        $this->load->view('template_utama', $this->d);
    }

    public function datatable()
    {
        $this->require_admin();
        $tahun_id = (int) $this->input->get_post('tahun_id');
        $this->db->select('s.*, t.tahun');
        $this->db->from('stakeholder_surveys s');
        $this->db->join('tahun t', 't.id = s.tahun_id');
        if ($tahun_id > 0) {
            $this->db->where('s.tahun_id', $tahun_id);
        }
        $this->db->order_by('t.tahun', 'DESC')->order_by('s.report_type', 'ASC');
        $rows = $this->db->get()->result_array();

        $data = array();
        foreach ($rows as $row) {
            $data[] = array(
                $row['tahun'] . ' - ' . $row['report_type'],
                htmlspecialchars($row['title']),
                $row['is_mandatory'] === 'Y' ? 'Yes' : 'No',
                $row['is_active'] === 'Y' ? 'Active' : 'Inactive',
                '<a class="btn btn-xs btn-info" href="' . base_url('stakeholder_survey/edit/' . $row['id']) . '">Manage</a> '
                . '<a class="btn btn-xs btn-success" href="' . base_url('stakeholder_survey/results/' . $row['id']) . '">Results</a> '
                . '<a class="btn btn-xs btn-primary" href="' . base_url('stakeholder_survey/responses/' . $row['id']) . '">Responses</a>'
            );
        }
        j(array('data' => $data));
    }

    public function edit($survey_id = 0)
    {
        $this->require_admin();
        $survey_id = (int) $survey_id;
        $survey = $survey_id > 0
            ? $this->db->where('id', $survey_id)->get('stakeholder_surveys')->row_array()
            : array();

        $this->d['p'] = 'admin/edit';
        $this->d['url'] = 'stakeholder_survey';
        $this->d['survey'] = $survey;
        $this->d['tahun'] = $this->db->order_by('tahun', 'DESC')->get('tahun')->result_array();
        $this->d['classes'] = $this->db->order_by('tingkat', 'ASC')->order_by('nama', 'ASC')->get('m_kelas')->result_array();
        $this->d['questions'] = $survey_id > 0
            ? $this->db->where('survey_id', $survey_id)->order_by('sort_order', 'ASC')->order_by('id', 'ASC')->get('stakeholder_survey_questions')->result_array()
            : array();
        $this->d['options'] = array();
        $this->d['items'] = array();
        $this->d['targets'] = array();
        foreach ($this->d['questions'] as &$question) {
            $question_id = (int) $question['id'];
            $this->d['options'][$question_id] = $this->db->where('question_id', $question_id)->order_by('sort_order', 'ASC')->get('stakeholder_survey_question_options')->result_array();
            $this->d['items'][$question_id] = $this->db->where('question_id', $question_id)->order_by('sort_order', 'ASC')->get('stakeholder_survey_question_items')->result_array();
            $target_rows = $this->db->select('class_id')->where('question_id', $question_id)->get('stakeholder_survey_question_classes')->result_array();
            $this->d['targets'][$question_id] = array();
            foreach ($target_rows as $target) {
                $this->d['targets'][$question_id][] = (int) $target['class_id'];
            }
        }
        $this->load->view('template_utama', $this->d);
    }

    public function save_survey()
    {
        $this->require_admin();
        if ($this->input->method(TRUE) !== 'POST') {
            show_error('Invalid request method.', 405);
            return;
        }
        $raw_id = $this->input->post('id');
        $raw_tahun_id = $this->input->post('tahun_id');
        $raw_report_type = $this->input->post('report_type');
        $raw_start_date = $this->input->post('start_date');
        $raw_end_date = $this->input->post('end_date');
        $raw_title = $this->input->post('title');
        $raw_description = $this->input->post('description');
        $raw_mandatory = $this->input->post('is_mandatory');
        $raw_active = $this->input->post('is_active');
        if (
            !is_scalar($raw_id)
            || !ctype_digit((string) $raw_id)
            || !is_scalar($raw_tahun_id)
            || !ctype_digit((string) $raw_tahun_id)
            || !is_scalar($raw_report_type)
            || !is_scalar($raw_start_date)
            || !is_scalar($raw_end_date)
            || !is_scalar($raw_title)
            || !is_scalar($raw_description)
            || ($raw_mandatory !== null && (!is_scalar($raw_mandatory) || !in_array($raw_mandatory, array('Y', 'N'), true)))
            || ($raw_active !== null && (!is_scalar($raw_active) || !in_array($raw_active, array('Y', 'N'), true)))
        ) {
            j(array('status' => 'failed', 'data' => 'Invalid survey data.'));
            return;
        }

        $id = (int) $raw_id;
        $tahun_id = (int) $raw_tahun_id;
        $report_type = strtoupper(trim((string) $raw_report_type));
        $start_date = trim((string) $raw_start_date);
        $end_date = trim((string) $raw_end_date);
        $title = trim((string) $raw_title);
        $description = trim((string) $raw_description);
        $valid_start_date = DateTime::createFromFormat('!Y-m-d', $start_date);
        $valid_end_date = DateTime::createFromFormat('!Y-m-d', $end_date);

        if (
            $tahun_id < 1
            || !in_array($report_type, array('MIDTERM', 'FINAL'), true)
            || !$valid_start_date
            || $valid_start_date->format('Y-m-d') !== $start_date
            || !$valid_end_date
            || $valid_end_date->format('Y-m-d') !== $end_date
            || $start_date > $end_date
            || $title === ''
            || $this->text_length($title) > 150
        ) {
            j(array('status' => 'failed', 'data' => 'Invalid survey data.'));
            return;
        }

        if (!$this->db->where('id', $tahun_id)->get('tahun')->row_array()) {
            j(array('status' => 'failed', 'data' => 'Academic year not found.'));
            return;
        }
        if ($id > 0 && !$this->db->where('id', $id)->get('stakeholder_surveys')->row_array()) {
            j(array('status' => 'failed', 'data' => 'Survey not found.'));
            return;
        }

        $existing = $this->db
            ->where('tahun_id', $tahun_id)
            ->where('report_type', $report_type)
            ->where('id !=', $id)
            ->get('stakeholder_surveys')
            ->row_array();
        if ($existing) {
            j(array('status' => 'failed', 'data' => 'A survey already exists for this academic year and report type.'));
            return;
        }

        $now = $this->current_school_time()->format('Y-m-d H:i:s');
        $data = array(
            'tahun_id' => $tahun_id,
            'report_type' => $report_type,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'title' => $title,
            'description' => $description,
            'is_mandatory' => $raw_mandatory === 'Y' ? 'Y' : 'N',
            'is_active' => $raw_active === 'Y' ? 'Y' : 'N',
            'updated_at' => $now
        );

        $this->db->trans_start();
        if ($id > 0) {
            $this->db->where('id', $id)->update('stakeholder_surveys', $data);
        } else {
            $data['created_by'] = (int) $this->session->userdata($this->sespre . 'id');
            $data['created_at'] = $now;
            $this->db->insert('stakeholder_surveys', $data);
            $id = (int) $this->db->insert_id();
        }
        $this->db->trans_complete();
        if (!$this->db->trans_status() || $id < 1) {
            j(array('status' => 'failed', 'data' => 'Survey could not be saved.'));
            return;
        }

        j(array('status' => 'ok', 'data' => 'Survey saved successfully.', 'id' => $id));
    }

    public function save_question()
    {
        $this->require_admin();
        if ($this->input->method(TRUE) !== 'POST') {
            show_error('Invalid request method.', 405);
            return;
        }
        $raw_survey_id = $this->input->post('survey_id');
        $raw_question_id = $this->input->post('question_id');
        $raw_type = $this->input->post('question_type');
        if (
            !is_scalar($raw_survey_id)
            || !ctype_digit((string) $raw_survey_id)
            || !is_scalar($raw_question_id)
            || !ctype_digit((string) $raw_question_id)
            || !is_scalar($raw_type)
        ) {
            j(array('status' => 'failed', 'data' => 'Invalid question data.'));
            return;
        }
        $survey_id = (int) $raw_survey_id;
        $question_id = (int) $raw_question_id;
        $type = strtoupper(trim((string) $raw_type));
        if (
            !in_array($type, array('RATING', 'RADIO', 'CHECKBOX', 'ESSAY', 'RATING_MATRIX'), true)
            || $survey_id < 1
            || !$this->db->where('id', $survey_id)->count_all_results('stakeholder_surveys')
        ) {
            j(array('status' => 'failed', 'data' => 'Invalid question data.'));
            return;
        }

        $raw_question = $this->input->post('question');
        $raw_question_indonesian = $this->input->post('question_indonesian');
        if (
            !is_scalar($raw_question)
            || trim((string) $raw_question) === ''
            || ($raw_question_indonesian !== null && !is_scalar($raw_question_indonesian))
        ) {
            j(array('status' => 'failed', 'data' => 'Enter the question in English and valid Indonesian text.'));
            return;
        }
        $question_text = trim((string) $raw_question);
        $question_indonesian = $raw_question_indonesian === null ? '' : trim((string) $raw_question_indonesian);
        $raw_required = $this->input->post('is_required');
        $raw_question_active = $this->input->post('is_active');
        $raw_is_ranked = $this->input->post('is_ranked');
        $raw_max_length = $this->input->post('max_length');
        $raw_sort_order = $this->input->post('sort_order');
        if (
            ($raw_required !== null && (!is_scalar($raw_required) || !in_array($raw_required, array('Y', 'N'), true)))
            || ($raw_question_active !== null && (!is_scalar($raw_question_active) || !in_array($raw_question_active, array('Y', 'N'), true)))
            || ($raw_is_ranked !== null && (!is_scalar($raw_is_ranked) || !in_array($raw_is_ranked, array('Y', 'N'), true)))
            || ($raw_max_length !== null && $raw_max_length !== '' && (!is_scalar($raw_max_length) || !ctype_digit((string) $raw_max_length)))
            || ($raw_sort_order !== null && $raw_sort_order !== '' && (!is_scalar($raw_sort_order) || !ctype_digit((string) $raw_sort_order)))
        ) {
            j(array('status' => 'failed', 'data' => 'Question settings must use valid values.'));
            return;
        }
        $is_ranked = $raw_is_ranked === 'Y' ? 'Y' : 'N';
        if ($is_ranked === 'Y' && $type !== 'CHECKBOX') {
            j(array('status' => 'failed', 'data' => 'Ranking is only available for checkbox questions.'));
            return;
        }
        $max_length = $raw_max_length !== null && $raw_max_length !== '' ? (int) $raw_max_length : null;
        $sort_order = $raw_sort_order !== null && $raw_sort_order !== '' ? (int) $raw_sort_order : 0;
        $comment_prompt = '';
        $comment_prompt_indonesian = '';
        if ($type === 'RATING_MATRIX' || $type === 'RADIO') {
            $raw_comment_prompt = $this->input->post('comment_prompt');
            $raw_comment_prompt_indonesian = $this->input->post('comment_prompt_indonesian');
            $has_comment_prompt = is_scalar($raw_comment_prompt) && trim((string) $raw_comment_prompt) !== '';
            $has_indonesian_prompt = is_scalar($raw_comment_prompt_indonesian)
                && trim((string) $raw_comment_prompt_indonesian) !== '';
            if (
                ($type === 'RATING_MATRIX' && !$has_comment_prompt)
                || ($type === 'RADIO' && ($has_comment_prompt || $has_indonesian_prompt) && !$has_comment_prompt)
                || ($raw_comment_prompt !== null && !is_scalar($raw_comment_prompt))
                || ($raw_comment_prompt_indonesian !== null && !is_scalar($raw_comment_prompt_indonesian))
            ) {
                j(array('status' => 'failed', 'data' => 'Enter the comment prompt in English.'));
                return;
            }
            $comment_prompt = $has_comment_prompt ? trim((string) $raw_comment_prompt) : '';
            $comment_prompt_indonesian = $raw_comment_prompt_indonesian === null
                ? ''
                : trim((string) $raw_comment_prompt_indonesian);
        }

        $rating_scale = null;
        $rating_labels = array();
        $rating_labels_indonesian = array();
        if ($type === 'RATING' || $type === 'RATING_MATRIX') {
            if ($type === 'RATING_MATRIX') {
                $rating_scale = 4;
            } else {
                $raw_rating_scale = $this->input->post('rating_scale');
                if (
                    !is_scalar($raw_rating_scale)
                    || !ctype_digit((string) $raw_rating_scale)
                    || !in_array((int) $raw_rating_scale, array(3, 4, 5), true)
                ) {
                    j(array('status' => 'failed', 'data' => 'Rating scale must be from 1-3, 1-4, or 1-5.'));
                    return;
                }
                $rating_scale = (int) $raw_rating_scale;
            }
            $posted_rating_labels = $this->input->post('rating_label');
            $posted_rating_labels_indonesian = $this->input->post('rating_label_indonesian');
            if (
                !is_array($posted_rating_labels)
                || !is_array($posted_rating_labels_indonesian)
            ) {
                j(array('status' => 'failed', 'data' => 'Rating labels must be supplied as text values.'));
                return;
            }
            for ($rating = 1; $rating <= $rating_scale; $rating++) {
                $raw_label = isset($posted_rating_labels[$rating - 1]) ? $posted_rating_labels[$rating - 1] : '';
                $raw_label_indonesian = isset($posted_rating_labels_indonesian[$rating - 1])
                    ? $posted_rating_labels_indonesian[$rating - 1]
                    : '';
                if (!is_scalar($raw_label) || !is_scalar($raw_label_indonesian)) {
                    j(array('status' => 'failed', 'data' => 'Rating labels must be text values.'));
                    return;
                }
                $rating_labels[$rating] = trim((string) $raw_label);
                $rating_labels_indonesian[$rating] = trim((string) $raw_label_indonesian);
                if ($this->text_length($rating_labels[$rating]) > 255 || $this->text_length($rating_labels_indonesian[$rating]) > 255) {
                    j(array('status' => 'failed', 'data' => 'Rating labels cannot exceed 255 characters.'));
                    return;
                }
            }
        }

        if ($question_id > 0) {
            $existing_question = $this->db
                ->where('id', $question_id)
                ->where('survey_id', $survey_id)
                ->get('stakeholder_survey_questions')
                ->row_array();
            if (!$existing_question) {
                j(array('status' => 'failed', 'data' => 'Question not found.'));
                return;
            }

            $has_answers = $this->db
                ->where('question_id', $question_id)
                ->count_all_results('stakeholder_survey_answers') > 0;
            $has_matrix_answers = $this->db
                ->join('stakeholder_survey_question_items qi', 'qi.id = ma.question_item_id')
                ->where('qi.question_id', $question_id)
                ->count_all_results('stakeholder_survey_matrix_answers ma') > 0;
            if (($has_answers || $has_matrix_answers) && $existing_question['question_type'] !== $type) {
                j(array('status' => 'failed', 'data' => 'Question type cannot be changed after responses have been submitted.'));
                return;
            }
            if (
                $has_answers
                && $existing_question['question_type'] === 'CHECKBOX'
                && $existing_question['is_ranked'] !== $is_ranked
            ) {
                j(array('status' => 'failed', 'data' => 'Checkbox ranking cannot be changed after responses have been submitted.'));
                return;
            }
        }

        $min_choices = null;
        $max_choices = null;
        $option_labels = array();
        $matrix_items = array();
        if ($type === 'RADIO' || $type === 'CHECKBOX') {
            $posted_labels = $this->input->post('option_label');
            $posted_labels_indonesian = $this->input->post('option_label_indonesian');
            if (!is_array($posted_labels) || !is_array($posted_labels_indonesian)) {
                j(array('status' => 'failed', 'data' => 'Answer options must be supplied as text values.'));
                return;
            }
            foreach ($posted_labels as $index => $label) {
                $label_indonesian = isset($posted_labels_indonesian[$index])
                    ? $posted_labels_indonesian[$index]
                    : '';
                if (!is_scalar($label) || !is_scalar($label_indonesian)) {
                    j(array('status' => 'failed', 'data' => 'Answer options must be text values.'));
                    return;
                }
                $label = trim((string) $label);
                $label_indonesian = trim((string) $label_indonesian);
                if ($this->text_length($label) > 255 || $this->text_length($label_indonesian) > 255) {
                    j(array('status' => 'failed', 'data' => 'Answer option labels cannot exceed 255 characters.'));
                    return;
                }
                if ($label === '' && $label_indonesian !== '') {
                    j(array('status' => 'failed', 'data' => 'Enter each answer option in English before adding its Indonesian translation.'));
                    return;
                }
                if ($label !== '') {
                    $option_labels[] = array(
                        'label' => $label,
                        'label_indonesian' => $label_indonesian
                    );
                }
            }
            if (empty($option_labels)) {
                j(array('status' => 'failed', 'data' => 'Add at least one answer option.'));
                return;
            }
        }

        if ($type === 'CHECKBOX') {
            foreach (array('min_choices', 'max_choices') as $field) {
                $raw_limit = $this->input->post($field);
                if ($raw_limit !== null && $raw_limit !== '' && !is_scalar($raw_limit)) {
                    j(array('status' => 'failed', 'data' => 'Checkbox selection limits must be whole numbers.'));
                    return;
                }
            }

            $raw_min = $this->input->post('min_choices');
            $raw_max = $this->input->post('max_choices');
            if ($raw_min !== null && $raw_min !== '') {
                if (!ctype_digit((string) $raw_min)) {
                    j(array('status' => 'failed', 'data' => 'Minimum selections must be zero or a positive whole number.'));
                    return;
                }
                $min_choices = (int) $raw_min;
            }
            if ($raw_max !== null && $raw_max !== '') {
                if (!ctype_digit((string) $raw_max) || (int) $raw_max < 1) {
                    j(array('status' => 'failed', 'data' => 'Maximum selections must be a positive whole number.'));
                    return;
                }
                $max_choices = (int) $raw_max;
            }
            if ($min_choices !== null && $max_choices !== null && $min_choices > $max_choices) {
                j(array('status' => 'failed', 'data' => 'Minimum selections cannot exceed maximum selections.'));
                return;
            }
            if (
                $is_ranked === 'Y'
                && ($min_choices === null || $max_choices === null || $min_choices < 1 || $min_choices !== $max_choices)
            ) {
                j(array('status' => 'failed', 'data' => 'Ranked checkbox questions must require a fixed number of choices.'));
                return;
            }

            $required_min = max($min_choices === null ? 0 : $min_choices, $this->input->post('is_required') === 'Y' ? 1 : 0);
            if ($required_min > count($option_labels)) {
                j(array('status' => 'failed', 'data' => 'Minimum selections cannot exceed the number of available options.'));
                return;
            }
            if ($max_choices !== null && $max_choices > count($option_labels)) {
                j(array('status' => 'failed', 'data' => 'Maximum selections cannot exceed the number of available options.'));
                return;
            }
        }
        if ($type === 'RATING_MATRIX') {
            $posted_items = $this->input->post('matrix_item_label');
            $posted_items_indonesian = $this->input->post('matrix_item_label_indonesian');
            if (!is_array($posted_items) || !is_array($posted_items_indonesian)) {
                j(array('status' => 'failed', 'data' => 'Matrix labels must be supplied as text values.'));
                return;
            }
            foreach ($posted_items as $index => $item_label) {
                $item_label_indonesian = isset($posted_items_indonesian[$index])
                    ? $posted_items_indonesian[$index]
                    : '';
                if (!is_scalar($item_label) || !is_scalar($item_label_indonesian)) {
                    j(array('status' => 'failed', 'data' => 'Matrix subquestions must be text values.'));
                    return;
                }
                $item_label = trim((string) $item_label);
                $item_label_indonesian = trim((string) $item_label_indonesian);
                if (
                    $item_label === ''
                    || $this->text_length($item_label) > 255
                    || $this->text_length($item_label_indonesian) > 255
                ) {
                    j(array('status' => 'failed', 'data' => 'Enter each matrix subquestion in English.'));
                    return;
                }
                $matrix_items[] = array(
                    'item_label' => $item_label,
                    'item_label_indonesian' => $item_label_indonesian !== '' ? $item_label_indonesian : null
                );
            }
            if (empty($matrix_items)) {
                j(array('status' => 'failed', 'data' => 'Add at least one matrix subquestion.'));
                return;
            }
        }

        $target_all = $this->input->post('target_all') === 'Y';
        $class_ids = array();
        if (!$target_all) {
            $raw_class_ids = $this->input->post('class_ids');
            if ($raw_class_ids !== null && !is_array($raw_class_ids)) {
                j(array('status' => 'failed', 'data' => 'Select valid target classes.'));
                return;
            }
            foreach ((array) $raw_class_ids as $raw_class_id) {
                if (!is_scalar($raw_class_id) || !ctype_digit((string) $raw_class_id) || (int) $raw_class_id < 1) {
                    j(array('status' => 'failed', 'data' => 'Select valid target classes.'));
                    return;
                }
                $class_ids[] = (int) $raw_class_id;
            }
            $class_ids = array_values(array_unique($class_ids));
            if (empty($class_ids) || $this->db->where_in('id', $class_ids)->count_all_results('m_kelas') !== count($class_ids)) {
                j(array('status' => 'failed', 'data' => 'Select at least one existing target class or choose all classes.'));
                return;
            }
        }

        $has_responses = !empty($has_answers) || !empty($has_matrix_answers);
        $existing_options = $question_id > 0
            ? $this->db->where('question_id', $question_id)->order_by('sort_order', 'ASC')->order_by('id', 'ASC')->get('stakeholder_survey_question_options')->result_array()
            : array();
        $existing_items = $question_id > 0
            ? $this->db->where('question_id', $question_id)->order_by('sort_order', 'ASC')->order_by('id', 'ASC')->get('stakeholder_survey_question_items')->result_array()
            : array();
        $desired_option_count = $type === 'RATING' || $type === 'RATING_MATRIX'
            ? (int) $rating_scale
            : count($option_labels);
        if (
            $has_responses
            && (
                count($existing_options) > $desired_option_count
                || count($existing_items) > count($matrix_items)
            )
        ) {
            j(array('status' => 'failed', 'data' => 'Options and matrix items with existing responses cannot be removed.'));
            return;
        }

        $now = $this->current_school_time()->format('Y-m-d H:i:s');
        $data = array(
            'survey_id' => $survey_id,
            'question' => $question_text,
            'question_indonesian' => $question_indonesian !== '' ? $question_indonesian : null,
            'comment_prompt' => in_array($type, array('RATING_MATRIX', 'RADIO'), true) && $comment_prompt !== '' ? $comment_prompt : null,
            'comment_prompt_indonesian' => in_array($type, array('RATING_MATRIX', 'RADIO'), true) && $comment_prompt_indonesian !== '' ? $comment_prompt_indonesian : null,
            'question_type' => $type,
            'is_required' => $this->input->post('is_required') === 'Y' ? 'Y' : 'N',
            'max_length' => in_array($type, array('ESSAY', 'RATING_MATRIX'), true)
                || ($type === 'RADIO' && $comment_prompt !== '')
                ? $max_length
                : null,
            'min_choices' => $type === 'CHECKBOX' ? $min_choices : null,
            'max_choices' => $type === 'CHECKBOX' ? $max_choices : null,
            'is_ranked' => $type === 'CHECKBOX' ? $is_ranked : 'N',
            'sort_order' => $sort_order,
            'is_active' => $raw_question_active === 'Y' ? 'Y' : 'N',
            'updated_at' => $now
        );

        $this->db->trans_start();
        if ($question_id > 0) {
            $this->db->where('id', $question_id)->update('stakeholder_survey_questions', $data);
        } else {
            $data['created_at'] = $now;
            $this->db->insert('stakeholder_survey_questions', $data);
            $question_id = (int) $this->db->insert_id();
        }

        $this->db->where('question_id', $question_id)->delete('stakeholder_survey_question_classes');
        if (!$target_all) {
            foreach ($class_ids as $class_id) {
                $this->db->insert('stakeholder_survey_question_classes', array('question_id' => $question_id, 'class_id' => $class_id));
            }
        }

        $option_values = array();
        if ($type === 'CHECKBOX') {
            $option_values = $option_labels;
        } elseif ($type === 'RADIO') {
            $option_values = $option_labels;
        } elseif ($type === 'RATING' || $type === 'RATING_MATRIX') {
            $matrix_default_labels = array(
                1 => 'Very dissatisfied',
                2 => 'Dissatisfied',
                3 => 'Satisfied',
                4 => 'Very satisfied'
            );
            $matrix_default_labels_indonesian = array(
                1 => 'Sangat tidak puas',
                2 => 'Tidak puas',
                3 => 'Puas',
                4 => 'Sangat puas'
            );
            for ($rating = 1; $rating <= $rating_scale; $rating++) {
                $label = $rating_labels[$rating];
                $label_indonesian = $rating_labels_indonesian[$rating];
                if ($type === 'RATING_MATRIX') {
                    if ($label === '') {
                        $label = $matrix_default_labels[$rating];
                    }
                    if ($label_indonesian === '') {
                        $label_indonesian = $matrix_default_labels_indonesian[$rating];
                    }
                }
                $option_values[] = array(
                    'label' => $label !== '' ? $label : 'Rating ' . $rating,
                    'label_indonesian' => $label_indonesian
                );
            }
        }
        if (!$has_responses) {
            $this->db->where('question_id', $question_id)->delete('stakeholder_survey_question_options');
            $this->db->where('question_id', $question_id)->delete('stakeholder_survey_question_items');
            $existing_options = array();
            $existing_items = array();
        }
        foreach ($option_values as $index => $labels) {
            $option_data = array(
                'question_id' => $question_id,
                'option_label' => $labels['label'],
                'option_label_indonesian' => isset($labels['label_indonesian']) && $labels['label_indonesian'] !== '' ? $labels['label_indonesian'] : null,
                'sort_order' => $index,
                'updated_at' => $now
            );
            if (isset($existing_options[$index])) {
                $this->db->where('id', (int) $existing_options[$index]['id'])->update('stakeholder_survey_question_options', $option_data);
            } else {
                $option_data['created_at'] = $now;
                $this->db->insert('stakeholder_survey_question_options', $option_data);
            }
        }
        foreach ($matrix_items as $sort_order => $item) {
            $item_data = array(
                'question_id' => $question_id,
                'item_label' => $item['item_label'],
                'item_label_indonesian' => $item['item_label_indonesian'],
                'sort_order' => $sort_order,
                'updated_at' => $now
            );
            if (isset($existing_items[$sort_order])) {
                $this->db->where('id', (int) $existing_items[$sort_order]['id'])->update('stakeholder_survey_question_items', $item_data);
            } else {
                $item_data['created_at'] = $now;
                $this->db->insert('stakeholder_survey_question_items', $item_data);
            }
        }
        $this->db->trans_complete();
        if (!$this->db->trans_status() || $question_id < 1) {
            j(array('status' => 'failed', 'data' => 'Question could not be saved.'));
            return;
        }

        j(array('status' => 'ok', 'data' => 'Question saved successfully.'));
    }

    public function delete_question($question_id)
    {
        $this->require_admin();
        if ($this->input->method(TRUE) !== 'POST') {
            show_error('Invalid request method.', 405);
            return;
        }
        $question_id = (int) $question_id;
        $has_answers = $this->db
            ->where('question_id', $question_id)
            ->count_all_results('stakeholder_survey_answers') > 0;
        $has_matrix_answers = $this->db
            ->join('stakeholder_survey_question_items qi', 'qi.id = ma.question_item_id')
            ->where('qi.question_id', $question_id)
            ->count_all_results('stakeholder_survey_matrix_answers ma') > 0;
        if ($has_answers || $has_matrix_answers) {
            j(array('status' => 'failed', 'data' => 'This question cannot be deleted because it already has answers.'));
            return;
        }
        $this->db->where('id', $question_id)->delete('stakeholder_survey_questions');
        j(array('status' => 'ok', 'data' => 'Question deleted successfully.'));
    }

    public function preview($survey_id)
    {
        $this->require_admin();
        $survey_id = (int) $survey_id;
        $survey = $this->db->where('id', $survey_id)->get('stakeholder_surveys')->row_array();
        if (!$survey) {
            show_404();
            return;
        }
        $questions = $this->db->where('survey_id', $survey_id)->where('is_active', 'Y')->order_by('sort_order', 'ASC')->get('stakeholder_survey_questions')->result_array();
        foreach ($questions as &$question) {
            $question['options'] = $this->db->where('question_id', $question['id'])->order_by('sort_order', 'ASC')->get('stakeholder_survey_question_options')->result_array();
            $question['items'] = $this->db->where('question_id', $question['id'])->order_by('sort_order', 'ASC')->get('stakeholder_survey_question_items')->result_array();
            $targets = $this->db->select('c.nama')->join('m_kelas c', 'c.id = qc.class_id')->where('qc.question_id', $question['id'])->get('stakeholder_survey_question_classes qc')->result_array();
            $question['targets'] = $targets;
        }
        $this->d['p'] = 'admin/preview';
        $this->d['survey'] = $survey;
        $this->d['questions'] = $questions;
        $this->load->view('template_utama', $this->d);
    }

    public function results($survey_id)
    {
        $this->require_admin();
        $survey_id = (int) $survey_id;
        $survey = $this->db->where('id', $survey_id)->get('stakeholder_surveys')->row_array();
        if (!$survey) {
            show_404();
            return;
        }

        $tahun = $this->db->where('id', (int) $survey['tahun_id'])->get('tahun')->row_array();
        $questions = $this->db->where('survey_id', $survey_id)->where('is_active', 'Y')->order_by('sort_order', 'ASC')->get('stakeholder_survey_questions')->result_array();
        $completed = $this->db->where('survey_id', $survey_id)->where('status', 'COMPLETED')->get('stakeholder_survey_responses')->result_array();
        $results = array();

        foreach ($questions as $question) {
            $row = array('question' => $question, 'total' => 0, 'summary' => array());
            $answers = $this->db
                ->join('stakeholder_survey_responses r', 'r.id = a.response_id')
                ->where('a.question_id', (int) $question['id'])
                ->where('r.status', 'COMPLETED')
                ->get('stakeholder_survey_answers a')
                ->result_array();
            $row['total'] = count($answers);

            if ($question['question_type'] === 'RATING_MATRIX') {
                $options = $this->db->where('question_id', (int) $question['id'])->order_by('sort_order', 'ASC')->get('stakeholder_survey_question_options')->result_array();
                $items = $this->db->where('question_id', (int) $question['id'])->order_by('sort_order', 'ASC')->get('stakeholder_survey_question_items')->result_array();
                $item_summaries = array();
                $response_ids = array();
                foreach ($items as $item) {
                    $matrix_answers = $this->db
                        ->select('ma.response_id, ma.rating_value')
                        ->from('stakeholder_survey_matrix_answers ma')
                        ->join('stakeholder_survey_responses r', 'r.id = ma.response_id')
                        ->where('ma.question_item_id', (int) $item['id'])
                        ->where('r.status', 'COMPLETED')
                        ->get()
                        ->result_array();
                    $distribution = array();
                    foreach ($options as $index => $option) {
                        $distribution[$index + 1] = 0;
                    }
                    $sum = 0;
                    $valid_count = 0;
                    foreach ($matrix_answers as $matrix_answer) {
                        $rating = (int) $matrix_answer['rating_value'];
                        if (isset($distribution[$rating])) {
                            $distribution[$rating]++;
                            $sum += $rating;
                            $valid_count++;
                            $response_ids[(int) $matrix_answer['response_id']] = true;
                        }
                    }
                    $item_summaries[] = array(
                        'item' => $item,
                        'distribution' => $distribution,
                        'average' => $valid_count > 0 ? round($sum / $valid_count, 2) : 0,
                        'total' => $valid_count
                    );
                }
                foreach ($answers as $answer) {
                    $response_ids[(int) $answer['response_id']] = true;
                }
                $row['total'] = count($response_ids);
                $row['summary'] = array(
                    'items' => $item_summaries,
                    'options' => $options,
                    'comments' => array_column($answers, 'answer')
                );
            } elseif ($question['question_type'] === 'RATING') {
                $options = $this->db->where('question_id', (int) $question['id'])->order_by('sort_order', 'ASC')->get('stakeholder_survey_question_options')->result_array();
                $distribution = array();
                foreach ($options as $index => $option) {
                    $distribution[$index + 1] = 0;
                }
                $sum = 0;
                $valid_count = 0;
                foreach ($answers as $answer) {
                    $value = (int) $answer['answer'];
                    if (isset($distribution[$value])) {
                        $distribution[$value]++;
                        $sum += $value;
                        $valid_count++;
                    }
                }
                $labels = array();
                $labels_indonesian = array();
                foreach ($options as $index => $option) {
                    $labels[$index + 1] = $option['option_label'];
                    $labels_indonesian[$index + 1] = $option['option_label_indonesian'];
                }
                $row['summary'] = array(
                    'distribution' => $distribution,
                    'labels' => $labels,
                    'labels_indonesian' => $labels_indonesian,
                    'average' => $valid_count > 0 ? round($sum / $valid_count, 2) : 0
                );
            } elseif ($question['question_type'] === 'RADIO' || $question['question_type'] === 'CHECKBOX') {
                $options = $this->db->where('question_id', (int) $question['id'])->order_by('sort_order', 'ASC')->get('stakeholder_survey_question_options')->result_array();
                foreach ($options as $option) {
                    $count = 0;
                    $rank_counts = array();
                    foreach ($answers as $answer) {
                        $selected = $question['question_type'] === 'CHECKBOX'
                            ? array_map('intval', explode(',', (string) $answer['answer']))
                            : array((int) $answer['answer']);
                        $selected_index = array_search((int) $option['id'], $selected, true);
                        if ($selected_index !== false) {
                            $count++;
                            if ($question['question_type'] === 'CHECKBOX' && $question['is_ranked'] === 'Y') {
                                $rank = $selected_index + 1;
                                $rank_counts[$rank] = isset($rank_counts[$rank]) ? $rank_counts[$rank] + 1 : 1;
                            }
                        }
                    }
                    $row['summary'][] = array(
                        'label' => $option['option_label'],
                        'label_indonesian' => $option['option_label_indonesian'],
                        'count' => $count,
                        'rank_counts' => $rank_counts
                    );
                }
            } else {
                $row['summary'] = array_column($answers, 'answer');
            }
            if ($question['question_type'] === 'RADIO' && !empty($question['comment_prompt'])) {
                $row['comments'] = array();
                foreach ($answers as $answer) {
                    if (!empty($answer['answer_comment'])) {
                        $row['comments'][] = $answer['answer_comment'];
                    }
                }
            }
            $results[] = $row;
        }

        $this->d['p'] = 'admin/results';
        $this->d['survey'] = $survey;
        $this->d['tahun'] = $tahun;
        $this->d['completed'] = $completed;
        $this->d['results'] = $results;
        $this->load->view('template_utama', $this->d);
    }

    public function responses($survey_id)
    {
        $this->require_admin();
        $survey_id = (int) $survey_id;
        $survey = $this->db->where('id', $survey_id)->get('stakeholder_surveys')->row_array();
        if (!$survey) {
            show_404();
            return;
        }

        $this->d['p'] = 'admin/responses';
        $this->d['survey'] = $survey;
        $this->load->view('template_utama', $this->d);
    }

    public function responses_datatable($survey_id)
    {
        $this->require_admin();
        $survey_id = (int) $survey_id;
        $survey_exists = $survey_id > 0 && $this->db->where('id', $survey_id)->count_all_results('stakeholder_surveys') > 0;
        if (!$survey_exists) {
            show_404();
            return;
        }

        $draw = max(0, (int) $this->input->post('draw'));
        $start = max(0, (int) $this->input->post('start'));
        $length = (int) $this->input->post('length');
        $length = $length < 1 ? 10 : min($length, 100);
        $search_data = $this->input->post('search');
        $search = is_array($search_data) && isset($search_data['value']) && is_scalar($search_data['value'])
            ? trim((string) $search_data['value'])
            : '';

        $total = $this->db
            ->where('survey_id', $survey_id)
            ->where('status', 'COMPLETED')
            ->count_all_results('stakeholder_survey_responses');
        $this->db
            ->from('stakeholder_survey_responses r')
            ->join('m_siswa s', 's.id = r.student_id', 'left')
            ->join('m_kelas c', 'c.id = r.class_id', 'left')
            ->where('r.survey_id', $survey_id)
            ->where('r.status', 'COMPLETED');
        if ($search !== '') {
            $this->db->group_start()
                ->like('s.nama', $search)
                ->or_like('c.nama', $search)
            ->group_end();
        }
        $filtered_count = $this->db->count_all_results();
        $rows = $this->db
            ->from('stakeholder_survey_responses r')
            ->join('m_siswa s', 's.id = r.student_id', 'left')
            ->join('m_kelas c', 'c.id = r.class_id', 'left')
            ->where('r.survey_id', $survey_id)
            ->where('r.status', 'COMPLETED')
            ->select('r.id, r.student_id, r.class_id, r.semester, r.submitted_at, r.response_snapshot, s.nama AS student_name, c.tingkat, c.nama AS class_name')
            ->order_by('r.submitted_at', 'DESC')
            ->order_by('s.nama', 'ASC')
            ->limit($length, $start)
            ->get()
            ->result_array();
        $data = array();
        foreach ($rows as $index => $row) {
            $snapshot = !empty($row['response_snapshot']) ? json_decode($row['response_snapshot'], true) : null;
            $student_name = is_array($snapshot) && isset($snapshot['student_name'])
                ? $snapshot['student_name']
                : $row['student_name'];
            $grade_level = is_array($snapshot) && isset($snapshot['grade_level'])
                ? $snapshot['grade_level']
                : $row['tingkat'];
            $class_name = is_array($snapshot) && isset($snapshot['class_name'])
                ? $snapshot['class_name']
                : $row['class_name'];
            $grade_class = trim(($grade_level !== null && $grade_level !== '' ? 'Grade ' . $grade_level : '')
                . ($class_name ? (($grade_level !== null && $grade_level !== '' ? ' - ' : '') . $class_name) : ''));
            $data[] = array(
                $start + $index + 1,
                htmlspecialchars((string) $student_name, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($grade_class !== '' ? $grade_class : 'Not assigned', ENT_QUOTES, 'UTF-8'),
                !empty($row['semester']) ? (int) $row['semester'] : '&mdash;',
                htmlspecialchars($row['submitted_at'] ? $row['submitted_at'] : '&mdash;', ENT_QUOTES, 'UTF-8'),
                '<a class="btn btn-xs btn-info" href="' . base_url('stakeholder_survey/response_detail/' . $survey_id . '/' . (int) $row['id']) . '">Detail</a>'
            );
        }

        j(array(
            'draw' => $draw,
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered_count,
            'iTotalRecords' => $total,
            'iTotalDisplayRecords' => $filtered_count,
            'data' => $data
        ));
    }

    public function response_detail($survey_id, $response_id)
    {
        $this->require_admin();
        $survey_id = (int) $survey_id;
        $response_id = (int) $response_id;
        $response = $this->db
            ->select('r.*, s.nama AS student_name, c.tingkat, c.nama AS class_name, sv.title AS survey_title, sv.report_type AS survey_report_type')
            ->from('stakeholder_survey_responses r')
            ->join('m_siswa s', 's.id = r.student_id', 'left')
            ->join('m_kelas c', 'c.id = r.class_id', 'left')
            ->join('stakeholder_surveys sv', 'sv.id = r.survey_id')
            ->where('r.id', $response_id)
            ->where('r.survey_id', $survey_id)
            ->where('r.status', 'COMPLETED')
            ->get()
            ->row_array();
        if (!$response) {
            show_404();
            return;
        }
        $snapshot = !empty($response['response_snapshot'])
            ? json_decode($response['response_snapshot'], true)
            : null;
        if (is_array($snapshot) && isset($snapshot['questions']) && is_array($snapshot['questions'])) {
            if (isset($snapshot['survey_title']) && is_string($snapshot['survey_title'])) {
                $response['survey_title'] = $snapshot['survey_title'];
            }
            if (isset($snapshot['student_name']) && is_string($snapshot['student_name'])) {
                $response['student_name'] = $snapshot['student_name'];
            }
            $response['snapshot_class_name'] = isset($snapshot['class_name']) ? $snapshot['class_name'] : null;
            $response['snapshot_grade_level'] = isset($snapshot['grade_level']) ? $snapshot['grade_level'] : null;
            $response['snapshot_academic_year'] = isset($snapshot['academic_year']) ? $snapshot['academic_year'] : null;
            $this->d['p'] = 'admin/response_detail';
            $this->d['response'] = $response;
            $this->d['questions'] = $snapshot['questions'];
            $this->load->view('template_utama', $this->d);
            return;
        }

        $answer_rows = $this->db
            ->where('response_id', $response_id)
            ->get('stakeholder_survey_answers')
            ->result_array();
        $matrix_rows = $this->db
            ->select('ma.question_item_id, ma.rating_value, qi.question_id')
            ->from('stakeholder_survey_matrix_answers ma')
            ->join('stakeholder_survey_question_items qi', 'qi.id = ma.question_item_id')
            ->join('stakeholder_survey_questions q', 'q.id = qi.question_id')
            ->where('ma.response_id', $response_id)
            ->where('q.survey_id', (int) $response['survey_id'])
            ->get()
            ->result_array();

        $answered_questions = array();
        foreach ($answer_rows as $answer_row) {
            $answered_questions[(int) $answer_row['question_id']] = true;
        }
        foreach ($matrix_rows as $matrix_row) {
            $answered_questions[(int) $matrix_row['question_id']] = true;
        }

        $questions = $this->db
            ->where('survey_id', (int) $response['survey_id'])
            ->order_by('sort_order', 'ASC')
            ->order_by('id', 'ASC')
            ->get('stakeholder_survey_questions')
            ->result_array();
        $visible_questions = array();
        foreach ($questions as $question) {
            $question_id = (int) $question['id'];
            $target_rows = $this->db
                ->select('class_id')
                ->where('question_id', $question_id)
                ->get('stakeholder_survey_question_classes')
                ->result_array();
            $is_applicable = empty($target_rows);
            foreach ($target_rows as $target_row) {
                if ((int) $target_row['class_id'] === (int) $response['class_id']) {
                    $is_applicable = true;
                    break;
                }
            }
            if (!$is_applicable && empty($answered_questions[$question_id])) {
                continue;
            }

            $question['options'] = $this->db
                ->where('question_id', $question_id)
                ->order_by('sort_order', 'ASC')
                ->order_by('id', 'ASC')
                ->get('stakeholder_survey_question_options')
                ->result_array();
            $question['items'] = $this->db
                ->where('question_id', $question_id)
                ->order_by('sort_order', 'ASC')
                ->order_by('id', 'ASC')
                ->get('stakeholder_survey_question_items')
                ->result_array();
            $visible_questions[] = $question;
        }

        $answers_by_question = array();
        $comments_by_question = array();
        foreach ($answer_rows as $answer_row) {
            $question_id = (int) $answer_row['question_id'];
            $answers_by_question[$question_id] = $answer_row['answer'];
            if (isset($answer_row['answer_comment'])) {
                $comments_by_question[$question_id] = $answer_row['answer_comment'];
            }
        }
        $matrix_by_item = array();
        foreach ($matrix_rows as $matrix_row) {
            $matrix_by_item[(int) $matrix_row['question_item_id']] = (int) $matrix_row['rating_value'];
        }

        $detail_questions = array();
        foreach ($visible_questions as $question) {
            $question_id = (int) $question['id'];
            $raw_answer = isset($answers_by_question[$question_id])
                ? (string) $answers_by_question[$question_id]
                : '';
            $display_answers = array();

            if ($question['question_type'] === 'RATING_MATRIX') {
                foreach ($question['items'] as $item) {
                    $item_id = (int) $item['id'];
                    $rating = isset($matrix_by_item[$item_id]) ? $matrix_by_item[$item_id] : null;
                    $rating_label = 'Not answered';
                    if ($rating !== null) {
                        $rating_label = 'Rating ' . $rating;
                        if (isset($question['options'][$rating - 1])) {
                            $option = $question['options'][$rating - 1];
                            $rating_label .= ' - ' . $option['option_label'];
                            if (!empty($option['option_label_indonesian'])) {
                                $rating_label .= ' / ' . $option['option_label_indonesian'];
                            }
                        }
                    }
                    $display_answers[] = array(
                        'label' => $item['item_label'],
                        'label_indonesian' => $item['item_label_indonesian'],
                        'value' => $rating_label
                    );
                }
                if (trim($raw_answer) !== '') {
                    $display_answers[] = array(
                        'label' => $question['comment_prompt'],
                        'label_indonesian' => $question['comment_prompt_indonesian'],
                        'value' => $raw_answer
                    );
                }
            } elseif ($question['question_type'] === 'RATING') {
                $rating = ctype_digit($raw_answer) ? (int) $raw_answer : 0;
                $rating_label = 'Not answered';
                if ($rating > 0) {
                    $rating_label = 'Rating ' . $rating;
                    if (isset($question['options'][$rating - 1])) {
                        $option = $question['options'][$rating - 1];
                        $rating_label .= ' - ' . $option['option_label'];
                        if (!empty($option['option_label_indonesian'])) {
                            $rating_label .= ' / ' . $option['option_label_indonesian'];
                        }
                    }
                }
                $display_answers[] = array(
                    'label' => 'Rating',
                    'label_indonesian' => '',
                    'value' => $rating_label
                );
            } elseif ($question['question_type'] === 'CHECKBOX' && isset($question['is_ranked']) && $question['is_ranked'] === 'Y') {
                $selected_ids = is_array($raw_answer)
                    ? $raw_answer
                    : (is_scalar($raw_answer) ? explode(',', (string) $raw_answer) : array());
                $rank = 0;
                foreach ($selected_ids as $selected_id) {
                    if (!is_scalar($selected_id) || !ctype_digit((string) $selected_id) || (int) $selected_id < 1) {
                        continue;
                    }
                    foreach ($question['options'] as $option) {
                        if ((int) $option['id'] === (int) $selected_id) {
                            $label = $option['option_label'];
                            if (!empty($option['option_label_indonesian'])) {
                                $label .= ' / ' . $option['option_label_indonesian'];
                            }
                            $rank++;
                            $entry['answers'][] = array(
                                'label' => 'Rank ' . $rank,
                                'label_indonesian' => 'Urutan ' . $rank,
                                'value' => $label
                            );
                            break;
                        }
                    }
                }
                if ($rank === 0) {
                    $entry['answers'][] = array(
                        'label' => 'Answer',
                        'label_indonesian' => '',
                        'value' => 'Not answered'
                    );
                }
            } elseif ($question['question_type'] === 'RADIO' || $question['question_type'] === 'CHECKBOX') {
                $selected_ids = $question['question_type'] === 'CHECKBOX'
                    ? array_map('intval', explode(',', $raw_answer))
                    : array((int) $raw_answer);
                if ($question['question_type'] === 'CHECKBOX' && isset($question['is_ranked']) && $question['is_ranked'] === 'Y') {
                    foreach ($selected_ids as $rank_index => $selected_id) {
                        foreach ($question['options'] as $option) {
                            if ((int) $option['id'] === $selected_id) {
                                $label = $option['option_label'];
                                if (!empty($option['option_label_indonesian'])) {
                                    $label .= ' / ' . $option['option_label_indonesian'];
                                }
                                $display_answers[] = array(
                                    'label' => 'Rank ' . ($rank_index + 1),
                                    'label_indonesian' => 'Urutan ' . ($rank_index + 1),
                                    'value' => $label
                                );
                                break;
                            }
                        }
                    }
                    $question['display_answers'] = $display_answers;
                    $detail_questions[] = $question;
                    continue;
                }
                $selected_labels = array();
                foreach ($question['options'] as $option) {
                    if (in_array((int) $option['id'], $selected_ids, true)) {
                        $label = $option['option_label'];
                        if (!empty($option['option_label_indonesian'])) {
                            $label .= ' / ' . $option['option_label_indonesian'];
                        }
                        $selected_labels[] = $label;
                    }
                }
                $display_answers[] = array(
                    'label' => 'Answer',
                    'label_indonesian' => '',
                    'value' => !empty($selected_labels) ? implode(', ', $selected_labels) : 'Not answered'
                );
                if (
                    $question['question_type'] === 'RADIO'
                    && !empty($comments_by_question[$question_id])
                    && !empty($question['comment_prompt'])
                ) {
                    $display_answers[] = array(
                        'label' => $question['comment_prompt'],
                        'label_indonesian' => $question['comment_prompt_indonesian'],
                        'value' => $comments_by_question[$question_id]
                    );
                }
            } else {
                $display_answers[] = array(
                    'label' => 'Answer',
                    'label_indonesian' => '',
                    'value' => trim($raw_answer) !== '' ? $raw_answer : 'Not answered'
                );
            }

            $question['display_answers'] = $display_answers;
            $detail_questions[] = $question;
        }

        $this->d['p'] = 'admin/response_detail';
        $this->d['response'] = $response;
        $this->d['questions'] = $detail_questions;
        $this->load->view('template_utama', $this->d);
    }

    public function export($survey_id)
    {
        $this->require_admin();
        $survey_id = (int) $survey_id;
        $this->load->library('Excel');
        $survey = $this->db->where('id', $survey_id)->get('stakeholder_surveys')->row_array();
        $responses = $this->db
            ->select('r.*, s.nama AS student_name, c.nama AS class_name, t.tahun AS academic_year_code')
            ->from('stakeholder_survey_responses r')
            ->join('m_siswa s', 's.id = r.student_id')
            ->join('m_kelas c', 'c.id = r.class_id', 'left')
            ->join('tahun t', 't.id = r.tahun_id', 'left')
            ->where('r.survey_id', $survey_id)
            ->where('r.status', 'COMPLETED')
            ->get()
            ->result_array();
        $questions = $this->db->where('survey_id', $survey_id)->order_by('sort_order', 'ASC')->get('stakeholder_survey_questions')->result_array();

        $this->excel->setActiveSheetIndex(0);
        $sheet = $this->excel->getActiveSheet();
        $question_headers = array();
        $matrix_items_by_question = array();
        $matrix_options_by_question = array();
        $matrix_item_headers = array();
        foreach ($questions as $question) {
            $question_title = $question['question']
                . (!empty($question['question_indonesian']) ? ' / ' . $question['question_indonesian'] : '');
            if ($question['question_type'] === 'RATING_MATRIX') {
                $question_headers[] = $question_title . ' / Comment: ' . $question['comment_prompt']
                    . (!empty($question['comment_prompt_indonesian']) ? ' / ' . $question['comment_prompt_indonesian'] : '');
                $matrix_items_by_question[(int) $question['id']] = $this->db
                    ->where('question_id', (int) $question['id'])
                    ->order_by('sort_order', 'ASC')
                    ->get('stakeholder_survey_question_items')
                    ->result_array();
                $matrix_options_by_question[(int) $question['id']] = $this->db
                    ->where('question_id', (int) $question['id'])
                    ->order_by('sort_order', 'ASC')
                    ->get('stakeholder_survey_question_options')
                    ->result_array();
                foreach ($matrix_items_by_question[(int) $question['id']] as $item) {
                    $matrix_item_headers[] = $question_title . ' / ' . $item['item_label']
                        . (!empty($item['item_label_indonesian']) ? ' / ' . $item['item_label_indonesian'] : '');
                }
            } else {
                $question_headers[] = $question_title;
            }
        }
        $headers = array_merge(array('Student', 'Class', 'Academic Year', 'Submitted At'), $question_headers, $matrix_item_headers);
        foreach ($headers as $column => $header) {
            $sheet->setCellValueByColumnAndRow($column, 1, $header);
        }
        foreach ($responses as $row_index => $response) {
            $sheet->setCellValueByColumnAndRow(0, $row_index + 2, $response['student_name']);
            $sheet->setCellValueByColumnAndRow(1, $row_index + 2, $response['class_name']);
            $academic_year = '';
            if (!empty($response['academic_year_code'])) {
                $year_start = substr((string) $response['academic_year_code'], 0, 4);
                $academic_year = $year_start . '/' . ((int) $year_start + 1);
            }
            $sheet->setCellValueByColumnAndRow(2, $row_index + 2, $academic_year);
            $sheet->setCellValueByColumnAndRow(3, $row_index + 2, $response['submitted_at']);
            foreach ($questions as $question_index => $question) {
                $answer = $this->db
                    ->where('response_id', (int) $response['id'])
                    ->where('question_id', (int) $question['id'])
                    ->get('stakeholder_survey_answers')
                    ->row_array();
                $answer_text = $answer ? $answer['answer'] : '';
                if ($answer && $question['question_type'] === 'CHECKBOX') {
                    $option_labels = array();
                    foreach (array_map('intval', explode(',', $answer_text)) as $rank_index => $option_id) {
                        $option = $this->db
                            ->where('id', $option_id)
                            ->where('question_id', (int) $question['id'])
                            ->get('stakeholder_survey_question_options')
                            ->row_array();
                        if ($option) {
                            $option_label = $option['option_label']
                                . (!empty($option['option_label_indonesian']) ? ' / ' . $option['option_label_indonesian'] : '');
                            $option_labels[] = $question['is_ranked'] === 'Y'
                                ? 'Rank ' . ($rank_index + 1) . ': ' . $option_label
                                : $option_label;
                        }
                    }
                    $answer_text = implode(', ', $option_labels);
                } elseif ($answer && $question['question_type'] === 'RADIO') {
                    $option = $this->db
                        ->where('id', (int) $answer_text)
                        ->where('question_id', (int) $question['id'])
                        ->get('stakeholder_survey_question_options')
                        ->row_array();
                    $answer_text = $option
                        ? $option['option_label'] . (!empty($option['option_label_indonesian']) ? ' / ' . $option['option_label_indonesian'] : '')
                        : $answer_text;
                    if (!empty($question['comment_prompt']) && !empty($answer['answer_comment'])) {
                        $comment_label = $question['comment_prompt']
                            . (!empty($question['comment_prompt_indonesian']) ? ' / ' . $question['comment_prompt_indonesian'] : '');
                        $answer_text .= "\n" . $comment_label . ': ' . $answer['answer_comment'];
                    }
                } elseif ($answer && $question['question_type'] === 'RATING') {
                    $rating = (int) $answer_text;
                    $option = $this->db
                        ->where('question_id', (int) $question['id'])
                        ->order_by('sort_order', 'ASC')
                        ->get('stakeholder_survey_question_options')
                        ->result_array();
                    $answer_text = isset($option[$rating - 1])
                        ? $rating . ' - ' . $option[$rating - 1]['option_label']
                            . (!empty($option[$rating - 1]['option_label_indonesian']) ? ' / ' . $option[$rating - 1]['option_label_indonesian'] : '')
                        : $answer_text;
                }
                $sheet->setCellValueByColumnAndRow($question_index + 4, $row_index + 2, $answer_text);
            }

            $matrix_column = count($questions) + 4;
            foreach ($matrix_items_by_question as $question_id => $items) {
                $options = $matrix_options_by_question[$question_id];
                foreach ($items as $item) {
                    $matrix_answer = $this->db
                        ->where('response_id', (int) $response['id'])
                        ->where('question_item_id', (int) $item['id'])
                        ->get('stakeholder_survey_matrix_answers')
                        ->row_array();
                    $rating_text = '';
                    if ($matrix_answer) {
                        $rating = (int) $matrix_answer['rating_value'];
                        $option = isset($options[$rating - 1]) ? $options[$rating - 1] : null;
                        $rating_text = $option
                            ? $rating . ' - ' . $option['option_label']
                                . (!empty($option['option_label_indonesian']) ? ' / ' . $option['option_label_indonesian'] : '')
                            : (string) $rating;
                    }
                    $sheet->setCellValueByColumnAndRow($matrix_column, $row_index + 2, $rating_text);
                    $matrix_column++;
                }
            }
        }

        $filename = 'survey-' . $survey_id . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        $this->excel->getActiveSheet()->setTitle('Survey Results');
        $writer = PHPExcel_IOFactory::createWriter($this->excel, 'Excel2007');
        $writer->save('php://output');
        exit;
    }

    public function form($survey_id, $report_type, $student_id)
    {
        $logged_student_id = $this->require_student();
        $survey_id = (int) $survey_id;
        $report_type = strtoupper($report_type);
        $student_id = (int) $student_id;
        if ($student_id !== $logged_student_id) {
            show_error('You do not have access to this student survey.', 403);
            return;
        }

        $survey = $this->db
            ->where('id', $survey_id)
            ->where('report_type', $report_type)
            ->where('is_active', 'Y')
            ->where('is_mandatory', 'Y')
            ->get('stakeholder_surveys')
            ->row_array();
        if (!$survey || !$this->survey_is_open($survey)) {
            show_error('This survey is not currently available.', 404);
            return;
        }
        $tahun = $this->db->where('id', (int) $survey['tahun_id'])->get('tahun')->row_array();
        if (!$tahun) {
            show_404();
            return;
        }
        $class_id = $this->survey->get_student_class_id($student_id, $tahun['tahun']);
        if (
            $this->survey->is_completed($survey_id, $student_id)
            && !$this->survey->has_unanswered_questions($survey_id, $student_id, $class_id)
        ) {
            $redirect_url = $this->session->userdata('stakeholder_survey_redirect');
            if ($redirect_url) {
                redirect($redirect_url);
            } else {
                redirect('lihat_raport');
            }
            return;
        }

        $questions = $this->survey->get_applicable_questions($survey['id'], $class_id);

        $this->d['p'] = 'parent/form';
        $this->d['survey'] = $survey;
        $this->d['tahun'] = $tahun;
        $this->d['student_id'] = $student_id;
        $this->d['student'] = $this->db->select('id, nama')->where('id', $student_id)->get('m_siswa')->row_array();
        if (!$this->d['student']) {
            show_404();
            return;
        }
        $student_class = $class_id !== null
            ? $this->db->select('nama')->where('id', (int) $class_id)->get('m_kelas')->row_array()
            : null;
        $this->d['student_class'] = $student_class ? $student_class['nama'] : '';
        $this->d['questions'] = $questions;
        $this->d['report_type'] = $report_type;
        $this->d['survey_error'] = $this->session->flashdata('survey_error');
        $old_answers = $this->session->flashdata('survey_answers');
        $this->d['old_answers'] = !empty($old_answers)
            ? (array) $old_answers
            : $this->survey->get_old_answers($survey_id, $student_id);
        $old_matrix_answers = $this->session->flashdata('survey_matrix_answers');
        $this->d['old_matrix_answers'] = is_array($old_matrix_answers)
            ? $old_matrix_answers
            : $this->survey->get_old_matrix_answers($survey_id, $student_id);
        $old_comment_answers = $this->session->flashdata('survey_comment_answers');
        $this->d['old_comment_answers'] = is_array($old_comment_answers)
            ? $old_comment_answers
            : $this->survey->get_old_comments($survey_id, $student_id);
        $this->load->view('parent/form', $this->d);
    }

    private function build_answer_review($questions, $answers, $matrix_answers, $comment_answers)
    {
        $review = array();

        foreach ($questions as $question) {
            $question_id = (int) $question['id'];
            $entry = array(
                'question' => $question['question'],
                'question_indonesian' => $question['question_indonesian'],
                'answers' => array()
            );
            $raw_answer = isset($answers[$question_id]) ? $answers[$question_id] : '';
            $raw_comment = isset($comment_answers[$question_id]) ? $comment_answers[$question_id] : '';

            if ($question['question_type'] === 'RATING_MATRIX') {
                $question_matrix_answers = isset($matrix_answers[$question_id]) && is_array($matrix_answers[$question_id])
                    ? $matrix_answers[$question_id]
                    : array();
                foreach ($question['items'] as $item) {
                    $item_id = (int) $item['id'];
                    $raw_rating = isset($question_matrix_answers[$item_id])
                        ? $question_matrix_answers[$item_id]
                        : '';
                    $value = 'Not answered';
                    if (is_scalar($raw_rating) && ctype_digit((string) $raw_rating)) {
                        $rating = (int) $raw_rating;
                        if ($rating > 0 && isset($question['options'][$rating - 1])) {
                            $option = $question['options'][$rating - 1];
                            $value = $rating . ' - ' . $option['option_label'];
                            if (!empty($option['option_label_indonesian'])) {
                                $value .= ' / ' . $option['option_label_indonesian'];
                            }
                        }
                    }
                    $entry['answers'][] = array(
                        'label' => $item['item_label'],
                        'label_indonesian' => $item['item_label_indonesian'],
                        'value' => $value
                    );
                }

                if (is_scalar($raw_answer) && trim((string) $raw_answer) !== '') {
                    $entry['answers'][] = array(
                        'label' => $question['comment_prompt'],
                        'label_indonesian' => $question['comment_prompt_indonesian'],
                        'value' => trim((string) $raw_answer)
                    );
                }
            } elseif ($question['question_type'] === 'RATING') {
                $value = 'Not answered';
                if (is_scalar($raw_answer) && ctype_digit((string) $raw_answer)) {
                    $rating = (int) $raw_answer;
                    if ($rating > 0 && isset($question['options'][$rating - 1])) {
                        $option = $question['options'][$rating - 1];
                        $value = $rating . ' - ' . $option['option_label'];
                        if (!empty($option['option_label_indonesian'])) {
                            $value .= ' / ' . $option['option_label_indonesian'];
                        }
                    }
                }
                $entry['answers'][] = array('label' => 'Rating', 'label_indonesian' => '', 'value' => $value);
            } elseif ($question['question_type'] === 'CHECKBOX' && isset($question['is_ranked']) && $question['is_ranked'] === 'Y') {
                $selected_ids = is_array($raw_answer)
                    ? $raw_answer
                    : (is_scalar($raw_answer) ? explode(',', (string) $raw_answer) : array());
                $rank = 0;
                foreach ($selected_ids as $selected_id) {
                    if (!is_scalar($selected_id) || !ctype_digit((string) $selected_id) || (int) $selected_id < 1) {
                        continue;
                    }
                    foreach ($question['options'] as $option) {
                        if ((int) $option['id'] === (int) $selected_id) {
                            $label = $option['option_label'];
                            if (!empty($option['option_label_indonesian'])) {
                                $label .= ' / ' . $option['option_label_indonesian'];
                            }
                            $rank++;
                            $entry['answers'][] = array(
                                'label' => 'Rank ' . $rank,
                                'label_indonesian' => 'Urutan ' . $rank,
                                'value' => $label
                            );
                            break;
                        }
                    }
                }
                if ($rank === 0) {
                    $entry['answers'][] = array(
                        'label' => 'Answer',
                        'label_indonesian' => '',
                        'value' => 'Not answered'
                    );
                }
            } elseif ($question['question_type'] === 'RADIO' || $question['question_type'] === 'CHECKBOX') {
                $selected_ids = is_array($raw_answer)
                    ? $raw_answer
                    : ($question['question_type'] === 'CHECKBOX' && is_scalar($raw_answer)
                        ? explode(',', (string) $raw_answer)
                        : array($raw_answer));
                $selected_labels = array();
                foreach ($selected_ids as $selected_id) {
                    if (!is_scalar($selected_id)) {
                        continue;
                    }
                    foreach ($question['options'] as $option) {
                        if ((string) $option['id'] === (string) $selected_id) {
                            $label = $option['option_label'];
                            if (!empty($option['option_label_indonesian'])) {
                                $label .= ' / ' . $option['option_label_indonesian'];
                            }
                            $selected_labels[] = $label;
                            break;
                        }
                    }
                }
                $entry['answers'][] = array(
                    'label' => 'Answer',
                    'label_indonesian' => '',
                    'value' => !empty($selected_labels) ? implode(', ', $selected_labels) : 'Not answered'
                );
                if (
                    $question['question_type'] === 'RADIO'
                    && is_scalar($raw_comment)
                    && trim((string) $raw_comment) !== ''
                ) {
                    $entry['answers'][] = array(
                        'label' => $question['comment_prompt'],
                        'label_indonesian' => $question['comment_prompt_indonesian'],
                        'value' => trim((string) $raw_comment)
                    );
                }
            } else {
                $value = is_scalar($raw_answer) ? trim((string) $raw_answer) : '';
                $entry['answers'][] = array(
                    'label' => 'Answer',
                    'label_indonesian' => '',
                    'value' => $value !== '' ? $value : 'Not answered'
                );
            }

            $review[] = $entry;
        }

        return $review;
    }

    public function submit($survey_id)
    {
        $student_id = $this->require_student();
        if ($this->input->method(TRUE) !== 'POST') {
            show_error('Invalid request method.', 405);
            return;
        }

        $survey_id = (int) $survey_id;
        $survey = $this->db
            ->where('id', $survey_id)
            ->where('is_active', 'Y')
            ->where('is_mandatory', 'Y')
            ->get('stakeholder_surveys')
            ->row_array();
        if (!$survey || !$this->survey_is_open($survey)) {
            show_error('This survey is not currently available.', 404);
            return;
        }

        $tahun = $this->db->where('id', (int) $survey['tahun_id'])->get('tahun')->row_array();
        if (!$tahun) {
            show_404();
            return;
        }

        $answers = $this->input->post('answers');
        $matrix_answers = $this->input->post('matrix_answers');
        $comment_answers = $this->input->post('comment_answers');
        $answers = is_array($answers) ? $answers : array();
        $matrix_answers = is_array($matrix_answers) ? $matrix_answers : array();
        $comment_answers = is_array($comment_answers) ? $comment_answers : array();
        $class_id = $this->survey->get_student_class_id($student_id, $tahun['tahun']);
        $questions = $this->survey->get_applicable_questions($survey_id, $class_id);
        $parent_id = (int) $this->session->userdata($this->sespre . 'id');
        $validation = $this->survey->save_submission($survey_id, $parent_id, $student_id, $answers, $matrix_answers, true, $comment_answers);
        if (!$validation['ok']) {
            $this->session->set_flashdata('survey_error', $validation['error']);
            $this->session->set_flashdata('survey_answers', $answers);
            $this->session->set_flashdata('survey_matrix_answers', $matrix_answers);
            $this->session->set_flashdata('survey_comment_answers', $comment_answers);
            redirect('stakeholder_survey/form/' . $survey_id . '/' . $survey['report_type'] . '/' . $student_id);
            return;
        }

        $this->d['survey'] = $survey;
        $this->d['tahun'] = $tahun;
        $this->d['student_id'] = $student_id;
        $this->d['student'] = $this->db->select('id, nama')->where('id', $student_id)->get('m_siswa')->row_array();
        $student_class = $class_id !== null
            ? $this->db->select('nama')->where('id', (int) $class_id)->get('m_kelas')->row_array()
            : null;
        $this->d['student_class'] = $student_class ? $student_class['nama'] : '';
        $this->d['questions'] = $questions;
        $this->d['report_type'] = $survey['report_type'];
        $this->d['answer_review'] = $this->build_answer_review($questions, $answers, $matrix_answers, $comment_answers);
        $this->d['answers'] = $answers;
        $this->d['matrix_answers'] = $matrix_answers;
        $this->d['comment_answers'] = $comment_answers;
        $this->session->set_userdata('stakeholder_survey_review', array(
            'survey_id' => $survey_id,
            'student_id' => $student_id,
            'survey_hash' => $this->review_hash($survey),
            'answers_hash' => $this->review_hash(array($answers, $matrix_answers, $comment_answers)),
            'questions_hash' => $this->review_hash($questions)
        ));
        $this->load->view('parent/confirm', $this->d);
    }

    public function edit_answers($survey_id)
    {
        $student_id = $this->require_student();
        if ($this->input->method(TRUE) !== 'POST') {
            show_error('Invalid request method.', 405);
            return;
        }

        $survey_id = (int) $survey_id;
        $survey = $this->db
            ->where('id', $survey_id)
            ->where('is_active', 'Y')
            ->where('is_mandatory', 'Y')
            ->get('stakeholder_surveys')
            ->row_array();
        if (!$survey || !$this->survey_is_open($survey)) {
            show_error('This survey is not currently available.', 404);
            return;
        }

        $answers = $this->input->post('answers');
        $matrix_answers = $this->input->post('matrix_answers');
        $comment_answers = $this->input->post('comment_answers');
        $this->session->unset_userdata('stakeholder_survey_review');
        $this->session->set_flashdata('survey_answers', is_array($answers) ? $answers : array());
        $this->session->set_flashdata('survey_matrix_answers', is_array($matrix_answers) ? $matrix_answers : array());
        $this->session->set_flashdata('survey_comment_answers', is_array($comment_answers) ? $comment_answers : array());
        redirect('stakeholder_survey/form/' . $survey_id . '/' . $survey['report_type'] . '/' . $student_id);
    }

    public function complete($survey_id)
    {
        $student_id = $this->require_student();
        if ($this->input->method(TRUE) !== 'POST') {
            show_error('Invalid request method.', 405);
            return;
        }

        $survey_id = (int) $survey_id;
        $survey = $this->db
            ->where('id', $survey_id)
            ->where('is_active', 'Y')
            ->where('is_mandatory', 'Y')
            ->get('stakeholder_surveys')
            ->row_array();
        if (!$survey || !$this->survey_is_open($survey)) {
            show_error('This survey is not currently available.', 404);
            return;
        }

        $answers = $this->input->post('answers');
        $matrix_answers = $this->input->post('matrix_answers');
        $comment_answers = $this->input->post('comment_answers');
        $answers = is_array($answers) ? $answers : array();
        $matrix_answers = is_array($matrix_answers) ? $matrix_answers : array();
        $comment_answers = is_array($comment_answers) ? $comment_answers : array();
        $review = $this->session->userdata('stakeholder_survey_review');
        $tahun = $this->db->where('id', (int) $survey['tahun_id'])->get('tahun')->row_array();
        $class_id = $tahun ? $this->survey->get_student_class_id($student_id, $tahun['tahun']) : null;
        $questions = $this->survey->get_applicable_questions($survey_id, $class_id);
        if (
            !is_array($review)
            || !isset($review['survey_id'], $review['student_id'], $review['survey_hash'], $review['answers_hash'], $review['questions_hash'])
            || (int) $review['survey_id'] !== $survey_id
            || (int) $review['student_id'] !== $student_id
            || !hash_equals((string) $review['survey_hash'], $this->review_hash($survey))
            || !hash_equals((string) $review['answers_hash'], $this->review_hash(array($answers, $matrix_answers, $comment_answers)))
            || !hash_equals((string) $review['questions_hash'], $this->review_hash($questions))
        ) {
            $this->session->unset_userdata('stakeholder_survey_review');
            $this->session->set_flashdata('survey_error', 'The survey changed or the review expired. Please review your answers again.');
            $this->session->set_flashdata('survey_answers', $answers);
            $this->session->set_flashdata('survey_matrix_answers', $matrix_answers);
            $this->session->set_flashdata('survey_comment_answers', $comment_answers);
            redirect('stakeholder_survey/form/' . $survey_id . '/' . $survey['report_type'] . '/' . $student_id);
            return;
        }

        $parent_id = (int) $this->session->userdata($this->sespre . 'id');
        $result = $this->survey->save_submission($survey_id, $parent_id, $student_id, $answers, $matrix_answers, false, $comment_answers);

        if (!$result['ok']) {
            $this->session->set_flashdata('survey_error', $result['error']);
            $this->session->set_flashdata('survey_answers', $answers);
            $this->session->set_flashdata('survey_matrix_answers', $matrix_answers);
            $this->session->set_flashdata('survey_comment_answers', $comment_answers);
            redirect('stakeholder_survey/form/' . $survey_id . '/' . $survey['report_type'] . '/' . $student_id);
            return;
        }

        $this->session->unset_userdata('stakeholder_survey_review');
        $this->session->unset_userdata('stakeholder_survey_redirect');
        redirect('stakeholder_survey/success/' . $survey_id);
    }

    public function success($survey_id)
    {
        $student_id = $this->require_student();
        $survey_id = (int) $survey_id;
        $survey = $this->db->where('id', $survey_id)->get('stakeholder_surveys')->row_array();
        if (!$survey || !$this->survey->is_completed($survey_id, $student_id)) {
            show_404();
            return;
        }

        $this->d['survey'] = $survey;
        $this->d['report_url'] = base_url('lihat_raport');
        $this->load->view('parent/success', $this->d);
    }

    public function mobile_status($nis = null)
    {
        $this->output->set_header('Cache-Control: private, no-store, no-cache, must-revalidate');
        $this->output->set_header('Pragma: no-cache');
        $raw_nis = $this->input->get('nis');
        if (!is_scalar($raw_nis) || trim((string) $raw_nis) === '') {
            $this->output
                ->set_status_header(400)
                ->set_content_type('application/json')
                ->set_output(json_encode(array(
                    'success' => false,
                    'survey_due' => false,
                    'reason' => 'invalid_nis',
                    'surveys' => array()
                )));
            return;
        }

        // $student_id = (int) $this->session->userdata($this->sespre . 'konid');
        // if ($this->session->userdata($this->sespre . 'level') !== 'siswa' || $student_id < 1) {
        //     $this->output
        //         ->set_status_header(401)
        //         ->set_content_type('application/json')
        //         ->set_output(json_encode(array(
        //             'success' => false,
        //             'survey_due' => false,
        //             'reason' => 'authentication_required',
        //             'surveys' => array()
        //         )));
        //     return;
        // }
        $nis = trim((string) $raw_nis);
        $student = $this->db->select('id')->from('m_siswa')->where('nis', $nis)->get()->row_array();
        if (!$student) {
            $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(array(
                    'success' => false,
                    'survey_due' => false,
                    'reason' => 'nis_session_mismatch',
                    'surveys' => array()
                )));
            return;
        }

        $student_id = $student['id'];

        $student = $this->db
            ->select('id')
            ->where('id', $student_id)
            ->where('nis', $nis)
            ->get('m_siswa')
            ->row_array();
        if (!$student) {
            $this->output
                ->set_status_header(403)
                ->set_content_type('application/json')
                ->set_output(json_encode(array(
                    'success' => false,
                    'survey_due' => false,
                    'reason' => 'nis_session_mismatch',
                    'surveys' => array()
                )));
            return;
        }

        if (
            !$this->db->field_exists('start_date', 'stakeholder_surveys')
            || !$this->db->field_exists('end_date', 'stakeholder_surveys')
        ) {
            $this->output
                ->set_status_header(503)
                ->set_content_type('application/json')
                ->set_output(json_encode(array(
                    'success' => false,
                    'survey_due' => false,
                    'reason' => 'survey_period_not_configured',
                    'surveys' => array()
                )));
            return;
        }

        $today = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        $today = $today->format('Y-m-d');
        $active_surveys = $this->db
            ->select('s.id, s.report_type, t.tahun')
            ->from('stakeholder_surveys s')
            ->join('tahun t', 't.id = s.tahun_id')
            ->where('s.is_active', 'Y')
            ->where('s.start_date <=', $today)
            ->where('s.end_date >=', $today)
            ->order_by('s.start_date', 'ASC')
            ->order_by('s.id', 'ASC')
            ->get()
            ->result_array();

        if (empty($active_surveys)) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(array(
                    'success' => true,
                    'survey_due' => false,
                    'reason' => 'no_active_survey',
                    'surveys' => array()
                )));
            return;
        }

        $survey_ids = array_map('intval', array_column($active_surveys, 'id'));
        $completed_rows = $this->db
            ->select('survey_id')
            ->where('student_id', $student_id)
            ->where('status', 'COMPLETED')
            ->where_in('survey_id', $survey_ids)
            ->get('stakeholder_survey_responses')
            ->result_array();
        $completed_survey_ids = array();
        foreach ($completed_rows as $row) {
            $completed_survey_ids[(int) $row['survey_id']] = true;
        }

        $pending_surveys = array();
        foreach ($active_surveys as $survey) {
            $survey_id = (int) $survey['id'];
            if (isset($completed_survey_ids[$survey_id])) {
                continue;
            }

            $semester = (int) substr((string) $survey['tahun'], -1);
            $pending_surveys[] = array(
                'id' => $survey_id,
                'type' => $survey['report_type'],
                'semester' => $semester,
                'url' => base_url('stakeholder_survey/form/' . $survey_id . '/' . $survey['report_type'] . '/' . $student_id)
            );
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(array(
                'success' => true,
                'survey_due' => !empty($pending_surveys),
                'reason' => !empty($pending_surveys) ? 'pending_survey' : 'already_completed',
                'surveys' => $pending_surveys
            )));
    }

    public function check($student_id, $tahun_code, $report_type)
    {
        $student_id = $this->require_student();
        $tahun_code = (string) $tahun_code;
        $report_type = strtoupper($report_type);
        $tahun = $this->db->where('tahun', $tahun_code)->get('tahun')->row_array();
        if (!$tahun) {
            return false;
        }
        $survey = $this->survey->get_survey((int) $tahun['id'], $report_type);
        if (!$survey) {
            return true;
        }
        $tahun = $this->db->where('id', (int) $survey['tahun_id'])->get('tahun')->row_array();
        if (!$tahun) {
            return true;
        }
        $class_id = $this->survey->get_student_class_id($student_id, $tahun['tahun']);
        if (
            $this->survey->is_completed((int) $survey['id'], $student_id)
            && !$this->survey->has_unanswered_questions((int) $survey['id'], $student_id, $class_id)
        ) {
            return true;
        }

        $this->session->set_userdata('stakeholder_survey_redirect', current_url());
        redirect('stakeholder_survey/form/' . $survey['id'] . '/' . $report_type . '/' . $student_id);
        exit;
    }
}