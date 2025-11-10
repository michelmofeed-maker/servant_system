<?php
// تضمين ملف الاتصال الموجود في الجذر
// (يجب أن يكون ملف db_connection.php موجودًا في نفس المجلد ويحتوي على $conn ككائن mysqli)
require_once 'db_connection.php'; 

class Attendance {
    private $conn; 
    private $table = 'lesson_attendance_records'; 

    public function __construct($mysqli_connection) {
        $this->conn = $mysqli_connection;
        
        // التحقق من حالة الاتصال (اختياري)
        if ($this->conn->connect_error) {
            die("Connection failed: " . $this->conn->connect_error);
        }
    }

    /**
     * تسجيل حالة حضور/غياب طالب
     */
    public function recordAttendance($student_name, $lesson_name, $status) {
        // استخدام العبارات المُجهّزة (Prepared Statements) في MySQLi للأمان
        $sql = "INSERT INTO {$this->table} 
                (student_name, lesson_name, attendance_date, status) 
                VALUES (?, ?, CURDATE(), ?)";
        
        try {
            // تهيئة العبارة
            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->conn->error);
            }
            
            // ربط المعاملات
            // sss تعني ثلاثة متغيرات من نوع String
            $stmt->bind_param("sss", $student_name, $lesson_name, $status); 
            
            // تنفيذ العبارة
            $success = $stmt->execute();
            
            $stmt->close();
            return $success;
        } catch (Exception $e) {
            // سجل الخطأ بدلاً من طباعته مباشرة
            error_log("Attendance Record Error: " . $e->getMessage()); 
            return false;
        }
    }

    /**
     * جلب سجلات الحضور
     * @return array
     */
    public function getAttendanceRecords($date = null) {
        $records = [];
        $result = false; 

        if ($date) {
            $sql = "SELECT * FROM {$this->table} WHERE attendance_date = ? ORDER BY id DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $date);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
        } else {
            $sql = "SELECT * FROM {$this->table} ORDER BY attendance_date DESC, id DESC";
            $result = $this->conn->query($sql);
        }
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $records[] = $row;
            }
            $result->free();
        }
        
        return $records;
    }

    /**
     * جلب إجمالي عدد سجلات الحضور للدروس (الإجمالي العام)
     * @return int
     */
    public function getTotalLessonsAttendance() {
        // الاستعلام عن عدد الصفوف الكلي
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        
        $result = $this->conn->query($sql);
        
        // استخدام fetch_row لجلب صف واحد يحتوي على عمود واحد
        if ($result && $row = $result->fetch_row()) {
            $result->free();
            return (int)$row[0]; // القيمة المطلوبة موجودة في أول عمود
        }
        return 0;
    }
}