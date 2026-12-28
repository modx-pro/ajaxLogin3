<form class="al3-form" method="post">
    <input type="hidden" name="service" value="login">
    <label class="al3-field">
        <span class="al3-label">[[%ajaxlogin3_login]]</span>
        <input class="al3-input" type="text" name="username" autocomplete="username" autocapitalize="none" required>
    </label>
    <label class="al3-field">
        <span class="al3-label">[[%ajaxlogin3_password]]</span>
        <input class="al3-input" type="password" name="password" autocomplete="current-password" required>
    </label>
    <label class="al3-check">
        <input type="checkbox" name="rememberme" value="1">
        <span>[[%ajaxlogin3_remember]]</span>
    </label>
    <div class="al3-error" data-ajaxlogin-error role="alert">[[!+errors]]</div>
    <button type="submit" class="al3-button">[[%ajaxlogin3_login_btn]]</button>
</form>
