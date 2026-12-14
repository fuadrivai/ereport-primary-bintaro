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
                    && (!isset($old_comments[$question_id]) || trim((string) $old_comments[$question_id]) === '')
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
                if ($question['question_type'] === 'RADIO' && isset($comment_answers[$question_id])
                    && trim((string) $comment_answers[$question_id]) !== '') {
                    $errors[] = 'Please select an option for your reason.';
                }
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
                if (!ctype_digit($value) || (int) $value < 1) {
                    $errors[] = 'Invalid radio option.';
                    continue;
                }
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

    /**
     * Build comprehensive survey analytics, participation stats, and keyword insights.
     */
    public function get_results_analytics($survey, $tahun, $filter_tingkat = null, $filter_class_id = null)
    {
        $survey_id = (int) $survey['id'];
        $ta = $tahun && !empty($tahun['tahun']) ? (int) substr((string) $tahun['tahun'], 0, 4) : 0;

        $questions = $this->db
            ->where('survey_id', $survey_id)
            ->where('is_active', 'Y')
            ->order_by('sort_order', 'ASC')
            ->order_by('id', 'ASC')
            ->get('stakeholder_survey_questions')
            ->result_array();

        $all_classes = $this->db
            ->select('id, tingkat, nama')
            ->order_by('tingkat', 'ASC')
            ->order_by('nama', 'ASC')
            ->get('m_kelas')
            ->result_array();
        $classes_by_id = array();
        $grades_map = array();
        foreach ($all_classes as $cls) {
            $cid = (int) $cls['id'];
            $classes_by_id[$cid] = $cls;
            if ($cls['tingkat'] !== null && $cls['tingkat'] !== '') {
                $grades_map[(int) $cls['tingkat']] = (int) $cls['tingkat'];
            }
        }
        ksort($grades_map);

        // Load active target students for this academic year (deduplicated by latest t_kelas_siswa row).
        $target_students_by_id = array();
        if ($ta > 0) {
            $ks_rows = $this->db
                ->select('ks.id, ks.id_siswa, ks.id_kelas, s.nis, s.nama AS student_name, c.tingkat, c.nama AS class_name')
                ->from('t_kelas_siswa ks')
                ->join('m_siswa s', 's.id = ks.id_siswa')
                ->join('m_kelas c', 'c.id = ks.id_kelas', 'left')
                ->where('ks.ta', $ta)
                ->where('s.stat_data', 'A')
                ->order_by('ks.id', 'DESC')
                ->get()
                ->result_array();
            foreach ($ks_rows as $ks) {
                $sid = (int) $ks['id_siswa'];
                if (!isset($target_students_by_id[$sid])) {
                    $target_students_by_id[$sid] = array(
                        'student_id' => $sid,
                        'nis' => $ks['nis'],
                        'student_name' => $ks['student_name'],
                        'class_id' => $ks['id_kelas'] !== null ? (int) $ks['id_kelas'] : null,
                        'grade_level' => $ks['tingkat'] !== null ? (int) $ks['tingkat'] : null,
                        'class_name' => $ks['class_name'] !== null ? $ks['class_name'] : ''
                    );
                }
            }
        }

        // Load all responses (COMPLETED and DRAFT) for participation tracking and results.
        $all_responses = $this->db
            ->select('r.id, r.student_id, r.class_id, r.status, r.submitted_at, r.updated_at, r.response_snapshot, s.nama AS student_name, s.nis, c.tingkat, c.nama AS class_name')
            ->from('stakeholder_survey_responses r')
            ->join('m_siswa s', 's.id = r.student_id', 'left')
            ->join('m_kelas c', 'c.id = r.class_id', 'left')
            ->where('r.survey_id', $survey_id)
            ->order_by('r.submitted_at', 'DESC')
            ->order_by('r.id', 'DESC')
            ->get()
            ->result_array();

        $responses_by_student = array();
        $filtered_completed_responses = array();
        $filtered_completed_by_id = array();
        $filtered_draft_count = 0;

        foreach ($all_responses as &$resp) {
            $sid = (int) $resp['student_id'];
            $snapshot = !empty($resp['response_snapshot']) ? json_decode($resp['response_snapshot'], true) : null;
            if ($resp['class_id'] === null && isset($target_students_by_id[$sid])) {
                $resp['class_id'] = $target_students_by_id[$sid]['class_id'];
                $resp['tingkat'] = $target_students_by_id[$sid]['grade_level'];
                $resp['class_name'] = $target_students_by_id[$sid]['class_name'];
            }
            if (is_array($snapshot)) {
                if (empty($resp['student_name']) && !empty($snapshot['student_name'])) {
                    $resp['student_name'] = $snapshot['student_name'];
                }
                if (($resp['tingkat'] === null || $resp['tingkat'] === '') && isset($snapshot['grade_level'])) {
                    $resp['tingkat'] = $snapshot['grade_level'];
                }
                if (empty($resp['class_name']) && !empty($snapshot['class_name'])) {
                    $resp['class_name'] = $snapshot['class_name'];
                }
            }
            $resp['resolved_class_id'] = $resp['class_id'] !== null ? (int) $resp['class_id'] : null;
            $resp['resolved_tingkat'] = $resp['tingkat'] !== null && $resp['tingkat'] !== '' ? (int) $resp['tingkat'] : null;
            $resp['resolved_class_label'] = $this->format_class_label($resp['resolved_tingkat'], $resp['class_name']);

            $responses_by_student[$sid] = $resp;

            if ($this->matches_class_filter($resp['resolved_tingkat'], $resp['resolved_class_id'], $filter_tingkat, $filter_class_id)) {
                if ($resp['status'] === 'COMPLETED') {
                    $filtered_completed_responses[] = $resp;
                    $filtered_completed_by_id[(int) $resp['id']] = $resp;
                } elseif ($resp['status'] === 'DRAFT') {
                    $filtered_draft_count++;
                }
            }
        }
        unset($resp);

        // Compute class-level participation and pending student list.
        $class_participation = array();
        $pending_students = array();
        $filtered_target_count = 0;
        $filtered_not_started_count = 0;

        foreach ($target_students_by_id as $sid => $student) {
            $cid = $student['class_id'];
            $tingkat = $student['grade_level'];
            $class_key = $cid !== null ? (string) $cid : 'unassigned';
            if (!isset($class_participation[$class_key])) {
                $class_participation[$class_key] = array(
                    'class_id' => $cid,
                    'grade_level' => $tingkat,
                    'class_name' => $student['class_name'],
                    'class_label' => $this->format_class_label($tingkat, $student['class_name']),
                    'target_count' => 0,
                    'completed_count' => 0,
                    'draft_count' => 0,
                    'not_started_count' => 0,
                    'completion_rate' => 0
                );
            }
            $class_participation[$class_key]['target_count']++;

            $resp = isset($responses_by_student[$sid]) ? $responses_by_student[$sid] : null;
            $status = $resp ? $resp['status'] : 'NOT_STARTED';
            if ($status === 'COMPLETED') {
                $class_participation[$class_key]['completed_count']++;
            } elseif ($status === 'DRAFT') {
                $class_participation[$class_key]['draft_count']++;
            } else {
                $class_participation[$class_key]['not_started_count']++;
            }

            if ($this->matches_class_filter($tingkat, $cid, $filter_tingkat, $filter_class_id)) {
                $filtered_target_count++;
                if ($status !== 'COMPLETED') {
                    if ($status === 'NOT_STARTED') {
                        $filtered_not_started_count++;
                    }
                    $pending_students[] = array(
                        'student_id' => $sid,
                        'nis' => $student['nis'],
                        'student_name' => $student['student_name'],
                        'grade_level' => $tingkat,
                        'class_name' => $student['class_name'],
                        'class_label' => $this->format_class_label($tingkat, $student['class_name']),
                        'status' => $status,
                        'updated_at' => $resp ? $resp['updated_at'] : null
                    );
                }
            }
        }

        // Also include responses from students not in t_kelas_siswa in class participation if needed.
        foreach ($all_responses as $resp) {
            $sid = (int) $resp['student_id'];
            if (isset($target_students_by_id[$sid])) {
                continue;
            }
            $cid = $resp['resolved_class_id'];
            $class_key = $cid !== null ? (string) $cid : 'unassigned';
            if (!isset($class_participation[$class_key])) {
                $class_participation[$class_key] = array(
                    'class_id' => $cid,
                    'grade_level' => $resp['resolved_tingkat'],
                    'class_name' => $resp['class_name'],
                    'class_label' => $resp['resolved_class_label'],
                    'target_count' => 0,
                    'completed_count' => 0,
                    'draft_count' => 0,
                    'not_started_count' => 0,
                    'completion_rate' => 0
                );
            }
            if ($resp['status'] === 'COMPLETED') {
                $class_participation[$class_key]['completed_count']++;
            } elseif ($resp['status'] === 'DRAFT') {
                $class_participation[$class_key]['draft_count']++;
            }
        }

        $filtered_class_participation = array();
        foreach ($class_participation as $cp) {
            if (!$this->matches_class_filter($cp['grade_level'], $cp['class_id'], $filter_tingkat, $filter_class_id)) {
                continue;
            }
            $cp['completion_rate'] = $cp['target_count'] > 0
                ? round(($cp['completed_count'] / $cp['target_count']) * 100, 1)
                : null;
            $filtered_class_participation[] = $cp;
        }
        usort($filtered_class_participation, function ($a, $b) {
            $ga = $a['grade_level'] === null ? 999 : $a['grade_level'];
            $gb = $b['grade_level'] === null ? 999 : $b['grade_level'];
            if ($ga !== $gb) {
                return $ga <=> $gb;
            }
            return strcmp((string) $a['class_name'], (string) $b['class_name']);
        });
        usort($pending_students, function ($a, $b) {
            if ($a['status'] !== $b['status']) {
                return $a['status'] === 'DRAFT' ? -1 : 1;
            }
            $ga = $a['grade_level'] === null ? 999 : $a['grade_level'];
            $gb = $b['grade_level'] === null ? 999 : $b['grade_level'];
            if ($ga !== $gb) {
                return $ga <=> $gb;
            }
            $cc = strcmp((string) $a['class_name'], (string) $b['class_name']);
            return $cc !== 0 ? $cc : strcmp((string) $a['student_name'], (string) $b['student_name']);
        });

        // Bulk load question options, items, targets, answers, and matrix answers.
        $question_ids = array_map(function ($q) {
            return (int) $q['id'];
        }, $questions);
        $options_by_q = array();
        $items_by_q = array();
        $targets_by_q = array();
        $answers_by_q = array();
        $matrix_by_q_item = array();

        if (!empty($question_ids)) {
            $opt_rows = $this->db
                ->where_in('question_id', $question_ids)
                ->order_by('sort_order', 'ASC')
                ->order_by('id', 'ASC')
                ->get('stakeholder_survey_question_options')
                ->result_array();
            foreach ($opt_rows as $opt) {
                $options_by_q[(int) $opt['question_id']][] = $opt;
            }

            $item_rows = $this->db
                ->where_in('question_id', $question_ids)
                ->order_by('sort_order', 'ASC')
                ->order_by('id', 'ASC')
                ->get('stakeholder_survey_question_items')
                ->result_array();
            foreach ($item_rows as $item) {
                $items_by_q[(int) $item['question_id']][] = $item;
            }

            $target_rows = $this->db
                ->where_in('question_id', $question_ids)
                ->get('stakeholder_survey_question_classes')
                ->result_array();
            foreach ($target_rows as $tr) {
                $targets_by_q[(int) $tr['question_id']][] = (int) $tr['class_id'];
            }

            $response_ids = array_keys($filtered_completed_by_id);
            if (!empty($response_ids)) {
                $ans_rows = $this->db
                    ->where_in('question_id', $question_ids)
                    ->where_in('response_id', $response_ids)
                    ->get('stakeholder_survey_answers')
                    ->result_array();
                foreach ($ans_rows as $ans) {
                    $answers_by_q[(int) $ans['question_id']][] = $ans;
                }

                $mat_rows = $this->db
                    ->select('ma.response_id, ma.question_item_id, ma.rating_value, qi.question_id')
                    ->from('stakeholder_survey_matrix_answers ma')
                    ->join('stakeholder_survey_question_items qi', 'qi.id = ma.question_item_id')
                    ->where_in('qi.question_id', $question_ids)
                    ->where_in('ma.response_id', $response_ids)
                    ->get()
                    ->result_array();
                foreach ($mat_rows as $mat) {
                    $matrix_by_q_item[(int) $mat['question_id']][(int) $mat['question_item_id']][] = $mat;
                }
            }
        }

        $results = array();
        $all_comment_records = array();
        $comments_by_question = array();
        $rating_total_sum = 0;
        $rating_total_count = 0;
        $rating_positive_count = 0;

        foreach ($questions as $question) {
            $qid = (int) $question['id'];
            $qtype = $question['question_type'];
            $options = isset($options_by_q[$qid]) ? $options_by_q[$qid] : array();
            $items = isset($items_by_q[$qid]) ? $items_by_q[$qid] : array();
            $target_class_ids = isset($targets_by_q[$qid]) ? $targets_by_q[$qid] : array();
            $answers = isset($answers_by_q[$qid]) ? $answers_by_q[$qid] : array();

            $target_class_labels = array();
            foreach ($target_class_ids as $tcid) {
                if (isset($classes_by_id[$tcid])) {
                    $target_class_labels[] = $this->format_class_label($classes_by_id[$tcid]['tingkat'], $classes_by_id[$tcid]['nama']);
                }
            }

            // Determine eligible respondents within the active filter for this question.
            if (empty($target_class_ids)) {
                $eligible_total = count($filtered_completed_responses);
            } else {
                $target_lookup = array_flip($target_class_ids);
                $eligible_total = 0;
                foreach ($filtered_completed_responses as $cr) {
                    if ($cr['resolved_class_id'] !== null && isset($target_lookup[$cr['resolved_class_id']])) {
                        $eligible_total++;
                    }
                }
            }

            $row = array(
                'question' => $question,
                'total' => count($answers),
                'eligible_total' => $eligible_total,
                'target_classes' => $target_class_labels,
                'summary' => array(),
                'comments' => array(),
                'comment_records' => array(),
                'keyword_insights' => array('unigrams' => array(), 'bigrams' => array(), 'total_comments' => 0)
            );

            $question_comments = array();

            if ($qtype === 'RATING_MATRIX') {
                $scale = count($options);
                $positive_threshold = $scale >= 4 ? $scale - 1 : $scale;
                $item_summaries = array();
                $response_ids_seen = array();
                $matrix_sum = 0;
                $matrix_count = 0;
                $matrix_pos_count = 0;

                // Track per-response average on this matrix question for comment context.
                $resp_rating_sums = array();
                $resp_rating_counts = array();

                foreach ($items as $item) {
                    $item_id = (int) $item['id'];
                    $matrix_answers = isset($matrix_by_q_item[$qid][$item_id]) ? $matrix_by_q_item[$qid][$item_id] : array();
                    $distribution = array();
                    foreach ($options as $idx => $opt) {
                        $distribution[$idx + 1] = 0;
                    }
                    $sum = 0;
                    $valid_count = 0;
                    $pos_count = 0;
                    foreach ($matrix_answers as $ma) {
                        $rating = (int) $ma['rating_value'];
                        $rid = (int) $ma['response_id'];
                        if (isset($distribution[$rating])) {
                            $distribution[$rating]++;
                            $sum += $rating;
                            $valid_count++;
                            $response_ids_seen[$rid] = true;
                            $resp_rating_sums[$rid] = (isset($resp_rating_sums[$rid]) ? $resp_rating_sums[$rid] : 0) + $rating;
                            $resp_rating_counts[$rid] = (isset($resp_rating_counts[$rid]) ? $resp_rating_counts[$rid] : 0) + 1;
                            if ($rating >= $positive_threshold) {
                                $pos_count++;
                            }
                        }
                    }

                    $matrix_sum += $sum;
                    $matrix_count += $valid_count;
                    $matrix_pos_count += $pos_count;

                    if ($scale > 0) {
                        // Normalize to 4-point or raw? Keep raw sum for overall average when scale matches, or normalized?
                        // Accumulate raw score and scale-normalized 100% / raw values.
                        $rating_total_sum += ($sum / $scale) * 4;
                        $rating_total_count += $valid_count;
                        $rating_positive_count += $pos_count;
                    }

                    $item_summaries[] = array(
                        'item' => $item,
                        'distribution' => $distribution,
                        'average' => $valid_count > 0 ? round($sum / $valid_count, 2) : 0,
                        'total' => $valid_count,
                        'positive_count' => $pos_count,
                        'positive_rate' => $valid_count > 0 ? round(($pos_count / $valid_count) * 100, 1) : 0
                    );
                }

                $plain_comments = array();
                foreach ($answers as $ans) {
                    $rid = (int) $ans['response_id'];
                    $response_ids_seen[$rid] = true;
                    $comment_text = trim((string) $ans['answer']);
                    if ($comment_text === '') {
                        continue;
                    }
                    $plain_comments[] = $comment_text;
                    $resp = isset($filtered_completed_by_id[$rid]) ? $filtered_completed_by_id[$rid] : null;
                    $avg_for_resp = isset($resp_rating_counts[$rid]) && $resp_rating_counts[$rid] > 0
                        ? round($resp_rating_sums[$rid] / $resp_rating_counts[$rid], 2)
                        : null;
                    $question_comments[] = array(
                        'response_id' => $rid,
                        'question_id' => $qid,
                        'question_label' => $question['question'],
                        'question_type' => $qtype,
                        'student_name' => $resp ? $resp['student_name'] : '',
                        'class_label' => $resp ? $resp['resolved_class_label'] : 'Not assigned',
                        'grade_level' => $resp ? $resp['resolved_tingkat'] : null,
                        'submitted_at' => $resp ? $resp['submitted_at'] : '',
                        'context_label' => $avg_for_resp !== null ? ('Avg Rating: ' . $avg_for_resp . '/' . $scale) : 'Matrix Comment',
                        'comment' => $comment_text
                    );
                }

                $row['total'] = count($response_ids_seen);
                $row['summary'] = array(
                    'items' => $item_summaries,
                    'options' => $options,
                    'scale' => $scale,
                    'positive_threshold' => $positive_threshold,
                    'overall_average' => $matrix_count > 0 ? round($matrix_sum / $matrix_count, 2) : 0,
                    'overall_positive_rate' => $matrix_count > 0 ? round(($matrix_pos_count / $matrix_count) * 100, 1) : 0,
                    'comments' => $plain_comments
                );
            } elseif ($qtype === 'RATING') {
                $scale = count($options);
                $positive_threshold = $scale >= 4 ? $scale - 1 : $scale;
                $distribution = array();
                $labels = array();
                $labels_indonesian = array();
                foreach ($options as $idx => $opt) {
                    $distribution[$idx + 1] = 0;
                    $labels[$idx + 1] = $opt['option_label'];
                    $labels_indonesian[$idx + 1] = $opt['option_label_indonesian'];
                }
                $sum = 0;
                $valid_count = 0;
                $pos_count = 0;
                foreach ($answers as $ans) {
                    $val = (int) $ans['answer'];
                    if (isset($distribution[$val])) {
                        $distribution[$val]++;
                        $sum += $val;
                        $valid_count++;
                        if ($val >= $positive_threshold) {
                            $pos_count++;
                        }
                    }
                }
                if ($scale > 0) {
                    $rating_total_sum += ($sum / $scale) * 4;
                    $rating_total_count += $valid_count;
                    $rating_positive_count += $pos_count;
                }
                $row['total'] = $valid_count;
                $row['summary'] = array(
                    'distribution' => $distribution,
                    'labels' => $labels,
                    'labels_indonesian' => $labels_indonesian,
                    'scale' => $scale,
                    'positive_threshold' => $positive_threshold,
                    'average' => $valid_count > 0 ? round($sum / $valid_count, 2) : 0,
                    'positive_count' => $pos_count,
                    'positive_rate' => $valid_count > 0 ? round(($pos_count / $valid_count) * 100, 1) : 0
                );
            } elseif ($qtype === 'RADIO' || $qtype === 'CHECKBOX') {
                $is_ranked = $qtype === 'CHECKBOX' && $question['is_ranked'] === 'Y';
                $max_choices = (int) $question['max_choices'];
                $options_by_id = array();
                foreach ($options as $opt) {
                    $options_by_id[(int) $opt['id']] = $opt;
                }

                $total_answered = count($answers);
                foreach ($options as $opt) {
                    $oid = (int) $opt['id'];
                    $count = 0;
                    $rank_counts = array();
                    $weighted_score = 0;

                    foreach ($answers as $ans) {
                        $selected = $qtype === 'CHECKBOX'
                            ? array_map('intval', array_filter(explode(',', (string) $ans['answer']), 'strlen'))
                            : array((int) $ans['answer']);
                        $selected_index = array_search($oid, $selected, true);
                        if ($selected_index !== false) {
                            $count++;
                            if ($is_ranked) {
                                $rank = $selected_index + 1;
                                $rank_counts[$rank] = isset($rank_counts[$rank]) ? $rank_counts[$rank] + 1 : 1;
                                if ($max_choices >= $rank) {
                                    $weighted_score += ($max_choices - $rank + 1);
                                }
                            }
                        }
                    }

                    $row['summary'][] = array(
                        'id' => $oid,
                        'label' => $opt['option_label'],
                        'label_indonesian' => $opt['option_label_indonesian'],
                        'count' => $count,
                        'percentage' => $total_answered > 0 ? round(($count / $total_answered) * 100, 1) : 0,
                        'rank_counts' => $rank_counts,
                        'weighted_score' => $weighted_score
                    );
                }

                if ($is_ranked) {
                    $ranked_summary = $row['summary'];
                    usort($ranked_summary, function ($a, $b) {
                        if ($a['weighted_score'] !== $b['weighted_score']) {
                            return $b['weighted_score'] <=> $a['weighted_score'];
                        }
                        return $b['count'] <=> $a['count'];
                    });
                    $row['ranked_summary'] = $ranked_summary;
                }

                if ($qtype === 'RADIO') {
                    foreach ($answers as $ans) {
                        $comment_text = isset($ans['answer_comment']) ? trim((string) $ans['answer_comment']) : '';
                        if ($comment_text === '') {
                            continue;
                        }
                        $row['comments'][] = $comment_text;
                        $rid = (int) $ans['response_id'];
                        $resp = isset($filtered_completed_by_id[$rid]) ? $filtered_completed_by_id[$rid] : null;
                        $chosen_id = (int) $ans['answer'];
                        $chosen_label = isset($options_by_id[$chosen_id]) ? $options_by_id[$chosen_id]['option_label'] : 'Selected';
                        $question_comments[] = array(
                            'response_id' => $rid,
                            'question_id' => $qid,
                            'question_label' => $question['question'],
                            'question_type' => $qtype,
                            'student_name' => $resp ? $resp['student_name'] : '',
                            'class_label' => $resp ? $resp['resolved_class_label'] : 'Not assigned',
                            'grade_level' => $resp ? $resp['resolved_tingkat'] : null,
                            'submitted_at' => $resp ? $resp['submitted_at'] : '',
                            'context_label' => 'Choice: ' . $chosen_label,
                            'comment' => $comment_text
                        );
                    }
                }
            } else {
                // ESSAY
                foreach ($answers as $ans) {
                    $comment_text = trim((string) $ans['answer']);
                    if ($comment_text === '') {
                        continue;
                    }
                    $row['summary'][] = $comment_text;
                    $rid = (int) $ans['response_id'];
                    $resp = isset($filtered_completed_by_id[$rid]) ? $filtered_completed_by_id[$rid] : null;
                    $question_comments[] = array(
                        'response_id' => $rid,
                        'question_id' => $qid,
                        'question_label' => $question['question'],
                        'question_type' => $qtype,
                        'student_name' => $resp ? $resp['student_name'] : '',
                        'class_label' => $resp ? $resp['resolved_class_label'] : 'Not assigned',
                        'grade_level' => $resp ? $resp['resolved_tingkat'] : null,
                        'submitted_at' => $resp ? $resp['submitted_at'] : '',
                        'context_label' => 'Essay',
                        'comment' => $comment_text
                    );
                }
                $row['total'] = count($question_comments);
            }

            if (!empty($question_comments)) {
                $row['comment_records'] = $question_comments;
                $row['keyword_insights'] = $this->extract_keyword_insights($question_comments, 12);
                $comments_by_question[$qid] = $row['keyword_insights'];
                foreach ($question_comments as $qc) {
                    $all_comment_records[] = $qc;
                }
            }

            $results[] = $row;
        }

        usort($all_comment_records, function ($a, $b) {
            return strcmp((string) $b['submitted_at'], (string) $a['submitted_at']);
        });

        $completed_count = count($filtered_completed_responses);

        return array(
            'filters' => array(
                'tingkat' => $filter_tingkat,
                'class_id' => $filter_class_id,
                'available_grades' => array_values($grades_map),
                'available_classes' => $all_classes
            ),
            'overview' => array(
                'target_students' => $filtered_target_count,
                'completed_count' => $completed_count,
                'draft_count' => $filtered_draft_count,
                'not_started_count' => $filtered_not_started_count,
                'completion_rate' => $filtered_target_count > 0
                    ? round(($completed_count / $filtered_target_count) * 100, 1)
                    : null,
                'overall_rating_avg' => $rating_total_count > 0
                    ? round($rating_total_sum / $rating_total_count, 2)
                    : null,
                'overall_positive_rate' => $rating_total_count > 0
                    ? round(($rating_positive_count / $rating_total_count) * 100, 1)
                    : null,
                'total_comments' => count($all_comment_records)
            ),
            'completed' => $filtered_completed_responses,
            'results' => $results,
            'keyword_insights' => array(
                'overall' => $this->extract_keyword_insights($all_comment_records, 20),
                'by_question' => $comments_by_question,
                'comments' => $all_comment_records
            ),
            'participation' => array(
                'classes' => $filtered_class_participation,
                'pending_students' => $pending_students
            )
        );
    }

    /**
     * Extract top unigrams and bigrams from bilingual (ID + EN) parent comments.
     */
    public function extract_keyword_insights($comment_records, $limit = 15)
    {
        if (empty($comment_records)) {
            return array(
                'unigrams' => array(),
                'bigrams' => array(),
                'total_comments' => 0
            );
        }

        $stopwords = $this->get_bilingual_stopwords();
        $unigram_stats = array();
        $bigram_stats = array();

        foreach ($comment_records as $idx => $record) {
            $raw = isset($record['comment']) ? (string) $record['comment'] : '';
            if (trim($raw) === '') {
                continue;
            }

            $lower = function_exists('mb_strtolower') ? mb_strtolower($raw, 'UTF-8') : strtolower($raw);
            $lower = preg_replace("/['’]s\b/u", '', $lower);
            $lower = preg_replace("/n['’]t\b/u", 'nt', $lower);
            $lower = preg_replace("/['’](re|ve|ll|d|m)\b/u", '', $lower);

            // Split into clauses on punctuation so bigrams do not bridge across sentences or commas.
            $clauses = preg_split('/[,.;:!?\/()\r\n"\'\[\]\-]+/u', $lower, -1, PREG_SPLIT_NO_EMPTY);
            $seen_uni_in_comment = array();
            $seen_bi_in_comment = array();

            foreach ($clauses as $clause) {
                $clean_clause = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $clause);
                $tokens = preg_split('/\s+/u', trim((string) $clean_clause), -1, PREG_SPLIT_NO_EMPTY);
                $token_count = count($tokens);

                for ($i = 0; $i < $token_count; $i++) {
                    $token = $tokens[$i];
                    $is_valid_token = $this->is_meaningful_token($token, $stopwords);

                    if ($is_valid_token) {
                        if (!isset($unigram_stats[$token])) {
                            $unigram_stats[$token] = array('term' => $token, 'comments_count' => 0, 'mentions' => 0);
                        }
                        $unigram_stats[$token]['mentions']++;
                        if (!isset($seen_uni_in_comment[$token])) {
                            $unigram_stats[$token]['comments_count']++;
                            $seen_uni_in_comment[$token] = true;
                        }

                        if ($i + 1 < $token_count) {
                            $next_token = $tokens[$i + 1];
                            if ($this->is_meaningful_token($next_token, $stopwords)) {
                                $bigram = $token . ' ' . $next_token;
                                if (!isset($bigram_stats[$bigram])) {
                                    $bigram_stats[$bigram] = array('term' => $bigram, 'comments_count' => 0, 'mentions' => 0);
                                }
                                $bigram_stats[$bigram]['mentions']++;
                                if (!isset($seen_bi_in_comment[$bigram])) {
                                    $bigram_stats[$bigram]['comments_count']++;
                                    $seen_bi_in_comment[$bigram] = true;
                                }
                            }
                        }
                    }
                }
            }
        }

        $sorter = function ($a, $b) {
            if ($a['comments_count'] !== $b['comments_count']) {
                return $b['comments_count'] <=> $a['comments_count'];
            }
            if ($a['mentions'] !== $b['mentions']) {
                return $b['mentions'] <=> $a['mentions'];
            }
            return strcmp($a['term'], $b['term']);
        };

        $unigrams = array_values($unigram_stats);
        usort($unigrams, $sorter);
        $unigrams = array_slice($unigrams, 0, $limit);

        // Keep bigrams appearing at least twice if there are multiple comments, otherwise show all top bigrams.
        $bigrams = array_values(array_filter($bigram_stats, function ($item) use ($comment_records) {
            return count($comment_records) < 3 || $item['comments_count'] >= 2 || $item['mentions'] >= 2;
        }));
        if (empty($bigrams)) {
            $bigrams = array_values($bigram_stats);
        }
        usort($bigrams, $sorter);
        $bigrams = array_slice($bigrams, 0, $limit);

        return array(
            'unigrams' => $unigrams,
            'bigrams' => $bigrams,
            'total_comments' => count($comment_records)
        );
    }

    private function is_meaningful_token($token, $stopwords)
    {
        if ($token === '' || ctype_digit($token)) {
            return false;
        }
        $len = $this->text_length($token);
        if ($len < 2 || isset($stopwords[$token])) {
            return false;
        }
        return true;
    }

    private function get_bilingual_stopwords()
    {
        static $map = null;
        if ($map !== null) {
            return $map;
        }

        $words = array(
            // Indonesian function words & common parent survey fillers
            'yang', 'yg', 'dan', 'di', 'ke', 'dari', 'dr', 'untuk', 'utk', 'buat', 'pada', 'pd', 'dengan', 'dgn',
            'atau', 'ataupun', 'serta', 'karena', 'krn', 'sebab', 'agar', 'supaya', 'jika', 'bila', 'kalau', 'klo', 'kl',
            'sudah', 'sdh', 'udah', 'telah', 'belum', 'blm', 'akan', 'sedang', 'masih', 'pernah', 'bisa', 'dapat',
            'harus', 'wajib', 'perlu', 'ingin', 'mau', 'boleh', 'tidak', 'tdk', 'tak', 'gak', 'ga', 'nggak', 'enggak', 'bukan',
            'adalah', 'ialah', 'yaitu', 'yakni', 'merupakan', 'menjadi', 'jadi', 'sebagai', 'sbg', 'secara', 'dalam', 'dlm',
            'oleh', 'antara', 'terhadap', 'thd', 'tentang', 'ttg', 'mengenai', 'terkait', 'seperti', 'spt', 'misal', 'misalnya',
            'ini', 'itu', 'tersebut', 'tsb', 'disini', 'sini', 'situ', 'sana', 'hal', 'sesuatu', 'semua', 'seluruh',
            'setiap', 'tiap', 'masing', 'beberapa', 'banyak', 'bnyk', 'sedikit', 'lebih', 'lbh', 'paling', 'sangat', 'bgt', 'banget',
            'amat', 'cukup', 'agak', 'terlalu', 'sekali', 'lagi', 'lg', 'saja', 'sj', 'aja', 'hanya', 'cuma', 'pun', 'juga', 'jg',
            'pula', 'tetapi', 'tapi', 'tp', 'namun', 'melainkan', 'sedangkan', 'walau', 'walaupun', 'meski', 'meskipun',
            'saat', 'ketika', 'waktu', 'wkt', 'sebelum', 'sesudah', 'setelah', 'selama', 'hingga', 'sampai', 'sejak', 'mulai',
            'saya', 'sy', 'aku', 'kami', 'kita', 'kamu', 'anda', 'beliau', 'mereka', 'dia', 'nya',
            'anak', 'anak2', 'ananda', 'putra', 'putri', 'siswa', 'siswi', 'murid', 'orangtua', 'ortu', 'orang', 'tua',
            'ayah', 'bunda', 'ibu', 'bapak', 'mama', 'papa', 'mami', 'papi', 'ummi', 'abi',
            'sekolah', 'mhis', 'mutiara', 'harapan', 'islamic', 'bintaro', 'primary', 'sd', 'sekolahan',
            'alhamdulillah', 'insyaallah', 'insya', 'allah', 'masyaallah', 'terimakasih', 'terima', 'kasih', 'makasih',
            'mohon', 'tolong', 'semoga', 'harap', 'diharapkan', 'menurut', 'bagi', 'atas', 'bawah', 'lain', 'lainnya', 'dll', 'dsb',
            'maupun', 'sering', 'selalu', 'kadang', 'tetap', 'terus', 'trs', 'semakin', 'makin', 'sama', 'ada', 'adanya',
            'memiliki', 'punya', 'memberikan', 'memberi', 'diberikan', 'melakukan', 'membuat', 'memang', 'mmg', 'sejauh',
            'ya', 'yaa', 'nih', 'sih', 'kok', 'deh', 'dong', 'kan', 'lah', 'kah',

            // English function words & common survey fillers
            'the', 'and', 'for', 'are', 'but', 'not', 'you', 'all', 'any', 'can', 'had', 'her', 'was', 'one', 'our', 'out',
            'has', 'have', 'been', 'were', 'they', 'their', 'them', 'this', 'that', 'these', 'those', 'with', 'from',
            'into', 'about', 'after', 'before', 'above', 'below', 'between', 'through', 'during', 'under', 'over', 'again',
            'further', 'then', 'once', 'here', 'there', 'when', 'where', 'why', 'how', 'both', 'each', 'few', 'more', 'most',
            'other', 'some', 'such', 'only', 'own', 'same', 'than', 'too', 'very', 'just', 'will', 'would', 'should', 'could',
            'may', 'might', 'must', 'shall', 'being', 'does', 'did', 'doing', 'also', 'well', 'much', 'many', 'even', 'still',
            'already', 'yet', 'because', 'since', 'while', 'although', 'though', 'unless', 'until', 'whether', 'what', 'which',
            'who', 'whom', 'whose', 'his', 'him', 'she', 'its', 'my', 'me', 'we', 'us', 'your', 'yours', 'ours', 'theirs',
            'is', 'am', 'be', 'as', 'at', 'by', 'in', 'of', 'on', 'or', 'to', 'up', 'so', 'no', 'yes', 'if', 'it', 'an', 'do',
            'child', 'children', 'kid', 'kids', 'son', 'daughter', 'student', 'students', 'parent', 'parents',
            'school', 'schools', 'please', 'thank', 'thanks', 'really', 'quite', 'overall', 'need', 'needs', 'make', 'makes',
            'made', 'get', 'got', 'give', 'given', 'feel', 'feels', 'felt', 'see', 'seen', 'like', 'think', 'hope',
            'dont', 'doesnt', 'didnt', 'isnt', 'arent', 'wasnt', 'werent', 'wont', 'cant', 'couldnt', 'wouldnt', 'shouldnt',
            'hasnt', 'havent', 'hadnt', 'im', 'ive', 'id', 'youre', 'theyre', 'thats', 'whats', 'theres', 'etc', 'eg', 'ie',
            'saat', 'agar', 'supaya', 'oleh', 'karena', 'lebih', 'juga', 'lagi', 'jadi', 'saja', 'bukan', 'semua', 'masih',
            'tetap', 'baik', 'sekali', 'sangat', 'banyak', 'selalu', 'sudah', 'belum', 'harus', 'perlu', 'bisa', 'dapat',
            'nya', 'pun', 'lah', 'kah', 'tah', 'sdh', 'blm', 'yg', 'dgn', 'utk', 'tsb', 'krn', 'klo', 'tdk', 'gak', 'ga',
            'sehingga', 'merasa', 'apakah', 'bagaimana', 'mengapa', 'kenapa', 'kapan', 'dimana', 'siapa', 'sebaiknya', 'seharusnya', 'baiknya',
            'suggest', 'suggestion', 'suggestions', 'mohon', 'harap', 'semoga', 'terima', 'kasih', 'alhamdulillah'
        );

        $map = array_flip($words);
        return $map;
    }

    private function format_class_label($tingkat, $class_name)
    {
        $grade = $tingkat !== null && $tingkat !== '' ? 'Grade ' . (int) $tingkat : '';
        $name = trim((string) $class_name);
        if ($grade !== '' && $name !== '') {
            return $grade . ' - ' . $name;
        }
        if ($grade !== '') {
            return $grade;
        }
        return $name !== '' ? $name : 'Not assigned';
    }

    private function matches_class_filter($tingkat, $class_id, $filter_tingkat, $filter_class_id)
    {
        if ($filter_tingkat !== null && (int) $tingkat !== (int) $filter_tingkat) {
            return false;
        }
        if ($filter_class_id !== null && (int) $class_id !== (int) $filter_class_id) {
            return false;
        }
        return true;
    }
}
