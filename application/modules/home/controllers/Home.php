<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class Home extends CI_Controller {
	public function __construct() {
        parent::__construct();
        $this->sespre = $this->config->item('session_name_prefix');
        $this->d['admlevel'] = $this->session->userdata($this->sespre.'level');
        $this->d['admkonid'] = $this->session->userdata($this->sespre.'konid');
        $this->d['admnama'] = $this->session->userdata($this->sespre.'nama');
        $this->d['nama_form'] = "f_login";
        $get_tasm = $this->db->query("SELECT *  FROM tahun WHERE aktif = 'Y'")->row_array();
        $this->d['tasm'] = $get_tasm['tahun'];
        $this->d['bagi_raport'] = $get_tasm['tgl_raport'];
        $this->d['ta'] = substr($get_tasm['tahun'],0,4);
        $this->d['url'] = "home";
        cek_aktif();
        $wali_kelas = $this->session->userdata('app_rapot_walikelas');
        $this->d['id_kelas'] = $wali_kelas['id_walikelas'];
        $this->d['id_guru'] = $this->session->userdata('app_rapot_konid');
    }
public function index() {
    

    if ($this->d['admlevel'] == "admin") {
        $q_jml_siswa = $this->db->query("SELECT 
                                    SUM(IF(a.jk='L',1,0)) jml_l,
                                    SUM(IF(a.jk='P',1,0)) jml_p
                                    FROM m_siswa a
                                    WHERE a.stat_data = 'A'")->row_array();
         $q_jml_guru = $this->db->query("SELECT COUNT(id) jml
                                    FROM m_guru a
                                    WHERE a.stat_data = 'A'")->row_array();
         $q_jml_mapel = $this->db->query("SELECT COUNT(id) jml FROM m_mapel")->row_array();
         $q_jml_kelas = $this->db->query("SELECT COUNT(id) jml FROM m_kelas")->row_array();
         $q_jml_ekstra = $this->db->query("SELECT COUNT(id) jml FROM m_ekstra")->row_array();
         $tahun_akademik = $this->db->query("SELECT * FROM tahun where tahun like '%".$this->d['ta']."%' and aktif='Y' ")->row_array();

        $this->d['jml_siswa'] = $q_jml_siswa;
        $this->d['jml_guru'] = $q_jml_guru['jml'];
        $this->d['jml_mapel'] = $q_jml_mapel['jml'];
        $this->d['jml_kelas'] = $q_jml_kelas['jml'];
        $this->d['jml_ekstra'] = $q_jml_ekstra['jml'];
        $this->d['tahun_akademik'] = $tahun_akademik;

        $this->d['p'] = "v_home";
    } 
   else if ($this->d['admlevel'] == "guru") {
    $q_jml_kelas = $this->db->query("SELECT 
                                    SUM(IF(b.jk='L',1,0)) jmlk_l,
                                    SUM(IF(b.jk='P',1,0)) jmlk_p
                                    FROM t_kelas_siswa a
                                    INNER JOIN m_siswa b ON a.id_siswa = b.id
                                    WHERE a.ta = '".$this->d['ta']."' AND a.id_kelas = '".$this->d['id_kelas']."'")->row_array();
     $this->d['stat_kelas'] = $q_jml_kelas;

     $q_mapel_diampuh = $this->db->query("SELECT 
                                         count(*) as jml FROM t_guru_mapel 
                                         where id_guru = '".$this->d['id_guru']."' and tasm = '".$this->d['tasm']."' ")->row_array();
    
     $this->d['mapel_diampuh'] = $q_mapel_diampuh['jml'];

     $this->d['list_mapelkelas'] = $this->db->query("SELECT 
                                                a.id, b.kd_singkat nmmapel, a.id_mapel, a.id_kelas, c.nama nmkelas, b.is_sikap
                                                FROM t_guru_mapel a
                                                INNER JOIN m_mapel b ON a.id_mapel = b.id
                                                INNER JOIN m_kelas c ON a.id_kelas = c.id 
                                                WHERE a.id_guru = '".$this->d['admkonid']."'
                                                AND a.tasm = '".$this->d['tasm']."'") ->result_array();

        $this->d['p'] = "v_home_guru";
    } 
    else {
        $this->d['p'] = "v_home_siswa";
    }
    $this->load->view("template_utama", $this->d);
}
    public function buzz_report() {
        if ($this->d['admlevel'] != "admin") {
            redirect('home');
        }
        $tasm = $this->d['tasm'];
        $this->d['classes'] = $this->db->query("
            SELECT DISTINCT c.nama AS nmkelas
            FROM t_guru_mapel a
            INNER JOIN m_kelas c ON a.id_kelas = c.id
            WHERE a.tasm = ?
            ORDER BY c.nama ASC
        ", [$tasm])->result_array();
        $this->d['p'] = "v_buzz_report";
        $this->load->view("template_utama", $this->d);
    }

    public function export_buzz_report() {
        release_session_lock();
        if ($this->d['admlevel'] != "admin") {
            redirect('home');
        }

        $this->load->helper('buzz');
        $buzz = get_buzz_student_completable_data($this);
        if (($buzz['status'] ?? '') !== 'success') {
            show_error($buzz['message'] ?? 'Unable to load LMS report data for export.');
            return;
        }

        $class_filter     = trim((string)$this->input->get('class_name', true));
        $course_id_filter = trim((string)$this->input->get('course_id', true));

        $tasm      = $this->d['tasm'];
        $tahun     = substr($tasm, 0, 4);
        $cached_at = !empty($buzz['cached_at']) ? date('d M Y H:i', $buzz['cached_at']) : date('d M Y H:i');

        // Build lookup from course title ("Mapel - Kelas - Tahun") to subject, class, and teacher(s)
        $assignments = $this->db->query("
            SELECT b.id AS id_guru, b.nama AS nmguru, d.nama AS nmmapel, c.nama AS nmkelas
            FROM t_guru_mapel a
            INNER JOIN m_guru b ON a.id_guru = b.id
            INNER JOIN m_kelas c ON a.id_kelas = c.id
            INNER JOIN m_mapel d ON a.id_mapel = d.id
            WHERE a.tasm = ?
            ORDER BY c.nama ASC, d.nama ASC, b.nama ASC
        ", [$tasm])->result_array();

        $course_meta = [];
        foreach ($assignments as $row) {
            $title = trim($row['nmmapel'] . ' - ' . $row['nmkelas'] . ' - ' . $tahun);
            if (!isset($course_meta[$title])) {
                $course_meta[$title] = [
                    'subject'  => $row['nmmapel'],
                    'class'    => $row['nmkelas'],
                    'teachers' => []
                ];
            }
            $course_meta[$title]['teachers'][$row['id_guru']] = $row['nmguru'];
        }

        $subject_rows = [];
        $teacher_map  = [];
        $student_rows = [];
        $risk_rows    = [];

        foreach ($buzz['data'] as $course) {
            $course_id    = (string)($course['courseId'] ?? '');
            $course_title = trim((string)($course['courseTitle'] ?? ''));

            if ($course_id_filter !== '' && $course_id !== $course_id_filter) {
                continue;
            }

            if (isset($course_meta[$course_title])) {
                $subject_name = $course_meta[$course_title]['subject'];
                $class_name   = $course_meta[$course_title]['class'];
                $teachers     = $course_meta[$course_title]['teachers'];
                $teacher_str  = implode(', ', array_values($teachers));
            } else {
                $parts        = explode(' - ', $course_title);
                $subject_name = trim($parts[0] ?? $course_title);
                $class_name   = trim($parts[1] ?? '-');
                $teachers     = [];
                $teacher_str  = '-';
            }

            if ($class_filter !== '' && strcasecmp($class_filter, 'all') !== 0 && strcasecmp($class_name, $class_filter) !== 0) {
                continue;
            }

            $students          = $course['students'] ?? [];
            $student_count     = count($students);
            $sum_completable   = 0.0;
            $sum_completed     = 0.0;
            $pct_sum_for_avg   = 0.0;
            $pct_count_for_avg = 0;

            foreach ($students as $student) {
                $completable = (float)($student['completable'] ?? 0);
                $completed   = (float)($student['completed'] ?? 0);
                $full_name   = trim(($student['firstname'] ?? '') . ' ' . ($student['lastname'] ?? ''));

                $sum_completable += $completable;
                $sum_completed   += $completed;

                $student_pct = $completable > 0 ? ($completed / $completable) : 0.0;
                if ($completable > 0) {
                    $pct_sum_for_avg += ($student_pct * 100);
                    $pct_count_for_avg++;
                }

                $student_status = $completable <= 0
                    ? 'No Target'
                    : ($student_pct >= 0.75 ? 'Good' : ($student_pct >= 0.50 ? 'Warning' : 'At Risk'));

                $student_entry = [
                    'class'       => $class_name,
                    'subject'     => $subject_name,
                    'teacher'     => $teacher_str,
                    'student'     => $full_name,
                    'completable' => $completable,
                    'completed'   => $completed,
                    'pct'         => $student_pct,
                    'status'      => $student_status
                ];
                $student_rows[] = $student_entry;

                if ($completable > 0 && $student_pct < 0.50) {
                    $risk_rows[] = $student_entry;
                }
            }

            $avg_completable = $student_count > 0 ? ($sum_completable / $student_count) : 0.0;
            $course_pct      = $sum_completable > 0 ? ($sum_completed / $sum_completable) : 0.0;
            $avg_student_pct = $pct_count_for_avg > 0 ? ($pct_sum_for_avg / $pct_count_for_avg) : 0.0;

            if ($avg_completable < 10) {
                $subject_status = 'Low Target (<10)';
            } elseif ($course_pct >= 0.75) {
                $subject_status = 'Good (>=75%)';
            } elseif ($course_pct >= 0.50) {
                $subject_status = 'Warning (50-74%)';
            } else {
                $subject_status = 'Low (<50%)';
            }

            $subject_rows[] = [
                'course_title'      => $course_title,
                'subject'           => $subject_name,
                'class'             => $class_name,
                'teacher'           => $teacher_str,
                'student_count'     => $student_count,
                'avg_completable'   => round($avg_completable, 2),
                'total_completable' => $sum_completable,
                'total_completed'   => $sum_completed,
                'pct'               => $course_pct,
                'status'            => $subject_status
            ];

            foreach ($teachers as $guru_id => $guru_name) {
                if (!isset($teacher_map[$guru_id])) {
                    $teacher_map[$guru_id] = [
                        'name'    => $guru_name,
                        'courses' => []
                    ];
                }
                $teacher_map[$guru_id]['courses'][] = [
                    'label'           => $subject_name . ' (' . $class_name . ')',
                    'avg_completable' => $avg_completable,
                    'avg_pct'         => $avg_student_pct
                ];
            }
        }

        // Sort Subject Summary by Class then Subject
        usort($subject_rows, function ($a, $b) {
            return strcmp($a['class'], $b['class']) ?: strcmp($a['subject'], $b['subject']);
        });

        // Sort Student Details by Class, Subject, Student Name
        usort($student_rows, function ($a, $b) {
            return strcmp($a['class'], $b['class'])
                ?: strcmp($a['subject'], $b['subject'])
                ?: strcmp($a['student'], $b['student']);
        });

        // Sort At-Risk Students by Completion % ascending, then Class, Student Name
        usort($risk_rows, function ($a, $b) {
            $cmp = $a['pct'] <=> $b['pct'];
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp($a['class'], $b['class']) ?: strcmp($a['student'], $b['student']);
        });

        // Build Teacher Summary rows sorted ascending by Avg Completion %
        $teacher_rows = [];
        foreach ($teacher_map as $info) {
            $course_cnt = count($info['courses']);
            if ($course_cnt === 0) {
                continue;
            }
            $avg_comp = array_sum(array_column($info['courses'], 'avg_completable')) / $course_cnt;
            $avg_pct  = array_sum(array_column($info['courses'], 'avg_pct')) / $course_cnt;

            $breakdown = array_map(function ($c) {
                return sprintf('%s: %.1f tgt | %.1f%%', $c['label'], $c['avg_completable'], $c['avg_pct']);
            }, $info['courses']);

            $teacher_rows[] = [
                'name'            => $info['name'],
                'course_count'    => $course_cnt,
                'avg_completable' => round($avg_comp, 2),
                'avg_pct'         => $avg_pct / 100, // decimal for Excel 0.00% format
                'low_target'      => $avg_comp < 10 ? 'Yes' : 'No',
                'low_completion'  => $avg_pct < 35 ? 'Yes' : 'No',
                'breakdown'       => implode("\n", $breakdown)
            ];
        }
        usort($teacher_rows, fn($a, $b) => $a['avg_pct'] <=> $b['avg_pct']);

        $filter_label = 'All Classes';
        $file_suffix  = 'all_classes';
        if ($course_id_filter !== '' && !empty($subject_rows)) {
            $filter_label = $subject_rows[0]['course_title'];
            $file_suffix  = preg_replace('/[^A-Za-z0-9_-]+/', '_', $subject_rows[0]['subject'] . '_' . $subject_rows[0]['class']);
        } elseif ($class_filter !== '' && strcasecmp($class_filter, 'all') !== 0) {
            $filter_label = 'Class ' . $class_filter;
            $file_suffix  = 'class_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $class_filter);
        }

        $this->load->library('excel');
        $objPHPExcel = new PHPExcel();
        $objPHPExcel->getProperties()
            ->setCreator('MHIS Academic Portal')
            ->setTitle('LMS Completion Report')
            ->setSubject('Agilix Buzz LMS Completion Report');

        $subtitle = "Academic Year: {$tasm}  |  Filter: {$filter_label}  |  Data Updated: {$cached_at}";

        // Sheet 1: Summary by Subject
        $sheet = $objPHPExcel->setActiveSheetIndex(0);
        $sheet->setTitle('Summary by Subject');
        $this->_init_buzz_sheet_header(
            $sheet,
            'LMS SUBJECT COMPLETION REPORT - SUMMARY BY SUBJECT',
            $subtitle,
            ['No', 'Subject', 'Class', 'Teacher', 'Students', 'Avg Target (Completable)', 'Total Completable', 'Total Completed', 'Completion %', 'Status'],
            [6, 26, 12, 28, 12, 22, 18, 18, 15, 20]
        );

        $row_idx = 5;
        $no      = 1;
        foreach ($subject_rows as $sr) {
            $sheet->setCellValue("A{$row_idx}", $no++)
                  ->setCellValue("B{$row_idx}", $sr['subject'])
                  ->setCellValue("C{$row_idx}", $sr['class'])
                  ->setCellValue("D{$row_idx}", $sr['teacher'])
                  ->setCellValue("E{$row_idx}", $sr['student_count'])
                  ->setCellValue("F{$row_idx}", $sr['avg_completable'])
                  ->setCellValue("G{$row_idx}", $sr['total_completable'])
                  ->setCellValue("H{$row_idx}", $sr['total_completed'])
                  ->setCellValue("I{$row_idx}", "=IF(G{$row_idx}>0,H{$row_idx}/G{$row_idx},0)")
                  ->setCellValue("J{$row_idx}", "=IF(F{$row_idx}<10,\"Low Target (<10)\",IF(I{$row_idx}>=0.75,\"Good (>=75%)\",IF(I{$row_idx}>=0.5,\"Warning (50-74%)\",\"Low (<50%)\")))");

            $sheet->getStyle("A{$row_idx}")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$row_idx}")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$row_idx}:H{$row_idx}")->getNumberFormat()->setFormatCode('#,##0.##');
            $sheet->getStyle("I{$row_idx}")->getNumberFormat()->setFormatCode('0.00%');
            $this->_apply_buzz_row_borders($sheet, "A{$row_idx}:J{$row_idx}");
            $this->_apply_buzz_status_style($sheet, "J{$row_idx}", $sr['status']);
            $row_idx++;
        }

        if ($row_idx > 5) {
            $last_data = $row_idx - 1;
            $sheet->setCellValue("B{$row_idx}", 'TOTAL / OVERALL')
                  ->setCellValue("E{$row_idx}", "=SUM(E5:E{$last_data})")
                  ->setCellValue("F{$row_idx}", "=AVERAGE(F5:F{$last_data})")
                  ->setCellValue("G{$row_idx}", "=SUM(G5:G{$last_data})")
                  ->setCellValue("H{$row_idx}", "=SUM(H5:H{$last_data})")
                  ->setCellValue("I{$row_idx}", "=IF(G{$row_idx}>0,H{$row_idx}/G{$row_idx},0)");
            $sheet->getStyle("A{$row_idx}:J{$row_idx}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
                'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'E2E8F0']]
            ]);
            $sheet->getStyle("E{$row_idx}:H{$row_idx}")->getNumberFormat()->setFormatCode('#,##0.##');
            $sheet->getStyle("I{$row_idx}")->getNumberFormat()->setFormatCode('0.00%');
            $this->_apply_buzz_row_borders($sheet, "A{$row_idx}:J{$row_idx}");
        } else {
            $this->_write_buzz_empty_row($sheet, 'A5:J5', 'No subject data matched the selected filter.');
        }

        // Sheet 2: Summary by Teacher (for all/class exports)
        $sheet_idx = 1;
        if ($course_id_filter === '') {
            $sheetTeacher = $objPHPExcel->createSheet($sheet_idx++);
            $sheetTeacher->setTitle('Summary by Teacher');
            $this->_init_buzz_sheet_header(
                $sheetTeacher,
                'LMS COMPLETION REPORT - SUMMARY BY TEACHER',
                "Academic Year: {$tasm}  |  Alert Thresholds: Target < 10 Completable, Completion < 35%  |  Data Updated: {$cached_at}",
                ['No', 'Teacher Name', 'Courses', 'Avg Completable', 'Avg Completion %', 'Low Target (<10)', 'Low Completion (<35%)', 'Courses Breakdown'],
                [6, 28, 11, 17, 18, 17, 22, 52]
            );

            $row_idx = 5;
            $no      = 1;
            foreach ($teacher_rows as $tr) {
                $sheetTeacher->setCellValue("A{$row_idx}", $no++)
                             ->setCellValue("B{$row_idx}", $tr['name'])
                             ->setCellValue("C{$row_idx}", $tr['course_count'])
                             ->setCellValue("D{$row_idx}", $tr['avg_completable'])
                             ->setCellValue("E{$row_idx}", $tr['avg_pct'])
                             ->setCellValue("F{$row_idx}", "=IF(D{$row_idx}<10,\"Yes\",\"No\")")
                             ->setCellValue("G{$row_idx}", "=IF(E{$row_idx}<0.35,\"Yes\",\"No\")")
                             ->setCellValue("H{$row_idx}", $tr['breakdown']);

                $sheetTeacher->getStyle("A{$row_idx}")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
                $sheetTeacher->getStyle("C{$row_idx}")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
                $sheetTeacher->getStyle("D{$row_idx}")->getNumberFormat()->setFormatCode('0.00');
                $sheetTeacher->getStyle("E{$row_idx}")->getNumberFormat()->setFormatCode('0.00%');
                $sheetTeacher->getStyle("H{$row_idx}")->getAlignment()->setWrapText(true);
                $sheetTeacher->getStyle("A{$row_idx}:H{$row_idx}")->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_TOP);
                $this->_apply_buzz_row_borders($sheetTeacher, "A{$row_idx}:H{$row_idx}");
                $this->_apply_buzz_status_style($sheetTeacher, "F{$row_idx}", $tr['low_target'] === 'Yes' ? 'Yes' : 'Good');
                $this->_apply_buzz_status_style($sheetTeacher, "G{$row_idx}", $tr['low_completion'] === 'Yes' ? 'Yes' : 'Good');
                $row_idx++;
            }

            if ($row_idx <= 5) {
                $this->_write_buzz_empty_row($sheetTeacher, 'A5:H5', 'No teacher data matched the selected filter.');
            }
        }

        // Sheet 3: Student Details (Flat Table)
        $sheetStudents = $objPHPExcel->createSheet($sheet_idx++);
        $sheetStudents->setTitle('Student Details');
        $this->_init_buzz_sheet_header(
            $sheetStudents,
            'LMS COMPLETION REPORT - STUDENT DETAILS',
            $subtitle,
            ['No', 'Class', 'Subject', 'Teacher', 'Student Name', 'Completable', 'Completed', 'Remaining', 'Completion %', 'Status'],
            [6, 12, 24, 26, 28, 14, 14, 14, 15, 14]
        );

        $row_idx = 5;
        $no      = 1;
        foreach ($student_rows as $st) {
            $sheetStudents->setCellValue("A{$row_idx}", $no++)
                          ->setCellValue("B{$row_idx}", $st['class'])
                          ->setCellValue("C{$row_idx}", $st['subject'])
                          ->setCellValue("D{$row_idx}", $st['teacher'])
                          ->setCellValue("E{$row_idx}", $st['student'])
                          ->setCellValue("F{$row_idx}", $st['completable'])
                          ->setCellValue("G{$row_idx}", $st['completed'])
                          ->setCellValue("H{$row_idx}", "=MAX(0,F{$row_idx}-G{$row_idx})")
                          ->setCellValue("I{$row_idx}", "=IF(F{$row_idx}>0,G{$row_idx}/F{$row_idx},0)")
                          ->setCellValue("J{$row_idx}", "=IF(F{$row_idx}=0,\"No Target\",IF(I{$row_idx}>=0.75,\"Good\",IF(I{$row_idx}>=0.5,\"Warning\",\"At Risk\")))");

            $sheetStudents->getStyle("A{$row_idx}:B{$row_idx}")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
            $sheetStudents->getStyle("F{$row_idx}:H{$row_idx}")->getNumberFormat()->setFormatCode('#,##0.##');
            $sheetStudents->getStyle("I{$row_idx}")->getNumberFormat()->setFormatCode('0.00%');
            $this->_apply_buzz_row_borders($sheetStudents, "A{$row_idx}:J{$row_idx}");
            $this->_apply_buzz_status_style($sheetStudents, "J{$row_idx}", $st['status']);
            $row_idx++;
        }

        if ($row_idx <= 5) {
            $this->_write_buzz_empty_row($sheetStudents, 'A5:J5', 'No student records matched the selected filter.');
        }

        // Sheet 4: Students at Risk (<50%)
        $sheetRisk = $objPHPExcel->createSheet($sheet_idx++);
        $sheetRisk->setTitle('Students at Risk');
        $this->_init_buzz_sheet_header(
            $sheetRisk,
            'LMS COMPLETION REPORT - STUDENTS AT RISK (<50% COMPLETION)',
            "Academic Year: {$tasm}  |  Filter: {$filter_label}  |  Students with Completable > 0 and Completion < 50%",
            ['No', 'Class', 'Subject', 'Teacher', 'Student Name', 'Completable', 'Completed', 'Remaining', 'Completion %'],
            [6, 12, 24, 26, 28, 14, 14, 14, 15]
        );

        $row_idx = 5;
        $no      = 1;
        foreach ($risk_rows as $rk) {
            $sheetRisk->setCellValue("A{$row_idx}", $no++)
                      ->setCellValue("B{$row_idx}", $rk['class'])
                      ->setCellValue("C{$row_idx}", $rk['subject'])
                      ->setCellValue("D{$row_idx}", $rk['teacher'])
                      ->setCellValue("E{$row_idx}", $rk['student'])
                      ->setCellValue("F{$row_idx}", $rk['completable'])
                      ->setCellValue("G{$row_idx}", $rk['completed'])
                      ->setCellValue("H{$row_idx}", "=MAX(0,F{$row_idx}-G{$row_idx})")
                      ->setCellValue("I{$row_idx}", "=IF(F{$row_idx}>0,G{$row_idx}/F{$row_idx},0)");

            $sheetRisk->getStyle("A{$row_idx}:B{$row_idx}")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
            $sheetRisk->getStyle("F{$row_idx}:H{$row_idx}")->getNumberFormat()->setFormatCode('#,##0.##');
            $sheetRisk->getStyle("I{$row_idx}")->getNumberFormat()->setFormatCode('0.00%');
            $this->_apply_buzz_row_borders($sheetRisk, "A{$row_idx}:I{$row_idx}");
            $this->_apply_buzz_status_style($sheetRisk, "I{$row_idx}", 'At Risk');
            $row_idx++;
        }

        if ($row_idx <= 5) {
            $this->_write_buzz_empty_row($sheetRisk, 'A5:I5', 'No students below 50% completion for the selected filter.');
        }

        $objPHPExcel->setActiveSheetIndex(0);

        $filename = 'LMS_Completion_Report_' . $tasm . '_' . $file_suffix . '_' . date('Ymd_His') . '.xlsx';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        // PHPExcel's Excel2007 writer defaults $_preCalculateFormulas to FALSE, which writes t="str" and <v>0</v> for all formulas.
        $objWriter->setPreCalculateFormulas(true);
        $objWriter->save('php://output');
        exit;
    }

    private function _init_buzz_sheet_header($sheet, $title, $subtitle, array $headers, array $widths) {
        $last_col = PHPExcel_Cell::stringFromColumnIndex(count($headers) - 1);

        $sheet->mergeCells("A1:{$last_col}1");
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '1E1B4B']],
            'alignment' => ['vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER]
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A2:{$last_col}2");
        $sheet->setCellValue('A2', $subtitle);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 9.5, 'color' => ['rgb' => '475569']]
        ]);
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getRowDimension(3)->setRowHeight(8);

        foreach ($headers as $idx => $label) {
            $col = PHPExcel_Cell::stringFromColumnIndex($idx);
            $sheet->setCellValue("{$col}4", $label);
            $sheet->getColumnDimension($col)->setWidth($widths[$idx] ?? 16);
        }

        $sheet->getStyle("A4:{$last_col}4")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => '4F46E5']],
            'alignment' => [
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical'   => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrapText'   => true
            ],
            'borders'   => [
                'allborders' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['rgb' => '3730A3']]
            ]
        ]);
        $sheet->getRowDimension(4)->setRowHeight(26);
        $sheet->freezePane('A5');
    }

    private function _apply_buzz_row_borders($sheet, $range) {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allborders' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]
            ]
        ]);
    }

    private function _apply_buzz_status_style($sheet, $cell, $status) {
        $s = strtolower($status);
        if (strpos($s, 'good') !== false) {
            $bg = 'D1FAE5';
            $fg = '065F46';
        } elseif (strpos($s, 'warning') !== false) {
            $bg = 'FEF3C7';
            $fg = '92400E';
        } elseif (strpos($s, 'no target') !== false) {
            $bg = 'F1F5F9';
            $fg = '475569';
        } else {
            $bg = 'FEE2E2';
            $fg = '991B1B';
        }

        $sheet->getStyle($cell)->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => $fg]],
            'fill'      => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => $bg]],
            'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER]
        ]);
    }

    private function _write_buzz_empty_row($sheet, $range, $message) {
        $start = explode(':', $range)[0];
        $sheet->mergeCells($range);
        $sheet->setCellValue($start, $message);
        $sheet->getStyle($range)->applyFromArray([
            'font'      => ['italic' => true, 'color' => ['rgb' => '64748B']],
            'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER]
        ]);
    }
    public function get_low_completable_teachers() {
        release_session_lock();
        header('Content-Type: application/json');

        if ($this->d['admlevel'] != "admin") {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            return;
        }

        // Read cached Buzz LMS data
        $cache_file = APPPATH . 'cache/student_completable_cache.json';
        if (!file_exists($cache_file)) {
            echo json_encode(['status' => 'error', 'message' => 'Cache not available. Please wait for data to load.']);
            return;
        }

        $cache_data = json_decode(file_get_contents($cache_file), true);
        if (!$cache_data || $cache_data['status'] !== 'success') {
            echo json_encode(['status' => 'error', 'message' => 'Invalid cache data']);
            return;
        }

        // Build a lookup: courseTitle => [avg_completable]
        $course_completable = [];
        foreach ($cache_data['data'] as $course) {
            $title = trim($course['courseTitle']);
            $students = $course['students'] ?? [];
            if (empty($students)) {
                $course_completable[$title] = 0;
                continue;
            }
            $total = 0;
            foreach ($students as $s) {
                $total += (float)($s['completable'] ?? 0);
            }
            $course_completable[$title] = $total / count($students);
        }

        // Get active tasm and year
        $get_tasm = $this->db->query("SELECT tahun FROM tahun WHERE aktif = 'Y'")->row_array();
        $tasm  = $get_tasm['tahun'] ?? '';
        $tahun = substr($tasm, 0, 4);

        // Get teacher -> subject -> class assignments
        $assignments = $this->db->query("
            SELECT b.nama nmguru, d.nama nmmapel, c.nama nmkelas, a.id_guru
            FROM t_guru_mapel a
            INNER JOIN m_guru b ON a.id_guru = b.id
            INNER JOIN m_kelas c ON a.id_kelas = c.id
            INNER JOIN m_mapel d ON a.id_mapel = d.id
            WHERE a.tasm = '$tasm'
            ORDER BY nmguru ASC
        ")->result_array();

        // Group by teacher, collect avg_completable per subject+class course
        $teachers = [];
        foreach ($assignments as $row) {
            $guru_id  = $row['id_guru'];
            $course_title = trim($row['nmmapel'] . ' - ' . $row['nmkelas'] . ' - ' . $tahun);

            if (!isset($teachers[$guru_id])) {
                $teachers[$guru_id] = [
                    'nama'    => $row['nmguru'],
                    'courses' => []
                ];
            }

            if (isset($course_completable[$course_title])) {
                $teachers[$guru_id]['courses'][] = [
                    'title'          => $course_title,
                    'avg_completable' => round($course_completable[$course_title], 2)
                ];
            }
        }

        // Filter teachers whose overall avg completable < 10
        $low_teachers = [];
        foreach ($teachers as $guru_id => $info) {
            if (empty($info['courses'])) continue;

            $sum = array_sum(array_column($info['courses'], 'avg_completable'));
            $avg = $sum / count($info['courses']);

            if ($avg < 10) {
                $low_teachers[] = [
                    'nama'           => $info['nama'],
                    'avg_completable' => round($avg, 2),
                    'courses'        => $info['courses']
                ];
            }
        }

        // Sort ascending by avg
        usort($low_teachers, fn($a, $b) => $a['avg_completable'] <=> $b['avg_completable']);

        echo json_encode(['status' => 'success', 'data' => $low_teachers]);
    }
    public function get_low_completion_pct_teachers() {
        release_session_lock();
        header('Content-Type: application/json');

        if ($this->d['admlevel'] != "admin") {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            return;
        }

        // Read cached Buzz LMS data
        $cache_file = APPPATH . 'cache/student_completable_cache.json';
        if (!file_exists($cache_file)) {
            echo json_encode(['status' => 'error', 'message' => 'Cache not available. Please wait for data to load.']);
            return;
        }

        $cache_data = json_decode(file_get_contents($cache_file), true);
        if (!$cache_data || $cache_data['status'] !== 'success') {
            echo json_encode(['status' => 'error', 'message' => 'Invalid cache data']);
            return;
        }

        // Build a lookup: courseTitle => avg completion % (completed/completable*100) across students
        $course_pct = [];
        foreach ($cache_data['data'] as $course) {
            $title    = trim($course['courseTitle']);
            $students = $course['students'] ?? [];
            if (empty($students)) {
                $course_pct[$title] = 0;
                continue;
            }
            $pct_sum = 0;
            $count   = 0;
            foreach ($students as $s) {
                $completable = (float)($s['completable'] ?? 0);
                $completed   = (float)($s['completed']   ?? 0);
                if ($completable > 0) {
                    $pct_sum += ($completed / $completable) * 100;
                    $count++;
                }
            }
            $course_pct[$title] = $count > 0 ? $pct_sum / $count : 0;
        }

        // Get active tasm and year
        $get_tasm = $this->db->query("SELECT tahun FROM tahun WHERE aktif = 'Y'")->row_array();
        $tasm  = $get_tasm['tahun'] ?? '';
        $tahun = substr($tasm, 0, 4);

        // Get teacher -> subject -> class assignments (same logic as set_mapel: t_guru_mapel join)
        $assignments = $this->db->query("
            SELECT b.nama nmguru, d.nama nmmapel, c.nama nmkelas, a.id_guru
            FROM t_guru_mapel a
            INNER JOIN m_guru b ON a.id_guru = b.id
            INNER JOIN m_kelas c ON a.id_kelas = c.id
            INNER JOIN m_mapel d ON a.id_mapel = d.id
            WHERE a.tasm = '$tasm'
            ORDER BY nmguru ASC
        ")->result_array();

        // Group by teacher; collect avg completion % for each course they teach
        $teachers = [];
        foreach ($assignments as $row) {
            $guru_id     = $row['id_guru'];
            // Title format must match Scratch.php valid_names: "Mapel - Kelas - Tahun"
            $course_title = trim($row['nmmapel'] . ' - ' . $row['nmkelas'] . ' - ' . $tahun);

            if (!isset($teachers[$guru_id])) {
                $teachers[$guru_id] = [
                    'nama'    => $row['nmguru'],
                    'courses' => []
                ];
            }

            if (isset($course_pct[$course_title])) {
                $teachers[$guru_id]['courses'][] = [
                    'title'   => $course_title,
                    'avg_pct' => round($course_pct[$course_title], 2)
                ];
            }
        }

        // Filter teachers whose average completion % across all subjects they teach < 10%
        $low_teachers = [];
        foreach ($teachers as $guru_id => $info) {
            if (empty($info['courses'])) continue;

            $sum = array_sum(array_column($info['courses'], 'avg_pct'));
            $avg = $sum / count($info['courses']);

            if ($avg < 35) {
                $low_teachers[] = [
                    'nama'    => $info['nama'],
                    'avg_pct' => round($avg, 2),
                    'courses' => $info['courses']
                ];
            }
        }

        // Sort ascending by completion %
        usort($low_teachers, fn($a, $b) => $a['avg_pct'] <=> $b['avg_pct']);

        echo json_encode(['status' => 'success', 'data' => $low_teachers]);
    }
    public function koobits_report() {
        if ($this->d['admlevel'] != "admin") {
            redirect('home');
        }
        $this->d['p'] = "v_koobits_report";
        $this->load->view("template_utama", $this->d);
    }

    public function get_koobits_dashboard_data() {
        header('Content-Type: application/json');
        
        if ($this->d['admlevel'] != "admin") {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            return;
        }

        $cache_file = APPPATH . 'cache/koobits_data.json';
        if (!file_exists($cache_file)) {
            echo json_encode(['status' => 'error', 'message' => 'KooBits data not available.']);
            return;
        }

        $cache_data = json_decode(file_get_contents($cache_file), true);
        if (!$cache_data || $cache_data['status'] !== 'success') {
            echo json_encode(['status' => 'error', 'message' => 'Invalid data format.']);
            return;
        }

        $students = $cache_data['data'];
        
        // Group by level and calculate score
        $levels = [];
        foreach ($students as $s) {
            $lvl = $s['Level'];
            if (!isset($levels[$lvl])) {
                $levels[$lvl] = [];
            }
            
            $mastered = (int)($s['CompetencyDetails']['Mastered'] ?? 0);
            $passed = (int)($s['CompetencyDetails']['Passed'] ?? 0);
            
            // Score = Mastered * 1000 + Passed
            $score = ($mastered * 1000) + $passed;
            
            $levels[$lvl][] = [
                'Fullname' => $s['Fullname'],
                'Grade' => $s['Grade'],
                'Mastered' => $mastered,
                'Passed' => $passed,
                'Score' => $score
            ];
        }

        $top_per_level = [];
        for ($i = 1; $i <= 6; $i++) {
            if (isset($levels[$i])) {
                // Sort by Score descending
                usort($levels[$i], function($a, $b) {
                    return $b['Score'] <=> $a['Score'];
                });
                
                // Get top 5
                $top_per_level[$i] = array_slice($levels[$i], 0, 5);
            } else {
                $top_per_level[$i] = [];
            }
        }

        // Also calculate overall summary for pie chart
        $summary = [
            'Mastered' => 0,
            'Passed' => 0,
            'NeedImprove' => 0,
            'Incomplete' => 0
        ];
        
        foreach ($students as $s) {
            $summary['Mastered'] += (int)($s['CompetencyDetails']['Mastered'] ?? 0);
            $summary['Passed'] += (int)($s['CompetencyDetails']['Passed'] ?? 0);
            $summary['NeedImprove'] += (int)($s['CompetencyDetails']['NeedImprove'] ?? 0);
            $summary['Incomplete'] += (int)($s['CompetencyDetails']['Incomplete'] ?? 0);
        }

        echo json_encode([
            'status' => 'success',
            'top_students' => $top_per_level,
            'summary' => $summary
        ]);
    }
    public function ubah_password() {
        $this->d['p'] = "v_ubah_password";
        $this->load->view("template_utama", $this->d);
    }
    public function simpan_ubah_password() {
        $id_user = $this->session->userdata('app_rapot_id');
        $cek_user = $this->db->query("SELECT id, username, password FROM m_admin WHERE id = $id_user")->row_array();
        $p = $this->input->post();
        $plama = sha1(sha1($p['p1']));
        $d = array();
        if (empty($cek_user)) {
            $d['status'] = "gagal";
            $d['data'] = "User tidak ditemukan";
        } else if ($p['username'] != $cek_user['username'])  {
            $d['status'] = "gagal";
            $d['data'] = "Username tidak ditemukan";
        } else if ($plama != $cek_user['password'])  {
            $d['status'] = "gagal";
            $d['data'] = "Password lama tidak cocok";
        } else if (strlen($p['p2']) < 6) {
            $d['status'] = "gagal";
            $d['data'] = "Password minimal 6 karakter";
        } else if ($p['p2'] != $p['p3']) {
            $d['status'] = "gagal";
            $d['data'] = "Password baru tidak sama";
        } else {
            $this->db->query("UPDATE m_admin SET password = '".sha1(sha1($p['p2']))."' WHERE id = '".$id_user."'");
            $d['status'] = "ok";
            $d['data'] = "Password berhasil diubah";
        }
        j($d);
        exit;
    }
    
    public function cetak() {
        $this->d['siswa'] = $this->db->query("SELECT * FROM m_siswa WHERE m_siswa.id IN (SELECT id_siswa FROM t_kelas_siswa)")->result_array();
        $this->d['tahun'] = $this->db->query("SELECT * FROM tahun")->result_array();
        
        $this->d['p'] = "v_cetak";
        $this->load->view("template_utama", $this->d);
    }
    
    public function cetak_rapot_ok() {
        $p = $this->input->post();
        $id_siswa = $p['id_siswa'];
        $tahun = $p['tahun'];
        
        redirect('cetak_raport/cetak/'.$id_siswa.'/'.$tahun);
    }
    
    
}