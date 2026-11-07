
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Demo;

final class HomeController extends AbstractController
{
    public function index(): void
    {
        $notes = Demo::query()
            ->orderByDesc('id')
            ->get(['id', 'note'])
            ->toArray();

        $this->json([
            'application' => 'Local Zoo',
            'session_visits' => $_SESSION['visits'] ?? 0,
            'notes' => $notes,
        ]);
    }

    public function store(): void
    {
        $note = trim((string) ($_POST['note'] ?? ''));

        if ($note === '' || mb_strlen($note) > 500) {
            $this->json(['error' => 'Некорректная заметка'], 422);
            return;
        }

        Demo::create(['note' => $note]);

        $this->redirect('/');
    }
}
