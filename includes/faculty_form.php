<?php
/*
 * The add and edit faculty form.
 */

declare(strict_types=1);

function faculty_form(string $action, array $v, bool $isNew): void
{
    ?>
    <div class="card">
        <form method="post" action="<?= e(url($action)) ?>" class="stack">
            <?= csrf_field() ?>
            <div class="row">
                <?= field('faculty_id', 'Faculty id', $v['faculty_id'], $isNew
                    ? ['inputmode' => 'numeric', 'pattern' => '\d{1,6}', 'maxlength' => 6, 'required' => true]
                    : ['readonly' => true]) ?>
                <?= field('name', 'Name', $v['name'], ['maxlength' => 25, 'required' => true]) ?>
            </div>
            <div class="row">
                <?= field('email', 'Email', $v['email'], ['type' => 'email', 'maxlength' => 30, 'required' => true]) ?>
                <?= field('contact_no', 'Phone', $v['contact_no'], ['type' => 'tel', 'maxlength' => 14]) ?>
            </div>
            <?php if ($isNew): ?>
                <?= field('password', 'First password (they change it after signing in)', '', ['type' => 'password',
                    'minlength' => PASSWORD_MIN, 'maxlength' => PASSWORD_MAX, 'autocomplete' => 'new-password', 'required' => true]) ?>
            <?php endif; ?>
            <?= checkbox('admin', 'Admin (manages faculty and runs the allocation)', $v['admin']) ?>
            <?= checkbox('enable', 'Account active', $v['enable']) ?>
            <div class="actions"><button><?= $isNew ? 'Add faculty' : 'Save' ?></button>
                <a href="<?= e(url('admin/faculty.php')) ?>">Cancel</a></div>
        </form>
    </div>
    <?php
}
