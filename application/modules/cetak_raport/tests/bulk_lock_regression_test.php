<?php

define('BASEPATH', __DIR__);
define('FCPATH', dirname(__DIR__, 4) . DIRECTORY_SEPARATOR);

class CI_Controller
{
    public $db;
}

class RaporTestQueryResult
{
    private $value;

    public function __construct($value)
    {
        $this->value = $value;
    }

    public function row()
    {
        return $this->value;
    }
}

class RaporTestDatabase
{
    public $existing_report;
    public $student;
    public $updates = [];
    public $transactions_started = 0;

    public function get_where($table, $where)
    {
        if ($table === 't_rapor') {
            return new RaporTestQueryResult($this->existing_report);
        }
        if ($table === 'm_siswa') {
            return new RaporTestQueryResult($this->student);
        }

        throw new RuntimeException('Unexpected table lookup: ' . $table);
    }

    public function where($column, $value)
    {
        return $this;
    }

    public function update($table, $data)
    {
        $this->updates[] = ['table' => $table, 'data' => $data];
        return true;
    }

    public function trans_begin()
    {
        $this->transactions_started++;
    }
}

function assert_same_value($expected, $actual, $message)
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function invoke_private_method($object, $method, array $arguments = [])
{
    $reflection = new ReflectionMethod($object, $method);
    $reflection->setAccessible(true);
    return $reflection->invokeArgs($object, $arguments);
}

function release_session_lock()
{
}

require_once dirname(__DIR__) . '/controllers/Cetak_raport.php';

$controller_reflection = new ReflectionClass('Cetak_raport');
$controller = $controller_reflection->newInstanceWithoutConstructor();
$database = new RaporTestDatabase();
$database->existing_report = (object) ['id' => 51];
$controller->db = $database;

$lock_status = invoke_private_method($controller, '_process_kunci_rapor', [9, '20261']);
assert_same_value('locked', $lock_status, 'Existing final report must be skipped');
assert_same_value(0, $database->transactions_started, 'Existing report must not start a write transaction');

$valid_semester = invoke_private_method($controller, '_valid_tasm', ['20261']);
$invalid_semester = invoke_private_method($controller, '_valid_tasm', ['20263']);
assert_same_value(true, $valid_semester, 'Valid year-semester code should be accepted');
assert_same_value(false, $invalid_semester, 'Invalid semester code should be rejected');
assert_same_value('id', invoke_private_method($controller, '_subject_language', ['id']), 'Indonesian subjects should use Indonesian descriptions');
assert_same_value('eng', invoke_private_method($controller, '_subject_language', ['eng']), 'English subjects should use English descriptions');
assert_same_value('id', invoke_private_method($controller, '_subject_language', [null]), 'Missing subject language should default to Indonesian');

$english_html = invoke_private_method($controller, '_translate_report_html_to_english', ['<td>Nama Siswa</td><td>Catatan sakit untuk minggu ini</td><td>7 hari</td>']);
assert_same_value(
    '<td>Student Name</td><td>Catatan sakit untuk minggu ini</td><td>7 days</td>',
    $english_html,
    'Static template labels should be translated without changing free-form remarks'
);
$class_semester_html = invoke_private_method($controller, '_translate_report_html_to_english', ['<td>Kelas</td><td>Semester</td>']);
assert_same_value('<td>Grade</td><td>Semester</td>', $class_semester_html, 'Class and semester labels should be English');
$signature_date_html = invoke_private_method($controller, '_translate_report_html_to_english', ['<td>Jakarta, 15 Desember 2026  </td>']);
assert_same_value('<td>Jakarta, December 15, 2026  </td>', $signature_date_html, 'Signature dates should use English month names');
$homeroom_teacher_html = invoke_private_method($controller, '_translate_report_html_to_english', ['<td>Guru Kelas,</td>']);
assert_same_value('<td>Homeroom Teacher,</td>', $homeroom_teacher_html, 'Class teacher label should use homeroom teacher terminology');

$cache_directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rapor-lock-test-' . uniqid('', true);
mkdir($cache_directory);
$cache_property = $controller_reflection->getProperty('CACHE_BASE');
$cache_property->setAccessible(true);
$cache_property->setValue($controller, $cache_directory . DIRECTORY_SEPARATOR);

$database->existing_report = null;
$database->student = (object) ['nama' => 'A Full Student'];
$report = (object) [
    'id' => 52,
    'id_siswa' => 10,
    'nama' => 'A Full',
    'kelas' => 'Grade 1',
    'tipe_rapor' => 1,
];
$legacy_pdf = $cache_directory . DIRECTORY_SEPARATOR . '10-20261-A_Full-Grade_1.pdf';
$old_versioned_pdf = $cache_directory . DIRECTORY_SEPARATOR . '10-20261-v5-A_Full_Student-Grade_1.pdf';
$versioned_pdf = $cache_directory . DIRECTORY_SEPARATOR . '10-20261-v6-A_Full_Student-Grade_1.pdf';
file_put_contents($legacy_pdf, '%PDF-legacy-name');
file_put_contents($old_versioned_pdf, '%PDF-old-version');
file_put_contents($versioned_pdf, '%PDF-test');

$pdf_result = invoke_private_method($controller, '_ensure_report_pdf', [$report, '20261']);
assert_same_value(true, $pdf_result['ok'], 'Existing v6 cache should be reused');
assert_same_value(basename($versioned_pdf), $pdf_result['filename'], 'Legacy PDF cache should not be reused');
assert_same_value('A Full Student', $report->nama, 'Legacy truncated report name should be refreshed');
assert_same_value(
    ['table' => 't_rapor', 'data' => ['nama' => 'A Full Student']],
    $database->updates[0],
    'Name repair must not update locked report values'
);

unlink($legacy_pdf);
unlink($old_versioned_pdf);
unlink($versioned_pdf);
rmdir($cache_directory);
echo "Bulk lock regression tests passed.\n";
