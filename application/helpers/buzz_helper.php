<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

if (!function_exists('get_buzz_token')) {
    function get_buzz_token()
    {
        $cacheFile = APPPATH . "cache/buzz_token.json";

        // cek apakah token masih valid
        if (file_exists($cacheFile)) {
            $data = json_decode(file_get_contents($cacheFile), true);
            if ($data && isset($data['token']) && isset($data['expires']) && $data['expires'] > time()) {
                return $data['token'];
            }
        }

        // request baru kalau expired
        $loginData = [
            "request" => [
                "cmd" => "login2",
                "username" => "mhisplus/A001",
                "password" => "JavaJava1414"
            ]
        ];

        $ch = curl_init("http://103.247.217.153:8000");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($loginData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        $loginResponse = curl_exec($ch);
        curl_close($ch);

        $xml = simplexml_load_string($loginResponse);
        $tokenNodes = $xml->xpath('//user');
        if (!$tokenNodes || !isset($tokenNodes[0]['token'])) {
            return null;
        }

        $token = (string) $tokenNodes[0]['token'];

        // simpan 3 menit
        $data = [
            'token'   => $token,
            'expires' => time() + 600
        ];
        file_put_contents($cacheFile, json_encode($data));

        return $token;
    }
}

if (!function_exists('get_buzz_student_completable_data')) {
    /**
     * Load Buzz LMS student completable data from 24h cache or fetch fresh from Buzz API.
     *
     * @param CI_Controller $ci
     * @param bool          $force_refresh
     * @return array{status:string, data?:array, message?:string, cached_at?:int}
     */
    function get_buzz_student_completable_data($ci, $force_refresh = false)
    {
        $cache_dir  = APPPATH . 'cache';
        $cache_file = $cache_dir . '/student_completable_cache.json';

        if (!$force_refresh && file_exists($cache_file) && (time() - filemtime($cache_file) < 86400)) {
            $cached = json_decode(file_get_contents($cache_file), true);
            if (is_array($cached) && ($cached['status'] ?? '') === 'success') {
                $cached['cached_at'] = filemtime($cache_file);
                return $cached;
            }
        }

        $get_tasm = $ci->db->query("SELECT tahun FROM tahun WHERE aktif = 'Y'")->row_array();
        if (empty($get_tasm['tahun'])) {
            return ['status' => 'error', 'message' => 'No active academic year found'];
        }
        $tasm  = $get_tasm['tahun'];
        $tahun = substr($tasm, 0, 4);

        $valid_names = [];
        $mappings = $ci->db->query("SELECT b.nama nmmapel, c.nama nmkelas
                                    FROM t_guru_mapel a
                                    INNER JOIN m_mapel b ON a.id_mapel = b.id
                                    INNER JOIN m_kelas c ON a.id_kelas = c.id
                                    WHERE a.tasm = '$tasm'")->result_array();

        if (empty($mappings)) {
            return ['status' => 'error', 'message' => 'No active mapping found for current year'];
        }

        foreach ($mappings as $map) {
            $valid_names[] = trim($map['nmmapel'] . " - " . $map['nmkelas'] . " - " . $tahun);
        }

        $token = get_buzz_token();
        if (!$token) {
            return ['status' => 'error', 'message' => 'Failed to get Buzz token'];
        }

        $dateNow    = gmdate('Y-m-d\TH:i:s.000\Z');
        $coursesUrl = "http://103.247.217.153:8000/listcourses?_token={$token}&limit=500&query=%2Fstartdate%3C%27{$dateNow}%27and%2Fenddate%3E%27{$dateNow}%27&select=enrollmentmetrics&domainid=175758880";

        $ch = curl_init($coursesUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $coursesResponse = curl_exec($ch);
        curl_close($ch);

        $xmlCourses = @simplexml_load_string($coursesResponse);
        if (!$xmlCourses || !isset($xmlCourses->courses->course)) {
            return ['status' => 'error', 'message' => 'Failed to parse course list'];
        }

        $siswa_query = $ci->db->query("SELECT nama FROM m_siswa WHERE stat_data = 'A'")->result_array();
        $active_students = [];
        foreach ($siswa_query as $s) {
            $active_students[] = strtolower(trim($s['nama']));
        }

        $result = [];
        foreach ($xmlCourses->courses->course as $course) {
            $courseId    = isset($course['id']) ? (string)$course['id'] : '';
            $courseTitle = isset($course['title']) ? (string)$course['title'] : '';

            if (!$courseId || !in_array(trim($courseTitle), $valid_names)) {
                continue;
            }

            $gradebookUrl = "http://103.247.217.153:8000/getentitygradebook2?_token={$token}&itemid=**&daysactivepastend=14&entityid={$courseId}";
            $ch = curl_init($gradebookUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            $gradebookResponse = curl_exec($ch);
            curl_close($ch);

            $xmlGradebook = @simplexml_load_string($gradebookResponse);
            $enrollments  = ($xmlGradebook && isset($xmlGradebook->enrollments->enrollment))
                ? $xmlGradebook->enrollments->enrollment
                : [];

            $studentsInfo = [];
            foreach ($enrollments as $enrollment) {
                $firstname = isset($enrollment->user['firstname']) ? (string)$enrollment->user['firstname'] : '';
                $lastname  = isset($enrollment->user['lastname']) ? (string)$enrollment->user['lastname'] : '';
                $buzz_fullname = strtolower(trim($firstname . ' ' . $lastname));

                $is_valid_student = false;
                foreach ($active_students as $as) {
                    if ($as === $buzz_fullname ||
                        ($buzz_fullname !== '' && strpos($as, $buzz_fullname) !== false) ||
                        ($as !== '' && strpos($buzz_fullname, $as) !== false)) {
                        $is_valid_student = true;
                        break;
                    }
                }

                if (!$is_valid_student) {
                    continue;
                }

                $completable = isset($enrollment->grades['completable']) ? (float)$enrollment->grades['completable'] : 0;
                if ($completable > 50) {
                    $completable = 50;
                }

                $completed = isset($enrollment->grades['completed']) ? (float)$enrollment->grades['completed'] : 0;
                if ($completed > 50) {
                    $completed = 50;
                }

                $complete = isset($enrollment->grades['complete']) ? (float)$enrollment->grades['complete'] : 0;

                $studentsInfo[] = [
                    'firstname'   => trim($firstname),
                    'lastname'    => trim($lastname),
                    'completable' => $completable,
                    'completed'   => $completed,
                    'complete'    => $complete
                ];
            }

            $result[] = [
                'courseId'    => $courseId,
                'courseTitle' => $courseTitle,
                'students'    => $studentsInfo
            ];
        }

        $payload = [
            'status' => 'success',
            'data'   => $result
        ];

        if (!is_dir($cache_dir)) {
            @mkdir($cache_dir, 0755, true);
        }
        @file_put_contents($cache_file, json_encode($payload));

        $payload['cached_at'] = time();
        return $payload;
    }
}
