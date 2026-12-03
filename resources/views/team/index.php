<section class="page-heading">
    <div>
        <p class="eyebrow">WORKSPACE</p>
        <h1>Team</h1>
        <p class="page-subtitle">Team members can message one another in Messenger.</p>
    </div>
</section>

<?php if ($flashMessage !== null): ?>
    <div class="admin-alert <?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>

<?php if ($teamSummary['team'] === null): ?>
    <?php if ($teamSummary['incomingInvitations'] !== []): ?>
        <section class="settings-card team-section">
            <h2>Team invitations</h2>
            <p class="page-subtitle">Accept an invitation to join that team. You can belong to one team at a time.</p>
            <div class="team-member-list">
                <?php foreach ($teamSummary['incomingInvitations'] as $invitation): ?>
                    <?php $hostName = trim($invitation['host_first_name'] . ' ' . $invitation['host_last_name']); ?>
                    <div class="team-member-row">
                        <?= user_avatar((int) $invitation['host_id'], $hostName) ?>
                        <div class="team-member-details">
                            <strong><?= e($hostName) ?></strong>
                            <span>Team Host · <?= e($invitation['host_email']) ?></span>
                        </div>
                        <form method="post" action="/team/accept">
                            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="invitation_id" value="<?= e((string) $invitation['id']) ?>">
                            <button class="button button-small" type="submit">Accept invite</button>
                        </form>
                        <form method="post" action="/team/invitations/decline">
                            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="invitation_id" value="<?= e((string) $invitation['id']) ?>">
                            <button class="button button-small button-ghost" type="submit">Decline</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="settings-card team-empty">
            <span class="icon-tile tile-purple icon-tile-lg" aria-hidden="true"><?= icon_svg('users', 'icon-tile-svg') ?></span>
            <h2>You’re not on a team yet</h2>
            <p class="page-subtitle">Create a team to become its Host and invite members. Invitations appear here for the email address they were sent to.</p>
            <form method="post" action="/team/create">
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <button class="button button-small" type="submit">Create a team</button>
            </form>
        </section>
    <?php endif; ?>
<?php else: ?>
    <?php $isHost = $teamSummary['team']['role_key'] === 'host'; ?>
    <section class="settings-card team-section">
        <div class="team-section-heading">
            <div>
                <h2>Team members</h2>
                <p class="page-subtitle"><?= e((string) $teamSummary['memberCount']) ?> of <?= e((string) $teamSummary['seatLimit']) ?> member seats used</p>
            </div>
            <span class="team-role"><?= $isHost ? 'Team Host' : 'Team Member' ?></span>
        </div>
        <div class="team-member-list">
            <?php foreach ($teamSummary['members'] as $member): ?>
                <?php $memberName = trim($member['first_name'] . ' ' . $member['last_name']); ?>
                <div class="team-member-row">
                    <?= user_avatar((int) $member['id'], $memberName) ?>
                    <div class="team-member-details">
                        <strong><?= e($memberName) ?></strong>
                        <span><?= e($member['email']) ?></span>
                    </div>
                    <span class="team-member-role"><?= $member['role_key'] === 'host' ? 'Team Host' : 'Member' ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($isHost): ?>
        <section class="settings-card team-section">
            <h2>Invite a team member</h2>
            <p class="page-subtitle">Invites are tied to an email address. The invitee can accept from their Team page after signing in.</p>
            <?php if ($teamSummary['memberCount'] + count($teamSummary['invitations']) >= $teamSummary['seatLimit']): ?>
                <p class="team-capacity-note">All member seats are in use or reserved by pending invites.</p>
            <?php else: ?>
                <form class="team-invite-form" method="post" action="/team/invite">
                    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                    <label>
                        Member email
                        <input type="email" name="email" maxlength="255" required autocomplete="email" placeholder="name@example.com">
                    </label>
                    <button class="button button-small" type="submit">Send invite</button>
                </form>
            <?php endif; ?>

            <?php if ($teamSummary['invitations'] !== []): ?>
                <h3 class="team-subheading">Pending invites</h3>
                <div class="team-member-list">
                    <?php foreach ($teamSummary['invitations'] as $invitation): ?>
                        <div class="team-member-row">
                            <?= icon_tile('mail-new', 'sm') ?>
                            <div class="team-member-details">
                                <strong><?= e($invitation['email']) ?></strong>
                                <span>Invitation pending</span>
                            </div>
                            <form method="post" action="/team/invitations/cancel">
                                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="invitation_id" value="<?= e((string) $invitation['id']) ?>">
                                <button class="button button-small button-ghost" type="submit">Cancel</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
