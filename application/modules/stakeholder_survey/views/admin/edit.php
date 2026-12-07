<div class="card">
  <div class="header">
    <h4 class="title"><?= !empty($survey) ? 'Manage Survey' : 'Add Survey'; ?></h4>
  </div>
  <div class="content">
    <form id="survey_form" class="form-horizontal">
      <input type="hidden" name="id" value="<?= (int) (!empty($survey) ? $survey['id'] : 0); ?>">
      <div class="form-group">
        <label class="col-sm-3 control-label">Academic Year</label>
        <div class="col-sm-9">
          <select name="tahun_id" class="form-control" required>
            <?php foreach ($tahun as $row): ?>
            <option value="<?= (int) $row['id']; ?>"
              <?= !empty($survey) && (int) $survey['tahun_id'] === (int) $row['id'] ? 'selected' : ''; ?>>
              <?= htmlspecialchars($row['tahun']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">Report Type</label>
        <div class="col-sm-9">
          <select name="report_type" class="form-control" required>
            <?php foreach (array('MIDTERM' => 'Midterm', 'FINAL' => 'Final') as $value => $label): ?>
            <option value="<?= $value; ?>"
              <?= !empty($survey) && $survey['report_type'] === $value ? 'selected' : ''; ?>><?= $label; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">Survey Period</label>
        <div class="col-sm-9">
          <div class="row">
            <div class="col-sm-6">
              <label for="survey_start_date">Start Date</label>
              <input id="survey_start_date" type="date" name="start_date" class="form-control"
                value="<?= !empty($survey['start_date']) ? htmlspecialchars($survey['start_date']) : ''; ?>" required>
            </div>
            <div class="col-sm-6">
              <label for="survey_end_date">End Date</label>
              <input id="survey_end_date" type="date" name="end_date" class="form-control"
                value="<?= !empty($survey['end_date']) ? htmlspecialchars($survey['end_date']) : ''; ?>" required>
            </div>
          </div>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">Title</label>
        <div class="col-sm-9"><input name="title" class="form-control"
            value="<?= !empty($survey) ? htmlspecialchars($survey['title']) : ''; ?>" required></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">Description</label>
        <div class="col-sm-9"><textarea name="description" class="form-control"
            rows="3"><?= !empty($survey) ? htmlspecialchars($survey['description']) : ''; ?></textarea></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">Settings</label>
        <div class="col-sm-9">
          <label><input type="checkbox" name="is_mandatory" value="Y"
              <?= empty($survey) || $survey['is_mandatory'] === 'Y' ? 'checked' : ''; ?>> Required</label>
          &nbsp;&nbsp;
          <label><input type="checkbox" name="is_active" value="Y"
              <?= !empty($survey) && $survey['is_active'] === 'Y' ? 'checked' : ''; ?>> Active</label>
        </div>
      </div>
      <div class="col-sm-offset-3 col-sm-9">
        <div class="survey-action-bar">
          <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Survey</button>
          <?php if (!empty($survey)): ?>
          <a class="btn btn-info" href="<?= base_url('stakeholder_survey/preview/' . $survey['id']); ?>"><i
              class="fa fa-eye"></i> Preview</a>
          <?php endif; ?>
          <a class="btn btn-default" href="<?= base_url('stakeholder_survey'); ?>"><i class="fa fa-arrow-left"></i>
            Back</a>
        </div>
      </div>
    </form>

    <?php if (!empty($survey)): ?>
    <hr>
    <div class="survey-section-heading">
      <h4>Questions</h4>
      <button class="btn btn-success" type="button" onclick="newQuestion()"><i class="fa fa-plus"></i> Add
        Question</button>
    </div>
    <table class="table table-striped">
      <thead>
        <tr>
          <th>Order</th>
          <th>Question</th>
          <th>Type</th>
          <th>Target Classes</th>
          <th>Required</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php
            $class_names = array();
            foreach ($classes as $class) {
              $class_names[(int) $class['id']] = $class['nama'];
            }
          ?>
        <?php foreach ($questions as $question): ?>
        <tr>
          <td><?= (int) $question['sort_order']; ?></td>
          <td>
            <?= htmlspecialchars($question['question']); ?>
            <?php if (!empty($question['question_indonesian'])): ?>
              <br><small><em><?= htmlspecialchars($question['question_indonesian']); ?></em></small>
            <?php endif; ?>
          </td>
          <td>
            <?= $question['question_type'] === 'RATING_MATRIX' ? 'RATING MATRIX' : htmlspecialchars($question['question_type']); ?>
            <?php if ($question['question_type'] === 'RATING'): ?>
              (1-<?= count($options[$question['id']]); ?>)
            <?php elseif ($question['question_type'] === 'RATING_MATRIX'): ?>
              (1-4)
            <?php endif; ?>
            <?php if ($question['question_type'] === 'CHECKBOX' && ($question['min_choices'] !== null || $question['max_choices'] !== null)): ?>
              <small class="text-muted">
                (<?= $question['min_choices'] === null ? '0' : (int) $question['min_choices']; ?>-<?= $question['max_choices'] === null ? 'no max' : (int) $question['max_choices']; ?> picks)
              </small>
            <?php endif; ?>
            <?php if ($question['question_type'] === 'CHECKBOX' && $question['is_ranked'] === 'Y'): ?>
              <small class="text-muted">(ranked)</small>
            <?php endif; ?>
          </td>
          <td>
            <?php
                  $target_names = array();
                  foreach ($targets[$question['id']] as $class_id) {
                    if (isset($class_names[$class_id])) {
                      $target_names[] = htmlspecialchars($class_names[$class_id]);
                    }
                  }
                  echo !empty($target_names) ? implode(', ', $target_names) : 'All Classes';
                ?>
          </td>
          <td><?= $question['is_required'] === 'Y' ? 'Yes' : 'No'; ?></td>
          <td>
            <button class="btn btn-xs btn-success" type="button"
              onclick="editQuestion(<?= htmlspecialchars(json_encode(array_merge($question, array('options' => $options[$question['id']], 'items' => $items[$question['id']], 'targets' => $targets[$question['id']])))); ?>)">Edit</button>
            <button class="btn btn-xs btn-danger" type="button"
              onclick="deleteQuestion(<?= (int) $question['id']; ?>)">Delete</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<style>
  #question_modal {
    left: 260px;
    width: calc(100% - 260px);
    z-index: 1060 !important;
  }

  .modal-backdrop {
    z-index: 1055 !important;
  }

  #question_modal .modal-dialog {
    width: 90%;
    max-width: 1000px;
    margin: 20px auto;
  }

  #question_modal .modal-content {
    display: flex;
    flex-direction: column;
    max-height: calc(100vh - 40px);
    overflow: hidden;
  }

  #question_modal #question_form {
    display: flex;
    flex-direction: column;
    max-height: calc(100vh - 40px);
    min-height: 0;
    overflow: hidden;
  }

  #question_modal .modal-header,
  #question_modal .modal-footer {
    flex: 0 0 auto;
  }

  #question_modal .modal-body {
    flex: 1 1 auto;
    min-height: 0;
    max-height: calc(100vh - 200px);
    overflow-y: auto;
  }

  .survey-action-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 4px 0 18px;
  }

  .survey-action-bar .btn {
    min-height: 38px;
    display: inline-flex;
    align-items: center;
    gap: 7px;
  }

  .survey-section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
    clear: both;
    margin: 12px 0 10px;
  }

  .survey-section-heading h4 {
    margin: 0;
    display: block;
  }

  .survey-option-row,
  .survey-rating-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
    gap: 6px;
    margin-bottom: 6px;
  }

  .survey-rating-row {
    grid-template-columns: 95px minmax(0, 1fr) minmax(0, 1fr);
  }

  @media (max-width: 767px) {
    #question_modal {
      left: 0;
      width: 100%;
    }

    #question_modal .modal-dialog {
      width: auto;
      margin: 10px;
    }

    #question_modal .modal-content {
      max-height: calc(100vh - 20px);
    }

    #question_modal #question_form {
      max-height: calc(100vh - 20px);
    }

    #question_modal .modal-body {
      max-height: calc(100vh - 180px);
    }
    .survey-action-bar .btn {
      flex: 1 1 100%;
      justify-content: center;
    }

    .survey-section-heading {
      align-items: stretch;
      flex-direction: column;
    }

    .survey-option-row,
    .survey-rating-row {
      grid-template-columns: 1fr;
    }
  }

  @media (min-width: 768px) and (max-width: 991px) {
    #question_modal {
      left: 0;
      width: 100%;
    }
  }
