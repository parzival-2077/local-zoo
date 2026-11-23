<?php

declare(strict_types=1);

namespace App\Controller;

use App\Auth\AuthService;
use App\Model\Demo;

final class HomeController extends AbstractController
{
    public function index(): void
    {
        $user = (new AuthService())->currentUser();
        $notes = Demo::query()->orderByDesc('id')->get(['id', 'note'])->toArray();
        $this->json([
            'application' => 'Local Zoo',
            'session_visits' => $_SESSION['visits'] ?? 0,
            'user' => $user === null ? null : [
                'id' => (int) $user->user_id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'auth_pages' => ['/register', '/login', '/account'],
            'notes' => $notes,
        ]);
    }

    public function store(): void
    {
        // Старый маршрут POST /notes оставлен для совместимости.
        $note = trim((string) ($_POST['note'] ?? ''));
        if ($note === '' || mb_strlen($note) > 500) {
            $this->json(['error' => 'Некорректная заметка'], 422);
            return;
        }
        Demo::create(['note' => $note]);
        $this->redirect('/');
    }
}
