<?php
$update = $this->url->href('CadenceController', 'update', ['plugin' => 'Cadence']);
$date = new DateTimeImmutable($today);
$monday = $date->modify('monday this week');
$checked = count(array_filter($active, fn ($r) => $r['done']));
$editor = function (array $item = []) use ($update) { ?>
    <form method="post" action="<?= $update ?>" class="cd-editor">
        <?= $this->form->csrf() ?>
        <input type="hidden" name="id" value="<?= $item['id'] ?? 0 ?>">
        <label><?= t('Routine') ?>
            <input type="text" name="name" required maxlength="80" placeholder="<?= t('Morning walk') ?>" value="<?= $this->text->e($item['name'] ?? '') ?>">
        </label>
        <label><?= t('Days per week') ?>
            <select name="target">
            <?php foreach (range(1, 7) as $n): ?>
                <option value="<?= $n ?>" <?= ($item['target'] ?? 3) === $n ? 'selected' : '' ?>><?= $n ?></option>
            <?php endforeach ?>
            </select>
        </label>
        <button class="cd-main" name="intent" value="<?= $item ? 'edit' : 'create' ?>"><?= $item ? t('Save') : t('Add routine') ?></button>
        <?php if ($item): ?>
            <button name="intent" value="archive" formnovalidate><?= t('Archive') ?></button>
        <?php endif ?>
    </form>
<?php }; ?>
<main class="cadence">
    <div class="cd-heading">
        <h1><?= t('Cadence') ?></h1>
        <span><i class="fa fa-lock" aria-hidden="true"></i> <?= t('Only you') ?></span>
    </div>
    <div class="cd-heading">
        <strong><?= t('Today') ?> · <?= $date->format('D, M j') ?></strong>
        <span><?= $this->text->e($zone) ?></span>
    </div>
    <?php if ($active): ?>
        <p><?= t('%d of %d checked in today', $checked, count($active)) ?></p>
    <?php else: ?>
        <p><?= t('Choose a routine and how many days a week you want to practise.') ?></p>
    <?php endif ?>
    <?php foreach ($active as $row): ?>
        <article data-slot="card" id="cadence-<?= $row['id'] ?>">
            <div class="cd-heading">
                <div>
                    <h2><?= $this->text->e($row['name']) ?></h2>
                    <span class="cd-progress"><?= t('%d of %d days this week', $row['count'], $row['target']) ?></span>
                    <?php if ($row['count'] >= $row['target']): ?><strong> · <?= t('Goal met') ?></strong><?php endif ?>
                </div>
                <form action="<?= $update ?>" method="post">
                    <?= $this->form->csrf() ?>
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <input type="hidden" name="day" value="<?= $today ?>">
                    <button name="intent" value="<?= $row['done'] ? 'undo' : 'check' ?>"
                        class="<?= $row['done'] ? '' : 'cd-main' ?>"
                        aria-label="<?= $this->text->e($row['done'] ? t('Undo check-in for %s', $row['name']) : t('Check in for %s', $row['name'])) ?>">
                        <?= $row['done'] ? t('✓ Undo') : t('Check in') ?>
                    </button>
                </form>
            </div>
            <progress max="<?= $row['target'] ?>" value="<?= min($row['count'], $row['target']) ?>" aria-label="<?= $this->text->e(t('Weekly progress for %s', $row['name'])) ?>"></progress>
            <div class="cd-tools">
                <details class="cd-history">
                    <summary><?= t('History') ?></summary>
                    <table class="cd-grid">
                        <caption class="cd-sr"><?= $this->text->e(t('Four weeks of history for %s', $row['name'])) ?></caption>
                        <thead><tr>
                            <th scope="col"><?= t('Week') ?></th>
                            <?php foreach (range(0, 6) as $i):
                                $weekday = $monday->modify("+$i days")->format('l'); ?>
                                <th scope="col"><span aria-hidden="true"><?= $weekday[0] ?></span><span class="cd-sr"><?= $weekday ?></span></th>
                            <?php endforeach ?>
                            <th scope="col"><?= t('Days') ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach (range(0, 3) as $w):
                            $start = $monday->modify("-$w weeks");
                            $total = 0; ?>
                            <tr>
                                <th scope="row"><?= $start->format('M j') ?>–<?= $start->modify('+6 days')->format('M j') ?></th>
                                <?php foreach (range(0, 6) as $i):
                                    $day = $start->modify("+$i days")->format('Y-m-d');
                                    $hit = in_array($day, $row['dates'], true);
                                    $total += (int) $hit;
                                    $eligible = $day >= $row['created_day'] && $day <= $today;
                                    $status = $hit ? t('Checked in') : ($eligible ? t('No check-in') : t('Outside tracking period')); ?>
                                    <td>
                                        <time datetime="<?= $day ?>" title="<?= $day ?>" class="<?= $hit ? 'cd-hit' : ($eligible ? 'cd-miss' : '') ?>">
                                            <span aria-hidden="true"><?= $hit ? '✓' : ($eligible ? '·' : '') ?></span>
                                            <span class="cd-sr"><?= $day ?> <?= $status ?></span>
                                        </time>
                                    </td>
                                <?php endforeach ?>
                                <td class="cd-total"><?= $total ?></td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </details>
                <details class="cd-edit">
                    <summary><?= t('Edit') ?></summary>
                    <?php $editor($row) ?>
                </details>
            </div>
        </article>
    <?php endforeach ?>
    <details class="cd-new" <?= !$active ? 'open' : '' ?>>
        <summary><?= t('New routine') ?></summary>
        <?php $editor() ?>
    </details>
    <?php if ($archived): ?>
        <h2><?= t('Archived') ?></h2>
        <?php foreach ($archived as $row): ?>
            <form method="post" action="<?= $update ?>" class="cd-heading" id="cadence-<?= $row['id'] ?>">
                <?= $this->form->csrf() ?>
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <span><?= $this->text->e($row['name']) ?></span>
                <button name="intent" value="restore"><?= t('Restore') ?></button>
            </form>
        <?php endforeach ?>
    <?php endif ?>
</main>
