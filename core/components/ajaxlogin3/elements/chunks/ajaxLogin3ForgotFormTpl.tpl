<form class="al3-form" method="post">
    <input type="hidden" name="login_fp_service" value="forgotpassword">
    <p class="al3-text">[[%ajaxlogin3_forgot_info]]</p>
    <label class="al3-field">
        <span class="al3-label">[[%ajaxlogin3_login]]</span>
        <input class="al3-input" type="text" name="username" autocomplete="username" autocapitalize="none">
    </label>
    <label class="al3-field">
        <span class="al3-label">[[%ajaxlogin3_email]]</span>
        <input class="al3-input" type="email" name="email" autocomplete="email">
    </label>
    <div class="al3-error" data-ajaxlogin-error role="alert">[[+loginfp.errors]][[!+errors]]</div>
    <button type="submit" class="al3-button">[[%ajaxlogin3_reset_pass]]</button>
</form>
