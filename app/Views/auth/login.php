<div class="grid grid-2" style="max-width:900px;margin:30px auto 0">
    <div class="panel">
        <h1 style="margin:0 0 6px;font-size:22px">Sign in</h1>
        <p class="muted small" style="margin:0 0 18px">Customers book online. Staff sign in with the account the administrator created.</p>
        <form method="post" action="<?= e(url('login')) ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" required value="<?= e($email ?? '') ?>" autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
            </div>
            <button class="btn btn-block" type="submit">Sign in</button>
        </form>
        <p class="small muted mt-2">No account yet? <a href="<?= e(url('register')) ?>">Create one</a>.</p>
    </div>
    <div class="panel">
        <h2 class="panel-title">Demo accounts</h2>
        <table>
            <tr><th>Role</th><th>Email</th><th>Password</th></tr>
            <tr><td>Administrator</td><td>admin@cinema.test</td><td>Admin@123</td></tr>
            <tr><td>Cinema Manager</td><td>manager@cinema.test</td><td>Manager@123</td></tr>
            <tr><td>Box office</td><td>counter@cinema.test</td><td>Counter@123</td></tr>
            <tr><td>Inspector</td><td>inspector@cinema.test</td><td>Inspector@123</td></tr>
            <tr><td>Customer</td><td>customer@cinema.test</td><td>Customer@123</td></tr>
        </table>
        <p class="small muted mt-2">Five wrong passwords lock the account for 15 minutes.</p>
    </div>
</div>
