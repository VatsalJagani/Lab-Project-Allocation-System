<?php
/*
 * The add and edit project form.
 */

declare(strict_types=1);

function project_form(string $action, array $v, bool $isNew): void
{
    ?>
    <div class="card">
        <form method="post" action="<?= e(url($action)) ?>" class="stack">
            <?= csrf_field() ?>
            <?= field('project_id', 'Project id', $v['project_id'], $isNew
                ? ['inputmode' => 'numeric', 'pattern' => '\d{1,6}', 'maxlength' => 6, 'required' => true]
                : ['readonly' => true]) ?>
            <?= field('definition', 'Title', $v['definition'], ['minlength' => 2, 'maxlength' => 25, 'required' => true]) ?>
            <?= field('description', 'Description', $v['description'], ['maxlength' => 50]) ?>
            <?= checkbox('enable', 'Open for students to choose', $v['enable']) ?>
            <div class="actions"><button><?= $isNew ? 'Add project' : 'Save' ?></button>
                <a href="<?= e(url('admin/project.php')) ?>">Cancel</a></div>
        </form>
    </div>
    <?php
}