</style>

<div class="modal" id="question_modal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form id="question_form" class="form-horizontal">
        <input type="hidden" name="survey_id" value="<?= (int) (!empty($survey) ? $survey['id'] : 0); ?>">
        <input type="hidden" name="question_id" id="question_id" value="0">
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4>Question</h4>
        </div>
        <div class="modal-body">
          <div class="form-group"><label class="col-sm-3">Question (English)</label>
            <div class="col-sm-9"><textarea name="question" id="question_text" class="form-control" placeholder="Question in English" required></textarea>
            </div>
          </div>
          <div class="form-group"><label class="col-sm-3">Question (Indonesian)</label>
            <div class="col-sm-9"><textarea name="question_indonesian" id="question_text_indonesian" class="form-control" placeholder="Pertanyaan dalam Bahasa Indonesia"></textarea>
            </div>
          </div>
          <div class="form-group"><label class="col-sm-3">Type</label>
            <div class="col-sm-9"><select name="question_type" id="question_type" class="form-control">
                <option value="RATING">Rating</option>
              <option value="RATING_MATRIX">Rating Matrix + Comment</option>
                <option value="RADIO">Radio</option>
                <option value="CHECKBOX">Checkbox</option>
                <option value="ESSAY">Essay</option>
              </select></div>
          </div>
          <div class="form-group" id="rating_labels">
            <label class="col-sm-3">Rating Scale</label>
            <div class="col-sm-9">
              <div id="rating_scale_field">
                <label for="rating_scale">Rating range</label>
                <select name="rating_scale" id="rating_scale" class="form-control">
                  <option value="3">1-3</option>
                  <option value="4">1-4</option>
                  <option value="5" selected>1-5</option>
                </select>
              </div>
              <div id="rating_label_rows" style="margin-top:10px;">
                <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                  <div class="survey-rating-row">
                    <strong>Rating <?= $rating; ?></strong>
                    <input name="rating_label[]" class="form-control" placeholder="Label in English">
                    <input name="rating_label_indonesian[]" class="form-control" placeholder="Label dalam Bahasa Indonesia">
                  </div>
                <?php endfor; ?>
              </div>
            </div>
          </div>
          <div class="form-group" id="matrix_items">
            <label class="col-sm-3">Subquestions</label>
            <div class="col-sm-9">
              <div id="matrix_item_rows"></div>
              <button type="button" class="btn btn-xs btn-success" onclick="addMatrixItem()">+ Add Subquestion</button>
              <small class="help-block">When the question is Required, every subquestion needs a rating from 1 to 4.</small>
            </div>
          </div>
          <div class="form-group" id="matrix_comment_prompt">
            <label class="col-sm-3" id="comment_prompt_label">Comment prompt</label>
            <div class="col-sm-9">
              <textarea name="comment_prompt" id="comment_prompt" class="form-control" placeholder="Comment question in English"></textarea>
              <textarea name="comment_prompt_indonesian" id="comment_prompt_indonesian" class="form-control" style="margin-top:6px;" placeholder="Pertanyaan komentar dalam Bahasa Indonesia"></textarea>
              <small class="help-block" id="comment_prompt_help">The comment is optional for respondents.</small>
            </div>
          </div>
          <div class="form-group"><label class="col-sm-3">Target Classes</label>
            <div class="col-sm-9"><label><input type="checkbox" name="target_all" id="target_all" value="Y"> All
                Classes</label>
              <div id="class_targets"><?php foreach ($classes as $class): ?><label class="checkbox-inline"><input
                    type="checkbox" name="class_ids[]" value="<?= (int) $class['id']; ?>">
                  <?= htmlspecialchars($class['nama']); ?></label><?php endforeach; ?></div>
            </div>
          </div>
          <div class="form-group"><label class="col-sm-3">Required</label>
            <div class="col-sm-9"><label><input type="checkbox" name="is_required" value="Y" checked></label></div>
          </div>
          <div class="form-group"><label class="col-sm-3">Active</label>
            <div class="col-sm-9"><label><input type="checkbox" name="is_active" value="Y" checked></label></div>
          </div>
          <div class="form-group"><label class="col-sm-3">Order</label>
            <div class="col-sm-9"><input type="number" name="sort_order" id="sort_order" class="form-control" value="0">
            </div>
          </div>
          <div class="form-group" id="essay_limit"><label class="col-sm-3" id="essay_limit_label">Max Characters</label>
            <div class="col-sm-9"><input type="number" name="max_length" class="form-control"></div>
          </div>
          <div class="form-group" id="checkbox_limits">
            <label class="col-sm-3">Selection Limits</label>
            <div class="col-sm-9">
              <div class="row">
                <div class="col-sm-6">
                  <label for="min_choices">Minimum choices</label>
                  <input type="number" name="min_choices" id="min_choices" class="form-control" min="0" step="1" placeholder="No extra minimum">
                </div>
                <div class="col-sm-6">
                  <label for="max_choices">Maximum choices</label>
                  <input type="number" name="max_choices" id="max_choices" class="form-control" min="1" step="1" placeholder="No maximum">
                </div>
              </div>
              <small class="help-block">Blank limits are optional. Ranked questions must have equal minimum and maximum choices.</small>
            </div>
          </div>
          <div class="form-group" id="checkbox_ranked">
            <label class="col-sm-3">Rank choices</label>
            <div class="col-sm-9">
              <label><input type="checkbox" name="is_ranked" id="is_ranked" value="Y">
                Require respondents to rank every selected option</label>
              <small class="help-block">Set the same minimum and maximum to define how many ranked choices are required. Rank 1 is the most important.</small>
            </div>
          </div>
          <div class="form-group" id="choice_options">
            <label class="col-sm-3" id="choice_options_label">Radio Options</label>
            <div class="col-sm-9">
              <div id="option_rows"></div>
              <button type="button" class="btn btn-xs btn-success" onclick="addRadioOption()">+ Add Option</button>
            </div>
          </div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-primary">Save Question</button></div>
      </form>
    </div>
  </div>
