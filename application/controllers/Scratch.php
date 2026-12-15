<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Scratch extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->helper('buzz');
    }

    public function get_student_completable() {
        release_session_lock();
        header('Content-Type: application/json');

        $payload = get_buzz_student_completable_data($this);
        unset($payload['cached_at']);
        echo json_encode($payload);
    }
    public function get_koobits_data() {
        set_time_limit(0); // Allow long-running sync
        header('Content-Type: application/json');

        $cache_file = APPPATH . 'cache/koobits_data.json';
        if (file_exists($cache_file) && (time() - filemtime($cache_file) < 86400)) {
            echo file_get_contents($cache_file);
            return;
        }

        $token_url = 'https://mutiaraharapan.sch.id/sistem-koobits/koobits_token_primary_bintaro.json';

        // Fetch the content from the URL
        $json_content = @file_get_contents($token_url);
        
        if ($json_content === FALSE) {
            echo json_encode(['status' => 'error', 'message' => 'Unable to access remote token file']);
            return;
        }
        
        $token_data = json_decode($json_content, true);
        
        // Verify the JSON was decoded correctly and the key exists
        $bearer_token = isset($token_data['bearerToken']) ? $token_data['bearerToken'] : null;
        if (!$bearer_token) {
            echo json_encode(['status' => 'error', 'message' => 'Bearer token not found in cache']);
            return;
        }

        $siswa_query = $this->db->query("SELECT nama FROM m_siswa WHERE stat_data = 'A'")->result_array();
        $active_students = [];
        foreach ($siswa_query as $s) {
            $active_students[] = strtolower(trim($s['nama']));
        }

        $all_results = [];

        for ($level = 1; $level <= 6; $level++) {
            $classes_url = "https://prod.api.koobits.com/teacherapi/Lookup/Classes/{$level}";
            
            $ch = curl_init($classes_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Authorization: Bearer {$bearer_token}",
                "Content-Type: application/json"
            ]);
            $classes_response = curl_exec($ch);
            curl_close($ch);

            $classes_data = json_decode($classes_response, true);

            if (isset($classes_data['IsSuccessful']) && $classes_data['IsSuccessful'] && isset($classes_data['Result'])) {
                foreach ($classes_data['Result'] as $class) {
                    $class_id = $class['ID'];
                    $class_name = $class['Name'];
                    
                    $report_url = "https://prod.api.koobits.com/teacherapi/Report/GetAllUserProficiencyReport/Student/{$class_id}/{$level}/102";
                    
                    $ch = curl_init($report_url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        "Authorization: Bearer {$bearer_token}",
                        "Content-Type: application/json"
                    ]);
                    $report_response = curl_exec($ch);
                    curl_close($ch);

                    $report_data = json_decode($report_response, true);

                    if (isset($report_data['IsSuccessful']) && $report_data['IsSuccessful'] && isset($report_data['Result'])) {
                        foreach ($report_data['Result'] as $student) {
                            $kb_fullname = strtolower(trim($student['Fullname']));
                            
                            $is_valid_student = false;
                            foreach ($active_students as $as) {
                                if ($as === $kb_fullname || 
                                    ($kb_fullname !== '' && strpos($as, $kb_fullname) !== false) ||
                                    ($as !== '' && strpos($kb_fullname, $as) !== false)) {
                                    $is_valid_student = true;
                                    break;
                                }
                            }

                            if (!$is_valid_student) {
                                continue;
                            }

                            $all_results[] = [
                                'Fullname' => $student['Fullname'],
                                'Grade' => $class_name,
                                'Level' => $level,
                                'CompetencyDetails' => $student['CompetencyDetails']
                            ];
                        }
                    }
                }
            }
        }

        $json_output = json_encode([
            'status' => 'success',
            'data'   => $all_results
        ]);
        
        @file_put_contents($cache_file, $json_output);
        
        echo $json_output;
    }
}
