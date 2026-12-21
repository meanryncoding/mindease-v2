<?php
/**
 * The student decides whether to move to the counselor a colleague suggested.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Referral $referral
 * @var \App\Model\Entity\User $colleague
 */
use App\Model\Enum\ReferralStatus;

$this->assign('title', __('Your new counselor'));

$a = $referral->appointment;
$from = (string)$referral->from_counselor->name;
$to = (string)$colleague->name;
$status = $referral->status;
$initials = static function (string $name): string {
    $words = preg_split('/\s+/', trim($name)) ?: [];

    return strtoupper(substr($words[0] ?? '', 0, 1) . substr($words[1] ?? '', 0, 1));
};
?>
<style>
    .sr-wrap { max-width: 40rem; }
    .sr-swap { display: flex; align-items: center; gap: .9rem; flex-wrap: wrap; }
    .sr-person { display: flex; align-items: center; gap: .6rem; }
    .sr-avatar {
        width: 2.5rem; height: 2.5rem; border-radius: 50%; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center;
        background: var(--me-lavender); color: var(--me-accent); font-weight: 600; font-size: .8rem;
    }
    .sr-avatar.is-new { background: var(--me-brand-2); color: #fff; }
    .sr-label { display: block; font-size: .66rem; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: var(--me-muted); }
    .sr-quote { font-size: .88rem; border-left: 3px solid var(--me-lavender-strong); padding-left: .65rem; margin: .2rem 0 0; }
</style>

<div class="sr-wrap">
    <h1 class="h3 fw-semibold mb-1"><?= __('Your new counselor') ?></h1>
    <p class="text-muted small mb-3"><?= h(__('{0} suggested that another counselor looks after your request. You decide.', $from)) ?></p>

    <?= $this->Flash->render() ?>

    <section class="card-soft h-auto mb-3">
        <div class="sr-swap mb-3">
            <div class="sr-person">
                <span class="sr-avatar" aria-hidden="true"><?= h($initials($from)) ?></span>
                <div><span class="sr-label"><?= __('Current counselor') ?></span><strong><?= h($from) ?></strong></div>
            </div>
            <i class="bi bi-arrow-right text-muted" aria-hidden="true"></i>
            <div class="sr-person">
                <span class="sr-avatar is-new" aria-hidden="true"><?= h($initials($to)) ?></span>
                <div>
                    <span class="sr-label"><?= __('Suggested counselor') ?></span>
                    <strong><?= h($to) ?></strong>
                    <?php if ($colleague->specialisation) : ?>
                        <span class="d-block small text-muted"><?= h((string)$colleague->specialisation) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <span class="sr-label"><?= __('Your session') ?></span>
        <p class="mb-2"><?= h($a->requested_start->i18nFormat('EEEE, dd MMMM y · h:mm a')) ?> · <?= h($a->modeLabel()) ?></p>

        <?php if ($referral->counselor_note) : ?>
            <span class="sr-label"><?= h(__('Message from {0}', $to)) ?></span>
            <p class="sr-quote mb-2"><?= nl2br(h((string)$referral->counselor_note)) ?></p>
        <?php endif; ?>

        <?php if ($status === ReferralStatus::AwaitingStudent) : ?>
            <p class="small text-muted mt-3 mb-3"><?= h(__('If you agree, {0} will look after your request at the same time. If you prefer, you can stay with {1}.', $to, $from)) ?></p>
            <div class="d-flex flex-wrap gap-2">
                <?= $this->Form->create(null, ['url' => '/student/referrals/' . (int)$referral->id . '/agree', 'class' => 'm-0']) ?>
                    <button type="submit" class="btn btn-me px-3"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= h(__('Agree, move to {0}', $to)) ?></button>
                <?= $this->Form->end() ?>
                <?= $this->Form->create(null, ['url' => '/student/referrals/' . (int)$referral->id . '/keep', 'class' => 'm-0']) ?>
                    <button type="submit" class="btn btn-outline-secondary px-3"><?= h(__('Stay with {0}', $from)) ?></button>
                <?= $this->Form->end() ?>
            </div>
        <?php elseif ($status === ReferralStatus::Accepted) : ?>
            <div class="alert alert-success py-2 small mt-3 mb-0" role="status"><?= h(__('Done. {0} now looks after your request and will confirm your session.', $to)) ?></div>
        <?php elseif ($status === ReferralStatus::StudentDeclined) : ?>
            <div class="alert alert-secondary py-2 small mt-3 mb-0" role="status"><?= h(__('Done. You are staying with {0}.', $from)) ?></div>
        <?php else : ?>
            <div class="alert alert-secondary py-2 small mt-3 mb-0" role="status"><?= __('This suggestion is no longer open. Your request stays with your current counselor.') ?></div>
        <?php endif; ?>
    </section>

    <a href="<?= h($this->Url->build('/student/sessions')) ?>" class="small"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= __('Back to my sessions') ?></a>
</div>