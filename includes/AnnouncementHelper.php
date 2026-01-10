<?php
/**
 * AnnouncementHelper
 * Helper class untuk sistem pengumuman
 */

class AnnouncementHelper
{
    private static $pdo = null;

    public static function init($pdo)
    {
        self::$pdo = $pdo;
    }

    /**
     * Ambil pengumuman untuk user tertentu
     * @param int $user_id
     * @param string $role (admin, teacher, student)
     * @param array $filters (type, target_audience, limit, offset)
     * @return array
     */
    public static function getAnnouncementsForUser($user_id, $role = 'student', $filters = [])
    {
        $limit = $filters['limit'] ?? 20;
        $offset = $filters['offset'] ?? 0;
        $type = $filters['type'] ?? null;

        // Build query berdasarkan role dan target audience
        $where = ["(expires_at IS NULL OR expires_at > NOW())"];
        $params = [];

        // Filter berdasarkan role
        if ($role === 'student') {
            $where[] = "(target_audience IN ('All', 'Students') OR 
                        (target_audience = 'Specific_Class' AND target_class = 
                            (SELECT class_name FROM student_enrollments 
                             WHERE student_id = (SELECT id FROM students WHERE user_id = ?) 
                             ORDER BY created_at DESC LIMIT 1))
                        OR (target_audience = 'Specific_Course' AND target_course_id IN 
                            (SELECT course_id FROM enrollments WHERE student_id = ?)))";
            $params[] = $user_id;
            $params[] = $user_id;
        } elseif ($role === 'teacher') {
            $where[] = "(target_audience IN ('All', 'Teachers'))";
        } elseif ($role === 'admin') {
            $where[] = "(target_audience IN ('All', 'Admins'))";
        }

        if ($type) {
            $where[] = "type = ?";
            $params[] = $type;
        }

        $where_clause = implode(' AND ', $where);

        $stmt = self::$pdo->prepare("
            SELECT a.*, 
                   u.full_name as author_name,
                   CASE WHEN ar.id IS NOT NULL THEN 1 ELSE 0 END as is_read
            FROM announcements a
            JOIN users u ON a.created_by = u.id
            LEFT JOIN announcement_reads ar ON ar.announcement_id = a.id AND ar.user_id = ?
            WHERE $where_clause
            ORDER BY a.is_pinned DESC, a.is_urgent DESC, a.created_at DESC
            LIMIT ? OFFSET ?
        ");
        
        $params = array_merge([$user_id], $params, [$limit, $offset]);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tandai pengumuman sebagai sudah dibaca
     * @param int $announcement_id
     * @param int $user_id
     */
    public static function markAsRead($announcement_id, $user_id)
    {
        try {
            $stmt = self::$pdo->prepare("
                INSERT IGNORE INTO announcement_reads (announcement_id, user_id)
                VALUES (?, ?)
            ");
            $stmt->execute([$announcement_id, $user_id]);
        } catch (PDOException $e) {
            // Ignore duplicate entry error
        }
    }

    /**
     * Hitung jumlah pengumuman yang belum dibaca
     * @param int $user_id
     * @param string $role
     * @return int
     */
    public static function countUnread($user_id, $role = 'student')
    {
        $where = ["(expires_at IS NULL OR expires_at > NOW())"];
        $params = [];

        if ($role === 'student') {
            $where[] = "(target_audience IN ('All', 'Students') OR 
                        (target_audience = 'Specific_Class' AND target_class = 
                            (SELECT class_name FROM student_enrollments 
                             WHERE student_id = (SELECT id FROM students WHERE user_id = ?) 
                             ORDER BY created_at DESC LIMIT 1))
                        OR (target_audience = 'Specific_Course' AND target_course_id IN 
                            (SELECT course_id FROM enrollments WHERE student_id = ?)))";
            $params[] = $user_id;
            $params[] = $user_id;
        } elseif ($role === 'teacher') {
            $where[] = "(target_audience IN ('All', 'Teachers'))";
        } elseif ($role === 'admin') {
            $where[] = "(target_audience IN ('All', 'Admins'))";
        }

        $where_clause = implode(' AND ', $where);

        $stmt = self::$pdo->prepare("
            SELECT COUNT(*) as total
            FROM announcements a
            LEFT JOIN announcement_reads ar ON ar.announcement_id = a.id AND ar.user_id = ?
            WHERE $where_clause AND ar.id IS NULL
        ");
        $params = array_merge([$user_id], $params);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['total'];
    }

    /**
     * Buat pengumuman baru
     * @param array $data
     * @return int Announcement ID
     */
    public static function createAnnouncement($data)
    {
        $stmt = self::$pdo->prepare("
            INSERT INTO announcements
            (title, content, type, target_audience, target_class, target_course_id, 
             is_pinned, is_urgent, expires_at, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['title'],
            $data['content'],
            $data['type'] ?? 'General',
            $data['target_audience'] ?? 'All',
            $data['target_class'] ?? null,
            $data['target_course_id'] ?? null,
            $data['is_pinned'] ?? 0,
            $data['is_urgent'] ?? 0,
            $data['expires_at'] ?? null,
            $data['created_by']
        ]);
        return self::$pdo->lastInsertId();
    }

    /**
     * Update pengumuman
     * @param int $announcement_id
     * @param array $data
     */
    public static function updateAnnouncement($announcement_id, $data)
    {
        $fields = [];
        $params = [];

        $allowed_fields = ['title', 'content', 'type', 'target_audience', 'target_class', 
                          'target_course_id', 'is_pinned', 'is_urgent', 'expires_at'];
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $params[] = $announcement_id;
        $sql = "UPDATE announcements SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = self::$pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Hapus pengumuman
     * @param int $announcement_id
     */
    public static function deleteAnnouncement($announcement_id)
    {
        $stmt = self::$pdo->prepare("DELETE FROM announcements WHERE id = ?");
        return $stmt->execute([$announcement_id]);
    }
}
