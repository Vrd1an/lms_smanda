<?php
/**
 * ReportCardHelper
 * Helper class untuk sistem raport semester
 */

class ReportCardHelper
{
    private static $pdo = null;

    public static function init($pdo)
    {
        self::$pdo = $pdo;
    }

    /**
     * Menghitung predikat nilai berdasarkan skor (0-100)
     * @param float $score
     * @return string Grade letter (A, A-, B+, B, B-, C+, C, C-, D, E)
     */
    public static function calculateGrade($score)
    {
        if ($score >= 90) return 'A';
        if ($score >= 85) return 'A-';
        if ($score >= 80) return 'B+';
        if ($score >= 75) return 'B';
        if ($score >= 70) return 'B-';
        if ($score >= 65) return 'C+';
        if ($score >= 60) return 'C';
        if ($score >= 55) return 'C-';
        if ($score >= 50) return 'D';
        return 'E';
    }

    /**
     * Menghitung nilai rata-rata per mata pelajaran untuk semester tertentu
     * @param int $student_id
     * @param int $course_id
     * @param int $academic_year_id
     * @param string $semester
     * @return array ['average' => float, 'total_assignments' => int, 'completed' => int, 'assignments' => array]
     */
    public static function calculateCourseAverage($student_id, $course_id, $academic_year_id, $semester)
    {
        // Ambil data semester dari academic_years
        $stmt = self::$pdo->prepare("SELECT * FROM academic_years WHERE id = ?");
        $stmt->execute([$academic_year_id]);
        $academic_year = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$academic_year) {
            return ['average' => 0, 'total_assignments' => 0, 'completed' => 0, 'assignments' => []];
        }

        // Tentukan rentang tanggal semester
        // Asumsi: Semester Ganjil (Juli-Desember), Semester Genap (Januari-Juni)
        $year_parts = explode('/', $academic_year['year']);
        $start_year = (int)$year_parts[0];
        
        if ($semester === 'Ganjil') {
            $start_date = "$start_year-07-01 00:00:00";
            $end_date = "$start_year-12-31 23:59:59";
        } else {
            $end_year = (int)$year_parts[1];
            $start_date = "$end_year-01-01 00:00:00";
            $end_date = "$end_year-06-30 23:59:59";
        }

        // Ambil semua tugas untuk course ini dalam semester tertentu
        $stmt = self::$pdo->prepare("
            SELECT a.id, a.title, a.due_date, a.max_score,
                   s.score, s.submitted_at
            FROM assignments a
            LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
            WHERE a.course_id = ?
            AND a.due_date >= ? AND a.due_date <= ?
            ORDER BY a.due_date ASC
        ");
        $stmt->execute([$student_id, $course_id, $start_date, $end_date]);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total_score = 0;
        $total_weight = 0;
        $completed = 0;
        $assignments_data = [];

        foreach ($assignments as $assignment) {
            $assignments_data[] = [
                'assignment_id' => $assignment['id'],
                'title' => $assignment['title'],
                'score' => $assignment['score'],
                'max_score' => $assignment['max_score'],
                'submitted_at' => $assignment['submitted_at']
            ];

            if ($assignment['score'] !== null) {
                $total_score += $assignment['score'];
                $total_weight += $assignment['max_score'];
                $completed++;
            }
        }

        $average = ($total_weight > 0) ? ($total_score / $total_weight) * 100 : 0;

        return [
            'average' => round($average, 2),
            'total_assignments' => count($assignments),
            'completed' => $completed,
            'assignments' => $assignments_data
        ];
    }

