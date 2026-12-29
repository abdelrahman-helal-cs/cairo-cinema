<?php /** @var array<string,string> $errors */ ?>
<div class="panel" style="max-width:520px;margin:30px auto 0">
    <h1 style="margin:0 0 6px;font-size:22px">Create your account</h1>
    <p class="muted small" style="margin:0 0 18px">You need an account to hold seats and pay online.</p>
    <form method="post" action="<?= e(url('register')) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" required value="<?= e($old['name'] ?? '') ?>">
            <?php if (isset($errors['name'])): ?><div class="field-error"><?= e($errors['name']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" required value="<?= e($old['email'] ?? '') ?>">
            <?php if (isset($errors['email'])): ?><div class="field-error"><?= e($errors['email']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="phone">Phone</label>
            <input id="phone" type="tel" name="phone" required value="<?= e($old['phone'] ?? '') ?>">
            <?php if (isset($errors['phone'])): ?><div class="field-error"><?= e($errors['phone']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="password">Password (at least 6 characters)</label>
            <input id="password" type="password" name="password" required>
            <?php if (isset($errors['password'])): ?><div class="field-error"><?= e($errors['password']) ?></div><?php endif; ?>
        </div>
        <button class="btn btn-block" type="submit">Create account</button>
    </form>
    <p class="small muted mt-2">Already registered? <a href="<?= e(url('login')) ?>">Sign in</a>.</p>
</div>
