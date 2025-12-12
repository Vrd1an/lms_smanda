<?php
function isStudent() {
    return ($_SESSION['role'] ?? '') === 'student';
}

function isTeacher() {
    return ($_SESSION['role'] ?? '') === 'teacher';
}

function isAdmin() {
    return ($_SESSION['role'] ?? '') === 'admin';
}