</div>

<script>
  function newQuestion() {
    $('#question_form')[0].reset();
    $('#question_id').val('0');
    $('#rating_scale').val('5');
    updateRatingLabelFields([], []);
    $('#option_rows').empty().append(createOptionRow('', ''));
    $('#matrix_item_rows').empty().append(createMatrixItemRow('', ''));
    updateQuestionTypeFields();
    $('#question_modal').modal('show');
  }

  function createOptionRow(english, indonesian) {
    var row = $('<div class="survey-option-row">');
    row.append($('<input>', {
      name: 'option_label[]',
      class: 'form-control',
      placeholder: 'Option in English'
    }).val(english || ''));
    row.append($('<input>', {
      name: 'option_label_indonesian[]',
      class: 'form-control',
      placeholder: 'Pilihan dalam Bahasa Indonesia'
    }).val(indonesian || ''));
    row.append($('<button>', {
      type: 'button',
      class: 'btn btn-default',
      title: 'Remove option',
      text: '×'
    }).on('click', function () {
      removeRadioOption(this);
    }));
    return row;
  }

  function addRadioOption() {
    $('#option_rows').append(createOptionRow('', ''));
  }

  function removeRadioOption(button) {
    if ($('#option_rows .survey-option-row').length > 1) {
      $(button).closest('.survey-option-row').remove();
    } else {
      $(button).closest('.survey-option-row').find('input').val('');
    }
  }

  function createMatrixItemRow(english, indonesian) {
    var row = $('<div class="survey-option-row">');
    row.append($('<input>', {
      name: 'matrix_item_label[]',
      class: 'form-control',
      placeholder: 'Subquestion in English'
    }).val(english || ''));
    row.append($('<input>', {
      name: 'matrix_item_label_indonesian[]',
      class: 'form-control',
      placeholder: 'Subquestion dalam Bahasa Indonesia'
    }).val(indonesian || ''));
    row.append($('<button>', {
      type: 'button',
      class: 'btn btn-default',
      title: 'Remove subquestion',
      text: '×'
    }).on('click', function () {
      removeMatrixItem(this);
    }));
    return row;
  }

  function addMatrixItem() {
    $('#matrix_item_rows').append(createMatrixItemRow('', ''));
  }

  function removeMatrixItem(button) {
    if ($('#matrix_item_rows .survey-option-row').length > 1) {
      $(button).closest('.survey-option-row').remove();
    } else {
      $(button).closest('.survey-option-row').find('input').val('');
    }
  }

  function updateQuestionTypeFields() {
    var type = $('#question_type').val();
    var isRatingMatrix = type === 'RATING_MATRIX';
    if (isRatingMatrix) {
      var englishLabels = $('#rating_label_rows input[name="rating_label[]"]').map(function () { return $(this).val(); }).get();
      var indonesianLabels = $('#rating_label_rows input[name="rating_label_indonesian[]"]').map(function () { return $(this).val(); }).get();
      var hasRatingLabels = englishLabels.concat(indonesianLabels).some(function (label) { return label !== ''; });
      $('#rating_scale').val('4');
      if (hasRatingLabels) {
        updateRatingLabelFields(englishLabels.slice(0, 4), indonesianLabels.slice(0, 4));
      } else {
        updateRatingLabelFields(
          ['Very dissatisfied', 'Dissatisfied', 'Satisfied', 'Very satisfied'],
          ['Sangat tidak puas', 'Tidak puas', 'Puas', 'Sangat puas']
        );
      }
    }
    $('#choice_options').toggle(type === 'RADIO' || type === 'CHECKBOX');
    $('#choice_options_label').text(type === 'CHECKBOX' ? 'Checkbox Options' : 'Radio Options');
    $('#rating_labels').toggle(type === 'RATING' || isRatingMatrix);
    $('#rating_scale_field').toggle(type === 'RATING');
    $('#matrix_items').toggle(isRatingMatrix);
    $('#essay_limit').toggle(type === 'ESSAY' || isRatingMatrix || type === 'RADIO');
    $('#essay_limit_label').text(isRatingMatrix ? 'Max Comment Characters' : (type === 'RADIO' ? 'Max Reason Characters' : 'Max Characters'));
    $('#checkbox_limits').toggle(type === 'CHECKBOX');
    $('#checkbox_ranked').toggle(type === 'CHECKBOX');
    if (type !== 'CHECKBOX') {
      $('#is_ranked').prop('checked', false);
    }
    var hasRadioReason = type === 'RADIO';
    $('#matrix_comment_prompt').toggle(isRatingMatrix || hasRadioReason);
    $('#comment_prompt_label').text(hasRadioReason ? 'Reason prompt' : 'Comment prompt');
    $('#comment_prompt_help').text(hasRadioReason
      ? 'When a reason prompt is set, respondents must explain their radio selection.'
      : 'The comment is optional for respondents.');
  }

  function updateRatingLabelFields(labels, labelsIndonesian) {
    var currentLabels = typeof labels === 'undefined'
      ? $('#rating_label_rows input[name="rating_label[]"]').map(function () { return $(this).val(); }).get()
      : labels;
    var currentLabelsIndonesian = typeof labelsIndonesian === 'undefined'
      ? $('#rating_label_rows input[name="rating_label_indonesian[]"]').map(function () { return $(this).val(); }).get()
      : labelsIndonesian;
    var scale = parseInt($('#rating_scale').val(), 10) || 5;
    var rows = '';

    for (var rating = 1; rating <= scale; rating++) {
      rows += '<div class="survey-rating-row"><strong>Rating ' + rating +
        '</strong><input name="rating_label[]" class="form-control" placeholder="Label in English">' +
        '<input name="rating_label_indonesian[]" class="form-control" placeholder="Label dalam Bahasa Indonesia"></div>';
    }

    $('#rating_label_rows').html(rows);
    $('#rating_label_rows input[name="rating_label[]"]').each(function (index) {
      $(this).val(currentLabels[index] || '');
    });
    $('#rating_label_rows input[name="rating_label_indonesian[]"]').each(function (index) {
      $(this).val(currentLabelsIndonesian[index] || '');
    });
  }

  function editQuestion(question) {
    $('#question_id').val(question.id);
    $('#question_text').val(question.question);
    $('#question_text_indonesian').val(question.question_indonesian || '');
    $('#comment_prompt').val(question.comment_prompt || '');
    $('#comment_prompt_indonesian').val(question.comment_prompt_indonesian || '');
    $('#question_type').val(question.question_type);
    $('#sort_order').val(question.sort_order);
    $('input[name="is_required"]').prop('checked', question.is_required === 'Y');
    $('input[name="is_active"]').prop('checked', question.is_active === 'Y');
    $('#essay_limit input[name="max_length"]').val(question.max_length || '');
    $('#min_choices').val(question.min_choices === null ? '' : question.min_choices);
    $('#max_choices').val(question.max_choices === null ? '' : question.max_choices);
    $('#is_ranked').prop('checked', question.is_ranked === 'Y');
    if (question.question_type === 'RATING' || question.question_type === 'RATING_MATRIX') {
      var ratingOptions = question.options || [];
      var ratingScale = question.question_type === 'RATING_MATRIX' ? 4 : ratingOptions.length;
      if ([3, 4, 5].indexOf(ratingScale) === -1) ratingScale = 5;
      $('#rating_scale').val(String(ratingScale));
      updateRatingLabelFields(
        ratingOptions.slice(0, ratingScale).map(function (option) { return option.option_label; }),
        ratingOptions.slice(0, ratingScale).map(function (option) { return option.option_label_indonesian || ''; })
      );
    } else {
      $('#rating_scale').val('5');
      updateRatingLabelFields([], []);
    }
    $('#class_targets input[name="class_ids[]"]').prop('checked', false);
    $.each(question.targets || [], function (_, classId) {
      $('#class_targets input[name="class_ids[]"][value="' + classId + '"]').prop('checked', true);
    });
    $('#target_all').prop('checked', !(question.targets && question.targets.length));
    $('#option_rows').empty();
    if (question.question_type === 'RADIO' || question.question_type === 'CHECKBOX') {
      $.each(question.options || [], function (_, option) {
        $('#option_rows').append(createOptionRow(option.option_label, option.option_label_indonesian || ''));
      });
    }
    if (!$('#option_rows').children().length) {
      $('#option_rows').append(createOptionRow('', ''));
    }
    $('#matrix_item_rows').empty();
    if (question.question_type === 'RATING_MATRIX') {
      $.each(question.items || [], function (_, item) {
        $('#matrix_item_rows').append(createMatrixItemRow(item.item_label, item.item_label_indonesian || ''));
      });
    }
    if (!$('#matrix_item_rows').children().length) {
      $('#matrix_item_rows').append(createMatrixItemRow('', ''));
    }
    updateQuestionTypeFields();
    $('#question_modal').modal('show');
  }

  function deleteQuestion(id) {
    if (!confirm('Delete this question?')) return;
    $.post(base_url + 'stakeholder_survey/delete_question/' + id, function () {
      location.reload();
    }, 'json');
  }
  $(function () {
    $('#question_modal').appendTo('body');
    $('#question_type').on('change', updateQuestionTypeFields);
    $('#rating_scale').on('change', function () {
      updateRatingLabelFields();
    });
    $('#survey_form').on('submit', function () {
      $.post(base_url + 'stakeholder_survey/save_survey', $(this).serialize(), function (response) {
        if (response.status === 'ok') location.href = base_url + 'stakeholder_survey/edit/' + response.id;
        else alert(response.data);
      }, 'json');
      return false;
    });
    $('#question_form').on('submit', function () {
      $.post(base_url + 'stakeholder_survey/save_question', $(this).serialize(), function (response) {
        if (response.status === 'ok') location.reload();
        else alert(response.data);
      }, 'json');
      return false;
    });
  });
</script>