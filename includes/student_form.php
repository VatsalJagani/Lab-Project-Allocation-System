<?php
/*
 * The add and edit student form.
 */

declare(strict_types=1);

if (!function_exists('student_form')) {
    function student_form(string $action, array $v, bool $isNew): void
    {
        ?>
        <div class="card">
            <form method="post" action="<?= e(url($action)) ?>" class="stack">
                <?= csrf_field() ?>
                <div class="row">
                    <?= field('student_id', 'Student id', $v['student_id'], $isNew
                        ? ['inputmode' => 'numeric', 'pattern' => '\d{1,6}', 'maxlength' => 6, 'required' => true]
                        : ['readonly' => true]) ?>
                    <?= field('cpi', 'CPI', $v['cpi'], ['inputmode' => 'decimal', 'pattern' => '\d{1,2}(\.\d{1,2})?', 'required' => true]) ?>
                </div>
                <div class="row">
                    <?= field('first_name', 'First name', $v['first_name'], ['maxlength' => 15, 'required' => true]) ?>
                    <?= field('last_name', 'Last name', $v['last_name'], ['maxlength' => 15, 'required' => true]) ?>
                </div>
                <div class="row">
                    <?= field('birthdate', 'Birthdate', normal_date((string) $v['birthdate']) ?? '', ['type' => 'date', 'required' => true]) ?>
                    <?= field('email', 'Email', $v['email'], ['type' => 'email', 'maxlength' => 35]) ?>
                    <?= field('contact_no', 'Phone', $v['contact_no'], ['type' => 'tel', 'maxlength' => 13]) ?>
                </div>
                <?php if ($isNew): ?>
                    <?= field('password', 'First password (the student changes it after signing in)', '', ['type' => 'password',
                        'minlength' => PASSWORD_MIN, 'maxlength' => PASSWORD_MAX, 'autocomplete' => 'new-password', 'required' => true]) ?>
                <?php endif; ?>
                <?= checkbox('participate', 'Taking part this term', $v['participate']) ?>
                <div class="actions"><button><?= $isNew ? 'Add student' : 'Save' ?></button>
                    <a href="<?= e(url('admin/student.php')) ?>">Cancel</a></div>
            </form>
        </div>
        <?php
    }
}