    /**
     * Generate raport untuk seorang siswa pada semester tertentu
     * @param int $student_id
     * @param int $academic_year_id
     * @param string $semester
     * @param int $created_by
     * @return int Report card ID
     */
    public static function generateReportCard($student_id, $academic_year_id, $semester, $created_by)
    {
        try {
            self::$pdo->beginTransaction();

            // Ambil data siswa
            $stmt = self::$pdo->prepare("
                SELECT s.id, s.nis, u.full_name, s.class
                FROM students s
                JOIN users u ON s.user_id = u.id
                WHERE u.id = ?
            ");
            $stmt->execute([$student_id]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$student) {
                throw new Exception("Siswa tidak ditemukan");
            }

            // Ambil kelas dari student_enrollments jika ada
            $stmt = self::$pdo->prepare("
                SELECT class_name FROM student_enrollments
                WHERE student_id = ? AND academic_year_id = ?
                LIMIT 1
            ");
            $stmt->execute([$student['id'], $academic_year_id]);
            $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
            $class_name = $enrollment['class_name'] ?? $student['class'] ?? 'Tidak Diketahui';

            // Cek apakah raport sudah ada
            $stmt = self::$pdo->prepare("
                SELECT id FROM report_cards
                WHERE student_id = ? AND academic_year_id = ? AND semester = ?
            ");
            $stmt->execute([$student_id, $academic_year_id, $semester]);
            $existing = $stmt->fetch();

            if ($existing) {
                // Update existing
                $report_card_id = $existing['id'];
                $stmt = self::$pdo->prepare("
                    DELETE FROM report_card_assignments 
                    WHERE report_card_subject_id IN (
                        SELECT id FROM report_card_subjects WHERE report_card_id = ?
                    )
                ");
                $stmt->execute([$report_card_id]);

                $stmt = self::$pdo->prepare("
                    DELETE FROM report_card_subjects WHERE report_card_id = ?
                ");
                $stmt->execute([$report_card_id]);
            } else {
                // Create new
                $stmt = self::$pdo->prepare("
                    INSERT INTO report_cards 
                    (student_id, academic_year_id, semester, class_name, created_by, status)
                    VALUES (?, ?, ?, ?, ?, 'Draft')
                ");
                $stmt->execute([$student_id, $academic_year_id, $semester, $class_name, $created_by]);
                $report_card_id = self::$pdo->lastInsertId();
            }

            // Ambil semua course yang diambil siswa
            $stmt = self::$pdo->prepare("
                SELECT c.id, c.course_name, u.full_name as teacher_name
                FROM enrollments e
                JOIN courses c ON e.course_id = c.id
                JOIN teachers t ON c.teacher_id = t.id
                JOIN users u ON t.user_id = u.id
                WHERE e.student_id = ?
            ");
            $stmt->execute([$student_id]);
            $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $total_score = 0;
            $total_courses = 0;

            // Hitung nilai per mata pelajaran
            foreach ($courses as $course) {
                $course_data = self::calculateCourseAverage(
                    $student_id, 
                    $course['id'], 
                    $academic_year_id, 
                    $semester
                );

                if ($course_data['total_assignments'] > 0) {
                    // Insert report_card_subjects
                    $stmt = self::$pdo->prepare("
                        INSERT INTO report_card_subjects
                        (report_card_id, course_id, course_name, teacher_name, 
                         average_score, grade_letter, total_assignments, completed_assignments)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $grade = self::calculateGrade($course_data['average']);
                    $stmt->execute([
                        $report_card_id,
                        $course['id'],
                        $course['course_name'],
                        $course['teacher_name'],
                        $course_data['average'],
                        $grade,
                        $course_data['total_assignments'],
                        $course_data['completed']
                    ]);
                    $subject_id = self::$pdo->lastInsertId();

                    // Insert detail assignments
                    foreach ($course_data['assignments'] as $assignment) {
                        if ($assignment['score'] !== null) {
                            $stmt = self::$pdo->prepare("
                                INSERT INTO report_card_assignments
                                (report_card_subject_id, assignment_id, assignment_title, 
                                 score, max_score, submitted_at)
                                VALUES (?, ?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([
                                $subject_id,
                                $assignment['assignment_id'],
                                $assignment['title'],
                                $assignment['score'],
                                $assignment['max_score'],
                                $assignment['submitted_at']
                            ]);
                        }
                    }

                    $total_score += $course_data['average'];
                    $total_courses++;
                }
            }

            // Hitung rata-rata keseluruhan
            $average_score = $total_courses > 0 ? $total_score / $total_courses : 0;

            // Update report card
            $stmt = self::$pdo->prepare("
                UPDATE report_cards
                SET total_courses = ?, average_score = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$total_courses, $average_score, $report_card_id]);

            self::$pdo->commit();
            return $report_card_id;

        } catch (Exception $e) {
            self::$pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Hitung ranking siswa dalam kelas
     * @param string $class_name
     * @param int $academic_year_id
     * @param string $semester
     * @return array ['student_id' => rank]
     */
    public static function calculateRanking($class_name, $academic_year_id, $semester)
    {
        $stmt = self::$pdo->prepare("
            SELECT student_id, average_score
            FROM report_cards
            WHERE class_name = ? AND academic_year_id = ? AND semester = ?
            AND status IN ('Published', 'Finalized')
            ORDER BY average_score DESC
        ");
        $stmt->execute([$class_name, $academic_year_id, $semester]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $ranking = [];
        $rank = 1;
        $previous_score = null;

        foreach ($students as $index => $student) {
            if ($previous_score !== null && $student['average_score'] < $previous_score) {
                $rank = $index + 1;
            }
            $ranking[$student['student_id']] = [
                'rank' => $rank,
                'total' => count($students)
            ];
            $previous_score = $student['average_score'];
        }

        return $ranking;
    }

    /**
     * Update ranking untuk semua siswa dalam kelas
     * @param string $class_name
     * @param int $academic_year_id
     * @param string $semester
     */
    public static function updateRanking($class_name, $academic_year_id, $semester)
    {
        $rankings = self::calculateRanking($class_name, $academic_year_id, $semester);

        foreach ($rankings as $student_id => $data) {
            $stmt = self::$pdo->prepare("
                UPDATE report_cards
                SET rank_in_class = ?, total_students_in_class = ?
                WHERE student_id = ? AND academic_year_id = ? AND semester = ?
            ");
            $stmt->execute([
                $data['rank'],
                $data['total'],
                $student_id,
                $academic_year_id,
                $semester
            ]);
        }
    }
}
