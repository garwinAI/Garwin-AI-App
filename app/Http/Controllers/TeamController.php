<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\TeamService;
use App\Support\Csrf;

final class TeamController
{
    public function index(): void
    {
        $user = $this->requireWorkspaceUser();
        render('team/index', [
            'title' => 'Team',
            'user' => $user,
            'teamSummary' => (new TeamService(app_db()))->summaryForUser((int) $user['id']),
            'flashMessage' => take_flash_message(),
        ]);
    }

    public function create(): void
    {
        $user = $this->requireWorkspaceUser();
        if (!$this->validateCsrf()) {
            return;
        }

        try {
            (new TeamService(app_db()))->createTeam((int) $user['id']);
            set_flash_message('success', 'Your team is ready. You can now invite members.');
        } catch (\InvalidArgumentException $exception) {
            set_flash_message('error', $exception->getMessage());
        }
        redirect('/team');
    }

    public function invite(): void
    {
        $user = $this->requireWorkspaceUser();
        if (!$this->validateCsrf()) {
            return;
        }

        try {
            (new TeamService(app_db()))->invite(
                (int) $user['id'],
                is_string($_POST['email'] ?? null) ? $_POST['email'] : ''
            );
            set_flash_message('success', 'Invitation created. The invitee can accept it from Team after signing in with that email.');
        } catch (\InvalidArgumentException $exception) {
            set_flash_message('error', $exception->getMessage());
        }
        redirect('/team');
    }

    public function accept(): void
    {
        $user = $this->requireWorkspaceUser();
        if (!$this->validateCsrf()) {
            return;
        }
        $invitationId = filter_var($_POST['invitation_id'] ?? null, FILTER_VALIDATE_INT);
        if ($invitationId === false || $invitationId === null || $invitationId < 1) {
            set_flash_message('error', 'That invitation could not be found.');
            redirect('/team');
        }

        try {
            (new TeamService(app_db()))->acceptInvitation((int) $user['id'], (int) $invitationId);
            set_flash_message('success', 'You joined the team.');
        } catch (\InvalidArgumentException $exception) {
            set_flash_message('error', $exception->getMessage());
        }
        redirect('/team');
    }

    public function cancelInvitation(): void
    {
        $user = $this->requireWorkspaceUser();
        if (!$this->validateCsrf()) {
            return;
        }
        $invitationId = filter_var($_POST['invitation_id'] ?? null, FILTER_VALIDATE_INT);
        $cancelled = $invitationId !== false && $invitationId !== null && $invitationId > 0
            && (new TeamService(app_db()))->cancelInvitation((int) $user['id'], (int) $invitationId);
        set_flash_message($cancelled ? 'success' : 'error', $cancelled ? 'Invitation cancelled.' : 'That invitation could not be cancelled.');
        redirect('/team');
    }

    public function declineInvitation(): void
    {
        $user = $this->requireWorkspaceUser();
        if (!$this->validateCsrf()) {
            return;
        }
        $invitationId = filter_var($_POST['invitation_id'] ?? null, FILTER_VALIDATE_INT);
        $declined = $invitationId !== false && $invitationId !== null && $invitationId > 0
            && (new TeamService(app_db()))->declineInvitation((int) $user['id'], (int) $invitationId);
        set_flash_message($declined ? 'success' : 'error', $declined ? 'Invitation declined.' : 'That invitation could not be declined.');
        redirect('/team');
    }

    private function validateCsrf(): bool
    {
        $token = $_POST['_token'] ?? null;
        if (Csrf::isValid(is_string($token) ? $token : null)) {
            return true;
        }

        http_response_code(419);
        echo 'Request expired. Refresh the page and try again.';

        return false;
    }

    private function requireWorkspaceUser(): array
    {
        $user = current_user();
        if ($user === null) {
            redirect('/login');
        }
        if ($user['is_admin']) {
            redirect('/admin');
        }

        return $user;
    }
}
