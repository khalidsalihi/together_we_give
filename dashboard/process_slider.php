<?php
session_start();
include '../config/Config.php';

// التحقق من الجلسة (تأكد من تسجيل الدخول)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login_dashbord.php');
    exit();
}

// معالجة الإجراءات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // إضافة أو تعديل عنصر
    if (isset($_POST['action'])) {
        
        // تنظيف المدخلات
        $text = trim($_POST['text']);
        $icon = trim($_POST['icon']);
        
        // التحقق من صحة المدخلات
        $errors = [];
        
        if (empty($text)) {
            $errors[] = "Le texte est requis";
        } elseif (strlen($text) > 500) {
            $errors[] = "Le texte ne doit pas dépasser 500 caractères";
        }
        
        if (empty($icon)) {
            $errors[] = "L'icône est requise";
        } elseif (strlen($icon) > 500) {
            $errors[] = "L'icône ne doit pas dépasser 500 caractères";
        }
        
        // إذا لم يكن هناك أخطاء
        if (empty($errors)) {
            
            if ($_POST['action'] === 'add') {
                // إضافة عنصر جديد
                $stmt = $conn->prepare("INSERT INTO slaider (text, icon) VALUES (?, ?)");
                $stmt->bind_param("ss", $text, $icon);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Élément ajouté avec succès!";
                } else {
                    $_SESSION['error_message'] = "Erreur lors de l'ajout: " . $conn->error;
                }
                $stmt->close();
                
            } elseif ($_POST['action'] === 'edit' && isset($_POST['slider_id'])) {
                // تعديل عنصر موجود
                $slider_id = (int)$_POST['slider_id'];
                
                $stmt = $conn->prepare("UPDATE slaider SET text = ?, icon = ? WHERE slaider_id = ?");
                $stmt->bind_param("ssi", $text, $icon, $slider_id);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Élément modifié avec succès!";
                } else {
                    $_SESSION['error_message'] = "Erreur lors de la modification: " . $conn->error;
                }
                $stmt->close();
            }
        } else {
            $_SESSION['error_message'] = implode("<br>", $errors);
        }
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    
    // حذف عنصر
    $slider_id = (int)$_GET['id'];
    
    $stmt = $conn->prepare("DELETE FROM slaider WHERE slaider_id = ?");
    $stmt->bind_param("i", $slider_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Élément supprimé avec succès!";
    } else {
        $_SESSION['error_message'] = "Erreur lors de la suppression: " . $conn->error;
    }
    $stmt->close();
}

// العودة إلى الصفحة السابقة
header('Location: ' . $_SERVER['HTTP_REFERER']);
exit();
?>