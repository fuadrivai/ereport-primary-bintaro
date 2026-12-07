<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Stakeholder_survey_model extends CI_Model
{
    private function text_length($value)
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    public function get_survey($tahun_id, $report_type)
    {
        return $this->db
            ->where('tahun_id', (int) $tahun_id)
            ->where('report_type', $report_type)
            ->where('is_active', 'Y')
            ->where('is_mandatory', 'Y')
            ->get('stakeholder_surveys')
            ->row_array();
    }

    public function is_open($survey)
    {
        if (
            empty($survey)
            || $survey['is_active'] !== 'Y'
            || empty($survey['start_date'])
            || empty($survey['end_date'])
        ) {
            return false;
        }

        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $survey['start_date'], new DateTimeZone('Asia/Jakarta'));
        $end = DateTimeImmutable::createFromFormat('!Y-m-d', $survey['end_date'], new DateTimeZone('Asia/Jakarta'));
        return $start !== false && $end !== false && $today >= $start && $today <= $end;
    }

    public function get_student_class_id($student_id, $tahun_code)
    {
        $year = substr((string) $tahun_code, 0, 4);
        $row = $this->db
            ->select('id_kelas')
            ->where('id_siswa', (int) $student_id)
            ->where('ta', (int) $year)
            ->order_by('id', 'DESC')
            ->get('t_kelas_siswa')
            ->row_array();

        return $row ? (int) $row['id_kelas'] : null;
    }

    public function get_applicable_questions($survey_id, $class_id)
    {
        $this->db
            ->select('q.*')
            ->from('stakeholder_survey_questions q')
            ->where('q.survey_id', (int) $survey_id)
            ->where('q.is_active', 'Y')
            ->group_start()
                ->where('NOT EXISTS (SELECT 1 FROM stakeholder_survey_question_classes qc WHERE qc.question_id = q.id)', null, false)
                ->or_group_start()
                    ->where('EXISTS (SELECT 1 FROM stakeholder_survey_question_classes qc WHERE qc.question_id = q.id AND qc.class_id = ' . (int) $class_id . ')', null, false)
                ->group_end()
            ->group_end()
            ->order_by('q.sort_order', 'ASC')
            ->order_by('q.id', 'ASC');

        $questions = $this->db->get()->result_array();

        foreach ($questions as &$question) {
            if (in_array($question['question_type'], array('RADIO', 'CHECKBOX', 'RATING', 'RATING_MATRIX'), true)) {
                $question['options'] = $this->db
                    ->where('question_id', (int) $question['id'])
                    ->order_by('sort_order', 'ASC')
                    ->order_by('id', 'ASC')
                    ->get('stakeholder_survey_question_options')
                    ->result_array();
            } else {
                $question['options'] = array();
            }
            $question['items'] = $question['question_type'] === 'RATING_MATRIX'
                ? $this->db
                    ->where('question_id', (int) $question['id'])
                    ->order_by('sort_order', 'ASC')
                    ->order_by('id', 'ASC')
                    ->get('stakeholder_survey_question_items')
                    ->result_array()
                : array();
        }

        return $questions;
    }

    public function is_completed($survey_id, $student_id)
    {
        return $this->db
            ->where('survey_id', (int) $survey_id)
            ->where('student_id', (int) $student_id)
            ->where('status', 'COMPLETED')
            ->count_all_results('stakeholder_survey_responses') > 0;
    }

    public function get_old_answers($survey_id, $student_id)
    {
        $response = $this->db
            ->where('survey_id', (int) $survey_id)
            ->where('student_id', (int) $student_id)
            ->get('stakeholder_survey_responses')
            ->row_array();
        if (!$response) {
            return array();
        }

        $answers = $this->db
            ->where('response_id', (int) $response['id'])
            ->get('stakeholder_survey_answers')
            ->result_array();
        $old_answers = array();
        foreach ($answers as $answer) {
            $old_answers[(int) $answer['question_id']] = $answer['answer'];
        }
        return $old_answers;
    }

    public function get_old_comments($survey_id, $student_id)
    {
        $response = $this->db
            ->where('survey_id', (int) $survey_id)
            ->where('student_id', (int) $student_id)
            ->get('stakeholder_survey_responses')
            ->row_array();
        if (!$response) {
            return array();
        }

        $answers = $this->db
            ->select('question_id, answer_comment')
            ->where('response_id', (int) $response['id'])
            ->where('answer_comment IS NOT NULL', null, false)
            ->get('stakeholder_survey_answers')
            ->result_array();
        $comments = array();
        foreach ($answers as $answer) {
            $comments[(int) $answer['question_id']] = $answer['answer_comment'];
        }
        return $comments;
    }

    public function has_unanswered_questions($survey_id, $student_id, $class_id)
    {
        $questions = $this->get_applicable_questions($survey_id, $class_id);
        $old_answers = $this->get_old_answers($survey_id, $student_id);
        $old_comments = $this->get_old_comments($survey_id, $student_id);
        $old_matrix_answers = $this->get_old_matrix_answers($survey_id, $student_id);

        foreach ($questions as $question) {
            $question_id = (int) $question['id'];
            if ($question['question_type'] === 'RATING_MATRIX') {
                if (
                    $question['is_required'] === 'Y'
                    && count(isset($old_matrix_answers[$question_id]) ? $old_matrix_answers[$question_id] : array()) < count($question['items'])
                ) {
                    return true;
                }
                continue;
            }

            $has_answer = array_key_exists($question_id, $old_answers) && trim((string) $old_answers[$question_id]) !== '';
            if ($has_answer) {
                if (
                    $question['question_type'] === 'RADIO'
                    && !empty($question['comment_prompt'])
                    && empty($old_comments[$question_id])
                ) {
                    return true;
                }
                continue;
            }

            $minimum = $question['min_choices'] === null ? 0 : (int) $question['min_choices'];
            if ($question['is_required'] === 'Y') {
                $minimum = max(1, $minimum);
            }
            if ($minimum > 0 || $question['is_required'] === 'Y') {
                return true;
            }
        }
        return false;
    }

    public function get_old_matrix_answers($survey_id, $student_id)
    {
        $response = $this->db
            ->where('survey_id', (int) $survey_id)
            ->where('student_id', (int) $student_id)
            ->get('stakeholder_survey_responses')
            ->row_array();
        if (!$response) {
            return array();
        }

        $rows = $this->db
            ->select('qi.question_id, ma.question_item_id, ma.rating_value')
            ->from('stakeholder_survey_matrix_answers ma')
            ->join('stakeholder_survey_question_items qi', 'qi.id = ma.question_item_id')
            ->where('ma.response_id', (int) $response['id'])
            ->get()
            ->result_array();
        $answers = array();
        foreach ($rows as $row) {
            $answers[(int) $row['question_id']][(int) $row['question_item_id']] = (int) $row['rating_value'];
        }
        return $answers;
    }

    private function build_response_snapshot($survey, $questions, $answers, $matrix_answers, $comment_answers, $context)
    {
        $snapshot = array(
            'version' => 1,
            'survey_title' => (string) $survey['title'],
            'description' => (string) $survey['description'],
            'survey_id' => (int) $survey['id'],
            'report_type' => (string) $survey['report_type'],
            'academic_year' => (string) $context['academic_year'],
            'tahun_id' => (int) $context['tahun_id'],
            'semester' => (int) $context['semester'],
            'parent_id' => (int) $context['parent_id'],
            'student_id' => (int) $context['student_id'],
            'student_name' => (string) $context['student_name'],
            'class_id' => $context['class_id'] === null ? null : (int) $context['class_id'],
            'class_name' => (string) $context['class_name'],
            'grade_level' => $context['grade_level'] === null ? null : (int) $context['grade_level'],
            'questions' => array()
        );

        foreach ($questions as $question) {
            $question_id = (int) $question['id'];
            $raw_answer = isset($answers[$question_id]) ? (string) $answers[$question_id] : '';
            $raw_comment = isset($comment_answers[$question_id]) ? (string) $comment_answers[$question_id] : '';
            $display_answers = array();

            if ($question['question_type'] === 'RATING_MATRIX') {
                $question_matrix_answers = isset($matrix_answers[$question_id])
                    ? $matrix_answers[$question_id]
                    : array();
                foreach ($question['items'] as $item) {
                    $item_id = (int) $item['id'];
                    $rating = isset($question_matrix_answers[$item_id])
                        ? (int) $question_matrix_answers[$item_id]
                        : 0;
                    $value = 'Not answered';
                    if ($rating > 0) {
                        $value = 'Rating ' . $rating;
                        if (isset($question['options'][$rating - 1])) {
                            $option = $question['options'][$rating - 1];
                            $value .= ' - ' . $option['option_label'];
                            if (!empty($option['option_label_indonesian'])) {
                                $value .= ' / ' . $option['option_label_indonesian'];
                            }
                        }
                    }
                    $display_answers[] = array(
                        'label' => $item['item_label'],
                        'label_indonesian' => $item['item_label_indonesian'],
                        'value' => $value
                    );
                }
                if ($raw_answer !== '') {
                    $display_answers[] = array(
                        'label' => $question['comment_prompt'],
                        'label_indonesian' => $question['comment_prompt_indonesian'],
                        'value' => $raw_answer
                    );
                }
            } elseif ($question['question_type'] === 'RATING') {
                $rating = ctype_digit($raw_answer) ? (int) $raw_answer : 0;
                $value = 'Not answered';
                if ($rating > 0) {
                    $value = 'Rating ' . $rating;
                    if (isset($question['options'][$rating - 1])) {
                        $option = $question['options'][$rating - 1];
                        $value .= ' - ' . $option['option_label'];
                        if (!empty($option['option_label_indonesian'])) {
                            $value .= ' / ' . $option['option_label_indonesian'];
                        }
                    }
                }
                $display_answers[] = array(
                    'label' => 'Rating',
                    'label_indonesian' => '',
                    'value' => $value
                );
            } elseif ($question['question_type'] === 'CHECKBOX' && isset($question['is_ranked']) && $question['is_ranked'] === 'Y') {
                foreach (explode(',', $raw_answer) as $index => $selected_id) {
                    foreach ($question['options'] as $option) {
                        if ((int) $option['id'] === (int) $selected_id) {
                            $label = $option['option_label'];
                            if (!empty($option['option_label_indonesian'])) {
                                $label .= ' / ' . $option['option_label_indonesian'];
                            }
                            $display_answers[] = array(
                                'label' => 'Rank ' . ($index + 1),
                                'label_indonesian' => 'Urutan ' . ($index + 1),
                                'value' => $label
                            );
                            break;
                        }
                    }
                }
            } elseif ($question['question_type'] === 'RADIO' || $question['question_type'] === 'CHECKBOX') {
                $selected_ids = $question['question_type'] === 'CHECKBOX'
                    ? array_map('intval', explode(',', $raw_answer))
                    : array((int) $raw_answer);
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
                if ($question['question_type'] === 'RADIO' && $raw_comment !== '') {
                    $display_answers[] = array(
                        'label' => $question['comment_prompt'],
                        'label_indonesian' => $question['comment_prompt_indonesian'],
                        'value' => $raw_comment
                    );
                }
            } else {
                $display_answers[] = array(
                    'label' => 'Answer',
                    'label_indonesian' => '',
                    'value' => $raw_answer !== '' ? $raw_answer : 'Not answered'
                );
            }

            $snapshot['questions'][] = array(
                'question' => $question['question'],
                'question_indonesian' => $question['question_indonesian'],
                'question_type' => $question['question_type'],
                'is_ranked' => isset($question['is_ranked']) && $question['is_ranked'] === 'Y',
                'is_required' => $question['is_required'],
                'comment_prompt' => $question['comment_prompt'],
                'comment_prompt_indonesian' => $question['comment_prompt_indonesian'],
                'options' => array_map(function ($option) {
                    return array(
                        'label' => $option['option_label'],
                        'label_indonesian' => $option['option_label_indonesian']
                    );
                }, $question['options']),
                'items' => array_map(function ($item) use ($question, $matrix_answers, $question_id) {
                    $rating = isset($matrix_answers[$question_id][(int) $item['id']])
                        ? (int) $matrix_answers[$question_id][(int) $item['id']]
                        : null;
                    $rating_option = $rating !== null && isset($question['options'][$rating - 1])
                        ? $question['options'][$rating - 1]
                        : null;
                    return array(
                        'label' => $item['item_label'],
                        'label_indonesian' => $item['item_label_indonesian'],
                        'rating' => $rating,
                        'rating_label' => $rating_option ? $rating_option['option_label'] : null,
                        'rating_label_indonesian' => $rating_option ? $rating_option['option_label_indonesian'] : null
                    );
                }, $question['items']),
                'display_answers' => $display_answers
            );
        }

        return json_encode($snapshot, JSON_UNESCAPED_UNICODE);
    }

    private function validate_checkbox_answer($raw_value, $question)
    {
        $is_ranked = isset($question['is_ranked']) && $question['is_ranked'] === 'Y';
        if (is_array($raw_value)) {
            $raw_selected_ids = $raw_value;
        } elseif (is_scalar($raw_value) && trim((string) $raw_value) !== '') {
            $raw_selected_ids = explode(',', trim((string) $raw_value));
        } else {
            $raw_selected_ids = array();
        }

        $valid_option_ids = array();
        foreach ($question['options'] as $option) {
            $valid_option_ids[(int) $option['id']] = true;
        }

        $selected_ids = array();
        foreach ($raw_selected_ids as $raw_option_id) {
            if ($is_ranked && $raw_option_id === '') {
                continue;
            }
            if (!is_scalar($raw_option_id) || !ctype_digit((string) $raw_option_id) || (int) $raw_option_id < 1) {
                return array('ok' => false, 'error' => 'Invalid checkbox selection.');
            }

            $option_id = (int) $raw_option_id;
            if (!isset($valid_option_ids[$option_id])) {
                return array('ok' => false, 'error' => 'Invalid checkbox option.');
            }
            if ($is_ranked && in_array($option_id, $selected_ids, true)) {
                return array('ok' => false, 'error' => 'Each ranked checkbox option must be unique.');
            }
            $selected_ids[] = $option_id;
        }

        if (!$is_ranked) {
            $selected_ids = array_values(array_unique($selected_ids));
        }

        $selected_count = count($selected_ids);
        $minimum = $question['min_choices'] === null ? 0 : (int) $question['min_choices'];
        if ($question['is_required'] === 'Y') {
            $minimum = max(1, $minimum);
        }
        $maximum = $question['max_choices'] === null ? null : (int) $question['max_choices'];

        if ($selected_count < $minimum) {
            return array('ok' => false, 'error' => 'Select at least ' . $minimum . ' option(s) for this checkbox question.');
        }
        if ($maximum !== null && $selected_count > $maximum) {
            return array('ok' => false, 'error' => 'Select no more than ' . $maximum . ' option(s) for this checkbox question.');
        }
        if ($is_ranked && ($maximum === null || $minimum !== $maximum || $selected_count !== $maximum)) {
            return array('ok' => false, 'error' => 'Rank exactly ' . ($maximum === null ? 'the required number of' : $maximum) . ' unique option(s).');
        }

        return array(
            'ok' => true,
            'selected_ids' => $selected_ids,
            'answer' => implode(',', $selected_ids)
        );
    }

    public function save_submission($survey_id, $parent_id, $student_id, $answers, $matrix_answers = array(), $dry_run = false, $comment_answers = array())
    {
        $survey = $this->db
            ->where('id', (int) $survey_id)
            ->where('is_active', 'Y')
            ->where('is_mandatory', 'Y')
            ->get('stakeholder_surveys')
            ->row_array();

        if (!$survey || !$this->is_open($survey)) {
            return array('ok' => false, 'error' => 'Survey is unavailable or outside its response period.');
        }

        $tahun = $this->db
            ->where('id', (int) $survey['tahun_id'])
            ->get('tahun')
            ->row_array();

        if (!$tahun) {
            return array('ok' => false, 'error' => 'Academic year not found.');
        }

        $class_id = $this->get_student_class_id($student_id, $tahun['tahun']);
        $semester = (int) substr((string) $tahun['tahun'], -1);
        $questions = $this->get_applicable_questions($survey_id, $class_id);
        $student = $this->db->select('nama')->where('id', (int) $student_id)->get('m_siswa')->row_array();
        if (!$student) {
            return array('ok' => false, 'error' => 'Student record not found.');
        }
        $student_class = $class_id === null ? null : $this->db
            ->select('nama, tingkat')
            ->where('id', $class_id)
            ->get('m_kelas')
            ->row_array();

        $valid_question_ids = array();
        $questions_by_id = array();
        foreach ($questions as $question) {
            $question_id = (int) $question['id'];
            $valid_question_ids[$question_id] = true;
            $questions_by_id[$question_id] = $question;
        }
        if (!is_array($comment_answers)) {
            return array('ok' => false, 'error' => 'Invalid reason responses.');
        }
        foreach (array($answers, $matrix_answers, $comment_answers) as $posted_answers) {
            foreach (array_keys($posted_answers) as $posted_question_id) {
                if (!ctype_digit((string) $posted_question_id) || !isset($valid_question_ids[(int) $posted_question_id])) {
                    return array('ok' => false, 'error' => 'The submitted form contains an unknown or unavailable question.');
                }
            }
        }
        foreach ($comment_answers as $posted_question_id => $comment) {
            $question = $questions_by_id[(int) $posted_question_id];
            if (
                $question['question_type'] !== 'RADIO'
                || empty($question['comment_prompt'])
                || !is_scalar($comment)
            ) {
                return array('ok' => false, 'error' => 'Invalid reason response.');
            }
        }

        $errors = array();
        $clean_answers = array();
        $clean_matrix_answers = array();
        $clean_comment_answers = array();

        foreach ($questions as $question) {
            $question_id = (int) $question['id'];
            $raw_value = isset($answers[$question_id]) ? $answers[$question_id] : '';

            if ($question['question_type'] === 'RATING_MATRIX') {
                if (!is_scalar($raw_value)) {
                    $errors[] = 'Invalid matrix comment.';
                    continue;
                }
                $comment = trim((string) $raw_value);
                if (!empty($question['max_length']) && $this->text_length($comment) > (int) $question['max_length']) {
                    $errors[] = 'Matrix comment exceeds the character limit.';
                    continue;
                }

                $items = $question['items'];
                $rating_max = count($question['options']);
                $submitted_items = isset($matrix_answers[$question_id]) ? $matrix_answers[$question_id] : array();
                if (!is_array($submitted_items)) {
                    $errors[] = 'Invalid matrix ratings.';
                    continue;
                }

                $valid_item_ids = array();
                foreach ($items as $item) {
                    $valid_item_ids[(int) $item['id']] = true;
                }
                $clean_item_answers = array();
                $invalid_matrix_rating = false;
                foreach ($submitted_items as $item_id => $rating_value) {
                    if (!ctype_digit((string) $item_id) || !isset($valid_item_ids[(int) $item_id])) {
                        $errors[] = 'Invalid matrix subquestion.';
                        $invalid_matrix_rating = true;
                        break;
                    }
                    if ($rating_value === '') {
                        continue;
                    }
                    if (!is_scalar($rating_value) || !ctype_digit((string) $rating_value)) {
                        $errors[] = 'Matrix ratings must be whole numbers.';
                        $invalid_matrix_rating = true;
                        break;
                    }
                    $rating_value = (int) $rating_value;
                    if ($rating_value < 1 || $rating_value > $rating_max) {
                        $errors[] = 'Matrix ratings must be between 1 and ' . $rating_max . '.';
                        $invalid_matrix_rating = true;
                        break;
                    }
                    $clean_item_answers[(int) $item_id] = $rating_value;
                }
                if ($invalid_matrix_rating) {
                    continue;
                }
                if ($question['is_required'] === 'Y' && count($clean_item_answers) !== count($items)) {
                    $errors[] = 'Please answer every required matrix subquestion.';
                    continue;
                }
                if ($comment !== '') {
                    $clean_answers[$question_id] = $comment;
                }
                if (!empty($clean_item_answers)) {
                    $clean_matrix_answers[$question_id] = $clean_item_answers;
                }
                continue;
            }

            if ($question['question_type'] === 'CHECKBOX') {
                $checkbox_validation = $this->validate_checkbox_answer($raw_value, $question);
                if (!$checkbox_validation['ok']) {
                    $errors[] = $checkbox_validation['error'];
                    continue;
                }
                if ($checkbox_validation['answer'] !== '') {
                    $clean_answers[$question_id] = $checkbox_validation['answer'];
                }
                continue;
            }

            if (!is_scalar($raw_value)) {
                $errors[] = 'Invalid answer value.';
                continue;
            }
            $value = trim((string) $raw_value);

            if ($question['is_required'] === 'Y' && $value === '') {
                $errors[] = 'Required questions have not been answered.';
                continue;
            }

            if ($value === '') {
                continue;
            }

            if ($question['question_type'] === 'RATING') {
                $rating_max = count($question['options']);
                if (!ctype_digit($value) || (int) $value < 1 || (int) $value > $rating_max) {
                    $errors[] = 'Rating must be between 1 and ' . $rating_max . '.';
                    continue;
                }
                $value = (string) (int) $value;
            } elseif ($question['question_type'] === 'RADIO') {
                $option = $this->db
                    ->where('id', (int) $value)
                    ->where('question_id', $question_id)
                    ->get('stakeholder_survey_question_options')
                    ->row_array();
                if (!$option) {
                    $errors[] = 'Invalid radio option.';
                    continue;
                }
                if (!empty($question['comment_prompt'])) {
                    $raw_comment = isset($comment_answers[$question_id]) ? $comment_answers[$question_id] : '';
                    if (!is_scalar($raw_comment)) {
                        $errors[] = 'Invalid reason response.';
                        continue;
                    }
                    $comment = trim((string) $raw_comment);
                    $comment_limit = !empty($question['max_length']) ? (int) $question['max_length'] : 2000;
                    if ($comment === '') {
                        $errors[] = 'Please provide a reason for your radio selection.';
                        continue;
                    }
                    if ($this->text_length($comment) > $comment_limit) {
                        $errors[] = 'Reason exceeds the character limit of ' . $comment_limit . '.';
                        continue;
                    }
                    $clean_comment_answers[$question_id] = $comment;
                }
            } elseif ($question['question_type'] === 'ESSAY') {
                if (!empty($question['max_length']) && $this->text_length($value) > (int) $question['max_length']) {
                    $errors[] = 'Essay answer exceeds the character limit.';
                    continue;
                }
            }

            $clean_answers[$question_id] = $value;
        }

        if (!empty($errors)) {
            return array('ok' => false, 'error' => implode(' ', array_unique($errors)));
        }

        $response_snapshot = $this->build_response_snapshot(
            $survey,
            $questions,
            $clean_answers,
            $clean_matrix_answers,
            $clean_comment_answers,
            array(
                'academic_year' => (string) $tahun['tahun'],
                'tahun_id' => (int) $tahun['id'],
                'semester' => $semester,
                'parent_id' => (int) $parent_id,
                'student_id' => (int) $student_id,
                'student_name' => $student['nama'],
                'class_id' => $class_id,
                'class_name' => $student_class ? $student_class['nama'] : '',
                'grade_level' => $student_class && $student_class['tingkat'] !== null
                    ? (int) $student_class['tingkat']
                    : null
            )
        );
        if ($response_snapshot === false) {
            return array('ok' => false, 'error' => 'Survey answers could not be archived.');
        }

        if ($dry_run) {
            return array('ok' => true);
        }

        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        $this->db->trans_start();

        $existing = $this->db
            ->where('survey_id', (int) $survey_id)
            ->where('student_id', (int) $student_id)
            ->get('stakeholder_survey_responses')
            ->row_array();

        if ($existing) {
            $response_id = (int) $existing['id'];
            $this->db
                ->where('id', $response_id)
                ->update('stakeholder_survey_responses', array(
                    'report_type' => $survey['report_type'],
                    'semester' => $semester,
                    'parent_id' => (int) $parent_id,
                    'class_id' => $class_id,
                    'tahun_id' => (int) $tahun['id'],
                    'response_snapshot' => $response_snapshot,
                    'status' => 'COMPLETED',
                    'submitted_at' => $now,
                    'updated_at' => $now
                ));
            $this->db->where('response_id', $response_id)->delete('stakeholder_survey_answers');
            $this->db->where('response_id', $response_id)->delete('stakeholder_survey_matrix_answers');
        } else {
            $this->db->insert('stakeholder_survey_responses', array(
                'survey_id' => (int) $survey_id,
                'report_type' => $survey['report_type'],
                'semester' => $semester,
                'parent_id' => (int) $parent_id,
                'student_id' => (int) $student_id,
                'class_id' => $class_id,
                'tahun_id' => (int) $tahun['id'],
                'response_snapshot' => $response_snapshot,
                'status' => 'COMPLETED',
                'submitted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now
            ));
            $response_id = (int) $this->db->insert_id();
        }

        foreach ($clean_answers as $question_id => $answer) {
            $this->db->insert('stakeholder_survey_answers', array(
                'response_id' => $response_id,
                'question_id' => (int) $question_id,
                'answer' => $answer,
                'answer_comment' => isset($clean_comment_answers[$question_id]) ? $clean_comment_answers[$question_id] : null,
                'created_at' => $now
            ));
        }

        foreach ($clean_matrix_answers as $question_ratings) {
            foreach ($question_ratings as $item_id => $rating_value) {
                $this->db->insert('stakeholder_survey_matrix_answers', array(
                    'response_id' => $response_id,
                    'question_item_id' => (int) $item_id,
                    'rating_value' => (int) $rating_value,
                    'created_at' => $now
                ));
            }
        }

        $this->db->trans_complete();

        if (!$this->db->trans_status()) {
            return array('ok' => false, 'error' => 'Survey could not be saved.');
        }

        return array('ok' => true);
    }
}
