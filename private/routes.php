<?php
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ExamController;
use App\Controllers\QuestionController;

$router->get('/', [DashboardController::class, 'index']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/exams/{id}/start', [ExamController::class, 'start']);
$router->get('/attempts/{id}', [ExamController::class, 'show']);
$router->post('/attempts/{id}/save', [ExamController::class, 'save']);
$router->post('/attempts/{id}/finish', [ExamController::class, 'finish']);
$router->get('/attempts/{id}/result', [ExamController::class, 'result']);
$router->get('/wrong-book', [ExamController::class, 'wrongBook']);
$router->get('/questions/{id}/solution', [QuestionController::class, 'solution']);

$router->get('/admin/results', [AdminController::class, 'results']);
