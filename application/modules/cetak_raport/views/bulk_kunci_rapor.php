<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="header">
                <h4 class="title">Kunci Rapor Massal</h4>
            </div>
            <div class="content">
                <p>Semester: <strong><?= html_escape($tasm); ?></strong></p>
                <div class="progress">
                    <div id="bulk-progress-bar" class="progress-bar progress-bar-info" role="progressbar"
                        aria-valuemin="0" aria-valuemax="<?= count($students); ?>" aria-valuenow="0" style="width: 0%">
                        <span id="bulk-progress-text">0 / <?= count($students); ?></span>
                    </div>
                </div>
                <div id="bulk-summary" class="alert alert-info" role="status">
                    Menunggu proses dimulai. Siswa berhasil dikunci: <strong id="bulk-success">0</strong>,
                    sudah terkunci: <strong id="bulk-locked">0</strong>,
                    gagal: <strong id="bulk-failed">0</strong>.
                </div>
                <button type="button" class="btn btn-primary" id="bulk-start" <?= empty($students) ? 'disabled' : ''; ?>>
                    <i class="fa fa-lock"></i> Mulai Penguncian
                </button>
                <a href="<?= base_url(); ?>view_ledger" class="btn btn-default">Kembali</a>

                <table class="table table-bordered" style="margin-top: 15px;">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama lengkap</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="bulk-student-list">
                        <?php foreach ($students as $index => $student) { ?>
                            <tr id="bulk-student-<?= (int) $student['id_siswa']; ?>">
                                <td><?= $index + 1; ?></td>
                                <td><?= html_escape($student['nama']); ?></td>
                                <td class="bulk-student-status">Menunggu</td>
                            </tr>
                        <?php } ?>
                        <?php if (empty($students)) { ?>
                            <tr><td colspan="3">Tidak ada siswa pada kelas ini.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(function () {
        var students = <?= json_encode(array_map(function ($student) {
            return (int) $student['id_siswa'];
        }, $students)); ?>;
        var classId = <?= (int) $id_kelas; ?>;
        var tasm = <?= json_encode((string) $tasm); ?>;
        var csrfName = <?= json_encode($csrf_name); ?>;
        var csrfHash = <?= json_encode($csrf_hash); ?>;
        var result = { success: 0, locked: 0, failed: 0 };
        var completed = 0;
        var $button = $('#bulk-start');

        function updateSummary(message) {
            $('#bulk-success').text(result.success);
            $('#bulk-locked').text(result.locked);
            $('#bulk-failed').text(result.failed);
            $('#bulk-summary .bulk-completion-message').remove();
            $('#bulk-summary')
                .toggleClass('alert-info', completed < students.length)
                .toggleClass('alert-success', completed === students.length && result.failed === 0)
                .toggleClass('alert-warning', completed === students.length && result.failed > 0);
            if (message) {
                $('#bulk-summary').append('<br><strong class="bulk-completion-message">' +
                    $('<div>').text(message).html() + '</strong>');
            }
        }

        function processStudent(index) {
            if (index >= students.length) {
                completed = students.length;
                updateSummary(result.failed > 0
                    ? 'Proses selesai. Periksa baris yang gagal dan pesan kesalahannya.'
                    : 'Proses selesai.');
                $button.prop('disabled', false).text('Selesai');
                return;
            }

            var studentId = students[index];
            var $row = $('#bulk-student-' + studentId);
            var $status = $row.find('.bulk-student-status');
            $status.text('Sedang mengunci rapor dan membuat PDF...');
            $button.prop('disabled', true);

            var data = {};
            data[csrfName] = csrfHash;
            $.ajax({
                type: 'POST',
                url: base_url + 'cetak_raport/bulk_kunci_rapor_proses/' +
                    classId + '/' + encodeURIComponent(tasm) + '/' + studentId,
                data: data,
                dataType: 'json'
            }).done(function (response) {
                if (response.csrf_name && response.csrf_hash) {
                    csrfName = response.csrf_name;
                    csrfHash = response.csrf_hash;
                }
                if (response.status === 'success') {
                    result.success++;
                    $status.text('Berhasil: ' + response.message);
                } else if (response.status === 'locked') {
                    result.locked++;
                    $status.text('Sudah terkunci: ' + response.message);
                } else {
                    result.failed++;
                    $status.text('Gagal: ' + (response.message || 'Proses gagal.'));
                }
            }).fail(function (xhr) {
                result.failed++;
                var message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Permintaan gagal (HTTP ' + xhr.status + ').';
                $status.text('Gagal: ' + message);
            }).always(function () {
                completed = index + 1;
                var percent = students.length ? Math.round(completed * 100 / students.length) : 100;
                $('#bulk-progress-bar').css('width', percent + '%').attr('aria-valuenow', completed);
                $('#bulk-progress-text').text(completed + ' / ' + students.length);
                updateSummary();
                processStudent(index + 1);
            });
        }

        $button.on('click', function () {
            if (!students.length || !window.confirm('Kunci rapor untuk seluruh siswa di kelas ini?')) {
                return;
            }
            result = { success: 0, locked: 0, failed: 0 };
            completed = 0;
            $('#bulk-student-list .bulk-student-status').text('Menunggu');
            $('#bulk-progress-bar').css('width', '0%').attr('aria-valuenow', 0);
            $('#bulk-progress-text').text('0 / ' + students.length);
            updateSummary();
            $button.prop('disabled', true).text('Sedang memproses...');
            processStudent(0);
        });
    });
</script>
