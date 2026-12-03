<div class="card">
  <div class="header">
    <h4 class="title">Completed Responses: <?= htmlspecialchars($survey['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
  </div>
  <div class="content">
    <p>
      <strong>Period:</strong> <?= htmlspecialchars($survey['report_type'], ENT_QUOTES, 'UTF-8'); ?>
    </p>
    <p>
      <a class="btn btn-default" href="<?= base_url('stakeholder_survey'); ?>">Back to surveys</a>
      <a class="btn btn-success" href="<?= base_url('stakeholder_survey/results/' . (int) $survey['id']); ?>">View results</a>
    </p>
    <div class="table-responsive">
      <table class="table table-striped table-bordered" id="survey_responses_table" style="width: 100%;">
        <thead>
          <tr>
            <th>No.</th>
            <th>Student</th>
            <th>Grade / Class</th>
            <th>Semester</th>
            <th>Submitted At</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<script>
  $(document).ready(function () {
    $('#survey_responses_table').DataTable({
      pageLength: 10,
      lengthMenu: [10, 25, 50, 100],
      processing: true,
      serverSide: true,
      ajax: {
        url: '<?= base_url('stakeholder_survey/responses_datatable/' . (int) $survey['id']); ?>',
        type: 'POST'
      },
      language: {
        emptyTable: 'No completed responses yet.'
      }
    });
  });
</script>
