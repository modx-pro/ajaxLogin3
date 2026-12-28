<form class="al3-form" method="post">
    <div class="al3-trap" aria-hidden="true">
        <input type="text" name="nospam" value="" tabindex="-1" autocomplete="off">
    </div>
    <label class="al3-field">
        <span class="al3-label">[[%ajaxlogin3_login]]</span>
        <input class="al3-input" type="text" name="username" autocomplete="username" autocapitalize="none" minlength="3" required>
        <span class="al3-error" data-ajaxlogin-error>[[!+error.username]]</span>
    </label>
    <label class="al3-field">
        <span class="al3-label">[[%ajaxlogin3_fullname]]</span>
        <input class="al3-input" type="text" name="fullname" autocomplete="name" required>
        <span class="al3-error" data-ajaxlogin-error>[[!+error.fullname]]</span>
    </label>
    <label class="al3-field">
        <span class="al3-label">[[%ajaxlogin3_email]]</span>
        <input class="al3-input" type="email" name="email" autocomplete="email" required>
        <span class="al3-error" data-ajaxlogin-error>[[!+error.email]]</span>
    </label>
    <label class="al3-field">
        <span class="al3-label">[[%ajaxlogin3_password]]</span>
        <input class="al3-input" type="password" name="password" autocomplete="new-password" minlength="8" required>
        <span class="al3-error" data-ajaxlogin-error>[[!+error.password]]</span>
    </label>
    <label class="al3-field">
        <span class="al3-label">[[%ajaxlogin3_password_confirm]]</span>
        <input class="al3-input" type="password" name="password_confirm" autocomplete="new-password" required>
        <span class="al3-error" data-ajaxlogin-error>[[!+error.password_confirm]]</span>
    </label>
    <div class="al3-error" data-ajaxlogin-error role="alert">[[!+error.message]]</div>
    <button type="submit" class="al3-button">[[%ajaxlogin3_register_btn]]</button>
</form>
